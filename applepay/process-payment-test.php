<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';

function createLogs($message)
{
    $logFilePath = "logs.txt";  // Change this to your log file path
    $currentTime = date("Y-m-d H:i:s");
    $logMessage = "{$currentTime}: {$message}\n";
    file_put_contents($logFilePath, $logMessage, FILE_APPEND);
}

// Set the content-type to JSON
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $inputData = file_get_contents('php://input');
    $data = json_decode($inputData, true);

    createLogs("Request is Called: " . json_encode($data));

    // Validate required fields
    if (empty($data['paymentToken']) || empty($data['amount']) || empty($data['Store']) || empty($data['billing'])) {
        createLogs("Validation failed: Missing required fields.");
        echo json_encode(['error' => 'Validation failed: Missing required fields']);
        http_response_code(400);
        exit;
    }

    $paymentToken = $data['paymentToken'];
    $amount = $data['amount'];
    $Store = $data['Store'];
    $billing = $data['billing'];

    // Extract billing details
    $name = $billing['name'] ?? '';
    $address_line1 = $billing['address_line1'] ?? '';
    $address_line2 = $billing['address_line2'] ?? '';
    $city = $billing['city'] ?? '';
    $postal_code = $billing['postal_code'] ?? '';
    $province = $billing['province'] ?? '';
    $country = $billing['country'] ?? '';

    // Check if all billing fields are filled
    if (empty($name) || empty($address_line1) || empty($city) || empty($postal_code) || empty($province) || empty($country)) {
        createLogs("Validation failed: Incomplete billing details.");
        echo json_encode(['error' => 'Validation failed: Incomplete billing details']);
        http_response_code(400);
        exit;
    }

    $paymentTokenData = base64_encode(json_encode($paymentToken['paymentData']));
    createLogs("Payment Token Convert: " . json_encode($paymentTokenData));

    // Set passcode based on store
    if ($Store == 1) {
        $passCode = PASS_CODE_ONE;
    } elseif ($Store == 2) {
        $passCode = PASS_CODE_TWO;
    }

    createLogs("Store Value Set: " . json_encode($passCode));

    // Prepare API request
    $apiUrl = BAMBORA_PAYMENT_API;
    createLogs("Api BAMBORA Set : " . json_encode($apiUrl));

    $headers = [
        "Authorization: Passcode {$passCode}",
        "Content-Type: application/json"
    ];

    createLogs("Request Header Called : " . json_encode($headers));

    $paymentData = [
        'amount' => $amount,
        'payment_method' => 'apple_pay',
        'billing' => $billing,
        'apple_pay' => [
            'passthrough' => false,
            'apple_pay_merchant_id' => APPLE_PAY_MERCHANT_ID,
            'payment_token' => $paymentTokenData,
            'complete' => true,
        ]
    ];

    createLogs("Payment Data Called : " . json_encode($paymentData));

    $ch = curl_init();

    // Set cURL options
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($paymentData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    // Log before sending the request
    createLogs("Sending request to BAMBORA: " . json_encode($paymentData));
    createLogs("Sending request to headers: " . json_encode($headers));

    // Execute the cURL request and get the response
    $response = curl_exec($ch);

    createLogs("Responsed Get: " . json_encode($response));

    if ($response === false) {
        $error = curl_error($ch); // Get the cURL error message
        curl_close($ch); // Close cURL session

        // Log failure
        createLogs("Payment processing failed: Unable to send request. cURL Error: " . $error);

        // Send error response
        echo json_encode(['error' => 'Payment processing failed']);
        http_response_code(500);
        exit;
    }

    // Parse response and check for success or failure
    $responseData = json_decode($response, true);

    // Example response check, this might vary based on the actual API response format
    if (isset($responseData['message']) && $responseData['message'] === 'Approved') {
        createLogs("Payment Successful: " . json_encode($responseData));
        echo json_encode(['message' => 'Payment Successful']);
        http_response_code(200);
    } else {
        createLogs("Payment Failed: " . json_encode($responseData));
        echo json_encode(['error' => 'Payment processing failed']);
        http_response_code(500);
    }

    // Close cURL session
    curl_close($ch);
}
?>
