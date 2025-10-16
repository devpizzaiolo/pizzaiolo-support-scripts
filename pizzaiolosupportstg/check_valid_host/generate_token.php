<?php

header('Access-Control-Allow-Origin: *');

ini_set('display_errors', 0);

require dirname(__DIR__) . '/Lib/log4php/Logger.php';
require dirname(__DIR__) . "/DB/db-con-support.php";

Logger::configure('log4php_verify.xml');
$logger = Logger::getRootLogger();

date_default_timezone_set('US/Eastern');

$batch_code = microtime("now");
$logger->info("-------------------- GENERATE TOKEN REQUEST START [$batch_code] ------------------------");


$public_ip = $_REQUEST['public_ip'];
$host = $_REQUEST['host'];

$current_time = date("YmdHis");
$token_decode = "abcdabcd123_" . $current_time . "_" . $public_ip . "_" . $host;
$logger->info("GENERATE TOKEN REQUEST token_decode: " . $token_decode);

$token = base64_encode($token_decode);
$logger->info("GENERATE TOKEN REQUEST token: " . $token);

$logger->info("-------------------- GENERATE TOKEN REQUEST END [$batch_code] ------------------------");

echo $token;
exit();
