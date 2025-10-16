<?php

header('Access-Control-Allow-Origin: *');

ini_set('display_errors', 0);

require dirname(__DIR__) . '/Lib/log4php/Logger.php';
require dirname(__DIR__) . "/DB/db-con-support.php";

Logger::configure('log4php_verify.xml');
$logger = Logger::getRootLogger();

date_default_timezone_set('US/Eastern');

$batch_code = microtime("now");
$logger->info("-------------------- VALIDATE TOKEN REQUEST START [$batch_code] ------------------------");

$data["is_valid"] = "no";


try {
    $token_encode = $_REQUEST['token'];
    $logger->info("VALIDATE TOKEN REQUEST token_encode: [$batch_code] " . $token_encode);

    $token = base64_decode($token_encode);
    $logger->info("VALIDATE TOKEN REQUEST token: [$batch_code] " . $token);

    $token_data = explode('_', $token);
    $logger->info("VALIDATE TOKEN REQUEST token_data: [$batch_code] " . json_encode($token_data));


    $visitor_id = $token_data[0];
    $timestamp = $token_data[1];
    $ip_address = $token_data[2];
    $host = $token_data[3];

    $logger->info("VALIDATE TOKEN REQUEST visitor_id: [$batch_code] " . $visitor_id);
    $logger->info("VALIDATE TOKEN REQUEST ip_address: [$batch_code] " . $ip_address);
    $logger->info("VALIDATE TOKEN REQUEST host: [$batch_code] " . $host);
    $logger->info("VALIDATE TOKEN REQUEST timestamp: [$batch_code] " . $timestamp);

    $current_time = date("YmdHis");
    $logger->info("VALIDATE TOKEN REQUEST current_time: [$batch_code] " . $current_time);

    $request_ip_address = get_client_ip();
    $logger->info("VALIDATE TOKEN REQUEST request_ip_address: [$batch_code] " . $request_ip_address);

    $diff = $current_time - $timestamp;
    $logger->info("VALIDATE TOKEN REQUEST diff: [$batch_code] " . $diff);


    $logger->info("VALIDATE TOKEN REQUEST HTTP_CLIENT_IP: " . $_SERVER['HTTP_CLIENT_IP']);
    $logger->info("VALIDATE TOKEN REQUEST HTTP_X_FORWARDED_FOR: " . $_SERVER['HTTP_X_FORWARDED_FOR']);
    $logger->info("VALIDATE TOKEN REQUEST HTTP_X_FORWARDED: " . $_SERVER['HTTP_X_FORWARDED']);
    $logger->info("VALIDATE TOKEN REQUEST HTTP_FORWARDED_FOR: " . $_SERVER['HTTP_FORWARDED_FOR']);
    $logger->info("VALIDATE TOKEN REQUEST HTTP_FORWARDED: " . $_SERVER['HTTP_FORWARDED']);
    $logger->info("VALIDATE TOKEN REQUEST REMOTE_ADDR: " . $_SERVER['REMOTE_ADDR']);

    if ($diff < 50 && $request_ip_address == $ip_address) {
        // if ($diff < 50) {

        $logger->info("VALIDATE TOKEN REQUEST validate: [$batch_code] true");
        $data["is_valid"]  = "yes";

        $salt = "valid-token";
        $newToken = base64_encode($host . "_" . $ip_address . "_" . $salt);
        $logger->info("VALIDATE TOKEN REQUEST newToken: [$batch_code] $newToken");
        $data["new_token"]  = $newToken;
    } else {
        $logger->info("VALIDATE TOKEN REQUEST validate: [$batch_code] false");
    }
} catch (\Throwable $th) {
    $logger->error("REQUEST th: " . $th);
}


function get_client_ip()
{
    $ipaddress = '';

    if (isset($_SERVER['HTTP_CLIENT_IP']))
        $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
    else if (isset($_SERVER['HTTP_X_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
    else if (isset($_SERVER['HTTP_X_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
    else if (isset($_SERVER['HTTP_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
    else if (isset($_SERVER['HTTP_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_FORWARDED'];
    else if (isset($_SERVER['REMOTE_ADDR']))
        $ipaddress = $_SERVER['REMOTE_ADDR'];
    else
        $ipaddress = 'UNKNOWN';
    return $ipaddress;
}

function password_generate($string, $chars) 
{
  return substr(str_shuffle($string), 0, $chars);
}

$logger->info("VALIDATE TOKEN REQUEST data: " . $data);
$logger->info("-------------------- VALIDATE TOKEN REQUEST END [$batch_code] ------------------------");
echo json_encode($data);
exit();
