<?php
header("Access-Control-Allow-Origin: https://newstg.pizzaiolo.ca");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Credentials: true");

require_once 'config.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

 $PASS_CODE = '';
 $store = $_POST['Store'];
    if ($store == 1) $PASS_CODE = PASS_CODE_ONE;
    if ($store == 2) $PASS_CODE = PASS_CODE_TWO;

function logMessage($message)
{
    $currentTime = date("d/m/Y, h:i:s a");
    $log = "{$currentTime} : {$message}\n";
    file_put_contents('payment_logs.txt', $log, FILE_APPEND);
}

function sendResponse($statusCode, $data)
{
    http_response_code($statusCode);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $inputData = file_get_contents('php://input');
    $data = json_decode($inputData, true);

    logMessage("Received data: " . json_encode($data));

    if (isset($data['paymentToken'])) {
        $paymentToken = $data['paymentToken'];

        logMessage("Step One: Payment token received");

        file_put_contents('Proccess_Payment' . time() . ".json", json_encode($paymentToken));

        $b64TokenStr = base64_encode(json_encode($paymentToken['paymentData']));

        $paymentData = [
            'amount' => '10.00',
            'payment_method' => 'apple_pay',
            'apple_pay' => [
                'passthrough' => false,
                'apple_pay_merchant_id' => APPLE_PAY_MERCHANT_ID,
                'payment_token' => $b64TokenStr,
                'complete' => true
            ]
        ];

        logMessage("Step Two: Payment data prepared");

        file_put_contents('Proccess_Payment_Prepared' . time() . ".json", json_encode($paymentData));

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, BAMBORA_PAYMENT_API);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($paymentData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Passcode ' . $PASS_CODE,
            'Content-Type: application/json'
        ]);

        $response = curl_exec($ch);

        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            file_put_contents('Proccess_Payment_Error' . time() . ".json", json_encode(['error' => $response]));
            logMessage("Step Three: Payment processing failed, error: {$response}");
            sendResponse(500, ['error' => 'Payment processing failed']);
        } else {
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            file_put_contents('Proccess_Payment_Success' . time() . ".json", $response);
            if ($httpCode == 200) {
                logMessage("Step Four: Payment processed successfully");
                sendResponse(200, json_decode($response, true));  // Return successful response
            } else {
                logMessage("Step Four: Payment processing failed, HTTP Code: {$response}");
                sendResponse(500, ['error' => 'Payment processing failed']);
            }
        }
    } else {
        logMessage("Error: Payment token is required");
        sendResponse(400, ['error' => 'Payment token is required']);
    }
}
?>