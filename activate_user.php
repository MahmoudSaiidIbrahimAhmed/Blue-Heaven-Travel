<?php
session_start();
include 'connection/config.php';

if (!isset($_SESSION['Role']) || $_SESSION['Role'] !== 'Admin') {
    die("Unauthorized access!");
}


if (isset($_GET['id'])) {
    $userId = intval($_GET['id']);

   
    $stmt = $conn->prepare("UPDATE users SET Status = 'Active' WHERE UserID = ?");
    $stmt->bind_param("i", $userId);

    if ($stmt->execute()) {
        $message = "✅ User activated successfully!";
    } else {
        $message = "❌ Failed to activate user!";
    }

    $stmt->close();
} else {
    $message = "⚠️ No User ID provided!";
}
?>
 
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Activate User</title>
    <link rel="stylesheet" href="assets/activate_user.css">
    
       
</head>
<body>
    <div class="box">
        <h2>Activate User</h2>
        <p><?php echo $message; ?></p>
        <a href="admin_dashboard.php">🔙 Back to Dashboard</a>
    </div>
</body>
</html>
