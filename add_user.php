<?php
include 'connection/config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $fullname = $_POST['fullname'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role     = $_POST['role'];
    $status   = $_POST['status'];

    // التحقق من عدم وجود اسم المستخدم مسبقاً
    $check_sql = "SELECT UserID FROM users WHERE Username = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        $message = "❌ Username already exists!";
    } else {
        $sql = "INSERT INTO users (Username, PasswordHash, FullName, Role, Status)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssss", $username, $password, $fullname, $role, $status);

        if ($stmt->execute()) {
            $message = "✅ User added successfully!";
        } else {
            $message = "❌ Error: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add User</title>
    <link rel="stylesheet" href="assets/add_user.css">
    
</head>
<body>
    <div class="container">
        <h2>Add New User</h2>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo (strpos($message, '✅') !== false) ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <label>Username:</label>
            <input type="text" name="username" required>

            <label>Full Name:</label>
            <input type="text" name="fullname" required>

            <label>Password:</label>
            <input type="password" name="password" required>

            <label>Role:</label>
            <select name="role">
                <option value="Admin">Admin</option>
                <option value="Employee" selected>Employee</option>
            </select>

            <label>Status:</label>
            <select name="status">
                <option value="Active" selected>Active</option>
                <option value="Inactive">Inactive</option>
            </select>

            <button type="submit">➕ Add User</button>
        </form>

        <button class="back-btn" onclick="window.location.href='manage_users.php'">⬅ Back to Manage Users</button>
    </div>
</body>
</html>