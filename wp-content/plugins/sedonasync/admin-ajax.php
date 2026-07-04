<?php

use Cassandra\Date;



ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require('../../../wp-load.php');


$file = dirname(__FILE__).'/notSent.json';

$jsonString = json_decode(file_get_contents($file));
file_put_contents($file, json_encode([]));
if (!$jsonString){
    return wp_send_json_success( [
        'message'   => 'Nu exista facturi suplimentare'
    ]);
}

file_put_contents($file, json_encode([]));
foreach (array_unique($jsonString) as $idFact){
    finalFunction($idFact);
} 


return wp_send_json_success( [
    'message'   => 'Toate facturile au fost generate'
]);




