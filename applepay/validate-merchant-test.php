<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once 'config.php';

// Set the content-type to JSON
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Function to handle merchant validation using cURL
function validateMerchant($validationURL)
{
    // Prepare the payload data
    $payload = json_encode([
        'merchantIdentifier' => APPLE_PAY_MERCHANT_ID, // Using getenv for environment variable
        'displayName' => DISPLAY_NAME,
        'initiative' => 'web',
        'initiativeContext' => DOMAIN_NAME,
    ]);

    // Set headers
    $headers = [
        "Content-Type: application/json",
    ];

    // Initialize cURL session
    $ch = curl_init();

    // Set cURL options
    curl_setopt($ch, CURLOPT_URL, $validationURL); // Set the URL
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Return the response as a string
    curl_setopt($ch, CURLOPT_POST, true); // Set request method to POST
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload); // Set the payload data
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers); // Set headers
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSLCERT, CERTIFICATE_PATH);
    curl_setopt($ch, CURLOPT_SSLKEY, PRIVATE_KEY_PATH);

    // Execute cURL session and get the response
    $response = curl_exec($ch);

    // Check for errors in the cURL request
    if ($response === false) {
        $error = curl_error($ch); // Get error message
        curl_close($ch); // Close cURL session
        return ['error' => 'Merchant validation failed: ' . $error];
    }

    // Close the cURL session
    curl_close($ch);

    // Return the response as an array (assuming it's JSON)
    return json_decode($response, true);
}

// Simulate the endpoint request handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the JSON payload from the incoming request
    $rawData = file_get_contents("php://input");
    $data = json_decode($rawData, true);

    // Get the validation URL from the request body
    if (isset($data['validationURL'])) {
        $validationURL = $data['validationURL'];

        // Validate the merchant
        $response = validateMerchant($validationURL);

        // Send back the response (or error)
        echo json_encode($response);
    } else {
        echo json_encode(['error' => 'Missing validationURL in request']);
    }
}
