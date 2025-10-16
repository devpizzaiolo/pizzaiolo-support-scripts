<?php

require dirname(__DIR__) . "/DB/db-con-prod.php";
require dirname(__DIR__) . "/Lib/constant.php";
require dirname(__DIR__) . "/Lib/mail-lib/Utility.php";

date_default_timezone_set('US/Eastern');
$end_date = date('Y-m-d H:i:s');
$start_date = date('Y-m-d H:i:s', strtotime($end_date . ' -3hour'));

echo "\n\n==========\nFrom " . $start_date . " To " . $end_date . "\n";

$ordersql = " SELECT 
                o.id, 
                CONCAT(first_name, ' ', last_name) AS customer_name, 
                email, 
                IF(for_pickup=1, 'Pickup', 'Delivery') AS order_type, 
                mop.name AS payment_method, 
                IF(mobile=0, 'Website', 'App') AS order_source  
              FROM orders o 
              JOIN method_of_payments AS mop ON mop.id = o.method_of_payment_id
              where ordered=1 
              AND o.created_at > '$start_date'
              AND (email_sent=0 OR sent_to_printer=0)
              LIMIT 1";

// $ordersql = "
// SELECT 
//   o.id, 
//   CONCAT(first_name, ' ', last_name) AS customer_name, 
//   email, 
//   IF(for_pickup=1, 'Pickup', 'Delivery') AS order_type, 
//   mop.name AS payment_method, 
//   IF(mobile=0, 'Website', 'App') AS order_source  
// FROM orders o 
// JOIN method_of_payments AS mop ON mop.id = o.method_of_payment_id
// WHERE ordered=1 
//   -- AND o.created_at > '$start_date'
//   -- AND (email_sent=0 OR sent_to_printer=0)
//   -- AND customer_id = 226409
//   AND o.id = 29614496
// ORDER BY ordered_at DESC
// LIMIT 1;";

$orderresult = mysqli_query($conn, $ordersql);


if ($orderDetails = mysqli_fetch_assoc($orderresult)) {
  $order_id = $orderDetails['id'];
  $customerName = $orderDetails['customer_name'] ?? 'N/A';
  $customerEmail = $orderDetails['email'] ?? 'N/A';
  $orderType = $orderDetails['order_type'] ?? 'N/A';
  $paymentMethod = $orderDetails['payment_method'] ?? 'N/A';
  $orderSource = $orderDetails['order_source'] ?? 'N/A';
  echo "Retrying Order ID: $order_id\n";

  $url = "https://pizzaiolo.ca/orders/missing_order?order_id=" . $order_id;

  echo "Retrying url: $url\n";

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
    $subject = "Order Recovery Retried Error - Order ID $order_id  for $customerName";

    $html_message = "
      <html>
      <head>
        <style>
          body { font-family: Arial, sans-serif; color: #333; }
          .container { border: 1px solid #ddd; padding: 10px; border-radius: 5px; }
          .header { background: #f44336; color: #fff; padding: 10px; border-radius: 5px 5px 0 0; }
          .content { padding: 10px; }
          .footer { font-size: 12px; color: #777; }
        </style>
      </head>
      <body>
        <div class='container'>
          <div class='header'>Order Recovery Error</div>
          <div class='content'>
            <p>There was an error while retrying Order ID <strong>$order_id</strong>.</p>
            <p><strong>Error Message:</strong></p>
            <pre style='background:#f8f8f8; border:1px solid #ccc; padding:5px;'>$err</pre>
            <h3>Order Details:</h3>
            <ul>
              <li><strong>Customer Name:</strong> $customerName</li>
              <li><strong>Customer Email:</strong> $customerEmail</li>
              <li><strong>Order Type:</strong> $orderType</li>
              <li><strong>Payment Method:</strong> $paymentMethod</li>
              <li><strong>Order Source:</strong> $orderSource</li>
            </ul>
          </div>
          <div class='footer'>This is an automated message from Pizzaiolo Recovery Script.</div>
        </div>
      </body>
      </html>
      ";


    sendAlert($subject, $html_message, $order_id);
    echo "cURL Error #:" . $err;
  } else {
    $subject = "Order Recovery Retried - Order ID $order_id for $customerName";

    $html_message = "
      <html>
      <head>
        <style>
          body { font-family: Arial, sans-serif; color: #333; }
          .container { border: 1px solid #ddd; padding: 10px; border-radius: 5px; }
          .header { background: #4CAF50; color: #fff; padding: 10px; border-radius: 5px 5px 0 0; }
          .content { padding: 10px; }
          .footer { font-size: 12px; color: #777; }
        </style>
      </head>
      <body>
        <div class='container'>
          <div class='header'>Order Recovery Retried</div>
          <div class='content'>
            <p>Order ID <strong>$order_id</strong> was retried successfully.</p>
            <p><strong>Response:</strong></p>
            <pre style='background:#f8f8f8; border:1px solid #ccc; padding:5px;'>$response</pre>
            <h3>Order Details:</h3>
            <ul>
              <li><strong>Customer Name:</strong> $customerName</li>
              <li><strong>Customer Email:</strong> $customerEmail</li>
              <li><strong>Order Type:</strong> $orderType</li>
              <li><strong>Payment Method:</strong> $paymentMethod</li>
              <li><strong>Order Source:</strong> $orderSource</li>
            </ul>
          </div>
          <div class='footer'>This is an automated message from Pizzaiolo Recovery Script.</div>
        </div>
      </body>
      </html>
      ";

    sendAlert($subject, $html_message, $order_id);
    echo "Response: " . $response . "";
  }
} else {
  echo "No Order Needing Retry";
}

echo "\n==========\n";


function sendAlert($subject, $message, $order_id)
{
  $objUtility = new Utility();
  $toEmail = "techsupport@smartrxhub.ca";
  $ccEmail = "bhoomi.dynamic.methods@gmail.com";
  $bccEmail = "";
  // $headers = "From: alert@pizzaiolo.ca\r\n";
  // $headers .= "Content-Type: text/plain; charset=UTF-8";
  $isSent = $objUtility->mailSend($subject, $message, $toEmail, $ccEmail, $bccEmail, '', 0);

  if ($isSent) {
    echo "Mail sent successfully for Order ID $order_id \n";
  } else {
    $errorMsg = is_string($isSent) ? $isSent : "Unknown error";
    echo "Mail sending error: $errorMsg\n";
    echo "Email Not Sent for Order ID $order_id \n";
  }
  // mail($to, $subject, $message, $headers);
}
