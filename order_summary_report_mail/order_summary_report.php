<?php

require dirname(__DIR__) . "/Lib/mail-lib/Utility.php";
require dirname(__DIR__) . "/DB/db-con-prod.php";
require dirname(__DIR__) . "/Lib/constant.php";
require dirname(__DIR__) . '/Lib/log4php/Logger.php';

date_default_timezone_set('US/Eastern');
$end_date = date('Y-m-d H:i:s');
$start_date = date('Y-m-d H:i:s', strtotime($end_date . ' -24hours'));

Logger::configure('log4php.xml');
$logger = Logger::getRootLogger();

$sql = " SELECT 
            DATE(o.ordered_at) AS order_dt,
            hour(o.ordered_at) AS order_hr,
            COUNT(1) AS order_count,
            SUM(case when o.sent_to_printer=1 AND o.email_sent = 1 then 1 ELSE 0 end) AS pe_sent,
            SUM(case when o.sent_to_printer=1 AND o.email_sent = 0 then 1 ELSE 0 end) AS p_sent,
            SUM(case when o.sent_to_printer=0 AND o.email_sent = 1 then 1 ELSE 0 end) AS e_sent,
            SUM(case when o.sent_to_printer=0 AND o.email_sent = 0 then 1 ELSE 0 end) AS npe_sent,
            SUM(case when o.sent_to_printer IS null AND o.email_sent IS null  then 1 ELSE 0 end) AS null_sent
          FROM orders AS o
          JOIN method_of_payments AS mop ON o.method_of_payment_id=mop.id
          WHERE (o.ordered_at < '$end_date' 
          and o.ordered_at > '$start_date') 
          and o.ordered=1
          GROUP BY Date(o.ordered_at),hour(o.ordered_at)";

$result = mysqli_query($conn, $sql);

// print_r(mysqli_fetch_assoc($result));

$msg = '<table style="border: 1px solid black;"> <tr>
        <th style="border: 1px solid black;">Date</th>
        <th style="border: 1px solid black;">Hour</th>
        <th style="border: 1px solid black;">Count</th>
        <th style="border: 1px solid black;">Both Print and Email</th>
        <th style="border: 1px solid black;">Only Print</th>
        <th style="border: 1px solid black;">Only Email</th>
        <th style="border: 1px solid black;">No Sent</th>
      </tr>';

while ($rows = mysqli_fetch_assoc($result)) {
  $msg .= '<tr> <td style="border: 1px solid black;">' . $rows['order_dt'] . '</td>
            <td style="border: 1px solid black;">' . $rows['order_hr'] . '</td>
            <td style="border: 1px solid black;">' . $rows['order_count'] . '</td>
            <td style="border: 1px solid black;">' . $rows['pe_sent'] . '</td>
            <td style="border: 1px solid black;">' . $rows['p_sent'] . '</td>
            <td style="border: 1px solid black;">' . $rows['e_sent'] . '</td>
            <td style="border: 1px solid black;">' . $rows['npe_sent'] . '</td> </tr>';
}
$msg .= '</table>';

$objUtility = new Utility();

$eventDate = date("d M Y", time());
$toEmail = 'pizzaioloreport@gmail.com';
$ccEmail = "bhoomi.dynamic.methods@gmail.com, lalabhai.dynamic.methods@gmail.com, asis.dynamic.methods@gmail.com, arpan.smartrxhub@gmail.com";
$bccEmail = "";
$subject = "Order Report From " . $start_date . " To " . $end_date;

$isSent = $objUtility->mailSend($subject, $msg, $toEmail, $ccEmail, $bccEmail, '', 0);

if ($isSent) {
  $logger->info("Mail sent successfully From " . $start_date . " To " . $end_date);
} else {
  $logger->error("Email Not Sent From " . $start_date . " To " . $end_date);
}
