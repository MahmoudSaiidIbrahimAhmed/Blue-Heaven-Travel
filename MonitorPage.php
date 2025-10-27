<?php

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

session_start([
    'cookie_httponly' => true,
    'cookie_secure' => true,
    'cookie_samesite' => 'Strict'
]);


if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


if (!isset($_SESSION['session_id'])) {
    $_SESSION['session_id'] = bin2hex(random_bytes(16));
}
if (!isset($_SESSION['user_ip'])) {
    $_SESSION['user_ip'] = $_SERVER['REMOTE_ADDR'];
} elseif ($_SESSION['user_ip'] !== $_SERVER['REMOTE_ADDR']) {
    session_destroy();
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

define('MONITOR_PASSWORD', 'W8n?l#h06dkzd');


if (!isset($_SESSION['monitor_logged_in'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $login_error = 'Invalid CSRF token';
        } else {
            $password = $_POST['password'] ?? '';
            
            if ($password === MONITOR_PASSWORD) {
                $_SESSION['monitor_loggedin'] = true;
                $_SESSION['login_time'] = date('Y-m-d H:i:s');
                error_log("Successful login at " . $_SESSION['login_time']);
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
            } else {
                $login_error = 'Invalid password';
                error_log("Failed login attempt from IP: " . $_SERVER['REMOTE_ADDR']);
            }
        }
    }
    
    
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
        <meta http-equiv="Pragma" content="no-cache">
        <meta http-equiv="Expires" content="0">
        <title>Login - Audit Monitor</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
            }
            .login-container {
                background: white;
                padding: 40px;
                border-radius: 15px;
                box-shadow: 0 10px 40px rgba(0,0,0,0.3);
                width: 100%;
                max-width: 400px;
            }
            h2 {
                text-align: center;
                color: #333;
                margin-bottom: 30px;
                font-size: 28px;
            }
            .form-group {
                margin-bottom: 20px;
            }
            label {
                display: block;
                margin-bottom: 8px;
                color: #555;
                font-weight: 600;
            }
            input[type="password"] {
                width: 100%;
                padding: 12px 15px;
                border: 2px solid #ddd;
                border-radius: 8px;
                font-size: 16px;
            }
            input:focus {
                outline: none;
                border-color: #667eea;
                box-shadow: 0 0 5px rgba(102, 126, 234, 0.5);
            }
            button {
                width: 100%;
                padding: 14px;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                border: none;
                border-radius: 8px;
                font-size: 18px;
                font-weight: 600;
                cursor: pointer;
                transition: background 0.3s;
            }
            button:hover {
                background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
            }
            .error {
                background: #fee;
                color: #c33;
                padding: 12px;
                border-radius: 8px;
                margin-bottom: 20px;
                text-align: center;
            }
            .lock-icon {
                text-align: center;
                font-size: 60px;
                margin-bottom: 20px;
                color: #667eea;
            }
        </style>
    </head>
    <body>
        <div class="login-container">
            <div class="lock-icon">🔒</div>
            <h2>Audit Monitor Login</h2>
            <?php if (isset($login_error)): ?>
                <div class="error"><?php echo htmlspecialchars($login_error); ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required autofocus>
                </div>
                <button type="submit" name="login">Login</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}


if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}


require_once 'connection/config.php';


$conn->query("CREATE TABLE IF NOT EXISTS audit_delete_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_name VARCHAR(50) NOT NULL,
    record_id INT NOT NULL,
    record_data JSON NOT NULL,
    deleted_by VARCHAR(50) NOT NULL,
    deleted_at DATETIME NOT NULL,
    client_info TEXT,
    INDEX idx_table_name (table_name),
    INDEX idx_record_id (record_id),
    INDEX idx_deleted_by (deleted_by),
    INDEX idx_deleted_at (deleted_at)
)");

$conn->query("CREATE TABLE IF NOT EXISTS audit_update_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_name VARCHAR(50) NOT NULL,
    record_id INT NOT NULL,
    old_data JSON NOT NULL,
    new_data JSON NOT NULL,
    modified_by VARCHAR(50) NOT NULL,
    modified_at DATETIME NOT NULL,
    client_info TEXT,
    INDEX idx_table_name (table_name),
    INDEX idx_record_id (record_id),
    INDEX idx_modified_by (modified_by),
    INDEX idx_modified_at (modified_at)
    
)");


$multi_restore_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_selected'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $multi_restore_message = '<div class="alert alert-warning">⚠️ Invalid CSRF token</div>';
    } else {
        $selected_ids = isset($_POST['selected_ids']) ? $_POST['selected_ids'] : [];
        $selected_ids = array_filter($selected_ids, 'is_numeric');
        
        if (empty($selected_ids)) {
            $multi_restore_message = '<div class="alert alert-warning">⚠️ No records selected for restoration</div>';
        } else {
            $restored_count = 0;
            $failed_count = 0;
            $already_exists = [];
            $already_restored = [];
            
            foreach ($selected_ids as $audit_id) {
                
                $stmt = $conn->prepare("SELECT record_id, record_data, client_info FROM audit_delete_log WHERE id = ? AND table_name = 'bookings'");
                $stmt->bind_param('i', $audit_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $audit_record = $result->fetch_assoc();
                $stmt->close();
                
                if (!$audit_record) {
                    $failed_count++;
                    continue;
                }
                
                // Check if already restored
                if (strpos($audit_record['client_info'] ?? '', 'RESTORED') !== false) {
                    $already_restored[] = $audit_record['record_id'];
                    continue;
                }
                
                $booking_data = json_decode($audit_record['record_data'], true);
                $booking_id = $audit_record['record_id'];
                
                // Check if booking already exists
                $check_stmt = $conn->prepare("SELECT BookingID FROM bookings WHERE BookingID = ?");
                $check_stmt->bind_param('i', $booking_id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($check_result->num_rows > 0) {
                    $already_exists[] = $booking_id;
                    $check_stmt->close();
                    continue;
                }
                $check_stmt->close();
                
                // Start transaction
                $conn->begin_transaction();
                
                try {
                    // Disable foreign key checks
                    $conn->query("SET FOREIGN_KEY_CHECKS=0");
                    
                    // Get table structure
                    $structure_result = $conn->query("SHOW COLUMNS FROM bookings");
                    $table_columns = [];
                    while ($col = $structure_result->fetch_assoc()) {
                        $table_columns[] = $col['Field'];
                    }
                    
                    // Prepare data for insertion
                    $columns = [];
                    $values = [];
                    $placeholders = [];
                    $types = '';
                    
                    foreach ($table_columns as $col) {
                        if (array_key_exists($col, $booking_data)) {
                            $columns[] = "`$col`";
                            $val = $booking_data[$col];
                            
                            if (is_null($val)) {
                                $values[] = NULL;
                                $types .= 's';
                            } elseif (is_bool($val)) {
                                $values[] = $val ? 1 : 0;
                                $types .= 'i';
                            } elseif (is_int($val) || (is_string($val) && ctype_digit($val))) {
                                $values[] = (int)$val;
                                $types .= 'i';
                            } elseif (is_float($val) || (is_string($val) && is_numeric($val) && strpos($val, '.') !== false)) {
                                $values[] = (float)$val;
                                $types .= 'd';
                            } else {
                                $values[] = (string)$val;
                                $types .= 's';
                            }
                            $placeholders[] = '?';
                        }
                    }
                    
                    if (empty($columns)) {
                        throw new Exception("No valid columns found");
                    }
                    
                    $columns_str = implode(', ', $columns);
                    $placeholders_str = implode(', ', $placeholders);
                    
                    $insert_sql = "INSERT INTO bookings ($columns_str) VALUES ($placeholders_str)";
                    $insert_stmt = $conn->prepare($insert_sql);
                    
                    if (!$insert_stmt) {
                        throw new Exception("Prepare failed: " . $conn->error);
                    }
                    
                    if (!empty($values)) {
                        $refs = [];
                        foreach ($values as $key => $value) {
                            $refs[$key] = &$values[$key];
                        }
                        array_unshift($refs, $types);
                        call_user_func_array([$insert_stmt, 'bind_param'], $refs);
                    }
                    
                    if (!$insert_stmt->execute()) {
                        throw new Exception("Execute failed: " . $insert_stmt->error);
                    }
                    
                    $insert_stmt->close();
                    
                    
                    $conn->query("SET Forkey_check_checks=1");
                    
                    
                    $update_stmt = $conn->prepare("UPDATE audit_delete_log SET client_info = CONCAT(IFNULL(client_info, ''), '\n[RESTORED on ', NOW(), ']') WHERE id = ?");
                    $update_stmt->bind_param('i', $audit_id);
                    $update_stmt->execute();
                    $update_stmt->close();
                    
                    $conn->commit();
                    $restored_count++;
                    
                } catch (Exception $e) {
                    $conn->rollback();
                    $conn->query("SET FOREIGN_KEY_CHECKS=1");
                    $failed_count++;
                    error_log("Restore error for booking #$booking_id: " . $e->getMessage());
                }
            }
            
            // Build result message
            $messages = [];
            if ($restored_count > 0) {
                $messages[] = "✅ Successfully restored $restored_count booking(s)";
            }
            if (!empty($already_exists)) {
                $messages[] = "⚠️ Booking IDs already exist: " . implode(', ', $already_exists);
            }
            if (!empty($already_restored)) {
                $messages[] = "ℹ️ Already restored: " . implode(', ', $already_restored);
            }
            if ($failed_count > 0) {
                $messages[] = "❌ Failed to restore $failed_count booking(s)";
            }
            
            $alert_class = $restored_count > 0 ? 'alert-success' : 'alert-warning';
            $multi_restore_message = '<div class="alert ' . $alert_class . '">' . implode('<br>', $messages) . '</div>';
        }
    }
}


$multi_delete_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $multi_delete_message = '<div class="alert alert-warning">⚠️ Invalid CSRF token</div>';
    } else {
        $selected_ids = isset($_POST['selected_ids']) ? $_POST['selected_ids'] : [];
        $selected_ids = array_filter($selected_ids, 'is_numeric');
        
        if (empty($selected_ids)) {
            $multi_delete_message = '<div class="alert alert-warning">⚠️ No records selected for deletion</div>';
        } else {
            $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
            $check_stmt = $conn->prepare("SELECT id, client_info FROM audit_delete_log WHERE id IN ($placeholders) AND table_name = 'bookings'");
            $check_types = str_repeat('i', count($selected_ids));
            $check_stmt->bind_param($check_types, ...$selected_ids);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            $restored_ids = [];
            $valid_ids = [];
            while ($row = $check_result->fetch_assoc()) {
                if (strpos($row['client_info'] ?? '', 'RESTORED') !== false) {
                    $restored_ids[] = $row['id'];
                } else {
                    $valid_ids[] = $row['id'];
                }
            }
            $check_stmt->close();
            
            if (!empty($restored_ids)) {
                $multi_delete_message = '<div class="alert alert-warning">⚠️ Cannot delete restored records: ' . implode(', ', $restored_ids) . '</div>';
            } elseif (!empty($valid_ids)) {
                $placeholders = implode(',', array_fill(0, count($valid_ids), '?'));
                $delete_stmt = $conn->prepare("DELETE FROM audit_delete_log WHERE id IN ($placeholders)");
                $delete_types = str_repeat('i', count($valid_ids));
                $delete_stmt->bind_param($delete_types, ...$valid_ids);
                
                if ($delete_stmt->execute()) {
                    $multi_delete_message = '<div class="alert alert-success">✅ Successfully deleted ' . count($valid_ids) . ' audit record(s)</div>';
                    error_log("Deleted audit records IDs: " . implode(', ', $valid_ids));
                } else {
                    $multi_delete_message = '<div class="alert alert-warning">⚠️ Error deleting records: ' . $delete_stmt->error . '</div>';
                }
                $delete_stmt->close();
            }
        }
    }
}

// SINGLE RESTORE FUNCTIONALITY
$restore_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_booking'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $restore_message = '<div class="alert alert-warning">⚠️ Invalid CSRF token</div>';
    } else {
        $audit_id = filter_var($_POST['audit_id'], FILTER_VALIDATE_INT);
        if (!$audit_id) {
            $restore_message = '<div class="alert alert-warning">⚠️ Invalid audit ID</div>';
        } else {
            // Get deleted booking data
            $stmt = $conn->prepare("SELECT record_id, record_data, client_info FROM audit_delete_log WHERE id = ? AND table_name = 'bookings'");
            $stmt->bind_param('i', $audit_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $audit_record = $result->fetch_assoc();
            $stmt->close();
            
            if ($audit_record) {
                // Check if already restored
                if (strpos($audit_record['client_info'] ?? '', 'RESTORED') !== false) {
                    $restore_message = '<div class="alert alert-warning">⚠️ This booking has already been restored</div>';
                } else {
                    $booking_data = json_decode($audit_record['record_data'], true);
                    $booking_id = $audit_record['record_id'];
                    
                    // Check if booking already exists
                    $check_stmt = $conn->prepare("SELECT BookingID FROM bookings WHERE BookingID = ?");
                    $check_stmt->bind_param('i', $booking_id);
                    $check_stmt->execute();
                    $check_result = $check_stmt->get_result();
                    
                    if ($check_result->num_rows > 0) {
                        $restore_message = '<div class="alert alert-warning">⚠️ Booking ID #' . $booking_id . ' already exists in the database</div>';
                    } else {
                        // Start transaction
                        $conn->begin_transaction();
                        
                        try {
                            // Disable foreign key checks
                            $conn->query("SET FOREIGN_KEY_CHECKS=0");
                            
                            // Get table structure
                            $structure_result = $conn->query("SHOW COLUMNS FROM bookings");
                            $table_columns = [];
                            while ($col = $structure_result->fetch_assoc()) {
                                $table_columns[] = $col['Field'];
                            }
                            
                            // Prepare data for insertion
                            $columns = [];
                            $values = [];
                            $placeholders = [];
                            $types = '';
                            
                            foreach ($table_columns as $col) {
                                if (array_key_exists($col, $booking_data)) {
                                    $columns[] = "`$col`";
                                    $val = $booking_data[$col];
                                    
                                    if (is_null($val)) {
                                        $values[] = NULL;
                                        $types .= 's';
                                    } elseif (is_bool($val)) {
                                        $values[] = $val ? 1 : 0;
                                        $types .= 'i';
                                    } elseif (is_int($val) || (is_string($val) && ctype_digit($val))) {
                                        $values[] = (int)$val;
                                        $types .= 'i';
                                    } elseif (is_float($val) || (is_string($val) && is_numeric($val) && strpos($val, '.') !== false)) {
                                        $values[] = (float)$val;
                                        $types .= 'd';
                                    } else {
                                        $values[] = (string)$val;
                                        $types .= 's';
                                    }
                                    $placeholders[] = '?';
                                }
                            }
                            
                            if (empty($columns)) {
                                throw new Exception("No valid columns found");
                            }
                            
                            $columns_str = implode(', ', $columns);
                            $placeholders_str = implode(', ', $placeholders);
                            
                            $insert_sql = "INSERT INTO bookings ($columns_str) VALUES ($placeholders_str)";
                            $insert_stmt = $conn->prepare($insert_sql);
                            
                            if (!$insert_stmt) {
                                throw new Exception("Prepare failed: " . $conn->error);
                            }
                            
                            if (!empty($values)) {
                                $refs = [];
                                foreach ($values as $key => $value) {
                                    $refs[$key] = &$values[$key];
                                }
                                array_unshift($refs, $types);
                                call_user_func_array([$insert_stmt, 'bind_param'], $refs);
                            }
                            
                            if (!$insert_stmt->execute()) {
                                throw new Exception("Execute failed: " . $insert_stmt->error);
                            }
                            
                            $insert_stmt->close();
                            
                            // Re-enable foreign key checks
                            $conn->query("SET FOREIGN_KEY_CHECKS=1");
                            
                            // Mark as restored in audit log
                            $update_stmt = $conn->prepare("UPDATE audit_delete_log SET client_info = CONCAT(IFNULL(client_info, ''), '\n[RESTORED on ', NOW(), ']') WHERE id = ?");
                            $update_stmt->bind_param('i', $audit_id);
                            $update_stmt->execute();
                            $update_stmt->close();
                            
                            $conn->commit();
                            
                            $restore_message = '<div class="alert alert-success">✅ Booking ID #' . $booking_id . ' has been successfully restored!</div>';
                            error_log("SUCCESS: Booking ID #$booking_id restored");
                            
                        } catch (Exception $e) {
                            $conn->rollback();
                            $conn->query("SET FOREIGN_KEY_CHECKS=1");
                            $restore_message = '<div class="alert alert-warning">⚠️ Restore Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
                            error_log("RESTORE ERROR: " . $e->getMessage());
                        }
                    }
                    $check_stmt->close();
                }
            } else {
                $restore_message = '<div class="alert alert-warning">⚠️ Audit record not found</div>';
            }
        }
    }
}

// SINGLE DELETE FUNCTIONALITY
$delete_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_audit'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $delete_message = '<div class="alert alert-warning">⚠️ Invalid CSRF token</div>';
    } else {
        $audit_id = filter_var($_POST['audit_id'], FILTER_VALIDATE_INT);
        if (!$audit_id) {
            $delete_message = '<div class="alert alert-warning">⚠️ Invalid audit ID</div>';
        } else {
            $check_stmt = $conn->prepare("SELECT client_info FROM audit_delete_log WHERE id = ? AND table_name = 'bookings'");
            $check_stmt->bind_param('i', $audit_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $audit_record = $check_result->fetch_assoc();
            
            if ($audit_record) {
                $isRestored = strpos($audit_record['client_info'] ?? '', 'RESTORED') !== false;
                if ($isRestored) {
                    $delete_message = '<div class="alert alert-warning">⚠️ Cannot delete restored audit record</div>';
                } else {
                    $delete_stmt = $conn->prepare("DELETE FROM audit_delete_log WHERE id = ?");
                    $delete_stmt->bind_param('i', $audit_id);
                    if ($delete_stmt->execute()) {
                        $delete_message = '<div class="alert alert-success">✅ Audit record successfully deleted!</div>';
                        error_log("Audit record ID #$audit_id deleted");
                    } else {
                        $delete_message = '<div class="alert alert-warning">⚠️ Error: ' . $delete_stmt->error . '</div>';
                    }
                    $delete_stmt->close();
                }
            } else {
                $delete_message = '<div class="alert alert-warning">⚠️ Audit record not found</div>';
            }
            $check_stmt->close();
        }
    }
}

// Handle filters
$tab = $_GET['tab'] ?? 'deletes';
$filter_date_from = filter_var($_GET['filter_date_from'] ?? '', FILTER_SANITIZE_STRING);
$filter_date_to = filter_var($_GET['filter_date_to'] ?? '', FILTER_SANITIZE_STRING);
$filter_booking_id = filter_var($_GET['filter_booking_id'] ?? '', FILTER_VALIDATE_INT) ?: '';
$filter_user = filter_var($_GET['filter_user'] ?? '', FILTER_SANITIZE_STRING);
$auto_refresh = isset($_GET['auto_refresh']) ? 1 : 0;
$limit = filter_var($_GET['limit'] ?? 50, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 50;
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;

// Validate limit
$allowed_limits = [10, 50, 100, 200, 500];
if (!in_array($limit, $allowed_limits)) {
    $limit = 50;
}

// Calculate offset
$offset = ($page - 1) * $limit;

// Date validation function
function isValidDate($date) {
    if (empty($date)) return true;
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

// Build query
$where_conditions = ["table_name = 'bookings'"];
$params = [];
$types = '';

if ($filter_date_from && isValidDate($filter_date_from)) {
    $where_conditions[] = "DATE(" . ($tab === 'deletes' ? 'deleted_at' : 'modified_at') . ") >= ?";
    $params[] = $filter_date_from;
    $types .= 's';
}
if ($filter_date_to && isValidDate($filter_date_to)) {
    $where_conditions[] = "DATE(" . ($tab === 'deletes' ? 'deleted_at' : 'modified_at') . ") <= ?";
    $params[] = $filter_date_to;
    $types .= 's';
}
if ($filter_booking_id) {
    $where_conditions[] = "record_id = ?";
    $params[] = $filter_booking_id;
    $types .= 'i';
}
if ($filter_user) {
    $where_conditions[] = ($tab === 'deletes' ? 'deleted_by' : 'modified_by') . " = ?";
    $params[] = $filter_user;
    $types .= 's';
}

$where_sql = implode(' AND ', $where_conditions);

// Get total records
$total_query = "SELECT COUNT(*) as total FROM " . ($tab === 'deletes' ? 'audit_delete_log' : 'audit_update_log') . " WHERE $where_sql";
$total_stmt = $conn->prepare($total_query);
if (!empty($params)) {
    $total_stmt->bind_param($types, ...$params);
}
$total_stmt->execute();
$total_result = $total_stmt->get_result();
$total_records = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);
$total_stmt->close();

// Get records
$sql = "SELECT * FROM " . ($tab === 'deletes' ? 'audit_delete_log' : 'audit_update_log') . " WHERE $where_sql ORDER BY id DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$records = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get unique users
$users_query = "SELECT DISTINCT " . ($tab === 'deletes' ? 'deleted_by' : 'modified_by') . " FROM " . ($tab === 'deletes' ? 'audit_delete_log' : 'audit_update_log') . " WHERE table_name = 'bookings' ORDER BY " . ($tab === 'deletes' ? 'deleted_by' : 'modified_by');
$users_result = $conn->query($users_query);
$unique_users = $users_result->fetch_all(MYSQLI_ASSOC);

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total_records,
    COUNT(DISTINCT DATE(" . ($tab === 'deletes' ? 'deleted_at' : 'modified_at') . ")) as days_with_records,
    COUNT(DISTINCT " . ($tab === 'deletes' ? 'deleted_by' : 'modified_by') . ") as unique_users,
    MAX(" . ($tab === 'deletes' ? 'deleted_at' : 'modified_at') . ") as last_record
FROM " . ($tab === 'deletes' ? 'audit_delete_log' : 'audit_update_log') . " 
WHERE table_name = 'bookings'";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <title>Bookings Audit Monitor</title>
    <?php if ($auto_refresh): ?>
    <meta http-equiv="refresh" content="30">
    <?php endif; ?>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            padding: 20px;
        }
        .container { max-width: 1400px; margin: 0 auto; }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 { font-size: 32px; }
        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 10px 20px;
            border: 2px solid white;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.3s;
        }
        .logout-btn:hover { background: rgba(255,255,255,0.3); }
        .tabs {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        .tab {
            padding: 10px 20px;
            background: #e0e7ff;
            color: #667eea;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.3s;
        }
        .tab.active {
            background: #667eea;
            color: white;
        }
        .tab:hover { background: #c7d2fe; }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 4px solid #667eea;
        }
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .stat-card .value {
            font-size: 32px;
            font-weight: 700;
            color: #333;
        }
        .filters {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
        }
        input[type="date"], input[type="number"], select {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.5);
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            transition: background 0.3s;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover { background: #5a6fd8; }
        .btn-secondary {
            background: #e0e7ff;
            color: #667eea;
        }
        .btn-secondary:hover { background: #c7d2fe; }
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        .btn-danger:hover { background: #c82333; }
        .btn-success {
            background: #10b981;
            color: white;
        }
        .btn-success:hover { background: #059669; }
        .section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .section h2 {
            margin-bottom: 20px;
            color: #333;
        }
        .action-buttons {
            margin-bottom: 15px;
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background: #f8f9fa;
            font-weight: 600;
        }
        tr:hover { background: #f8f9fa; }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-danger {
            background: #fee;
            color: #c33;
        }
        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }
        .badge-success {
            background: #d1f2eb;
            color: #0f5132;
        }
        .details-btn {
            background: #667eea;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            margin-right: 5px;
        }
        .details-btn:hover { background: #5a6fd8; }
        .restore-btn {
            background: #10b981;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            margin-right: 5px;
        }
        .restore-btn:hover { background: #059669; }
        .delete-btn {
            background: #dc3545;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }
        .delete-btn:hover { background: #c82333; }
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .alert-success {
            background: #d1f2eb;
            color: #0f5132;
            border: 1px solid #badbcc;
        }
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 800px;
            max-height: 80vh;
            overflow-y: auto;
        }
        .modal-close {
            background: #e0e7ff;
            color: #667eea;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            float: right;
        }
        .modal-close:hover { background: #c7d2fe; }
        .json-view {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            overflow-x: auto;
            font-family: monospace;
            font-size: 13px;
        }
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }
        .pagination a {
            padding: 8px 16px;
            border: 2px solid #ddd;
            border-radius: 6px;
            text-decoration: none;
            color: #667eea;
            font-weight: 600;
        }
        .pagination a.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        .pagination a:hover { background: #e0e7ff; }
        .pagination a.disabled {
            color: #ccc;
            cursor: not-allowed;
            pointer-events: none;
        }
        .select-all-checkbox { 
            cursor: pointer;
            width: 16px;
            height: 16px;
        }
        .record-checkbox {
            cursor: pointer;
            width: 16px;
            height: 16px;
        }
        #selectedCount {
            color: #667eea;
            font-weight: 600;
            padding: 8px 12px;
            background: #e0e7ff;
            border-radius: 6px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔍 Bookings Audit Monitor</h1>
            <a href="?logout" class="logout-btn">Logout</a>
        </div>

        <div class="tabs">
            <a href="?tab=deletes&limit=<?php echo $limit; ?>" class="tab <?php echo $tab === 'deletes' ? 'active' : ''; ?>">Deleted Bookings</a>
            <a href="?tab=updates&limit=<?php echo $limit; ?>" class="tab <?php echo $tab === 'updates' ? 'active' : ''; ?>">Updated Bookings</a>
        </div>

        <?php if ($multi_restore_message): ?>
            <?php echo $multi_restore_message; ?>
        <?php endif; ?>
        <?php if ($multi_delete_message): ?>
            <?php echo $multi_delete_message; ?>
        <?php endif; ?>
        <?php if ($restore_message): ?>
            <?php echo $restore_message; ?>
        <?php endif; ?>
        <?php if ($delete_message): ?>
            <?php echo $delete_message; ?>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total <?php echo $tab === 'deletes' ? 'Deletes' : 'Updates'; ?></h3>
                <div class="value"><?php echo number_format($stats['total_records'] ?? 0); ?></div>
            </div>
            <div class="stat-card">
                <h3>Days with <?php echo $tab === 'deletes' ? 'Deletes' : 'Updates'; ?></h3>
                <div class="value"><?php echo $stats['days_with_records'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <h3>Unique Users</h3>
                <div class="value"><?php echo $stats['unique_users'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <h3>Last <?php echo $tab === 'deletes' ? 'Delete' : 'Update'; ?></h3>
                <div class="value" style="font-size: 16px;">
                    <?php 
                    if ($stats['last_record']) {
                        $diff = time() - strtotime($stats['last_record']);
                        if ($diff < 60) echo $diff . 's ago';
                        elseif ($diff < 3600) echo floor($diff/60) . 'm ago';
                        elseif ($diff < 86400) echo floor($diff/3600) . 'h ago';
                        else echo floor($diff/86400) . 'd ago';
                    } else {
                        echo 'N/A';
                    }
                    ?>
                </div>
            </div>
        </div>

        <div class="filters">
            <h3>🔎 Filters</h3>
            <form method="GET">
                <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab); ?>">
                <div class="filter-row">
                    <div class="form-group">
                        <label>Date From</label>
                        <input type="date" name="filter_date_from" value="<?php echo htmlspecialchars($filter_date_from); ?>">
                    </div>
                    <div class="form-group">
                        <label>Date To</label>
                        <input type="date" name="filter_date_to" value="<?php echo htmlspecialchars($filter_date_to); ?>">
                    </div>
                    <div class="form-group">
                        <label>Booking ID</label>
                        <input type="number" name="filter_booking_id" value="<?php echo htmlspecialchars($filter_booking_id); ?>">
                    </div>
                    <div class="form-group">
                        <label>User</label>
                        <select name="filter_user">
                            <option value="">All Users</option>
                            <?php foreach ($unique_users as $user): ?>
                                <option value="<?php echo htmlspecialchars($user[$tab === 'deletes' ? 'deleted_by' : 'modified_by']); ?>" <?php echo $filter_user === $user[$tab === 'deletes' ? 'deleted_by' : 'modified_by'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user[$tab === 'deletes' ? 'deleted_by' : 'modified_by']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Limit</label>
                        <select name="limit">
                            <option value="10" <?php echo $limit == 10 ? 'selected' : ''; ?>>10</option>
                            <option value="50" <?php echo $limit == 50 ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo $limit == 100 ? 'selected' : ''; ?>>100</option>
                            <option value="200" <?php echo $limit == 200 ? 'selected' : ''; ?>>200</option>
                            <option value="500" <?php echo $limit == 500 ? 'selected' : ''; ?>>500</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Auto Refresh (30s)</label>
                        <input type="checkbox" name="auto_refresh" value="1" <?php echo $auto_refresh ? 'checked' : ''; ?>>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">Apply Filters</button>
                    </div>
                    <div class="form-group">
                        <a href="?tab=<?php echo htmlspecialchars($tab); ?>&limit=<?php echo $limit; ?>" class="btn btn-secondary">Clear Filters</a>
                    </div>
                </div>
            </form>
        </div>

        <div class="section">
            <h2><?php echo $tab === 'deletes' ? '🗑️ Deleted Bookings' : '📝 Updated Bookings'; ?> (<?php echo number_format($total_records); ?> records)</h2>
            <?php if ($tab === 'deletes' && !empty($records)): ?>
                <form method="POST" id="bulkActionForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="action-buttons">
                        <button type="submit" name="restore_selected" class="btn btn-success" onclick="return confirm('Are you sure you want to restore the selected bookings?');">
                            ↺ Restore Selected
                        </button>
                        <button type="submit" name="delete_selected" class="btn btn-danger" onclick="return confirm('Are you sure you want to permanently delete the selected audit records?');">
                            🗑️ Delete Selected
                        </button>
                        <div id="selectedCount">0 selected</div>
                    </div>
            <?php endif; ?>
            
            <?php if (empty($records)): ?>
                <p style="text-align: center; padding: 40px; color: #999;">No records found</p>
            <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <?php if ($tab === 'deletes'): ?>
                                    <th><input type="checkbox" class="select-all-checkbox" id="selectAll"> All</th>
                                <?php endif; ?>
                                <th>Audit ID</th>
                                <th>Booking ID</th>
                                <th><?php echo $tab === 'deletes' ? 'Deleted' : 'Modified'; ?> At</th>
                                <th><?php echo $tab === 'deletes' ? 'Deleted' : 'Modified'; ?> By</th>
                                <?php if ($tab === 'deletes'): ?>
                                    <th>Status</th>
                                <?php endif; ?>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $record): ?>
                                <?php 
                                if ($tab === 'deletes') {
                                    $isRestored = strpos($record['client_info'] ?? '', 'RESTORED') !== false;
                                }
                                ?>
                                <tr>
                                    <?php if ($tab === 'deletes'): ?>
                                        <td>
                                            <?php if (!$isRestored): ?>
                                                <input type="checkbox" name="selected_ids[]" value="<?php echo $record['id']; ?>" class="record-checkbox">
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                    <td><?php echo $record['id']; ?></td>
                                    <td><span class="badge badge-info">#<?php echo $record['record_id']; ?></span></td>
                                    <td><?php echo date('Y-m-d H:i:s', strtotime($record[$tab === 'deletes' ? 'deleted_at' : 'modified_at'])); ?></td>
                                    <td><?php echo htmlspecialchars($record[$tab === 'deletes' ? 'deleted_by' : 'modified_by']); ?></td>
                                    <?php if ($tab === 'deletes'): ?>
                                        <td>
                                            <?php if ($isRestored): ?>
                                                <span class="badge badge-success">✓ Restored</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Deleted</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                    <td>
                                        <button class="details-btn" onclick='showDetails(<?php echo json_encode($record, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>, "<?php echo $tab; ?>")'>
                                            View Details
                                        </button>
                                        <?php if ($tab === 'deletes' && !$isRestored): ?>
                                            <button class="restore-btn" onclick='openRestoreModal(<?php echo $record['id']; ?>, <?php echo $record['record_id']; ?>)'>
                                                ↺ Restore
                                            </button>
                                            <button class="delete-btn" onclick='openDeleteModal(<?php echo $record['id']; ?>, <?php echo $record['record_id']; ?>)'>
                                                🗑️ Delete
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php if ($tab === 'deletes'): ?>
                </form>
                <?php endif; ?>
                
                <div class="pagination">
                    <?php
                    $base_url = $_SERVER['PHP_SELF'] . '?' . http_build_query([
                        'tab' => $tab,
                        'filter_date_from' => $filter_date_from,
                        'filter_date_to' => $filter_date_to,
                        'filter_booking_id' => $filter_booking_id,
                        'filter_user' => $filter_user,
                        'limit' => $limit,
                        'auto_refresh' => $auto_refresh
                    ]);
                    ?>
                    <a href="<?php echo $base_url . '&page=' . max(1, $page - 1); ?>" class="<?php echo $page <= 1 ? 'disabled' : ''; ?>">Previous</a>
                    
                    <?php
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    
                    if ($start_page > 1): ?>
                        <a href="<?php echo $base_url . '&page=1'; ?>">1</a>
                        <?php if ($start_page > 2): ?>
                            <span style="padding: 8px;">...</span>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                        <a href="<?php echo $base_url . '&page=' . $i; ?>" class="<?php echo $page == $i ? 'active' : ''; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                    
                    <?php if ($end_page < $total_pages): ?>
                        <?php if ($end_page < $total_pages - 1): ?>
                            <span style="padding: 8px;">...</span>
                        <?php endif; ?>
                        <a href="<?php echo $base_url . '&page=' . $total_pages; ?>"><?php echo $total_pages; ?></a>
                    <?php endif; ?>
                    
                    <a href="<?php echo $base_url . '&page=' . min($total_pages, $page + 1); ?>" class="<?php echo $page >= $total_pages ? 'disabled' : ''; ?>">Next</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Details Modal -->
    <div id="detailsModal" class="modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeModal()">Close</button>
            <h2>Booking Details</h2>
            <div id="modalBody"></div>
        </div>
    </div>

    <!-- Restore Modal -->
    <div id="restoreModal" class="modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeRestoreModal()">Close</button>
            <h2>Confirm Restore</h2>
            <p id="restoreMessage"></p>
            <form method="POST" id="restoreForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="audit_id" id="restoreAuditId">
                <button type="submit" name="restore_booking" class="btn btn-success">Confirm Restore</button>
                <button type="button" class="btn btn-secondary" onclick="closeRestoreModal()">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Delete Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeDeleteModal()">Close</button>
            <h2>Confirm Delete</h2>
            <p id="deleteMessage"></p>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="audit_id" id="deleteAuditId">
                <button type="submit" name="delete_audit" class="btn btn-danger">Confirm Delete</button>
                <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        // Select All Functionality
        document.getElementById('selectAll')?.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.record-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateSelectedCount();
        });

        // Update selected count when individual checkboxes change
        document.querySelectorAll('.record-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', updateSelectedCount);
        });

        function updateSelectedCount() {
            const checked = document.querySelectorAll('.record-checkbox:checked').length;
            const countElement = document.getElementById('selectedCount');
            if (countElement) {
                countElement.textContent = checked + ' selected';
            }
            
            // Update "Select All" checkbox state
            const selectAllCheckbox = document.getElementById('selectAll');
            const allCheckboxes = document.querySelectorAll('.record-checkbox');
            if (selectAllCheckbox && allCheckboxes.length > 0) {
                selectAllCheckbox.checked = checked === allCheckboxes.length;
            }
        }

        function showDetails(record, tab) {
            const modal = document.getElementById('detailsModal');
            const modalBody = document.getElementById('modalBody');
            
            let html = '<div style="margin: 20px 0;">';
            html += '<p><strong>Audit ID:</strong> ' + record.id + '</p>';
            html += '<p><strong>Booking ID:</strong> #' + record.record_id + '</p>';
            html += '<p><strong>' + (tab === 'deletes' ? 'Deleted' : 'Modified') + ' At:</strong> ' + (tab === 'deletes' ? record.deleted_at : record.modified_at) + '</p>';
            html += '<p><strong>' + (tab === 'deletes' ? 'Deleted' : 'Modified') + ' By:</strong> ' + (tab === 'deletes' ? record.deleted_by : record.modified_by) + '</p>';
            html += '</div>';
            
            if (tab === 'deletes') {
                let bookingData = JSON.parse(record.record_data);
                html += '<h3>Booking Data:</h3>';
                html += '<div class="json-view"><pre>' + JSON.stringify(bookingData, null, 2) + '</pre></div>';
                
                if (record.client_info) {
                    html += '<h3>Additional Info:</h3>';
                    html += '<div class="json-view"><pre>' + record.client_info + '</pre></div>';
                }
            } else {
                let oldData = JSON.parse(record.old_data);
                let newData = JSON.parse(record.new_data);
                html += '<h3>Old Data:</h3>';
                html += '<div class="json-view"><pre>' + JSON.stringify(oldData, null, 2) + '</pre></div>';
                html += '<h3>New Data:</h3>';
                html += '<div class="json-view"><pre>' + JSON.stringify(newData, null, 2) + '</pre></div>';
            }
            
            modalBody.innerHTML = html;
            modal.classList.add('active');
        }
        
        function openRestoreModal(auditId, bookingId) {
            const modal = document.getElementById('restoreModal');
            const message = document.getElementById('restoreMessage');
            const auditIdInput = document.getElementById('restoreAuditId');
            
            message.innerText = `Are you sure you want to restore Booking ID #${bookingId}? This will insert the booking back into the database.`;
            auditIdInput.value = auditId;
            modal.classList.add('active');
        }
        
        function openDeleteModal(auditId, bookingId) {
            const modal = document.getElementById('deleteModal');
            const message = document.getElementById('deleteMessage');
            const auditIdInput = document.getElementById('deleteAuditId');
            
            message.innerText = `Are you sure you want to permanently delete Audit ID #${auditId} (Booking ID #${bookingId})? This action cannot be undone.`;
            auditIdInput.value = auditId;
            modal.classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('detailsModal').classList.remove('active');
        }
        
        function closeRestoreModal() {
            document.getElementById('restoreModal').classList.remove('active');
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
        }

        // Close modals when clicking outside
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });

        // Initialize count on page load
        updateSelectedCount();
    </script>
</body>
</html>