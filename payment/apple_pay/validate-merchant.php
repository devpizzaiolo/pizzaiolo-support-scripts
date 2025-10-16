<?php
header("Access-Control-Allow-Origin: https://newstg.pizzaiolo.ca");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Credentials: true");

require_once 'config.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Function to send a JSON response
function sendResponse($statusCode, $data)
{
    http_response_code($statusCode);
    echo json_encode($data);
}

// Function to log messages with timestamp
function logMessage($message)
{
    $currentTime = date("d/m/Y, h:i:s a");  // Get current time in the desired format
    $log = "{$currentTime} : {$message}\n";
    file_put_contents('validate_merchant.txt', $log, FILE_APPEND);  // Log to payment_logs.txt

}

// Handle POST requests
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Read the input data from the request
    $inputData = file_get_contents('php://input');

    $data = json_decode($inputData, true);
    // Log the received data
    logMessage("Received data: " . json_encode($data));

    // Check if the validationURL is provided
    if (isset($data['validationURL'])) {
        $validationURL = $data['validationURL'];

        // Prepare the payload for Apple Pay validation
        $payload = [
            'merchantIdentifier' => APPLE_PAY_MERCHANT_ID,
            'displayName' => DISPLAY_NAME,
            'initiative' => 'web',
            'initiativeContext' => DOMAIN_NAME
        ];

        // Log the start of the request
        logMessage("Step One: Sending request to validation URL");

        // Initialize cURL session for sending the request to Apple Pay validation URL
        $ch = curl_init($validationURL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSLCERT, CERTIFICATE_PATH);
        curl_setopt($ch, CURLOPT_SSLKEY, PRIVATE_KEY_PATH);

        // Execute the cURL request
        $response = curl_exec($ch);

        // Handle the cURL response
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            logMessage("Error: cURL request failed with error: " . $response);
            sendResponse(500, ['error' => 'cURL Error: ' . $response]);  // Handle cURL error
        } else {
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            // Log the response from Apple Pay validation URL
            logMessage("Step Two: Received response, HTTP Code: {$response}");

            if ($httpCode === 200) {
                // Successful response from validation URL, send it back as JSON
                sendResponse(200, json_decode($response, true));
            } else {
                // Error response from the validation URL
                logMessage("Error: Merchant validation failed, HTTP Code: {$response}");
                sendResponse(500, ['error' => 'Merchant validation failed']);
            }
        }
    } else {
        // If validationURL is not provided, return an error response
        logMessage("Error: Validation URL is missing in the request");
        sendResponse(400, ['error' => 'Validation URL is required']);
    }
}
