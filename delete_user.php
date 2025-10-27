<?php
session_start();
require_once "connection/config.php";


if (!isset($_SESSION['Role']) || $_SESSION['Role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}


if (!isset($_GET['id'])) {
    header("Location: manage_users.php");
    exit();
}

$userID = intval($_GET['id']);

//  بيانات المستخدم
$stmt = $conn->prepare("SELECT Username, FullName, Role FROM users WHERE UserID = ?");
$stmt->bind_param("i", $userID);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// لو المستخدم مش موجود
if (!$user) {
    echo "User not found!";
    exit();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare("DELETE FROM users WHERE UserID = ?");
    $stmt->bind_param("i", $userID);
    $stmt->execute();

    header("Location: manage_users.php?msg=UserDeleted");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delete User</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f8f8f8; }
        .container {
            width: 400px;
            margin: 100px auto;
            background: #fff;
            padding: 20px;
            text-align: center;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
        }
        h2 { color: #dc3545; }
        p { font-size: 16px; margin: 15px 0; }
        .button {
            padding: 8px 15px;
            margin: 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 15px;
        }
        .danger { background: #dc3545; color: white; }
        .danger:hover { background: #a71d2a; }
        .cancel { background: #6c757d; color: white; }
        .cancel:hover { background: #5a6268; }
    </style>
</head>
<body>

<div class="container">
    <h2>⚠ Confirm Delete</h2>
    <p>Are you sure you want to delete this user?</p>
    <p><strong>Username:</strong> <?php echo htmlspecialchars($user['Username']); ?></p>
    <p><strong>Full Name:</strong> <?php echo htmlspecialchars($user['FullName']); ?></p>
    <p><strong>Role:</strong> <?php echo htmlspecialchars($user['Role']); ?></p>

    <form method="post">
        <button type="submit" class="button danger">Yes, Delete</button>
        <a href="manage_users.php" class="button cancel">Cancel</a>
    </form>
</div>

</body>
</html>
