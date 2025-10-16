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

date_default_timezone_set('US/Eastern');

$notification_data = [];
$FCM_tokens = [];
$current_date = date('Y-m-d H:i:s');
$start_date = date('Y-m-d H:i:s', strtotime($current_date . ' -7minutes'));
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
           pn.product_id,
           pn.coupon_code,
           pn.active,
           pn.schedule_date,
           pn.notification_sent,
           'https://order.pizzaiolo.ca/assets/new_design/brand.svg' AS logo
          FROM push_notifications AS pn
          JOIN notification_types AS nt ON pn.notification_type_id=nt.id
          WHERE pn.active=1";

if ($notifiction_id) {
    $sql = $sql . " AND pn.id = $notifiction_id";
} else {
    // $sql = $sql . " AND notification_sent = 0";
    $sql = $sql . " AND CASE WHEN is_schedule = 1 THEN (schedule_date BETWEEN '$start_date' AND '$end_date' AND notification_sent = 0 ) ELSE notification_sent = 0 END ";
}

//   AND schedule_date BETWEEN '$start_date' AND '$end_date'

$logger->info("notification sql: " . $sql);
$notifications = mysqli_query($conn, $sql);

if (mysqli_num_rows($notifications) > 0) {
    $firestore = new FirestoreClient([
        'projectId' => 'pizzaiola-88d5c'
    ]);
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

    // $logger->info("Notification FCM_tokens:" . json_encode($FCM_tokens));
    $logger->info("Notification Count:" . mysqli_num_rows($notifications));

    while ($rows = mysqli_fetch_assoc($notifications)) {
        // $nData = getNotificationData($rows["id"]);
        // $fields = array(
        //     // 'to' => $FCM_tokens[0], // For single Token
        //     'registration_ids' => $FCM_tokens, // For Multiple Token
        //     'notification' => $rows,
        //     'data' =>  $rows,
        // );

        // foreach ($FCM_tokens as $key => $value) {

        $fields = [
            'message' => [
                // 'token' => $value,  // Replace with the actual device token
                "topic" => "pizzaiolo_notification",
                'notification' =>
                [
                    'title' => $rows["title"],
                    'body' => $rows["body"],
                ],
                "android" => [
                    "notification" => [
                        // "image" => "https://pizzaiolo.ca/assets/new_design/brand.svg"
                        "icon"  => "ic_not_name",  // Your app's drawable resource icon name
                        // "color" => "#ff0000"  // Optional: Notification color
                    ]
                ],
                'data' => $rows
            ]
        ];

        $logger->info("notification rows:" . json_encode($rows));
        $logger->info("notification nData:" . json_encode($nData));
        $logger->info("notification fields:" . json_encode($fields));

        sendPushNotification($fields);
        // }
        updateNotificationStatus($conn, $rows["id"]);
    }
}

$logger->info("Send Push Notification End");

function getNotificationData($id)
{
    $logger = Logger::getRootLogger();

    $url = "https://newstg.pizzaiolo.ca/api/v2/push_notifications";
    // $url = "https://pizzaiolo.ca/orders/renderHtml_";

    $curl_url = $url . "?notification_id=" . $id;

    $ch = curl_init($curl_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
    curl_setopt($ch, CURLOPT_POSTFIELDS, "");
    $data = curl_exec($ch);
    $curl_error = curl_error($ch);

    if ($curl_error) {
        echo "cURL Error #:" . $curl_error;
        $logger->error("notification curl_error: " . $curl_error);
        return null;
    } else {
        $nData = json_decode($data);
        $logger->info("notification data:" . json_encode($nData));
        return $nData->data[0];
    }
}

function base64UrlEncode($text)
{
    return str_replace(
        ['+', '/', '='],
        ['-', '_', ''],
        base64_encode($text)
    );
}

function generateToken()
{
    $logger = Logger::getRootLogger();
    // Read service account details

    $authConfigString = file_get_contents(__DIR__ . "/pizzaiola-88d5c-firebase-adminsdk-sjcod-e099ca71c8.json");
    // Parse service account details
    $authConfig = json_decode($authConfigString);
    // Read private key from service account details
    $secret = openssl_pkey_get_private($authConfig->private_key);
    // Create the token header
    $header = json_encode([
        'typ' => 'JWT',
        'alg' => 'RS256'
    ]);
    // Get seconds since 1 January 1970
    $time = time();
    $payload = json_encode([
        "iss" => $authConfig->client_email,
        "scope" => "https://www.googleapis.com/auth/firebase.messaging",
        "aud" => "https://oauth2.googleapis.com/token",
        "exp" => $time + 3600,
        "iat" => $time
    ]);
    // Encode Header
    $base64UrlHeader = base64UrlEncode($header);
    // Encode Payload
    $base64UrlPayload = base64UrlEncode($payload);
    // Create Signature Hash
    $result = openssl_sign($base64UrlHeader . "." . $base64UrlPayload, $signature, $secret, OPENSSL_ALGO_SHA256);
    if (!$result) {
        $logger->error("Notification Failed to sign data.");
        $logger->info("Notification generateToken 11 " . __DIR__ . "/pizzaiola-88d5c-firebase-adminsdk-sjcod-e099ca71c8.json");
        return null;
    }
    // Encode Signature to Base64Url String
    $base64UrlSignature = base64UrlEncode($signature);
    // Create JWT
    $jwt = $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    //-----Request token------
    $options = array('http' => array(
        'method'  => 'POST',
        'content' => 'grant_type=urn:ietf:params:oauth:grant-type:jwt-bearer&assertion=' . $jwt,
        'header'  =>
        "Content-Type: application/x-www-form-urlencoded"
    ));
    $context  = stream_context_create($options);
    $responseText = file_get_contents("https://oauth2.googleapis.com/token", false, $context);
    $response = json_decode($responseText);
    if (isset($response->error)) {
        $logger->error("Notification Error:" . json_encode($response));
        return null;
    }

    $logger->info("Notification context $context");
    $logger->info("Notification response " . json_encode($response));
    return $response->access_token;
}

function sendPushNotification($fields)
{
    $logger = Logger::getRootLogger();
    $logger->info("Notification sendPushNotification start");

    // Set POST variables
    // $url = 'https://fcm.googleapis.com/fcm/send';
    $url = 'https://fcm.googleapis.com/v1/projects/pizzaiola-88d5c/messages:send';


    $token = generateToken();
    if ($token) {
        $logger->info("Notification token $token");

        $headers = array(
            // 'Authorization: key=' . FIREBASE_KEY,
            'Authorization: Bearer  ' . $token,
            'Content-Type: application/json'
        );

        $logger->info("Notification token headers" . json_encode($headers));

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
            $logger->info("Notification sent: " . $result);
            echo "Sent Successfully";
        }

        // Close connection
        curl_close($ch);

        $logger->info("Notification sendPushNotification end");

        return $result;
    }
    return null;
}

function updateNotificationStatus($conn, $id)
{
    $logger = Logger::getRootLogger();

    $current_time = date('Y-m-d H:i:s');
    $logger->info("Update notification sent time: " . $current_time);

    $sql = "UPDATE push_notifications
            SET notification_sent = 1, notification_sent_at = '$current_time'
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
