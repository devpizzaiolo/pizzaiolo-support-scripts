<?php

require dirname(__DIR__) . "/Lib/mail-lib/Utility.php";
require dirname(__DIR__) . "/DB/db-con-stagging.php";
require dirname(__DIR__) . "/Lib/constant.php";
require dirname(__DIR__) . '/Lib/log4php/Logger.php';

date_default_timezone_set('US/Eastern');
$end_date = date('Y-m-d H:i:s', strtotime($end_date . ' -10minutes'));
$start_date = date('Y-m-d H:i:s', strtotime($end_date . ' -15minutes'));

Logger::configure('log4php.xml');
$logger = Logger::getRootLogger();

// $start_date = date('Y-m-d H:i:s', strtotime('2022-10-07 14:20:48'));
// $end_date = date('Y-m-d H:i:s', strtotime('2022-10-07 15:40:48'));

$msg = "";

$sql = " SELECT 
          count(1)
        FROM orders o 
        where ordered=1 
        AND ordered_at > '$start_date'
        AND ordered_at < '$end_date'
        AND (email_sent=0 OR sent_to_printer=0)";

$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) > 0) {
  $ordersql = " SELECT 
          o.created_at,
          o.ordered_at,
          o.first_name,
          o.last_name,
          o.email,
          o.address_1,
          o.postal_code,
          o.delivery_postal_code,
          fl.address,
          o.sent_to_printer,
          o.email_sent
        FROM orders o 
        LEFT JOIN franchise_locations fl ON o.franchise_location_id=fl.id
        where ordered=1 
        AND o.ordered_at > '$start_date'
        AND o.ordered_at < '$end_date'
        AND (email_sent=0 OR sent_to_printer=0)";

  $orderresult = mysqli_query($conn, $ordersql);
  if (mysqli_num_rows($orderresult) > 0) {
    $msg = '<table style="border: 1px solid black;"> <tr>
        <th style="border: 1px solid black;">Created At</th>
        <th style="border: 1px solid black;">Ordered At</th>
        <th style="border: 1px solid black;">First Name</th>
        <th style="border: 1px solid black;">Last Name</th>
        <th style="border: 1px solid black;">Email</th>
        <th style="border: 1px solid black;">Address</th>
        <th style="border: 1px solid black;">Postal Code</th>
        <th style="border: 1px solid black;">Delivery Postal Code</th>
        <th style="border: 1px solid black;">Franchise Location Address</th>
        <th style="border: 1px solid black;">Email Sent</th>
        <th style="border: 1px solid black;">Sent to Printer</th>
      </tr>';
    while ($rows = mysqli_fetch_assoc($orderresult)) {
      $msg .= '<tr> <td style="border: 1px solid black;">' . $rows['created_at'] . '</td>
            <td style="border: 1px solid black;">' . $rows['ordered_at'] . '</td>
            <td style="border: 1px solid black;">' . $rows['first_name'] . '</td>
            <td style="border: 1px solid black;">' . $rows['last_name'] . '</td>
            <td style="border: 1px solid black;">' . $rows['email'] . '</td>
            <td style="border: 1px solid black;">' . $rows['address_1'] . '</td>
            <td style="border: 1px solid black;">' . $rows['postal_code'] . '</td>
            <td style="border: 1px solid black;">' . $rows['delivery_postal_code'] . '</td>
            <td style="border: 1px solid black;">' . $rows['address'] . '</td>
             <td style="border: 1px solid black;">' . $rows['sent_to_printer'] . '</td>
              <td style="border: 1px solid black;">' . $rows['email_sent'] . '</td> </tr>';
    }
    $msg .= '</table>';

    $objUtility = new Utility();

    $eventDate = date("d M Y", time());
    $toEmail = 'pizzaioloreport@gmail.com';
    $ccEmail = "bhoomi.dynamic.methods@gmail.com, lalabhai.dynamic.methods@gmail.com, asis.dynamic.methods@gmail.com";
    $bccEmail = "";
    $subject = "Order Report From " . $start_date . " To " . $end_date;

    $isSent = $objUtility->mailSend($subject, $msg, $toEmail, $ccEmail, $bccEmail, '', 0);

    if ($isSent) {
      $logger->info("Mail sent successfully From " . $start_date . " To " . $end_date);
    } else {
      $logger->error("Email Not Sent From " . $start_date . " To " . $end_date);
    }
  } else {
    $logger->info("No Record Found From " . $start_date . " To " . $end_date);
  }
} else {
  $logger->info("No Record Found From " . $start_date . " To " . $end_date);
}
