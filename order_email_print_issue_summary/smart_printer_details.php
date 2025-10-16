<?php

require dirname(__DIR__) . "/DB/db-con-prod.php";

$date = $_REQUEST['date'];
date_default_timezone_set('US/Eastern');
// $start_date = date('Y-m-d H:i:s');
// $end_date = date('Y-m-d H:i:s', strtotime($start_date . ' - ' . $hours . 'hours'));

$sql = "SELECT 
    address AS store_name,
    COUNT(o.id) AS order_count,
    SUM(CASE WHEN o.mobile = 1 THEN 1 ELSE 0 END) AS mobile_order, 
    SUM(CASE WHEN o.mobile = 0 THEN 1 ELSE 0 END) AS web_order, 
    SUM(CASE WHEN o.email_sent = 1 THEN 1 ELSE 0 END) AS email_sent,
    SUM(CASE WHEN o.sent_to_printer = 1 THEN 1 ELSE 0 END) AS print_online,
    SUM(CASE WHEN o.sent_to_pos_at IS NOT NULL THEN 1 ELSE 0 END) AS pos_sent,
    SUM(CASE WHEN opq.is_print = 1 THEN 1 ELSE 0 END) AS smart_print,
    MAX(pm.health_dt) AS last_health
FROM franchise_locations AS fl
JOIN orders AS o ON o.franchise_location_id = fl.id
LEFT JOIN order_printer_queues AS opq ON opq.order_id = o.id
LEFT JOIN pos_machines AS pm ON pm.store_id = fl.id
WHERE o.ordered=1
AND DATE(o.ordered_at) = '$date' 
GROUP BY fl.id
ORDER BY last_health DESC, fl.address;";



$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>POS Order summary</title>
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
        <h1>Order summary for <?php echo $date ?></h1>
        <table>
            <tr>
                <th>Store</th>
                <th>Last Health</th>
                <th>Pending Orders</th>
            </tr>
            <?php
            if (mysqli_num_rows($result) > 0) {
                while ($rows = mysqli_fetch_assoc($result)) {
            ?>
                    <?php
                    $last_health = $rows['last_health'];
                    if (!$last_health) {
                        $row_style = 'style="background-color: #fff3cd !important;"'; // NULL → Yellow
                    } else {
                        $health_time = strtotime($last_health);
                        $current_time = time(); // already in EST due to timezone set above
                        if ($health_time < $current_time - 1800) {
                            $row_style = 'style="background-color: #f8d7da !important;"'; // >30 min old → Red
                        } else {
                            $row_style = ''; // Fresh → Default
                        }
                    }
                    ?>
                    <tr>
                        <td <?= $row_style ?>><?php echo $rows['store_name']; ?></td>
                        <td <?= $row_style ?>><?php echo $last_health ? $last_health : 'N/A'; ?></td>
                        <td <?= $row_style ?>><?php echo $last_health ? $last_health : 'N/A'; ?></td>
                    </tr>
                <?php
                }
            } else {
                ?>
                <tr>
                    <td colspan="3">No Record Found</td>
                </tr>
            <?php
            }
            ?>
        </table>
    </section>
</body>

</html>