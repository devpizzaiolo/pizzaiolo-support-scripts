<?php

require dirname(__DIR__) . '/Lib/beanstream-bambora/vendor/autoload.php';
require dirname(__DIR__) . "/Lib/constant.php";
require dirname(__DIR__) . '/Lib/log4php/Logger.php';


class Bambora
{
  private $merchant_id;
  private $payments_api_key;
  private $api_version;
  private $platform;
  private $beanstream;
  private $logger;

  function __construct()
  {
    Logger::configure('log4php.xml');
    $this->logger = Logger::getRootLogger();
    $this->logger->info("Bambora Process Start");

    $this->merchant_id = BAMBORA_MERCHANT_ID;
    $this->payments_api_key = BAMBORA_PAYMENT_API_KEY;
    $this->api_version = 'v1';
    $this->platform = 'www';
    $this->beanstream = new \Beanstream\Gateway($this->merchant_id, $this->payments_api_key, $this->platform, $this->api_version);

    if ($this->beanstream) {
      $this->logger->info("Bambora connection successfully");
    }
  }

  function create_profile($request)
  {
    $this->logger->info("Bambora Request: " . json_encode($request));
    // $profile_create = array(
    //   'billing' => array(
    //     'name' => 'Profile Billing Name',
    //     'email_address' => 'email@email.com',
    //     'phone_number' => '1234567890',
    //     'address_line1' => '456-123 Billing St.',
    //     'city' => 'Shippingville',
    //     'province' => 'BC',
    //     'postal_code' => 'V8J9I5',
    //     'country' => 'CA'
    //   ),
    //   'card' => array(
    //     'name' => 'John Doe',
    //     'number' => '4030000010001234',
    //     'expiry_month' => '07',
    //     'expiry_year' => '22',
    //     'cvd' => '123'
    //   )
    // );
    // $this->logger->info("Bambora profile_create: " . json_encode($profile_create));
    $profile_create = json_decode($request["profile_data"]);
    $result = $this->beanstream->profiles()->createProfile($profile_create);
    $this->logger->info("Bambora Response: " . json_encode($result));
    return $result;
  }

  function getprofile($request)
  {
    $this->logger->info("Bambora Request: " . json_encode($request));
    $result = $this->beanstream->profiles()->getProfile($request["customer_code"]);
    $this->logger->info("Bambora Response: " . json_encode($result));
    return $result;
  }

  function update_profile($request)
  {
    $this->logger->info("Bambora Request: " . json_encode($request));
    // $profile_data = array(
    //   'billing' => array(
    //     'name' => 'Bobby Bob Jr',
    //     'email_address' => 'email@email.com',
    //     'phone_number' => '1234567890',
    //     'address_line1' => '456-123 Shipping St.',
    //     'city' => 'Shippingville',
    //     'province' => 'BC',
    //     'postal_code' => 'V8J9I5',
    //     'country' => 'CA'
    //   )
    // );
    // $this->logger->info("Bambora profile_create: " . json_encode($profile_data));
    $profile_data = json_decode($request["profile_data"]);
    $result = $this->beanstream->profiles()->updateProfile($request["customer_code"], $profile_data);
    $this->logger->info("Bambora Response: " . json_encode($result));
    return $result;
  }

  function delete_profile($request)
  {
    $this->logger->info("Bambora Request: " . json_encode($request));
    $result = $this->beanstream->profiles()->deleteProfile($request["customer_code"]);
    $this->logger->info("Bambora Response: " . json_encode($result));
    return $result;
  }

  function create_card($request)
  {
    $this->logger->info("Bambora Request: " . json_encode($request));
    // $card_data = array(
    //   'card' => array(
    //     'name' => 'Test Testerson',
    //     'number' => '4030000010001234',
    //     'expiry_month' => '07',
    //     'expiry_year' => '22',
    //     'cvd' => '123'
    //   )
    // );
    // $this->logger->info("Bambora profile_create: " . json_encode($card_data));
    $card_data = json_decode($request["card_data"]);
    $result = $this->beanstream->profiles()->addCard($request["customer_code"], $card_data);
    $this->logger->info("Bambora Response: " . json_encode($result));
    return $result;
  }

  function getcard($request)
  {
    $this->logger->info("Bambora Request: " . json_encode($request));
    $result = $this->beanstream->profiles()->getCards($request["customer_code"]);
    $this->logger->info("Bambora Response: " . json_encode($result));
    return $result;
  }

  function update_card($request)
  {
    $this->logger->info("Bambora Request: " . json_encode($request));
    // $card_data = array(
    //   'card' => array(
    //     'name' => 'Test Testerson',
    //     'expiry_month' => '07',
    //     'expiry_year' => '23',
    //     'cvd' => '123'
    //   )
    // );
    // $this->logger->info("Bambora profile_create: " . json_encode($card_data));
    $card_data = json_decode($request["card_data"]);
    $result = $this->beanstream->profiles()->updateCard($request["customer_code"], $request["card_id"], $card_data);
    $this->logger->info("Bambora Response: " . json_encode($result));
    return $result;
  }

  function delete_card($request)
  {
    $this->logger->info("Bambora Request: " . json_encode($request));
    $result = $this->beanstream->profiles()->deleteCard($request["customer_code"], $request["card_id"]);
    $this->logger->info("Bambora Response: " . json_encode($result));
    return $result;
  }
}
