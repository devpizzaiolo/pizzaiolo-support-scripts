<?php

require dirname(__DIR__) . '/Lib/log4php/Logger.php';
require dirname(__DIR__) . "/DB/db-con-prod.php";
require dirname(__DIR__) . "/Lib/postmark/postmarkmail.php";

Logger::configure('log4php.xml');
$logger = Logger::getRootLogger();

$to = $_REQUEST['to'];
$bcc = $_REQUEST['bcc'];
$subject = $_REQUEST['subject'];
$order_id = $_REQUEST['order_id'];
$admin_id = $_REQUEST['admin_id'];
$type = $_REQUEST['type'];

$logger->info("REQUEST: " . json_encode($_REQUEST));

// $url = "https://newstg.pizzaiolo.ca/orders/renderHtml_";
$url = "https://pizzaiolo.ca/orders/renderHtml_";

if ($type !== "reset_password") {
	if ($type == "order_confirmation_email") {
		$curl_url = $url . "order_confirmation_email?id=" . $order_id;
	} else if ($type == "franchise_location_order_confirmation_email") {
		$curl_url = $url . "franchise_location_order_confirmation_email?id=" . $order_id;
	} else if ($type == "admin_order_confirmation_email") {
		$curl_url = $url . "admin_order_confirmation_email?id=" . $order_id . "&admin_id=" . $admin_id;
	} else if ($type == "order_online_payment_fails_email") {
		$curl_url = $url . "order_online_payment_fails_email?id=" . $order_id;
	} else if ($type == "franchise_enquiry_email") {
		$curl_url = $url . "franchise_enquiry_email?id=" . $order_id;
	} else if ($type == "service_request_email") {
		$curl_url = $url . "service_request_email?id=" . $order_id;
	}

	$logger->info("curl_url: " . $curl_url);
	$logger->info("Get HTML Content");

	// print_r($curl_url . " ");

	$ch = curl_init($curl_url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
	curl_setopt($ch, CURLOPT_POSTFIELDS, "");
	$email_body = curl_exec($ch);
	$curl_error = curl_error($ch);

	if ($curl_error) {
		echo "cURL Error #:" . $curl_error;
		$logger->error("curl_error: " . $curl_error);
	} else {
		// echo $email_body;
		// $logger->info("email_body: " . $email_body);
	}
}

if ($type == "reset_password") {

	$characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
	$charactersLength = strlen($characters);
	$randomString = '';
	for ($i = 0; $i < 20; $i++) {
		$reset_password_token .= $characters[rand(0, $charactersLength - 1)];
	}

	$logger->info("reset_password_token: " . $reset_password_token);

	ob_start();
	$data = array("email" => $to, "token" => $reset_password_token);
	include("reset_password_tpl.php");
	$email_body = ob_get_contents();
	ob_end_clean();

	$customer_data_query = "UPDATE customers SET reset_password_token = '" . $reset_password_token . "', reset_password_sent_at=CURRENT_TIME() WHERE email = '" . $to . "'";
	$customer_data_result = mysqli_query($conn, $customer_data_query);
}

// $email_body = "<h1>Test Mail</h1>";

$search = "#(<script.*?>).*?(</script>)#";
$replace = "";
$email_body = preg_replace($search, $replace, $email_body);

$postmark = new Postmark("fe10c19c-a700-4667-9c42-5d7a27dbf453", "notifications@pizzaiolo.ca", "notifications@pizzaiolo.ca");

if ($postmark->to($to)->bcc($bcc)->subject($subject)->html_message($email_body)->send()) {
	echo "Email Sent";
	$logger->info("Email Sent");
} else {
	echo "Email Not Sent";
	$logger->error("Email Not Sent Request Id " . $order_id);
}
