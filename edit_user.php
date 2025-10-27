<?php
include 'connection/config.php';

if (!isset($_GET['id'])) {
    die("❌ User ID not provided!");
}

$user_id = intval($_GET['id']);


$sql = "SELECT * FROM users WHERE UserID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("❌ User not found!");
}

$user = $result->fetch_assoc();
//تحديث اليانات17-8-2025
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $fullname = $_POST['fullname'];
    $role     = $_POST['role'];
    $status   = $_POST['status'];

    // لو الباسورد فاضي  ما يتغيرش يكون نفسه17-8/205
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $update_sql = "UPDATE users SET Username=?, PasswordHash=?, FullName=?, Role=?, Status=? WHERE UserID=?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("sssssi", $username, $password, $fullname, $role, $status, $user_id);
    } else {
        $update_sql = "UPDATE users SET Username=?, FullName=?, Role=?, Status=? WHERE UserID=?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ssssi", $username, $fullname, $role, $status, $user_id);
    }

    if ($update_stmt->execute()) {
        $message = "✅ User updated successfully!";
        // تحديث البيانات 
        $user['Username'] = $username;
        $user['FullName'] = $fullname;
        $user['Role']     = $role;
        $user['Status']   = $status;
    } else {
        $message = "❌ Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit User</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .container {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            width: 400px;
        }
        h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }
        label {
            font-weight: bold;
            display: block;
            margin-top: 10px;
        }
        input, select, button {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }
        button {
            background: #007bff;
            color: #fff;
            font-weight: bold;
            cursor: pointer;
            margin-top: 15px;
        }
        button:hover {
            background: #0056b3;
        }
        .back-btn {
            background: #6c757d;
        }
        .back-btn:hover {
            background: #5a6268;
        }
        .message {
            margin-bottom: 15px;
            padding: 10px;
            text-align: center;
            border-radius: 6px;
        }
        .success {
            background: #d4edda;
            color: #155724;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Edit User</h2>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo (strpos($message, '✅') !== false) ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <label>Username:</label>
            <input type="text" name="username" value="<?php echo htmlspecialchars($user['Username']); ?>" required>

            <label>Full Name:</label>
            <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['FullName']); ?>" required>

            <label>New Password (leave blank to keep current):</label>
            <input type="password" name="password">

            <label>Role:</label>
            <select name="role">
                <option value="Admin" <?php if ($user['Role'] == 'Admin') echo 'selected'; ?>>Admin</option>
                <option value="Employee" <?php if ($user['Role'] == 'Employee') echo 'selected'; ?>>Employee</option>
            </select>

            <label>Status:</label>
            <select name="status">
                <option value="Active" <?php if ($user['Status'] == 'Active') echo 'selected'; ?>>Active</option>
                <option value="Inactive" <?php if ($user['Status'] == 'Inactive') echo 'selected'; ?>>Inactive</option>
            </select>

            <button type="submit">💾 Update User</button>
        </form>

        
        <button class="back-btn" onclick="window.location.href='manage_users.php'">⬅ Back to Manage Users</button>
    </div>
</body>
</html>
