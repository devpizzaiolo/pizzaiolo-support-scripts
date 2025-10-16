<?php

require dirname(__DIR__) . '/Lib/log4php/Logger.php';
require dirname(__DIR__) . '/Lib/constant.php';
require dirname(__DIR__) . "/Lib/postmark/postmarkmail.php";
require dirname(__DIR__) . "/Lib/mail-lib/Utility.php";

Logger::configure('log4php.xml');
$logger = Logger::getRootLogger();

$to = $_REQUEST['to'];
$cc = "";
$bcc = $_REQUEST['bcc'];
$subject = $_REQUEST['subject'];
$order_id = $_REQUEST['order_id'];
$admin_id = $_REQUEST['admin_id'];
$type = $_REQUEST['type'];

$logger->info("REQUEST: " . $_REQUEST);

$url = "https://newstg.pizzaiolo.ca/orders/renderHtml_";
// $url = "https://pizzaiolo.ca/orders/renderHtml_";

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


$search = "#(<script.*?>).*?(</script>)#";
$replace = "";
$email_body = preg_replace($search, $replace, $email_body);

// $email_body = "<h1>Test Mail</h1>";

if (MAIL_SENDER_TYPE == 0) {
  $postmark = new Postmark("fe10c19c-a700-4667-9c42-5d7a27dbf453", "notifications@pizzaiolo.ca", "notifications@pizzaiolo.ca");

  if ($postmark->to($to)->bcc($bcc)->subject($subject)->html_message($email_body)->send()) {
    echo "Email Sent";
    $logger->info("Email Sent");
  } else {
    echo "Email Not Sent";
    $logger->error("Email Not Sent");
  }
} else {
  $objUtility = new Utility();
  $logger->info("email to: " . $to);
  $logger->info("email cc: " . $cc);
  $logger->info("email bcc: " . $bcc);
  $logger->info("email subject: " . $subject);
  $logger->info("email email_body: " . $email_body);

  $isSent = $objUtility->mailSend($subject, $email_body, $to, $cc, $bcc, '', 0);
  if ($isSent) {
    echo "Mail sent successfully";
    $logger->info("Email Sent");
  } else {
    echo "Mail sent failed";
    $logger->error("Email Not Sent");
    $logger->error($isSent);
  }
}
