<?php
include 'connection/config.php';
session_start();
if (empty($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = $_POST["fullname"];
    $phone = $_POST["phone"];
    $email = $_POST["email"];
    $createdBy = $_SESSION["user"]["UserID"];

    $stmt = $conn->prepare("INSERT INTO clients (FullName, Phone, Email, CreatedBy) VALUES (?,?,?,?)");
    $stmt->bind_param("sssi", $fullname, $phone, $email, $createdBy);
    $stmt->execute();
    $success = "Client registered successfully!";
}
?>
<?php include "partials/header.php"; ?>
<div class="row justify-content-center">
  <div class="col-md-7">
    <div class="card p-4 shadow-sm">
      <h3 class="mb-3">Register Client</h3>
      <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
      <?php endif; ?>
      <form method="post">
        <div class="mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="fullname" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control">
        </div>
        <button class="btn btn-success">Register</button>
      </form>
    </div>
  </div>
</div>
<?php include "partials/footer.php"; ?>
