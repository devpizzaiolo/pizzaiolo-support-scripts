<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// require dirname(__DIR__) . "/DB/db-con-stagging.php";
require dirname(__DIR__) . "/DB/db-con-stagging.php";

date_default_timezone_set('US/Eastern');

$sql = "SELECT fl.id,fl.latitude,fl.longitude,fl.google_maps_url FROM franchise_locations AS fl";

$result = mysqli_query($conn, $sql);
if (mysqli_num_rows($result) > 0) {
  $dir = "/var/www/html/pizzaiolosupport/data/staticmap/newstg/";
  if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
  }
  while ($rows = mysqli_fetch_assoc($result)) {
    $url = 'https://maps.googleapis.com/maps/api/staticmap?center=' . $rows['latitude'] . ',' . $rows['longitude'] . '&format=gif&key=AIzaSyBnnncXntIVD4MkedsOj6l6Vc68bhyUlwo&maptype=roadmap&sensor=false&size=500x250&zoom=17';
    // Image path
    $img = $dir . $rows['id'] . '.png';
    // Save image
    $ch = curl_init($url);
    $fp = fopen($img, 'wb');
    curl_setopt($ch, CURLOPT_FILE, $fp);
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_exec($ch);
    curl_close($ch);
    fclose($fp);
  }
}
