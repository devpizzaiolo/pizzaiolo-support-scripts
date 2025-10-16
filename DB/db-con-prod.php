<?php

$servername = "167.99.191.242";
$username = "root";
$password = "652b0f83437861cd338595e38cabf25b43b58e99787b10cc";
$dbname = "pizzaiolo_ca_production";

// // Create connection
$conn = new mysqli(
  $servername,
  $username,
  $password,
  $dbname
);

// // Check connection
if ($conn->connect_error) {
  die("An internal server error occurred. Please try again later.");
}
