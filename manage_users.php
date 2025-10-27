<?php
session_start();
require_once "connection/config.php";


if (!isset($_SESSION['Role']) || $_SESSION['Role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}


$sql = "SELECT UserID, Username, FullName, Role, Status FROM users ORDER BY UserID ASC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background: #f0f2f5; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh;
        }
        .container {
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            width: 80%;
            max-width: 1000px;
            text-align: center;
        }
        h2 { 
            color: #333; 
            margin-bottom: 20px;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 20px; 
        }
        th, td { 
            border: 1px solid #ddd; 
            padding: 10px; 
            text-align: center; 
        }
        th { 
            background: #007BFF; 
            color: white; 
        }
        a.button {
            display: inline-block;
            padding: 8px 16px;
            margin: 2px;
            font-size: 14px;
            text-decoration: none;
            border-radius: 5px;
            transition: 0.3s;
        }
        a.edit { background: #17a2b8; color: white; }
        a.edit:hover { background: #117a8b; }
        a.activate { background: #28a745; color: white; }
        a.activate:hover { background: #218838; }
        a.deactivate { background: #dc3545; color: white; }
        a.deactivate:hover { background: #a71d2a; }
        a.delete { background: #6c0000; color: white; }
        a.delete:hover { background: #450000; }
        .add-btn {
            display: inline-block;
            margin-bottom: 15px;
            background: #007BFF;
            color: #fff;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
        }
        .add-btn:hover { background: #0056b3; }
        .back-btn {
            display: inline-block;
            margin-bottom: 15px;
            margin-left: 10px;
            background: #6c757d;
            color: #fff;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
        }
        .back-btn:hover { background: #5a6268; }
    </style>
</head>
<body>

    <div class="container">
        <h2>Manage Users</h2>
        <a href="add_user.php" class="add-btn">➕ Add User</a>
        <a href="admin_dashboard.php" class="back-btn">Back</a>

        <table>
            <tr>
                <th>UserID</th>
                <th>Username</th>
                <th>Full Name</th>
                <th>Role</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['UserID']; ?></td>
                        <td><?php echo $row['Username']; ?></td>
                        <td><?php echo $row['FullName']; ?></td>
                        <td><?php echo $row['Role']; ?></td>
                        <td><?php echo $row['Status']; ?></td>
                        <td>
                            <a href="edit_user.php?id=<?php echo $row['UserID']; ?>" class="button edit">✏ Edit</a>
                            <?php if ($row['Status'] === 'Active'): ?>
                                <a href="deactivate_user.php?id=<?php echo $row['UserID']; ?>" class="button deactivate">Deactivate</a>
                            <?php else: ?>
                                <a href="activate_user.php?id=<?php echo $row['UserID']; ?>" class="button activate">Activate</a>
                            <?php endif; ?>
                            <a href="delete_user.php?id=<?php echo $row['UserID']; ?>" 
                               class="button delete"
                               onclick="return confirm('Are you sure you want to delete this user?');">
                               🗑 Delete
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6">No users found.</td></tr>
            <?php endif; ?>
        </table>
    </div>

</body>
</html>