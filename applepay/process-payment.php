<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// require_once 'config.php';

// Set the content-type to JSON
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

$inputData = file_get_contents('php://input');
$data = json_decode($inputData, true);


if (!empty($data['req_from']) && ($data['req_from'] == 'newstg.pizzaiolo.ca' || $data['req_from'] == 'newstg1.pizzaiolo.ca')) {
    require dirname(__DIR__) . "/DB/db-con-stagging.php";
} else {
    require dirname(__DIR__) . "/DB/db-con-prod.php";
}

function createLogs($message)
{
    $inputData = file_get_contents('php://input');
    $data = json_decode($inputData, true);

    $logFilePath = "logs_process_payment_prod_" . date("Y-m-d") . ".txt";  // Change this to your log file path

    if (!empty($data['req_from']) && ($data['req_from'] == 'newstg1.pizzaiolo.ca' || $data['req_from'] == 'newstg1.pizzaiolo.ca')) {
        $logFilePath = "logs_process_payment_stg_" . date("Y-m-d") . ".txt";  // Change this to your log file path
    }

    $currentTime = date("Y-m-d H:i:s");
    $logMessage = "{$currentTime}: {$message}\n";
    file_put_contents($logFilePath, $logMessage, FILE_APPEND);
}

function payment_transaction($order_id, $status, $data, $response, $conn)
{
    if (isset($conn)) {
        createLogs("PaymentProcessing INSERT INTO apple_pay_transactions  strat");
        $server_visitor_details_sql = "INSERT INTO apple_pay_transactions(order_id, req_to, status, req_payload, transaction_details, is_mobile) VALUES ($order_id,'Bambora', '$status', '" . json_encode($data) . "', '" . json_encode($response) . "', 0)";
        createLogs("PaymentProcessing INSERT INTO apple_pay_transactions  server_visitor_details_sql " . $server_visitor_details_sql);
        $server_visitor_details_result = mysqli_query($conn, $server_visitor_details_sql);
        createLogs("PaymentProcessing INSERT INTO apple_pay_transactions  end " . $server_visitor_details_result);
    } else {
        createLogs("PaymentProcessing DB connection (\$conn) not available");
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    createLogs("Request is Called: " . json_encode($data));

    // Validate required fields
    if (empty($data['paymentToken']) || empty($data['amount']) || empty($data['passcode']) || empty($data['payment_api_url']) || empty($data['applepay_merchant_id']) || empty($data['billing'])) {
        createLogs("Validation failed: Missing required fields.");
        payment_transaction($data['custom']["ref2"], "Fail", $data, "Validation failed: Missing required fields.", $conn);
        http_response_code(500);
        echo json_encode(['error' => 'Validation failed: Missing required fields']);
        exit;
    }

    $paymentToken = $data['paymentToken'];
    $amount = $data['amount'];
    $Store = $data['Store'];
    $passCode = $data['passcode'];
    // $passCode = "MzgzNjEyOTI0OjU3QjFEN2Q0M0E5ZDRjOTBBRjFCZEY4QzlkOTJkMGEw";

    $payment_api_url = $data['payment_api_url'];
    $applepay_merchant_id = $data['applepay_merchant_id'];
    $billing = $data['billing'];
    $custom = $data['custom'];

    // Extract billing details
    $name = $billing['name'] ?? '';
    $address_line1 = $billing['address_line1'] ?? '';
    $address_line2 = $billing['address_line2'] ?? '';
    $city = $billing['city'] ?? '';
    $postal_code = $billing['postal_code'] ?? '';
    $province = $billing['province'] ?? '';
    $country = $billing['country'] ?? '';

    // $name = "Test";
    // $address_line1 = '2659 Douglas Street';
    // $address_line2 = '';
    // $city = 'Victoria';
    // $postal_code = 'V8T4M3';
    // $province = "BC";
    // $country = "CA";

    // Check if all billing fields are filled
    // if (empty($name) || empty($address_line1) || empty($city) || empty($postal_code) || empty($province) || empty($country)) {
    // if (empty($name) || empty($address_line1) || empty($city) || empty($province) || empty($country)) {
    //     createLogs("Validation failed: Incomplete billing details.");
    //     http_response_code(500);
    //     echo json_encode(['error' => 'Validation failed: Incomplete billing details']);
    //     exit;
    // }

    $paymentTokenData = base64_encode(json_encode($paymentToken['paymentData']));
    createLogs("Payment Token Convert: " . json_encode($paymentTokenData));

    // // Set passcode based on store
    // if ($Store == 1) {
    //     $passCode = PASS_CODE_ONE;
    // } elseif ($Store == 2) {
    //     $passCode = PASS_CODE_TWO;
    // }

    createLogs("Store Value Set: " . json_encode($passCode));

    // Prepare API request
    $apiUrl = $payment_api_url;
    createLogs("Api BAMBORA Set : " . json_encode($apiUrl));

    $headers = [
        "Authorization: Passcode {$passCode}",
        "Content-Type: application/json"
    ];

    createLogs("Request Header Called : " . json_encode($headers));

    $paymentData = [
        'order_number' => $custom["ref2"],
        'amount' => $amount,
        'payment_method' => 'apple_pay',
        'billing' => $billing,
        'custom' => $custom,
        'apple_pay' => [
            'passthrough' => false,
            'apple_pay_merchant_id' => $applepay_merchant_id,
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
        payment_transaction($custom["ref2"],"Fail", $data, "Payment processing failed: Unable to send request. cURL Error: " . $error, $conn);

        // Send error response
        http_response_code(500);
        echo json_encode(['error' => 'Payment processing failed']);
        exit;
    }

    // Parse response and check for success or failure
    $responseData = json_decode($response, true);

    // Close cURL session
    curl_close($ch);

    // Example response check, this might vary based on the actual API response format
    if (isset($responseData['message']) && $responseData['message'] === 'Approved') {
        createLogs("Payment Successful: " . json_encode($responseData));
        payment_transaction($custom["ref2"],"Success", $data, "Payment Success: " . json_encode($responseData), $conn);
        http_response_code(200);
        echo json_encode(['message' => 'Payment Successful']);
        exit();
    } else {
        createLogs("Payment Failed: " . json_encode($responseData));
        payment_transaction($custom["ref2"],"Fail", $data, "Payment failed: " . json_encode($responseData), $conn);

        http_response_code(500);
        echo json_encode(['error' => 'Payment processing failed', "response" => $responseData]);
        exit();
    }
}
