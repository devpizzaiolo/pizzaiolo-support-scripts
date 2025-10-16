<?php

date_default_timezone_set('US/Eastern');
ini_set('display_errors', 0);

require 'common.php';
require dirname(__DIR__) . '/Lib/log4php/Logger.php';
require dirname(__DIR__) . "/DB/db-con-support.php";

Logger::configure('log4php.xml');
$logger = Logger::getRootLogger();

$batch_code = microtime("now");
$logger->info("----- SECURITY CHECK STEP 1 START [$batch_code] -----");

$visitor_id = gen_uuid();
$current_timestamp = date("YmdHis");
$ipaddress = get_client_ip();
$hostname = $_SERVER['SERVER_NAME'];

$logger->info("SECURITY CHECK STEP 1 [$batch_code] visitor_id" . $visitor_id);
$logger->info("SECURITY CHECK STEP 1 [$batch_code] current_timestamp" . $current_timestamp);
$logger->info("SECURITY CHECK STEP 1 [$batch_code] ipaddress" . $ipaddress);
$logger->info("SECURITY CHECK STEP 1 [$batch_code] host " . $hostname);

$server_visitor_details_sql = "INSERT INTO server_visitor_details (visitor_id, first_timestamp, first_ipaddress, first_hostname, request_at) VALUES ('$visitor_id','$current_timestamp', '$ipaddress', '$hostname', '" . date('Y-m-d H:i:s') . "')";
$logger->info("SECURITY CHECK STEP 2 [$batch_code] server_visitor_details_sql " . $server_visitor_details_sql);
$server_visitor_details_result = mysqli_query($conn, $server_visitor_details_sql);
$logger->info("SECURITY CHECK STEP 1 [$batch_code] REQUEST result: [$batch_code] " . $server_visitor_details_result);

$logger->info("----- SECURITY CHECK STEP 1 END [$batch_code] -----");
$logger->info("");
$logger->info("");

$data["visitor_id"] = $visitor_id;

$ajax_url = "http://localhost/Projects/Pizzaiolo/fake%20site%20page/validate_visitor.php";
$redirect_url = "https://newstg.pizzaiolo.ca/";

$data["ajax_details"] = '$.ajax({
      url: "' . $ajax_url . '",
      type: "POST",
      data: { visitor_id: "' . $visitor_id . '" },
      success: function (data) {
        console.log(data);
        var isValid = JSON.parse(data);
        console.log("isValid", isValid);
        if (isValid.is_valid) {
          window.location.href = "' . $redirect_url . '?secure_token=isValid.secure_token";
          console.log("visitor valid");
        } else {
          console.log("visitor not valid");
        }
      },
      error: function (error) {
        console.log("Error ", error);
        return null;
      },
    });';

$logger->info("SECURITY CHECK STEP 1 [$batch_code] data: " . json_encode($data));

// echo json_encode($data);
// exit();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pizzaiolo</title>
    <style>
        /* Absolute Center Spinner */
        .loading {
            position: fixed;
            z-index: 999;
            height: 2em;
            width: 2em;
            overflow: show;
            margin: auto;
            top: 0;
            left: 0;
            bottom: 0;
            right: 0;
        }

        /* Transparent Overlay */
        .loading:before {
            content: '';
            display: block;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(rgba(20, 20, 20, .8), rgba(0, 0, 0, .8));

            background: -webkit-radial-gradient(rgba(20, 20, 20, .8), rgba(0, 0, 0, .8));
        }

        /* :not(:required) hides these rules from IE9 and below */
        .loading:not(:required) {
            /* hide "loading..." text */
            font: 0/0 a;
            color: transparent;
            text-shadow: none;
            background-color: transparent;
            border: 0;
        }

        .loading:not(:required):after {
            content: '';
            display: block;
            font-size: 10px;
            width: 1em;
            height: 1em;
            margin-top: -0.5em;
            -webkit-animation: spinner 150ms infinite linear;
            -moz-animation: spinner 150ms infinite linear;
            -ms-animation: spinner 150ms infinite linear;
            -o-animation: spinner 150ms infinite linear;
            animation: spinner 150ms infinite linear;
            border-radius: 0.5em;
            -webkit-box-shadow: rgba(255, 255, 255, 0.75) 1.5em 0 0 0, rgba(255, 255, 255, 0.75) 1.1em 1.1em 0 0, rgba(255, 255, 255, 0.75) 0 1.5em 0 0, rgba(255, 255, 255, 0.75) -1.1em 1.1em 0 0, rgba(255, 255, 255, 0.75) -1.5em 0 0 0, rgba(255, 255, 255, 0.75) -1.1em -1.1em 0 0, rgba(255, 255, 255, 0.75) 0 -1.5em 0 0, rgba(255, 255, 255, 0.75) 1.1em -1.1em 0 0;
            box-shadow: rgba(255, 255, 255, 0.75) 1.5em 0 0 0, rgba(255, 255, 255, 0.75) 1.1em 1.1em 0 0, rgba(255, 255, 255, 0.75) 0 1.5em 0 0, rgba(255, 255, 255, 0.75) -1.1em 1.1em 0 0, rgba(255, 255, 255, 0.75) -1.5em 0 0 0, rgba(255, 255, 255, 0.75) -1.1em -1.1em 0 0, rgba(255, 255, 255, 0.75) 0 -1.5em 0 0, rgba(255, 255, 255, 0.75) 1.1em -1.1em 0 0;
        }

        /* Animation */

        @-webkit-keyframes spinner {
            0% {
                -webkit-transform: rotate(0deg);
                -moz-transform: rotate(0deg);
                -ms-transform: rotate(0deg);
                -o-transform: rotate(0deg);
                transform: rotate(0deg);
            }

            100% {
                -webkit-transform: rotate(360deg);
                -moz-transform: rotate(360deg);
                -ms-transform: rotate(360deg);
                -o-transform: rotate(360deg);
                transform: rotate(360deg);
            }
        }

        @-moz-keyframes spinner {
            0% {
                -webkit-transform: rotate(0deg);
                -moz-transform: rotate(0deg);
                -ms-transform: rotate(0deg);
                -o-transform: rotate(0deg);
                transform: rotate(0deg);
            }

            100% {
                -webkit-transform: rotate(360deg);
                -moz-transform: rotate(360deg);
                -ms-transform: rotate(360deg);
                -o-transform: rotate(360deg);
                transform: rotate(360deg);
            }
        }

        @-o-keyframes spinner {
            0% {
                -webkit-transform: rotate(0deg);
                -moz-transform: rotate(0deg);
                -ms-transform: rotate(0deg);
                -o-transform: rotate(0deg);
                transform: rotate(0deg);
            }

            100% {
                -webkit-transform: rotate(360deg);
                -moz-transform: rotate(360deg);
                -ms-transform: rotate(360deg);
                -o-transform: rotate(360deg);
                transform: rotate(360deg);
            }
        }

        @keyframes spinner {
            0% {
                -webkit-transform: rotate(0deg);
                -moz-transform: rotate(0deg);
                -ms-transform: rotate(0deg);
                -o-transform: rotate(0deg);
                transform: rotate(0deg);
            }

            100% {
                -webkit-transform: rotate(360deg);
                -moz-transform: rotate(360deg);
                -ms-transform: rotate(360deg);
                -o-transform: rotate(360deg);
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body>
    <div class="loading">Loading&#8230;</div>
</body>

</html>