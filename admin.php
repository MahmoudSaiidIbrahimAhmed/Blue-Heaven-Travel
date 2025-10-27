<?php
include 'connection/config.php';
session_start();
if (empty($_SESSION["user"]) || $_SESSION["user"]["Role"] !== "Admin") {
    header("Location: login.php");
    exit;
}

$result = $conn->query("SELECT * FROM clients ORDER BY ClientID DESC");
?>
<?php include "partials/header.php"; ?>
<h3>Admin Panel</h3>
<table class="table table-bordered">
  <thead>
    <tr>
      <th>ID</th><th>Full Name</th><th>Phone</th><th>Email</th><th>Created By</th>
    </tr>
  </thead>
  <tbody>
    <?php while($row = $result->fetch_assoc()): ?>
      <tr>
        <td><?= $row["ClientID"] ?></td>
        <td><?= $row["FullName"] ?></td>
        <td><?= $row["Phone"] ?></td>
        <td><?= $row["Email"] ?></td>
        <td><?= $row["CreatedBy"] ?></td>
      </tr>
    <?php endwhile; ?>
  </tbody>
</table>
<?php include "partials/footer.php"; ?>
