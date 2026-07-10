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

$apiUrl = 'http://5.2.132.166/:8005/sedonaretail/api/';
$user = 'sedona';
$pass = 'admin';

/**
 * Calls Sedona's stock endpoint and returns the decoded product list.
 */
function getSedonaStockProducts() {
    global $apiUrl, $user, $pass;

    $url = $apiUrl.'produse/stoc/get/v1';

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_USERPWD, $user.':'.$pass);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(new stdClass()));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    $return = curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($return === false) {
        return null;
    }

    return json_decode($return);
}

/**
 * Syncs WooCommerce stock from Sedona, matching products by SKU.
 * Currently only dumps the incoming Sedona products for verification.
 */
function syncWooStockFromSedona() {
    $sedonaProducts = getSedonaStockProducts();

    var_dump($sedonaProducts);
}

syncWooStockFromSedona();

$time_end = microtime(true);
$execution_time = ($time_end - $time_start)/60;
echo '<b>Total Execution Time:</b> '.$execution_time.' Mins';
exit();

