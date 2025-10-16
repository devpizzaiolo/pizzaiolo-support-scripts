<?php

require dirname(__DIR__) . "/DB/db-con-stagging.php";
require dirname(__DIR__) .  '/Lib/google-cloud-firestore/autoload.php';
require dirname(__DIR__) . "/Lib/constant.php";
require dirname(__DIR__) . '/Lib/log4php/Logger.php';

use Google\Cloud\Firestore\FirestoreClient;

$notifiction_id = "";
if (isset($_REQUEST['id'])) {
    $notifiction_id = $_REQUEST['id'];
}

Logger::configure('log4php.xml');
$logger = Logger::getRootLogger();

$logger->info("Send Push Notification Start");


$firestore = new FirestoreClient([
    'projectId' => 'pizzaiola-88d5c'
]);

date_default_timezone_set('US/Eastern');

$notification_data = [];
$FCM_tokens = [];
$current_date = date('Y-m-d H:i:s');
$start_date = date('Y-m-d H:i:s', strtotime($current_date . ' -20minutes'));
$end_date = date('Y-m-d H:i:s');

$logger->info("current_date:" . $current_date);
$logger->info("start_date:" . $start_date);
$logger->info("end_date:" . $end_date);

$sql = " SELECT 
           pn.id,
           pn.notification_type_id,
           nt.name as notification_type_name,
           pn.title,
           pn.description as body,
           pn.image_path,
           pn.product_id,
           pn.coupon_code,
           pn.active,
           pn.schedule_date,
           pn.notification_sent
          FROM push_notifications AS pn
          JOIN notification_types AS nt ON pn.notification_type_id=nt.id
           WHERE pn.active=1";

if ($notifiction_id) {
    $sql = $sql . " AND pn.id = $notifiction_id";
} else {
    $sql = $sql . " AND notification_sent = 0";
}

//   AND schedule_date BETWEEN '$start_date' AND '$end_date'

$logger->info("notification sql: " . $sql);

$notifications = mysqli_query($conn, $sql);

$collectionReference = $firestore->collection('Notifications');
$query = $collectionReference->limit(10);
$documents = $query->documents();
foreach ($documents as $document) {
    if ($document->exists()) {
        $data = $document->data();
        foreach ($data as $key => $value) {
            $FCM_tokens = $value;
        }
    }
}

$logger->info("FCM_tokens:" . json_encode($FCM_tokens));
$logger->info("Notification Count:" . mysqli_num_rows($notifications));

if (mysqli_num_rows($notifications) > 0) {
    while ($rows = mysqli_fetch_assoc($notifications)) {
        $fields = array(
            // 'to' => $FCM_tokens[0], // For single Token
            'registration_ids' => $FCM_tokens, // For Multiple Token
            'notification' => $rows,
            'data' => $rows,
        );
        $logger->info("notification rows:" . json_encode($rows));
        $logger->info("notification fields:" . json_encode($fields));

        sendPushNotification($fields);
        updateNotificationStatus($conn, $rows["id"]);
    }
}

$logger->info("Send Push Notification End");


function sendPushNotification($fields)
{
    $logger = Logger::getRootLogger();
    // Set POST variables
    $url = 'https://fcm.googleapis.com/fcm/send';

    $headers = array(
        'Authorization: key=' . FIREBASE_KEY,
        'Content-Type: application/json'
    );
    // Open connection
    $ch = curl_init();

    // Set the url, number of POST vars, POST data
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // Disabling SSL Certificate support temporarly
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

    // Execute post
    $result = curl_exec($ch);
    // echo "Result".$result;
    if ($result === FALSE) {
        $logger->info("Notification not sent error: " . curl_error($ch));
        die('Curl failed: ' . curl_error($ch));
    } else {
        echo "Sent Successfully";
    }

    $logger->info("Notification not sent error: " . $result);

    // Close connection
    curl_close($ch);

    return $result;
}

function updateNotificationStatus($conn, $id)
{
    $logger = Logger::getRootLogger();

    $sql = "UPDATE push_notifications
            SET notification_sent = 1, notification_sent_at = NOW()
            WHERE id = $id";

    $logger->info("Update notification status id: " . $id);
    $logger->info("Update notification status sql: " . $sql);

    if (mysqli_query($conn, $sql)) {
        // echo "Record updated successfully";
        $logger->info("Record updated successfully");
    } else {
        // echo "Error updating record: " . mysqli_error($conn);
        $logger->info("Error updating record: " . mysqli_error($conn));
    }
}
