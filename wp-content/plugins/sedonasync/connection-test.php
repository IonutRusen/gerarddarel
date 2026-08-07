<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require('../../../wp-load.php');

$apiUrl = 'http://5.2.132.166:8005/sedonaretail/api/';
$user = 'sedona';
$pass = 'admin';

/**
 * Pings the Sedona stock endpoint and returns the raw result of the attempt.
 */
function sedonaTestConnection() {
    global $apiUrl, $user, $pass;

    $url = $apiUrl.'produse/stoc/get/';

    $data = [
        "key" => "code",
        "cumulat" => false,
        "administration_id" => "1"
    ];

    $start = microtime(true);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json', 'accept: application/json'));
    curl_setopt($ch, CURLOPT_USERPWD, $user.':'.$pass);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    $return = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'url' => $url,
        'body' => $return,
        'curl_error' => $curlError,
        'http_code' => $httpCode,
        'elapsed_ms' => round((microtime(true) - $start) * 1000),
    ];
}

/**
 * Turns the raw attempt into a pass/fail verdict with a human-readable reason.
 */
function sedonaTestVerdict($res) {

    if ($res['body'] === false) {
        return [false, 'CURL ERROR: '.$res['curl_error'], null];
    }

    if ($res['http_code'] === 401 || $res['http_code'] === 403) {
        return [false, 'Datele de conectare nu sunt corecte.', null];
    }

    if ($res['http_code'] < 200 || $res['http_code'] >= 300) {
        return [false, 'Raspuns neasteptat de la Sedona.', null];
    }

    $decoded = json_decode($res['body']);

    if ($decoded === null) {
        return [false, 'Raspunsul Sedona nu este JSON valid.', null];
    }

    $count = isset($decoded->result) && is_array($decoded->result) ? count($decoded->result) : 0;

    return [true, 'Conexiune reusita.', $count];
}

$res = sedonaTestConnection();
list($ok, $reason, $count) = sedonaTestVerdict($res);

echo '<style>
    body.sedona-test { font-family: Arial, sans-serif; font-size: 14px; }
    table.sedona-test { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 14px; }
    table.sedona-test th, table.sedona-test td { border: 1px solid #ccc; padding: 6px 12px; text-align: left; }
    table.sedona-test th { background: #f2f2f2; }
    table.sedona-test tr:nth-child(even) { background: #fafafa; }
    .sedona-ok { color: #0a7c2f; font-weight: bold; }
    .sedona-fail { color: #b3261e; font-weight: bold; }
    pre.sedona-body { background: #f7f7f7; border: 1px solid #ddd; padding: 10px; max-width: 900px; overflow: auto; }
</style>';

echo '<h2>Sedona Connection Test</h2>';
echo '<p class="'.($ok ? 'sedona-ok' : 'sedona-fail').'">'.($ok ? 'OK' : 'FAILED').' &mdash; '.htmlspecialchars($reason).'</p>';

echo '<table class="sedona-test">';
echo '<tr><th>Endpoint</th><td>'.htmlspecialchars($res['url']).'</td></tr>';
echo '<tr><th>HTTP Code</th><td>'.$res['http_code'].'</td></tr>';
echo '<tr><th>Elapsed</th><td>'.$res['elapsed_ms'].' ms</td></tr>';

if ($ok) {
    echo '<tr><th>Produse primite</th><td>'.$count.'</td></tr>';
}

if ($res['curl_error'] !== '') {
    echo '<tr><th>cURL Error</th><td>'.htmlspecialchars($res['curl_error']).'</td></tr>';
}

echo '</table>';

if (!$ok && is_string($res['body']) && $res['body'] !== '') {
    echo '<h3>Raspuns brut (primele 1000 caractere)</h3>';
    echo '<pre class="sedona-body">'.htmlspecialchars(substr($res['body'], 0, 1000)).'</pre>';
}

exit();
