<?php

// require dirname(__DIR__) . '/Lib/log4php/Logger.php';
// require dirname(__DIR__) . "/DB/db-con-prod.php";

// Logger::configure('log4php.xml');
// $logger = Logger::getRootLogger();

// $hostname = $_REQUEST['hostname'];

// $logger->info("REQUEST: " . json_encode($_REQUEST));

// if ($hostname == "dev.pizzaiolo.ca" && $hostname == "newstg.pizzaiolo.ca" && $hostname == "pizzaiolo.ca" && $hostname == "www.pizzaiolo.ca") {
//     echo true;
//     $logger->info("Host matches to the specified domain");
// }
// $logger->info("Host does not matches to the specified domain");
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/crypto-js/3.1.2/rollups/aes.js" integrity="sha256-/H4YS+7aYb9kJ5OKhFYPUjSJdrtV6AeyJOtTkw6X72o=" crossorigin="anonymous"></script>
<!-- <script src="http://crypto-js.googlecode.com/svn/tags/3.1.2/build/rollups/aes.js"></script> -->

<script>
    var devencryptedAES = CryptoJS.AES.encrypt("dev.pizzaiolo.ca", "block").toString();
    var devdecryptedBytes = CryptoJS.AES.decrypt(devencryptedAES, "block").toString(CryptoJS.enc.Utf8);
    console.log("devencryptedAES------------", devencryptedAES);
    console.log("devdecryptedBytes------------", devdecryptedBytes);

    var stgencryptedAES = CryptoJS.AES.encrypt("newstg.pizzaiolo.ca", "block").toString();
    var stgdecryptedBytes = CryptoJS.AES.decrypt(stgencryptedAES, "block").toString(CryptoJS.enc.Utf8);
    console.log("stgencryptedAES------------", stgencryptedAES);
    console.log("stgdecryptedBytes------------", stgdecryptedBytes);

    var prodencryptedAES = CryptoJS.AES.encrypt("pizzaiolo.ca", "block").toString();
    var proddecryptedBytes = CryptoJS.AES.decrypt(prodencryptedAES, "block").toString(CryptoJS.enc.Utf8);
    console.log("prodencryptedAES------------", prodencryptedAES);
    console.log("proddecryptedBytes------------", proddecryptedBytes);

    var prod2encryptedAES = CryptoJS.AES.encrypt("www.pizzaiolo.ca", "block").toString();
    var prod2decryptedBytes = CryptoJS.AES.decrypt(prod2encryptedAES, "block").toString(CryptoJS.enc.Utf8);
    console.log("prod2encryptedAES------------", prod2encryptedAES);
    console.log("prod2decryptedBytes------------", prod2decryptedBytes);
</script>