<?php

require dirname(__DIR__) . "/Lib/mail-lib/Utility.php";
require dirname(__DIR__) . "/DB/db-con-stagging.php";
require dirname(__DIR__) . "/Lib/constant.php";
require dirname(__DIR__) . "/Lib/postmark/postmarkmail.php";
require dirname(__DIR__) . '/Lib/log4php/Logger.php';

date_default_timezone_set('US/Eastern');

Logger::configure('log4php.xml');
$logger = Logger::getRootLogger();


$franchise_enquiry = "SELECT 
                          id
                        FROM franchise_enquiries 
                        where email_sent=0 LIMIT 1";

$franchise_enquiry_result = mysqli_query($conn, $franchise_enquiry);
if (mysqli_num_rows($franchise_enquiry_result) > 0) {
  $rows = mysqli_fetch_object($franchise_enquiry_result);
  $logger->info("franchise_enquiry id:" . $rows->id);

  $url = "https://newstg.pizzaiolo.ca/orders/renderHtml_";
  // $url = "https://pizzaiolo.ca/orders/renderHtml_";

  $curl_url = $url . "franchise_enquiry_email?id=" . $rows->id;

  $ch = curl_init($curl_url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
  curl_setopt($ch, CURLOPT_POSTFIELDS, "");
  $email_body = curl_exec($ch);
  $curl_error = curl_error($ch);

  if ($curl_error) {
    echo "cURL Error #:" . $curl_error;
    $logger->error("franchise_enquiry curl_error: " . $curl_error);
  } else {
    // echo $email_body;
    // $logger->info("franchise_enquiry email_body: " . $email_body);

    $to = 'franchise@pizzaiolo.ca, luigi@pizzaiolo.ca';
    $cc = '';
    $bcc = 'pizzaioloreport@gmail.com';
    $subject = 'Pizzaiolo.ca : Franchise Enquiry';

    if (MAIL_SENDER_TYPE == 0) {
      $postmark = new Postmark("fe10c19c-a700-4667-9c42-5d7a27dbf453", "notifications@pizzaiolo.ca", "notifications@pizzaiolo.ca");

      $isSent = $postmark->to($to)->bcc($bcc)->subject($subject)->html_message($email_body)->send();
    } else {
      $objUtility = new Utility();
      $logger->info("email to: " . $to);
      $logger->info("email cc: " . $cc);
      $logger->info("email bcc: " . $bcc);
      $logger->info("email subject: " . $subject);
      // $logger->info("email email_body: " . $email_body);

      $isSent = $objUtility->mailSend($subject, $email_body, $to, $cc, $bcc, '', 0);
    }

    if ($isSent) {
      echo "Email Sent";

      $logger->info("franchise_enquiry Email Sent");

      $updatesql = "UPDATE franchise_enquiries SET email_sent = 1, email_sent_at = '" . date('Y-m-d H:i:s') . "' WHERE id = $rows->id";

      $logger->info("franchise_enquiry Email Sent update in db query " . $updatesql);

      if (mysqli_query($conn, $updatesql)) {
        echo "Record updated successfully";
        $logger->info("franchise_enquiry Record updated successfully");
      } else {
        echo "Error updating record: " . mysqli_error($conn);
        $logger->error("franchise_enquiry Error updating record" . mysqli_error($conn));
      }
    } else {
      echo "Email Not Sent";
      $logger->error("franchise_enquiry Email Not Sent");
    }
  }
} else {
  echo "franchise_enquiry: Record not found";
  $logger->info("franchise_enquiry: Record not found");
}
