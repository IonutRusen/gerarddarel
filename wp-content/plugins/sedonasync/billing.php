<?php
/**
 * Plugin Name: Sedona Facturi Plugin
 * Plugin URI: http://www.scriemcodat.ro/
 * Description: Auto Billing For Sedona Retail.
 * Version: 1.0
 * Author: Rusen Ionut
 * Author URI: http://www.scriemcodat.ro
 */


//require_once ('../../../wp-load.php');



// add the action

add_action( 'woocommerce_thankyou', 'finalFunction' );


//$apiUrl = 'http://82.77.100.64/sedonaretail/api/';
$apiUrl = 'http://5.2.132.166/:8005/sedonaretail/api/';
$user = 'sedona';
$pass = 'admin';


//UTILIZATOR CARE CREAZA FACTURA
$user_id = 1;
//ID GESTIUNE
$administration_id = 1;
//ID SERIE FACTURA
$serialNo_id = 6;
$globalTransportid = 27504;
$globalTransportPrice = 25;

global $orderId;
global $errors ;


//finalFunction(8486);


function finalFunction($order_id){

    global $orderId;
    global $administration_id;
    global $serialNo_id;
    global $user_id;

    $orderId = $order_id;

    $order = new WC_Order($order_id);




    $orderSedId = get_post_meta($order->get_id(),'sedona_invoice_number');

    //prevent resend order
    if ($orderSedId){
       return ;
    }

    if ($order->get_status() == 'failed' ){
        return;
    }

    if( !connection_test() ) {
       return saveOrderNotSent();
    }




    $deliveryAddress = $order->get_address();


    if (!get_post_meta( $orderId, '_billing_cui', true)){
        $client_id = getClient($order);
    }else {
        $client_id = getClient($order,'uniqueCode');
    }



    $finalObject = [
        "objects"=> [
            [
                "client_id" => $client_id,
                "user_id"=> $user_id,
                "administration_id"=> $administration_id,
                "serialNo_id"=> $serialNo_id,
                "details"=> getProds($order),
                "deliveryAddress"   => $deliveryAddress['address_1'].' '.$deliveryAddress['address_2'].' '.$deliveryAddress['city'],
                "transportUnit"     => 'Curier',
                "payMethod"         => 'Ramburs'
            ]
        ]
    ];



    $idFact = "Id Factura";
    $res =   sendBill('/facturi/add',json_encode($finalObject));
    add_post_meta($order->get_id(),'sedona_invoice_number',$res->result[0]->{"Id factura"});



    return true;
}


function connection_test() {


    global $apiUrl;
    global $user;

    global $pass;
    $website =   $apiUrl.'utilizatori/get';
    $ch = curl_init($website);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_USERPWD, $user . ":" . $pass);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);
    $return = curl_exec($ch);
    curl_close($ch);

    $res = json_decode($return);


    if ( !$return || $res->hasError ) {
        return false;
    } else {

        return true;
    }

}

function saveOrderNotSent(){
    global $orderId;

    //return  dirname(__FILE__).'/notSent.json';
    $file = dirname(__FILE__).'/notSent.json';
    $jsonString = json_decode(file_get_contents($file));
    $ordersArr = array();
    if ($jsonString){
        $ordersArr = $jsonString;
    }
    array_push($ordersArr,$orderId);
    file_put_contents($file, json_encode($ordersArr));

      return ;
}



function getClient($order,$searchType = 'email'){

    if ($searchType == 'email'){
        $condition = [
            "column" => "email",
            "operator" => "=",
            "values" => $order->get_billing_email()
        ];
    }else{
        $condition = [
            "column" => "uniqueCode",
            "operator" => "=",
            "values" => get_post_meta( $order->get_id(), '_billing_cui', true)
        ];
    }

    $data = [
            "columns" =>[
                [
                "name"=> "id"
                ]
            ],
            "conditions"=> [
                [
                  [
                    "column" =>  "active",
                    "operator" =>   "=",
                    "values" =>     "1"
                  ]
                ],
                [
                    $condition
                ]
            ],
            "returnColumns" => [
                [
                    "name" => "id"
                ]
            ]
        ];

    return $client_id = ApiCall('clienti/get',json_encode($data),$order);
}

function sendBill($url,$data){
    global $apiUrl;
    global $user;
    global $pass;

    $urls = $apiUrl.$url;

    $ch = curl_init($urls);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_USERPWD, $user . ":" . $pass);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS    ,$data);
    curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);
    $return = json_decode(curl_exec($ch));
    curl_close($ch);


    if ( !$return || $return->hasError ) {
        return saveOrderNotSent();
    }



    return  $return;
}

function ApiCall($url,$data,WC_Order $order){

    global $apiUrl;
    global $user;
    global $pass;

    $urls = $apiUrl.$url;

    $ch = curl_init($urls);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_USERPWD, $user . ":" . $pass);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS    ,$data);
    curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);
    $return = json_decode(curl_exec($ch));
    curl_close($ch);
    if ( !$return || $return->hasError ) {
        return saveOrderNotSent();
    }
    if (!$return->result || !$return->result[0]->id){
        $newData = [
            "objects" =>[
                [
                      "name" => get_post_meta( $order->get_id(), '_billing_company', true) ? get_post_meta( $order->get_id(), '_billing_company', true) : $order->get_billing_first_name().' '.$order->get_billing_last_name(),
                      "active" =>  true,
                      "phone"   => $order->get_billing_phone(),
                      "address" => $order->get_shipping_address_1() ? $order->get_shipping_address_1(). ' ' .$order->get_shipping_address_2() : $order->get_billing_address_1(). ' ' .$order->get_billing_address_2(),
                      "locality" => $order->get_shipping_city() ? $order->get_shipping_city() : $order->get_billing_city(),
                      'email' => $order->get_billing_email(),
                      'juridicPerson' => get_post_meta( $order->get_id(), '_billing_cui', true) ? true : false,
                      'uniqueCode' => get_post_meta( $order->get_id(), '_billing_cui', true) ?? '',
                      'identificationCode' => get_post_meta( $order->get_id(), '_billing_numar_registrul_comertului_j', true) ?? ''
                ]
            ],
            "returnColumns" => [
                [
                    "name" => "id"
                ]
            ]
        ];
       return ApiCall('/clienti/add',json_encode($newData),$order);
    }
    return $return->result[0]->id;
}
function getProds(WC_Order  $order){
    global $globalTransportid;
    global $globalTransportPrice;
    global $errors;

    $prods = array();
       foreach ($order->get_items() as $item_id => $item_data){

           $product = $item_data->get_product();

           if (!$product->get_sku()){
               saveOrderNotSent();
               return   $errors =  $product->get_name();
           }

          if (!get_post_meta($product->get_id(),'_sedona_id',true)){
             $sedid  = update_post_meta($product->get_id(),'_sedona_id',getSedonaId($product));
          }else{
             $sedid  =  get_post_meta($product->get_id(),'_sedona_id',true);
          }


           $prods[] = array(
              'product_id' => $sedid,
              'unitPriceWithVat' => !$product->get_sale_price() ? $product->get_regular_price() : $product->get_sale_price(),
              'units'       => $item_data->get_quantity()
           ); 


       }

    //IF SHIPPING TAX
    if ((int)$order->get_shipping_total()){
        $prods[] = array(
            'product_id' => $globalTransportid,
            'unitPriceWithVat' => $globalTransportPrice,
            'units'       => 1
        );
    }

   return $prods;
}

function getSedonaId($product){


         $newData = [
             "columns" => [
                 [
                     "name"=> "id"
                 ]
             ],
             "conditions"=> [
                 [
                     [
                         "column"=> "code",
                         "operator"=> "=",
                         "values"=> $product->get_sku()
                     ]
                 ]
             ]
         ];

         return getApiProducts('/produse/get',json_encode($newData));

}

function getApiProducts($url,$data){

    global $apiUrl;
    global $user;
    global $pass;

    $urls = $apiUrl.$url;

    $ch = curl_init($urls);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_USERPWD, $user . ":" . $pass);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS    ,$data);
    curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);
    $return = json_decode(curl_exec($ch));
    curl_close($ch);

    if ( !$return || $return->hasError ) {
        return saveOrderNotSent();

    }



    if (!$return->hasError && $return->result[0]->id){

        return $return->result[0]->id;

    }

    return saveOrderNotSent();

}








