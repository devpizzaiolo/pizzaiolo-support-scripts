<?php

$servername = "143.198.32.151";
$username = "psupport";
$password = "(q^'W^#}UD0FpTP";
$dbname = "pizzaiolo_support";

// // Create connection
$conn = new mysqli(
    $servername,
    $username,
    $password,
    $dbname
);

// // Check connection
if ($conn->connect_error) {
    die("Connection failed: "
        . $conn->connect_error);
}
