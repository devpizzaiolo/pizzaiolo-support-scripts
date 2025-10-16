<?php

require "bambora.php";

$method = $_REQUEST['method'];
$bambora = new Bambora();

Logger::configure('log4php.xml');
$logger = Logger::getRootLogger();

if ($method == BAMBORA_CREATE_PROFILE) {
  $logger->info("Bambora Create New Profile");
  $result = $bambora->create_profile($_REQUEST);
  print_r($result);
}

if ($method == BAMBORA_GET_PROFILE) {
  $logger->info("Bambora Get Profile");
  $result = $bambora->getprofile($_REQUEST);
  print_r($result);
}

if ($method == BAMBORA_UPDATE_PROFILE) {
  $logger->info("Bambora Update Profile");
  $result = $bambora->update_profile($_REQUEST);
  print_r($result);
}

if ($method == BAMBORA_DELETE_PROFILE) {
  $logger->info("Bambora Delete Profile");
  $result = $bambora->delete_profile($_REQUEST);
  print_r($result);
}


if ($method == BAMBORA_ADD_CARD) {
  $logger->info("Bambora Create New card");
  $result = $bambora->create_card($_REQUEST);
  print_r($result);
}

if ($method == BAMBORA_GET_CARD) {
  $logger->info("Bambora Get card");
  $result = $bambora->getcard($_REQUEST);
  print_r($result);
}

if ($method == BAMBORA_UPDATE_CARD) {
  $logger->info("Bambora Update card");
  $result = $bambora->update_card($_REQUEST);
  print_r($result);
}

if ($method == BAMBORA_DELETE_CARD) {
  $logger->info("Bambora Delete card");
  $result = $bambora->delete_card($_REQUEST);
  print_r($result);
}

$logger->info("Bambora Process End");
