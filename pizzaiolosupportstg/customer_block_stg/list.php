<table cespa>
  <tr>
    <th>IP Address</th>
    <th>Action</th>

  </tr>
  <?php
  if (mysqli_num_rows($result) > 0) {
    while ($rows = mysqli_fetch_assoc($result)) {
  ?>
      <tr>
        <td><?php echo $rows['ip_address']; ?></td>
        <td>
          <form method="post" action="index.php">
            <input type="hidden" name="block_id" value="<?php echo $rows['id']; ?>">
            <input type="submit" name="remove_block_ip" value="Remove">
          </form>
        </td>
      </tr>
    <?php
    }
  } else {
    ?>
    <tr>
      <td colspan="2">No Record Found</td>
    </tr>
  <?php
  }
  ?>
</table>