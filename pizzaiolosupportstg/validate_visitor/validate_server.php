<?php

header('Access-Control-Allow-Origin: *');
date_default_timezone_set('US/Eastern');
ini_set('display_errors', 0);

require 'common.php';
require dirname(__DIR__) . '/Lib/log4php/Logger.php';

Logger::configure('log4php.xml');
$logger = Logger::getRootLogger();

$batch_code = microtime("now");
$logger->info("----- SECURITY CHECK STEP 3 START [$batch_code] -----");

$logger->info("SECURITY CHECK STEP 3 [$batch_code] _REQUEST " . json_encode($_REQUEST));

$logger->info("SECURITY CHECK STEP 3 [$batch_code] visitor_data: " . json_decode($_REQUEST['visitor_details']));
$visitor_data = json_decode($_REQUEST['visitor_details']);

$visitor_data = json_decode($visitor_data);

$logger->info("SECURITY CHECK STEP 3 [$batch_code] visitor_data type: " . gettype(json_decode($_REQUEST['visitor_details'])));


$logger->info("SECURITY CHECK STEP 3 [$batch_code] visitor_data second_ipaddress " . $visitor_data->second_ipaddress);

$secure_token = $_REQUEST["secure_token"];
$logger->info("SECURITY CHECK STEP 3 [$batch_code] secure_token " . $secure_token);

$request_ip_address = $_REQUEST["request_ip_address"];
$logger->info("SECURITY CHECK STEP 3 [$batch_code] request_ip_address: " . $request_ip_address);

$data["is_valid"] = false;

try {
    $visitor_details = base64_decode($secure_token);
    $logger->info("SECURITY CHECK STEP 3 [$batch_code] visitor_details " . $visitor_details);

    $visitor_info = explode('_', $visitor_details);
    $logger->info("SECURITY CHECK STEP 3 [$batch_code] visitor_details " . json_encode($visitor_info));

    $visitor_id = $visitor_info[0];
    $password = $visitor_info[1];
    $salt = $visitor_info[2];

    $logger->info("SECURITY CHECK STEP 3 [$batch_code] visitor_id " . $visitor_id);
    $logger->info("SECURITY CHECK STEP 3 [$batch_code] password " . $password);
    $logger->info("SECURITY CHECK STEP 3 [$batch_code] salt " . $salt);

    if ($request_ip_address == $visitor_data->second_ipaddress) {
        $logger->info("SECURITY CHECK STEP 3 [$batch_code] validate: true");
        $data["is_valid"]  = true;

        // Create token payload as per your requirement
        $payload = array(
            "username" => $visitor_id,
            "iat" => time(),
            "exp" => time() + (60 * 60) // Token expiration time (1 hour)
        );

        // Generate JWT token
        $jwt_token = generateJWTToken($payload, $password);
        $logger->info("SECURITY CHECK STEP 3 [$batch_code] jwt_token: $jwt_token");
        $data["jwt_token"]  = $jwt_token;
    } else {
        $data["is_valid"]  = true;

        $payload = array(
            "username" => $visitor_id,
            "iat" => time(),
            "exp" => time() + (60 * 60) // Token expiration time (1 hour)
        );

        // Generate JWT token
        $jwt_token = generateJWTToken($payload, $password);
        $data["jwt_token"]  = $jwt_token;
        $logger->info("SECURITY CHECK STEP 3 [$batch_code] validate: false");
    }
} catch (\Throwable $th) {
    $logger->error("REQUEST th: " . $th);
}

$logger->info("SECURITY CHECK STEP 3 [$batch_code] data: " . json_encode($data));
$logger->info("----- SECURITY CHECK STEP 3 END [$batch_code] -----");

echo json_encode($data);
exit();
