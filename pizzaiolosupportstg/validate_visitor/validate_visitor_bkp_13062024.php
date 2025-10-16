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
$logger->info("----- SECURITY CHECK STEP 2 START [$batch_code] -----");

$data["is_valid"] = false;

try {
    $visitor_id = $_REQUEST['visitor_id'];
    $logger->info("SECURITY CHECK STEP 2 [$batch_code] visitor_id: " . $visitor_id);

    $request_ip_address = $_REQUEST['request_ip_address'];
    $logger->info("SECURITY CHECK STEP 2 [$batch_code] request_ip_address: " . $request_ip_address);

    // $request_ip_address = get_client_ip();
    // $logger->info("SECURITY CHECK STEP 2 [$batch_code] request_ip_address: " . $request_ip_address);

    $is_visitor_exsists_query = "SELECT * FROM server_visitor_details WHERE visitor_id = '$visitor_id' LIMIT 1";
    $logger->info("SECURITY CHECK STEP 2 [$batch_code] is_visitor_exsists_query " . $is_visitor_exsists_query);
    $visitor_details = mysqli_query($conn, $is_visitor_exsists_query);
    $visitor_info = mysqli_fetch_array($visitor_details);

    $logger->info("SECURITY CHECK STEP 2 [$batch_code] visitor_info " . json_encode($visitor_info));
    $logger->info("SECURITY CHECK STEP 2 [$batch_code] visitor_info first_timestamp " . $visitor_info["first_timestamp"]);
    $logger->info("SECURITY CHECK STEP 2 [$batch_code] visitor_info first_ipaddress " . $visitor_info["first_ipaddress"]);

    $current_time = date("YmdHis");
    $logger->info("SECURITY CHECK STEP 2 [$batch_code] current_time: " . $current_time);

    $hostname = $_SERVER['SERVER_NAME'];
    $logger->info("SECURITY CHECK STEP 2 [$batch_code] hostname: " . $hostname);

    $diff = $current_time - $visitor_info["first_timestamp"];
    $logger->info("SECURITY CHECK STEP 2 [$batch_code] diff: " . $diff);

    $upadte_server_visitor_info_sql = "UPDATE server_visitor_details SET second_timestamp = '$current_time', second_ipaddress = '$request_ip_address', second_hostname = '$hostname', updated_at = '" . date("Y-m-d H:i:s") . "' WHERE  visitor_id = '$visitor_id'";
    $logger->info("SECURITY CHECK STEP 2 [$batch_code] upadte_server_visitor_info_sql " . $upadte_server_visitor_info_sql);
    $upadte_server_visitor_info_result = mysqli_query($conn, $upadte_server_visitor_info_sql);

    $logger->info("SECURITY CHECK STEP 2 [$batch_code] REQUEST result: [$batch_code] " . $upadte_server_visitor_info_result);

    if ($diff < 50 && $request_ip_address == $visitor_info["first_ipaddress"]) {
        $logger->info("SECURITY CHECK STEP 2 [$batch_code] validate: true");
        $data["is_valid"]  = true;

        $salt = "valid-visitor";
        $password = gen_uuid();
        $secure_token = base64_encode($visitor_id . "_" . $password . "_" . $salt);
        $logger->info("SECURITY CHECK STEP 2 [$batch_code] secure_token: $secure_token");
        $data["secure_token"]  = $secure_token;

        $upadte_server_visitor_token_info_sql = "UPDATE server_visitor_details SET secure_token = '$secure_token' WHERE  visitor_id = '$visitor_id'";
        $logger->info("SECURITY CHECK STEP 2 [$batch_code] upadte_server_visitor_token_info_sql " . $upadte_server_visitor_token_info_sql);
        $upadte_server_visitor_token_info_result = mysqli_query($conn, $upadte_server_visitor_token_info_sql);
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
