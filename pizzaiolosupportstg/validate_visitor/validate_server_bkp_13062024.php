<?php

header('Access-Control-Allow-Origin: *');
date_default_timezone_set('US/Eastern');
ini_set('display_errors', 0);

require 'common.php';
require dirname(__DIR__) . '/Lib/log4php/Logger.php';
require dirname(__DIR__) . "/DB/db-con-stagging.php";

Logger::configure('log4php.xml');
$logger = Logger::getRootLogger();

$batch_code = microtime("now");
$logger->info("----- SECURITY CHECK STEP 3 START [$batch_code] -----");

$logger->info("SECURITY CHECK STEP 3 [$batch_code] _REQUEST " . json_encode($_REQUEST));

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

    $logger->info("SECURITY CHECK STEP 3 [$batch_code] HTTP_CLIENT_IP " . $_SERVER['HTTP_CLIENT_IP']);
    $logger->info("SECURITY CHECK STEP 3 [$batch_code] HTTP_X_FORWARDED_FOR " . $_SERVER['HTTP_X_FORWARDED_FOR']);
    $logger->info("SECURITY CHECK STEP 3 [$batch_code] HTTP_X_FORWARDED " . $_SERVER['HTTP_X_FORWARDED']);
    $logger->info("SECURITY CHECK STEP 3 [$batch_code] HTTP_FORWARDED_FOR " . $_SERVER['HTTP_FORWARDED_FOR']);
    $logger->info("SECURITY CHECK STEP 3 [$batch_code] HTTP_FORWARDED " . $_SERVER['HTTP_FORWARDED']);
    $logger->info("SECURITY CHECK STEP 3 [$batch_code] REMOTE_ADDR " . $_SERVER['REMOTE_ADDR']);

    // $request_ip_address = get_client_ip();
    // $logger->info("SECURITY CHECK STEP 3 [$batch_code] request_ip_address: " . $request_ip_address);

    $is_visitor_exsists_query = "SELECT * FROM server_visitor_details WHERE visitor_id = '$visitor_id' LIMIT 1";
    $logger->info("SECURITY CHECK STEP 3 [$batch_code] is_visitor_exsists_query " . $is_visitor_exsists_query);
    $visitor_details = mysqli_query($conn, $is_visitor_exsists_query);
    $visitor_info = mysqli_fetch_array($visitor_details);

    $logger->info("SECURITY CHECK STEP 3 [$batch_code] visitor_info " . json_encode($visitor_info));
    $logger->info("SECURITY CHECK STEP 3 [$batch_code] visitor_info first_ipaddress " . $visitor_info["second_ipaddress"]);

    if ($request_ip_address == $visitor_info["second_ipaddress"]) {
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

        $upadte_server_visitor_token_info_sql = "UPDATE server_visitor_details SET jwt_token = '$jwt_token' WHERE  visitor_id = '$visitor_id'";
        $logger->info("SECURITY CHECK STEP 3 [$batch_code] upadte_server_visitor_token_info_sql " . $upadte_server_visitor_token_info_sql);
        $upadte_server_visitor_token_info_result = mysqli_query($conn, $upadte_server_visitor_token_info_sql);
    } else {
        $logger->info("SECURITY CHECK STEP 3 [$batch_code] validate: false");
    }
} catch (\Throwable $th) {
    $logger->error("REQUEST th: " . $th);
}

$logger->info("SECURITY CHECK STEP 3 [$batch_code] data: " . json_encode($data));
$logger->info("----- SECURITY CHECK STEP 3 END [$batch_code] -----");

echo json_encode($data);
exit();
