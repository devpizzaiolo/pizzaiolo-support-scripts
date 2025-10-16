<?php
require dirname(__DIR__) . "/DB/db-con-prod.php";
$from_date = isset($_REQUEST["from_date"]) ? $_REQUEST["from_date"] : date('Y-m-d', strtotime('-10 days'));
$to_date = isset($_REQUEST["to_date"]) ? $_REQUEST["to_date"] : date('Y-m-d');

date_default_timezone_set('US/Eastern');

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order summary</title>
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>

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

        .success {
            color: green;
        }

        .fail {
            color: red;
        }
    </style>
</head>

<body>

    <h1>Mobile Order Data From <?= $from_date ?> To <?= $to_date ?></h1>
    <!-- Table to display data -->
    <table id="data-table" border="1">
        <thead>
            <tr>
                <th>Date</th>
                <th>Order Status</th>
                <th>Orders</th>
                <th>ASAP Orders</th>
                <th>Pickup ASAP</th>
                <th>Delivery ASAP</th>
                <th>Scheduled Orders</th>
                <th>Pickup Scheduled</th>
                <th>Delivery Scheduled</th>
            </tr>
        </thead>
        <tbody>
            <!-- Data will be dynamically populated here -->
        </tbody>
    </table>

    <script>
        function getFilteredData() {
            // Get the filter value
            var filter = document.getElementById("filter").value;

            // Make an AJAX request to the same file
            $.ajax({
                type: "GET",
                data: {
                    filter: filter
                },
                dataType: "json",
                success: function(data) {
                    // Update the table with the fetched data
                    updateTable(data);
                },
                error: function(error) {
                    console.log(error);
                }
            });
        }

        function updateTable(data) {
            // Clear existing table rows
            $("#data-table tbody").empty();

            // Populate the table with new data
            console.log(data);

            data.forEach(function(row) {
                var newRow = "<tr>";
                newRow += "<td>" + row.orderdate + "</td>";
                if (row.ordered == 1) {
                    newRow += "<td class='success'>Successful</td>";
                } else {
                    newRow += "<td class='fail'>Failed</td>";
                }
                newRow += "<td>" + row.total_mobile_orders + "</td>";
                newRow += "<td>" + row.total_asap_orders + "</td>";
                newRow += "<td>" + row.total_asap_pickup_orders + "</td>";
                newRow += "<td>" + row.total_asap_deliver_orders + "</td>";
                newRow += "<td>" + row.total_scheduled_orders + "</td>";
                newRow += "<td>" + row.total_scheduled_pickup_orders + "</td>";
                newRow += "<td>" + row.total_scheduled_deliver_orders + "</td>";
                newRow += "</tr>";

                $("#data-table tbody").append(newRow);
            });
            if (data.length == 0) {
                var newRow = "<tr>";
                newRow += "<td colspan='10'>No Record Found</td>";
                newRow += "</tr>";
                $("#data-table tbody").append(newRow);
            }
        }
    </script>

    <?php

    // $filter = $_GET['filter'] ? $_GET['filter'] : "";

    // Query to fetch data based on the filter

    $sql = "SELECT 
            CASE WHEN ordered = 1 THEN DATE(ordered_at) ELSE DATE(updated_at) END AS orderdate,
            ordered,
            COUNT(*) AS total_mobile_orders,
            SUM(CASE WHEN is_asap = 1 THEN 1 ELSE 0 END) total_asap_orders,
            SUM(CASE WHEN is_asap = 1 AND for_pickup = 1 THEN 1 ELSE 0 END) total_asap_pickup_orders,
            SUM(CASE WHEN is_asap = 1 AND for_pickup = 0 THEN 1 ELSE 0 END) total_asap_deliver_orders,
            SUM(CASE WHEN is_asap = 0 THEN 1 ELSE 0 END) total_scheduled_orders,
            SUM(CASE WHEN is_asap = 0 AND for_pickup = 1 THEN 1 ELSE 0 END) total_scheduled_pickup_orders,
            SUM(CASE WHEN is_asap = 0 AND for_pickup = 0 THEN 1 ELSE 0 END) total_scheduled_deliver_orders
        FROM orders 
        WHERE mobile = 1
        AND CASE WHEN ordered = 1 THEN ordered_at > '$from_date' ELSE updated_at > '$from_date' END
        AND CASE WHEN ordered = 1 THEN ordered_at < '$to_date' ELSE updated_at < '$to_date' END
        GROUP BY ordered, CASE WHEN ordered = 1 THEN DATE(ordered_at) ELSE DATE(updated_at) END
        ORDER BY CASE WHEN ordered = 1 THEN DATE(ordered_at) ELSE DATE(updated_at) END DESC, ordered DESC";


    $result = mysqli_query($conn, $sql);
    $data = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }

    // $data = mysqli_fetch_assoc($result);

    // Return data as JSON
    echo "<script>updateTable(" . json_encode($data) . ");</script>";

    $conn->close();

    ?>



</body>

</html>