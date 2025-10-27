<?php
include 'connection/config.php';

if (!isset($_GET['id'])) {
    die("❌ User ID not provided!");
}

$user_id = intval($_GET['id']);


$sql = "SELECT Status FROM users WHERE UserID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("❌ User not found!");
}

$row = $result->fetch_assoc();
$current_status = $row['Status'];


$new_status = ($current_status == "Active") ? "Inactive" : "Active";

$update_sql = "UPDATE users SET Status = ? WHERE UserID = ?";
$update_stmt = $conn->prepare($update_sql);
$update_stmt->bind_param("si", $new_status, $user_id);
$update_stmt->execute();


header("Location: manage_users.php?msg=status_changed");
exit();
