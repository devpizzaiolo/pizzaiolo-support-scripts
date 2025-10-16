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

$rawData = file_get_contents("php://input");
$data = json_decode($rawData, true);


if (!empty($data['req_from']) && ($data['req_from'] == 'newstg.pizzaiolo.ca' || $data['req_from'] == 'newstg1.pizzaiolo.ca')) {
    require dirname(__DIR__) . "/DB/db-con-stagging.php";
} else {
    require dirname(__DIR__) . "/DB/db-con-prod.php";
}

function createLogs($message)
{
    $inputData = file_get_contents('php://input');
    $data = json_decode($inputData, true);

    $logFilePath = "logs_validate_merchant_prod_" . date("Y-m-d") . ".txt";  // Change this to your log file path

    if (!empty($data['req_from']) && ($data['req_from'] == 'newstg1.pizzaiolo.ca' || $data['req_from'] == 'newstg1.pizzaiolo.ca')) {
        $logFilePath = "logs_validate_merchant_stg_" . date("Y-m-d") . ".txt";  // Change this to your log file path
    }

    $currentTime = date("Y-m-d H:i:s");
    $logMessage = "{$currentTime}: {$message}\n";
    file_put_contents($logFilePath, $logMessage, FILE_APPEND);
}

// Function to handle merchant validation using cURL
function validateMerchant($validationURL, $applepay_merchant_id, $applepay_merchant_name, $applepay_domain_name, $applepay_certificate_path, $applepay_private_key_path)
{
    createLogs("validateMerchant Called ");
    // Prepare the payload data
    $payload = json_encode([
        'merchantIdentifier' => $applepay_merchant_id, // Using getenv for environment variable
        'displayName' => $applepay_merchant_name,
        'initiative' => 'web',
        'initiativeContext' => $applepay_domain_name,
    ]);

    createLogs("validateMerchant payload " . $payload);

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
    curl_setopt($ch, CURLOPT_SSLCERT, $applepay_certificate_path);
    curl_setopt($ch, CURLOPT_SSLKEY, $applepay_private_key_path);

    // Execute cURL session and get the response
    $response = curl_exec($ch);

    createLogs("validateMerchant response " . $response);

    // Check for errors in the cURL request
    if ($response === false) {
        $error = curl_error($ch); // Get error message
        curl_close($ch); // Close cURL session
        createLogs("validateMerchant fail " . $error);
        return ['error' => 'Merchant validation failed: ' . $error];
    }

    createLogs("validateMerchant success ");
    // Close the cURL session
    curl_close($ch);

    // Return the response as an array (assuming it's JSON)
    return json_decode($response, true);
}

// Simulate the endpoint request handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    createLogs("Request is Called: " . json_encode($data));

    // Get the JSON payload from the incoming request
    // Get the validation URL from the request body
    if (isset($data['validationURL'])) {
        $validationURL = $data['validationURL'];
        $applepay_merchant_id = $data['applepay_merchant_id'];
        $applepay_merchant_name = $data['applepay_merchant_name'];
        $applepay_domain_name = $data['applepay_domain_name'];
        $applepay_certificate_path = $data['applepay_certificate_path'];
        $applepay_private_key_path = $data['applepay_private_key_path'];

        // Validate the merchant
        $response = validateMerchant($validationURL, $applepay_merchant_id, $applepay_merchant_name, $applepay_domain_name, $applepay_certificate_path, $applepay_private_key_path);

        // Send back the response (or error)
        // if (isset($conn)) {
        //     createLogs("validateMerchant INSERT INTO apple_pay_transactions  strat");
        //     $server_visitor_details_sql = "INSERT INTO apple_pay_transactions(order_id, req_to, status, req_payload, transaction_details, is_mobile) VALUES (null,'Apple Pay', 'Success', '" . json_encode($data) . "', '" . json_encode($response) . "', 0)";
        //     createLogs("validateMerchant INSERT INTO apple_pay_transactions  server_visitor_details_sql " . $server_visitor_details_sql);
        //     $server_visitor_details_result = mysqli_query($conn, $server_visitor_details_sql);
        //     createLogs("validateMerchant INSERT INTO apple_pay_transactions  end " . $server_visitor_details_result);
        // } else {
        //     createLogs("validateMerchant DB connection (\$conn) not available");
        // }
        echo json_encode($response);
    } else {
        echo json_encode(['error' => 'Missing validationURL in request']);
    }
}
