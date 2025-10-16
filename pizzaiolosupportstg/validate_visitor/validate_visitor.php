<?php

header('Access-Control-Allow-Origin: *');
date_default_timezone_set('US/Eastern');
ini_set('display_errors', 0);

require 'common.php';
require dirname(__DIR__) . '/Lib/log4php/Logger.php';

Logger::configure('log4php_validate_visitor.xml');
$logger = Logger::getRootLogger();

$batch_code = microtime("now");
$logger->info("----- SECURITY CHECK STEP 2 START [$batch_code] -----");

$data["is_valid"] = false;

try {
    $visitor_id = $_REQUEST['visitor_id'];
    $logger->info("SECURITY CHECK STEP 2 [$batch_code] visitor_id: " . $visitor_id);

    $logger->info("SECURITY CHECK STEP 2 [$batch_code] visitor_details: " . $_REQUEST['visitor_details']);
    $visitor_details = json_decode($_REQUEST['visitor_details']);

    $request_ip_address = $_REQUEST['request_ip_address'];
    $visitor_details->second_ipaddress = $request_ip_address;
    $logger->info("SECURITY CHECK STEP 2 [$batch_code] request_ip_address: " . $request_ip_address);

    $current_time = date("YmdHis");
    $visitor_details->second_timestamp = $current_time;
    $logger->info("SECURITY CHECK STEP 2 [$batch_code] current_time: " . $current_time);

    $hostname = $_SERVER['SERVER_NAME'];
    $visitor_details->second_hostname = $hostname;
    $logger->info("SECURITY CHECK STEP 2 [$batch_code] hostname: " . $hostname);

    $diff = $current_time - $visitor_details->first_timestamp;
    $logger->info("SECURITY CHECK STEP 2 [$batch_code] diff: " . $diff);

    if ($diff < 50 && $request_ip_address == $visitor_details->first_ipaddress) {
        $logger->info("SECURITY CHECK STEP 2 [$batch_code] validate: true");
        $data["is_valid"]  = true;

        $salt = "valid-visitor";
        $password = gen_uuid();
        $secure_token = base64_encode($visitor_id . "_" . $password . "_" . $salt);
        $visitor_details->secure_token = $secure_token;
        $logger->info("SECURITY CHECK STEP 2 [$batch_code] secure_token: $secure_token");
        $data["secure_token"]  = $secure_token;
        $data["visitor_details"] = $visitor_details;

        $logger->info("SECURITY CHECK STEP 2 [$batch_code] visitor_details: " . json_encode($visitor_details));

        $curl_url = "https://newstg1.pizzaiolo.ca/orders/save_visitor";
        $ch = curl_init($curl_url);
        curl_setopt($ch, CURLOPT_POST, 1);;
        curl_setopt(
            $ch,
            CURLOPT_POSTFIELDS,
            ["visitor_id" => $visitor_id, "visitor_data" => json_encode($visitor_details)]
        );
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $email_body = curl_exec($ch);
        $curl_error = curl_error($ch);
        if ($curl_error) {
            echo "cURL Error #:" . $curl_error;
            $logger->info("SECURITY CHECK STEP 2 [$batch_code] data not saved in redis");
        } else {
            $data["is_valid"]  = true;

            $salt = "valid-visitor";
            $password = gen_uuid();
            $secure_token = base64_encode($visitor_id . "_" . $password . "_" . $salt);

            $data["secure_token"]  = $secure_token;
            $data["visitor_details"] = $visitor_details;

            $logger->info("SECURITY CHECK STEP 2 [$batch_code] data saved in redis");
        }
    } else {
        $logger->info("SECURITY CHECK STEP 2 [$batch_code] validate: false");
    }
} catch (\Throwable $th) {
    $logger->error("REQUEST th: " . $th);
}

$logger->info("SECURITY CHECK STEP 2 [$batch_code] data: " . json_encode($data));
$logger->info("----- SECURITY CHECK STEP 2 END [$batch_code] -----");

echo json_encode($data);
exit();
