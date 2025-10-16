<?php

require dirname(__DIR__) . "/DB/db-con-stagging.php";

$hours = $_REQUEST['hours'];
date_default_timezone_set('US/Eastern');
$start_date = date('Y-m-d H:i:s');
$end_date = date('Y-m-d H:i:s', strtotime($start_date . ' - ' . $hours . 'hours'));

$sql = " SELECT 
          o.customer_id,
          o.id,
          o.created_at,
          o.ordered_at,
          o.first_name,
          o.last_name,
          o.email,
          o.address_1,
          o.postal_code,
          o.delivery_postal_code,
          o.franchise_location_id,
          fl.address
        FROM orders o 
        LEFT JOIN franchise_locations fl ON o.franchise_location_id=fl.id
        where ordered=1 
        AND ordered_at > '$end_date'
        AND ordered_at < '$start_date'
        AND (email_sent=0 OR sent_to_printer=0)";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Order not print or not emailed</title>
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
    <h1>Order not print or not emailed</h1>
    <table>
      <tr>
        <th>customer Id</th>
        <th>order Id</th>
        <th>Created At</th>
        <th>Ordered At</th>
        <th>First Name</th>
        <th>Last Name</th>
        <th>Email</th>
        <th>Address</th>
        <th>Postal Code</th>
        <th>Delivery Postal Code</th>
        <th>Franchise Location Id</th>
        <th>Franchise Location Address</th>
      </tr>
      <?php
      if (mysqli_num_rows($result) > 0) {
        while ($rows = mysqli_fetch_assoc($result)) {
      ?>
          <tr>
            <td><?php echo $rows['customer_id']; ?></td>
            <td><?php echo $rows['id']; ?></td>
            <td><?php echo $rows['created_at']; ?></td>
            <td><?php echo $rows['ordered_at']; ?></td>
            <td><?php echo $rows['first_name']; ?></td>
            <td><?php echo $rows['last_name']; ?></td>
            <td><?php echo $rows['email']; ?></td>
            <td><?php echo $rows['address_1']; ?></td>
            <td><?php echo $rows['postal_code']; ?></td>
            <td><?php echo $rows['delivery_postal_code']; ?></td>
            <td><?php echo $rows['franchise_location_id']; ?></td>
            <td><?php echo $rows['address']; ?></td>
          </tr>
        <?php
        }
      } else {
        ?>
        <tr>
          <td colspan="12">No Record Found</td>
        </tr>
      <?php
      }
      ?>
    </table>
  </section>
</body>

</html>