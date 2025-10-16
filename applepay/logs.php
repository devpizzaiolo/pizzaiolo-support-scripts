<?php
// Function to write logs to a file

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
function createLogs($log)
{
    $logFilePath = "My_Logs.log";
    $date = date("Y-m-d H:i:s");
    $logMessage = "{$date} : {$log}\n";

    // Append log to the file
    file_put_contents($logFilePath, $logMessage, FILE_APPEND);
}

// Handle incoming POST request to /logs endpoint
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read the incoming raw POST data
    $rawData = file_get_contents("php://input");

    // Convert JSON data to PHP array or object
    $logData = json_decode($rawData, true);

    // Create logs using the incoming data
    createLogs(json_encode($logData));

    // Send an empty response back
    header('Content-Type: application/json');
    echo json_encode([$logData]);
}
