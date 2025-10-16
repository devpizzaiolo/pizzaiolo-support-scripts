<?php

require dirname(__DIR__) . "/DB/db-con-stagging.php";

$hours = $_REQUEST['hours'];
date_default_timezone_set('US/Eastern');
$start_date = date('Y-m-d H:i:s');
$end_date = date('Y-m-d H:i:s', strtotime($start_date . ' - ' . $hours . 'hours'));

$sql = " SELECT 
            DATE(o.ordered_at) AS order_dt,
            hour(o.ordered_at) AS order_hr,
            -- minute(o.ordered_at) AS order_m,
            COUNT(1) AS order_count,
            -- mop.name AS method_of_payment,
            SUM(case when o.sent_to_printer=1 AND o.email_sent = 1 then 1 ELSE 0 end) AS pe_sent,
            SUM(case when o.sent_to_printer=1 AND o.email_sent = 0 then 1 ELSE 0 end) AS p_sent,
            SUM(case when o.sent_to_printer=0 AND o.email_sent = 1 then 1 ELSE 0 end) AS e_sent,
            SUM(case when o.sent_to_printer=0 AND o.email_sent = 0 then 1 ELSE 0 end) AS npe_sent,
            SUM(case when o.sent_to_printer IS null AND o.email_sent IS null  then 1 ELSE 0 end) AS null_sent,
            SUM(case when o.sent_to_pos_at IS NOT null then 1 ELSE 0 end) AS pos_sent
          FROM orders AS o
          JOIN method_of_payments AS mop ON o.method_of_payment_id=mop.id
          WHERE (o.ordered_at > '$end_date' 
          and o.ordered_at < '$start_date') 
          and o.ordered=1
          GROUP BY Date(o.ordered_at),hour(o.ordered_at)";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Order summary</title>
  <style>
    table {
      margin: 0 auto;
      font-size: large;
      border: 1px solid black;
    }

    h1 {
      text-align: center;
      color: #006600;
      font-size: xx-large;
      font-family: 'Gill Sans', 'Gill Sans MT',
        ' Calibri', 'Trebuchet MS', 'sans-serif';
    }

    td {
      background-color: #E4F5D4;
      border: 1px solid black;
    }

    th,
    td {
      font-weight: bold;
      border: 1px solid black;
      padding: 10px;
      text-align: center;
    }

    td {
      font-weight: lighter;
    }
  </style>
</head>

<body>
  <section>
    <h1>Order summary from <?php echo $end_date . ' to ' . $start_date ?></h1>
    <table>
      <tr>
        <th>Date</th>
        <th>Hour</th>
        <!-- <th>Minute</th> -->
        <th>Count</th>
        <!-- <th>Payment Type</th> -->
        <th>Both Print and Email</th>
        <th>Only Print</th>
        <th>Only Email</th>
        <th>No Sent</th>
        <th>Sent Pos</th>
      </tr>
      <?php
      if (mysqli_num_rows($result) > 0) {
        while ($rows = mysqli_fetch_assoc($result)) {
      ?>
          <tr>
            <td><?php echo $rows['order_dt']; ?></td>
            <td><?php echo $rows['order_hr']; ?></td>
            <!-- <td><?php echo $rows['order_m']; ?></td> -->
            <td><?php echo $rows['order_count']; ?></td>
            <!-- <td><?php echo $rows['method_of_payment']; ?></td> -->
            <td><?php echo $rows['pe_sent']; ?></td>
            <td><?php echo $rows['p_sent']; ?></td>
            <td><?php echo $rows['e_sent']; ?></td>
            <td><?php echo $rows['npe_sent']; ?></td>
            <td><?php echo $rows['pos_sent']; ?></td>
          </tr>
        <?php
        }
      } else {
        ?>
        <tr>
          <td colspan="7">No Record Found</td>
        </tr>
      <?php
      }
      ?>
    </table>
  </section>
</body>

</html>