<?php

require dirname(__DIR__) . "/DB/db-con-stagging.php";
require dirname(__DIR__) . "/Lib/constant.php";

date_default_timezone_set('US/Eastern');
$current_date = date('Y-m-d H:i:s');
$end_date = date('Y-m-d H:i:s', strtotime($current_date . ' -5min'));
$start_date = date('Y-m-d H:i:s', strtotime($current_date . ' -3hour'));

echo "From " . $start_date . " To " . $end_date;

$ordersql = " SELECT o.id
              FROM orders o 
              LEFT JOIN franchise_locations fl ON o.franchise_location_id=fl.id
              WHERE ordered=1 
              AND o.created_at > '$start_date'
              AND (email_sent=0 OR sent_to_printer=0)
              AND fl.store_id = '2dc7df0d-4691-4808-8d10-b9b164fd9b86'
              LIMIT 1";

$orderresult = mysqli_query($conn, $ordersql);

if (mysqli_fetch_assoc($orderresult)) {

  $order_id = mysqli_fetch_assoc($orderresult)['id'];

  echo $order_id;

  $url = "https://newstg.pizzaiolo.ca/orders/missing_order?order_id=" . $order_id;
  $curl = curl_init();

  curl_setopt_array($curl, array(
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => "",
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => "GET",
    CURLOPT_POSTFIELDS => "",
    CURLOPT_SSL_VERIFYPEER => 0
  ));

  $response = curl_exec($curl);
  $err = curl_error($curl);

  curl_close($curl);

  if ($err) {
    echo "cURL Error #:" . $err;
  } else {
    echo $response;
  }
} else {
  echo "No Order";
}
