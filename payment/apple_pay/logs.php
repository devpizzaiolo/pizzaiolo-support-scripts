<?php
// Define the path to the log file
$logFile = 'Logs.log';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set the content-type to JSON
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Handle OPTIONS request for preflight
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    // Just respond with a 200 OK for OPTIONS
    http_response_code(200);
    exit();
}

// Check if the request method is POST and that the input is not empty
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty(file_get_contents("php://input"))) {
    // Get the raw POST data
    $postData = file_get_contents("php://input");

    // Append the current timestamp to the log data
    $timestamp = date("Y-m-d H:i:s");
    $logEntry = "[$timestamp] " . $postData . "\n\n";

    // Append the log entry to the log file
    if (file_put_contents($logFile, $logEntry, FILE_APPEND)) {
        // Return a success message
        echo json_encode(['message' => 'Data is stored']);
    } else {
        // If logging fails, return an error message
        echo json_encode(['message' => 'Failed to store data']);
    }
} else {
    // If the request method is not POST or input is empty, return an error
    echo json_encode(['message' => 'No data received']);
}
?>
