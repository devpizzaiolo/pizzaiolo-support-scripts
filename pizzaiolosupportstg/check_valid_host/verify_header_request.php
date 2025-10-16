<?php

ini_set('display_errors', 0);

require dirname(__DIR__) . '/Lib/log4php/Logger.php';
require dirname(__DIR__) . "/DB/db-con-support.php";

Logger::configure('log4php_verify.xml');
$logger = Logger::getRootLogger();
// $logger->info("--------------------REQUEST START------------------------");

$request_data = $_REQUEST['header_request'];
$request_data = explode(', "', $request_data);
$batch_code = microtime("now");

$header_request_stg = $_REQUEST['header_request'];
$encode_request = mysqli_real_escape_string($conn, $header_request_stg);
$hostname = $_REQUEST['hostname'];
$ip_address = $_REQUEST['ip_address'];
$token = $_REQUEST['token'];
$custom_token = $_REQUEST['custom_token'];

// $logger->info("REQUEST custom_token: [$batch_code] " . $custom_token);

try {

    $is_exsists_query = "SELECT count(id) as count FROM header_request_info_stg WHERE  hostname = '$hostname' AND ip_address = '$ip_address'";
    // $is_exsists_query = "SELECT count(id) as count FROM header_request_info_stg WHERE  hostname = '$hostname' AND ip_address = '$ip_address' AND token = '$token'";
    // $logger->info("REQUEST is_exsists_query: [$batch_code] " . $is_exsists_query);
    $is_exsists = mysqli_query($conn, $is_exsists_query);
    $is_exsists = mysqli_fetch_assoc($is_exsists);
    // $logger->info("REQUEST is_exsists: [$batch_code] " . $is_exsists);
    // $logger->info("REQUEST is_exsists: [$batch_code] " . $is_exsists["count"]);

    if (!$token) {
        $token = '';
        $characters = $hostname . $ip_address;
        $length = 25; // specify the length of the random string

        for ($i = 0; $i < $length; $i++) {
            $token .= $characters[rand(0, strlen($characters) - 1)];
        }
    }

    // if ($is_exsists["count"] == 0) {
    //     // $logger->info("REQUEST not exsists in header_request_info_stg [$batch_code]");
    //     $header_request_info_stg_sql = "INSERT INTO header_request_info_stg (hostname, ip_address, token, count) VALUES ('$hostname', '$ip_address', '$token', 1)";
    //     $header_request_info_stg_result = mysqli_query($conn, $header_request_info_stg_sql);
    // } else {
    //     // $logger->info("REQUEST exsists in header_request_info_stg [$batch_code]");
    //     $header_request_info_stg_data_query = "SELECT id, count FROM header_request_info_stg WHERE hostname = '$hostname' AND ip_address = '$ip_address' LIMIT 1";
    //     // $logger->info("REQUEST exsists header_request_info_stg_data_query: [$batch_code] " . $header_request_info_stg_data_query);
    //     $header_request_info_stg_data = mysqli_query($conn, $header_request_info_stg_data_query);
    //     $header_request_info_stg_data = mysqli_fetch_assoc($header_request_info_stg_data);
    //     $request_count = (int)$header_request_info_stg_data['count'] + 1;
    //     $request_id = $header_request_info_stg_data['id'];
    //     // $logger->info("REQUEST exsists request_count: [$batch_code] " . $request_count);
    //     // $logger->info("REQUEST exsists request_id: [$batch_code] " . $request_id);
    //     $header_request_info_stg_sql = "UPDATE header_request_info_stg SET count = $request_count WHERE  id = '$request_id'";
    //     // $logger->info("REQUEST exsists header_request_info_stg_sql: [$batch_code] " . $header_request_info_stg_sql);
    //     $header_request_info_stg_result = mysqli_query($conn, $header_request_info_stg_sql);
    // }

    // $header_request_sql = "INSERT INTO header_request_stg (hostname, ip_address, header_request) VALUES ('$hostname','$ip_address', '$encode_request')";
    // $header_request_result = mysqli_query($conn, $header_request_sql);
    // $logger->info("REQUEST result: [$batch_code] " . $result);
} catch (\Throwable $th) {
    $logger->error("REQUEST th: " . $th);
}

// $logger->info("REQUEST hostname: [$batch_code] " . $hostname);
// $logger->info("REQUEST ip_address: [$batch_code] " . $ip_address);
// $logger->info("REQUEST token: [$batch_code] " . $token);
// foreach ($request_data as $key => $val) {
// $logger->info("REQUEST header_request_stg [$batch_code]: $val");
// }
// $logger->info("REQUEST header_request: " . $header_request);
// $logger->info("--------------------REQUEST END------------------------");

// return $token;
echo $token;

// return true;
