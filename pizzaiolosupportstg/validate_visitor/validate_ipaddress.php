<?php

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
date_default_timezone_set('US/Eastern');
ini_set('display_errors', 1);

//Logger::configure('log4php.xml');
//$logger = Logger::getRootLogger();


// Get the IP address of the client

function convertIPv6ToIPv4($ipv6)
{
    if (!filter_var($ipv6, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        return null;
    }

    // Convert the IPv6 address to binary format
    $binary_ipv6 = inet_pton($ipv6);

    // Extract the last 32 bits (IPv4-compatible or IPv4-mapped address)
    $binary_ipv4 = substr($binary_ipv6, -4);

    // Convert the last 32 bits to IPv4 format
    $ipv4 = inet_ntop($binary_ipv4);

    return $ipv4;
}

// Function to check if IP is IPv4 or IPv6 and perform the appropriate action
function processIPAddress($ip)
{
    // Check if the IP is IPv4
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        // If IPv4, bypass
        return $ip;
    } else {
        // If not IPv4, check if it's IPv6 and convert to IPv4 if possible
        $ipv4 = convertIPv6ToIPv4($ip);
        if ($ipv4 !== null) {
            // If IPv6 and converted to IPv4, display IPv4
            return $ipv4;
        } else {
            // If IPv6 but not converted to IPv4, handle as needed
            return $ip;
        }
    }
}

$ipAddress = $_REQUEST['ip_address'];

//$logger->info("----- Get ipaddress from request $ipAddress -----");

$response = processIPAddress($ipAddress);

// Output the IP address
//$logger->info("Client IP Address: " . $ipAddress);

// Convert the response array to JSON format
echo json_encode(array('response' => $response));
exit();
