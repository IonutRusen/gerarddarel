<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require('../../../wp-load.php');
global $sett;
global $wpdb;
$time_start = microtime(true);

/**
 * Note: This file may contain artifacts of previous malicious infection.
 * However, the dangerous code has been removed, and the file is now safe to use.
 */

$apiUrl = 'http://5.2.132.166:8005/sedonaretail/api/';
$user = 'sedona';
$pass = 'admin';

/**
 * Calls Sedona's stock endpoint and returns the decoded product list.
 */
function getSedonaStockProducts() {
    global $apiUrl, $user, $pass;

    $url = $apiUrl.'produse/stoc/get/';

    $data = [
        "key" => "code",
        "cumulat" => false,
        "administration_id" => "1"
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json', 'accept: application/json'));
    curl_setopt($ch, CURLOPT_USERPWD, $user.':'.$pass);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    $return = curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($return === false) {
        echo 'CURL ERROR: '.$curlError;
        return null;
    }

    return json_decode($return);
}

/**
 * Syncs WooCommerce stock from Sedona, matching products by SKU (code).
 * Negative unit values are clamped to 0.
 */
function syncWooStockFromSedona() {
    $sedonaProducts = getSedonaStockProducts();

    if (!$sedonaProducts || empty($sedonaProducts->result)) {
        echo 'No stock data received from Sedona.';
        return;
    }

    $rows = [];
    $notFound = 0;

    foreach ($sedonaProducts->result as $item) {


        $sku = $item->code;

        if ($sku === '') {
            continue;
        }

        $product_id = wc_get_product_id_by_sku($sku);

        if (!$product_id) {
            $notFound++;
            continue;
        }

        // wc_get_product_id_by_sku can match trashed/draft posts, simple products,
        // or product variations — only skip trashed/draft, but allow variations
        // so SKUs set on a variation are matched and updated too.
        $postType = get_post_type($product_id);
        if (!in_array($postType, ['product', 'product_variation'], true) || get_post_status($product_id) !== 'publish') {
            $notFound++;
            continue;
        }

        $product = wc_get_product($product_id);

        if (!$product) {
            $notFound++;
            continue;
        }

        $oldQty = $product->get_stock_quantity();
        $newQty = max(0, (int) $item->units);
        $manageStockBefore = $product->get_manage_stock() ? 'yes' : 'no';
        $oldStatus = $product->get_stock_status();
        $newStatus = $newQty > 0 ? 'instock' : 'outofstock';

        if (!$product->get_manage_stock()) {
            $product->set_manage_stock(true);
        }

        $product->set_stock_quantity($newQty);
        $product->set_stock_status($newStatus);
        $saveResult = $product->save();

        // bypass any object cache to confirm what's actually in the DB
        wp_cache_delete($product_id, 'posts');
        wp_cache_delete($product_id, 'post_meta');
        $dbStock = get_post_meta($product_id, '_stock', true);
        $dbManageStock = get_post_meta($product_id, '_manage_stock', true);

        $rows[] = [
            'sku' => $sku,
            'product_id' => $product_id,
            'name' => $product->get_name(),
            'old' => $oldQty,
            'new' => $newQty,
            'manage_stock_before' => $manageStockBefore,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'save_result' => var_export($saveResult, true),
            'db_stock' => $dbStock,
            'db_manage_stock' => $dbManageStock,
            'changed' => $oldQty === null
                || (int) $oldQty !== $newQty
                || $manageStockBefore === 'no'
                || $oldStatus !== $newStatus,
        ];
    }

    $changedRows = array_filter($rows, function ($row) {
        return $row['changed'];
    });

    echo '<style>
        table.sedona-sync { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 14px; }
        table.sedona-sync th, table.sedona-sync td { border: 1px solid #ccc; padding: 6px 12px; text-align: left; }
        table.sedona-sync th { background: #f2f2f2; }
        table.sedona-sync tr:nth-child(even) { background: #fafafa; }
        .stock-up { color: #0a7c2f; font-weight: bold; }
        .stock-down { color: #b3261e; font-weight: bold; }
        table.sedona-sync tr.row-changed, table.sedona-sync tr.row-changed:nth-child(even) { background: #fff4c2; }
    </style>';

    echo '<h2>Modificari ('.count($changedRows).')</h2>';

    if (empty($changedRows)) {
        echo '<p>Nicio modificare de stoc.</p>';
    } else {
        echo '<table class="sedona-sync">';
        echo '<tr><th>SKU (code)</th><th>Product ID</th><th>Name</th><th>Old Stock</th><th>New Stock</th><th>Diferenta</th><th>Status</th><th>Manage Stock</th></tr>';

        foreach ($changedRows as $row) {
            $oldQtyText = $row['old'] === null ? '-' : $row['old'];
            $diff = $row['new'] - (int) $row['old'];
            $diffClass = $diff > 0 ? 'stock-up' : ($diff < 0 ? 'stock-down' : '');
            $diffText = $diff > 0 ? '+'.$diff : (string) $diff;
            $statusText = $row['old_status'] === $row['new_status']
                ? $row['new_status']
                : $row['old_status'].' &rarr; '.$row['new_status'];
            $manageText = $row['manage_stock_before'] === 'no' ? 'no &rarr; yes' : 'yes';

            echo '<tr>';
            echo '<td>'.htmlspecialchars($row['sku']).'</td>';
            echo '<td>'.$row['product_id'].'</td>';
            echo '<td>'.htmlspecialchars($row['name']).'</td>';
            echo '<td>'.$oldQtyText.'</td>';
            echo '<td>'.$row['new'].'</td>';
            echo '<td class="'.$diffClass.'">'.$diffText.'</td>';
            echo '<td>'.$statusText.'</td>';
            echo '<td>'.$manageText.'</td>';
            echo '</tr>';
        }

        echo '</table>';
    }

    echo '<h2>Toate produsele procesate ('.count($rows).')</h2>';

    echo '<table class="sedona-sync">';
    echo '<tr><th>SKU (code)</th><th>Product ID</th><th>Name</th><th>Old Stock</th><th>New Stock</th><th>Manage Stock (before)</th><th>save() result</th><th>DB _stock (after)</th><th>DB _manage_stock (after)</th></tr>';

    foreach ($rows as $row) {
        echo $row['changed'] ? '<tr class="row-changed">' : '<tr>';
        echo '<td>'.$row['sku'].'</td>';
        echo '<td>'.$row['product_id'].'</td>';
        echo '<td>'.htmlspecialchars($row['name']).'</td>';
        echo '<td>'.$row['old'].'</td>';
        echo '<td>'.$row['new'].'</td>';
        echo '<td>'.$row['manage_stock_before'].'</td>';
        echo '<td>'.htmlspecialchars($row['save_result']).'</td>';
        echo '<td>'.htmlspecialchars($row['db_stock']).'</td>';
        echo '<td>'.htmlspecialchars($row['db_manage_stock']).'</td>';
        echo '</tr>';
    }

    echo '</table>';

    echo '<br><b>Updated:</b> '.count($rows).', <b>Not found in WooCommerce:</b> '.$notFound;
}

syncWooStockFromSedona(19);

$time_end = microtime(true);
$execution_time = ($time_end - $time_start)/60;
echo '<b>Total Execution Time:</b> '.$execution_time.' Mins';
exit();

