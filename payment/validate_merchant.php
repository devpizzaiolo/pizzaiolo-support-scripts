<?php

header("Access-Control-Allow-Origin: *");
// validate-merchant.php

$validationURL = $_POST['validationURL'];  // Validation URL from the Apple Pay session

// The Merchant Identifier you obtained from the Apple Developer portal
$merchantIdentifier = 'merchant.com.pizzaiolo.srx';
$domainName = 'newstg1.pizzaiolo.ca';  // Your domain
$displayName = 'pizzaiolo';  // Your store's name

// You must send a POST request to the validation URL Apple provides
$requestData = json_encode([
    'merchantIdentifier' => $merchantIdentifier,
    'domainName' => $domainName,
    'displayName' => $displayName,
    "initiative" => "web",
    "initiativeContext" => "https://newstg1.pizzaiolo.ca"
]);


// Use cURL to send the POST request to Apple's validation endpoint
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://apple-pay-gateway.apple.com/paymentservices/startSession");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $requestData);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

// curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
// curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

$response = curl_exec($ch);

if ($response === false) {
    // If cURL execution failed, print the error
    echo "cURL Error: " . curl_error($ch);
    curl_close($ch);  // Close the cURL session
    exit;
}

curl_close($ch);

// Return the response from Apple
print_r($response);
