<?php

require dirname(__DIR__) . "/DB/db-con-stagging.php";

if (isset($_POST['block_ip_submit'])) {
  if (!empty(trim($_POST['ip_address']))) {
    $ip_address = $_POST['ip_address'];
    $sql = "INSERT INTO block_customers (ip_address)VALUES ('$ip_address')";
    if ($conn->query($sql) === TRUE) {
      echo "<div class='sucess-msg'>New record created successfully</div>";
    }
  }
}

if (isset($_POST['block_id']) && isset($_POST['remove_block_ip'])) {
  $id_to_delete = $_POST['block_id'];
  $sql = "DELETE FROM block_customers WHERE id='$id_to_delete'";
  if ($conn->query($sql) === TRUE) {
    echo "<div class='sucess-msg'>Record has been deleted</div>";
  }
}

$sql = "SELECT * FROM block_customers";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Block IP</title>
  <style>
    table {
      margin: 0 auto;
      font-size: large;
      width: 90%;
      border-spacing: 0px;
    }

    h1 {
      text-align: center;
      color: #006600;
      font-size: xx-large;
      font-family: 'Gill Sans', 'Gill Sans MT',
        ' Calibri', 'Trebuchet MS', 'sans-serif';
    }

    td {
      background-color: #E4F5D4;
      border: 1px solid black;
    }

    th,
    td {
      font-weight: bold;
      border: 1px solid black;
      padding: 8px;
      text-align: center;
    }

    td {
      font-weight: lighter;
    }

    .block-ip-form {
      text-align: center;
      margin: 16px;
    }

    .sucess-msg {
      text-align: center;
      color: green;
    }

    form {
      margin: 0px;
    }

    .textbox {
      margin: 0px;
      padding: 0px;
      /* width: 100%; */
      min-width: 300px;
      outline: none;
      height: 30px;
      border-radius: 5px;
    }

    .button {
      border-radius: 5px;
      border: none;
      height: 32px;
      cursor: pointer;
      color: white;
      background-color: #1e90ff;
      transform: translateX(2px);
      padding-left: 16px;
      padding-right: 16px;
    }
  </style>
</head>

<body>
  <section>
    <!-- <h1>Block IP</h1> -->
    <div class="block-ip-form">
      <!-- <fieldset> -->
      <!-- <legend>Add Block IP</legend> -->
      <form method="POST" action="index.php">
        <label for="name"><b>Enter IPV6:</b></label>
        <input type="text" name="ip_address" class="textbox">
        <input type="submit" name="block_ip_submit" value="Add" class="button">
      </form>
      <!-- </fieldset> -->
    </div>
    <h3 style="text-align: center;">Block IP List</h3>
    <div id="block-list">

      <?php include 'list.php' ?>
    </div>
  </section>
</body>

</html>