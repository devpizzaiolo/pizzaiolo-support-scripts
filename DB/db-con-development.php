<?php

$servername = "178.128.233.235";
$username = "root";
$password = "652b0f83437861cd338595e38cabf25b43b58e99787b10cc";
$dbname = "pizzaiolo_ca_development";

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
