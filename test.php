<?php
session_start();

// ========================================================================
// SECURITY: Mandatory user authentication - NO DEFAULT ID
// ========================================================================
// Check multiple possible session variable names
$current_user_id = null;

if (isset($_SESSION['user_id'])) {
    $current_user_id = $_SESSION['user_id'];
} elseif (isset($_SESSION['UserID'])) {
    $current_user_id = $_SESSION['UserID'];
} elseif (isset($_SESSION['id'])) {
    $current_user_id = $_SESSION['id'];
} elseif (isset($_SESSION['user'])) {
    $current_user_id = $_SESSION['user'];
}

// DEBUG: Uncomment these lines to see what's in your session
// echo "<pre>SESSION DEBUG: ";
// print_r($_SESSION);
// echo "</pre>";
// die();

if (!$current_user_id) {
    // Session is not set - redirect to login
    header("Location: login.php");
    exit;
}
require_once 'connection/config.php'; 

if (!isset($conn) || $conn->connect_error) {
    die("Database connection failed. Please check 'connection/config.php'.");
}

// ========================================================================
// SECURITY FUNCTIONS - CSRF Protection
// ========================================================================
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ========================================================================
// SAFE STRING SANITIZATION - PHP 8.1+ Compatible
// ========================================================================
function sanitizeString($input) {
    if ($input === null || $input === '') {
        return null;
    }
    // Remove all HTML tags and encode special characters
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

// ========================================================================
// PERMISSION CHECK FUNCTION - Now checks user role
// ========================================================================
function canDeleteBooking($userId, $conn) {
    $stmt = $conn->prepare("SELECT UserID, Role FROM users WHERE UserID = ? AND Role IN ('admin', 'manager') LIMIT 1");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $hasPermission = ($result->num_rows > 0);
    $stmt->close();
    return $hasPermission;
}

// ========================================================================
// DELETION LOGGING FUNCTION - Enhanced with UserAgent
// ========================================================================
function logDeletion($conn, $tableName, $recordId, $recordData, $deletedBy, $reason = null) {
    try {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $dataJson = json_encode($recordData, JSON_UNESCAPED_UNICODE);
        
        $createTableSQL = "CREATE TABLE IF NOT EXISTS deletion_log (
            LogID INT AUTO_INCREMENT PRIMARY KEY,
            TableName VARCHAR(50) NOT NULL,
            RecordID INT NOT NULL,
            RecordData TEXT,
            DeletedBy INT NOT NULL,
            DeletedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            DeleteReason VARCHAR(255),
            IPAddress VARCHAR(45),
            UserAgent TEXT,
            INDEX idx_table_record (TableName, RecordID),
            INDEX idx_deleted_by (DeletedBy),
            INDEX idx_deleted_at (DeletedAt)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        $conn->query($createTableSQL);
        
        $stmt = $conn->prepare("INSERT INTO deletion_log 
            (TableName, RecordID, RecordData, DeletedBy, DeleteReason, IPAddress, UserAgent) 
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->bind_param("sisssss", $tableName, $recordId, $dataJson, $deletedBy, $reason, $ipAddress, $userAgent);
        $stmt->execute();
        $stmt->close();
        
        return true;
    } catch (Exception $e) {
        error_log("Deletion log error: " . $e->getMessage());
        return false;
    }
}

// ========================================================================
// CHECK IF BOOKING EXISTS
// ========================================================================
function canDeleteBookingRecord($conn, $bookingId) {
    $stmt = $conn->prepare("SELECT BookingID FROM bookings WHERE BookingID = ?");
    $stmt->bind_param("i", $bookingId);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = ($result->num_rows > 0);
    $stmt->close();
    return $exists;
}

// ========================================================================
// PREVENT DUPLICATE DELETIONS
// ========================================================================
function isDuplicateDeletion($bookingId) {
    if (isset($_SESSION['last_delete_id']) && 
        $_SESSION['last_delete_id'] == $bookingId &&
        isset($_SESSION['last_delete_time']) &&
        (time() - $_SESSION['last_delete_time']) < 5) {
        return true;
    }
    return false;
}

$csrf_token = generateCSRFToken();

$message = "";
$messageType = "";
$recordsPerPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
$currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($currentPage - 1) * $recordsPerPage;
$showResults = false;
$searchResults = [];
$totalRecords = 0;
$totalPages = 0;

// Check if UpdatedAt and UpdatedBy columns exist
$hasUpdatedAt = false;
$hasUpdatedBy = false;
try {
    $result = $conn->query("SHOW COLUMNS FROM bookings LIKE 'UpdatedAt'");
    $hasUpdatedAt = ($result && $result->num_rows > 0);
    $result = $conn->query("SHOW COLUMNS FROM bookings LIKE 'UpdatedBy'");
    $hasUpdatedBy = ($result && $result->num_rows > 0);
} catch (Exception $e) {}

function fetchData($conn, $query) {
    $data = [];
    $result = $conn->query($query);
    if ($result) { 
        while ($row = $result->fetch_assoc()) { 
            $data[] = $row;
        } 
    }
    return $data;
}

// Fetch dropdown data
$clients = fetchData($conn, "SELECT ClientID, FullName, RefNo FROM clients ORDER BY FullName ASC");
$hotels = fetchData($conn, "SELECT idHotel, HotelName FROM hotel ORDER BY HotelName ASC");
$roomTypes = fetchData($conn, "SELECT RoomTypeID, RoomTypeName FROM room_types ORDER BY RoomTypeName ASC");
$bookedInLocations = fetchData($conn, "SELECT BookedInID, Description FROM booked_in ORDER BY Description ASC");
$activities = fetchData($conn, "SELECT ActivityID, ActivityName FROM activities ORDER BY ActivityName ASC");
$trips = fetchData($conn, "SELECT TripID, TripName FROM trips ORDER BY TripName ASC");
$airlines = fetchData($conn, "SELECT AirlineID, AirlineName FROM airlines ORDER BY AirlineName ASC");
$currencies = fetchData($conn, "SELECT CurrencyID, CurrencyCode FROM currencies ORDER BY CurrencyCode ASC");
$paymentMethods = fetchData($conn, "SELECT PaymentMethodID, MethodName FROM payment_methods ORDER BY MethodName ASC");
$paidStatus = fetchData($conn, "SELECT PaidStatusID, StatusName FROM paid_status ORDER BY StatusName ASC");

function convertTo24Hour($hour, $minute, $ampm) {
    if (empty($hour) || empty($minute) || empty($ampm)) return null;
    $hour = (int)$hour;
    $minute = (int)$minute;
    if ($ampm === 'PM' && $hour !== 12) {
        $hour += 12;
    } elseif ($ampm === 'AM' && $hour === 12) {
        $hour = 0;
    }
    return sprintf("%02d:%02d:00", $hour, $minute);
}

// =========================================================================
// Handle Update Request (POST)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_booking'])) {
    try {
        if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
            throw new Exception("Invalid security token");
        }

        $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
        $clientId = filter_input(INPUT_POST, 'client_id', FILTER_VALIDATE_INT);
        $hotelId = filter_input(INPUT_POST, 'hotel_id', FILTER_VALIDATE_INT) ?: null;
        $fromDate = !empty($_POST['from_date']) ? $_POST['from_date'] : null;
        $toDate = !empty($_POST['to_date']) ? $_POST['to_date'] : null;
        $roomTypeId = filter_input(INPUT_POST, 'room_type_id', FILTER_VALIDATE_INT) ?: null;
        $roomNumber = sanitizeString($_POST['room_number'] ?? null);
        $bookedInId = filter_input(INPUT_POST, 'booked_in_id', FILTER_VALIDATE_INT) ?: null;
        $activityId = filter_input(INPUT_POST, 'activity_id', FILTER_VALIDATE_INT) ?: null;
        $activityDate = !empty($_POST['activity_date']) ? $_POST['activity_date'] : null;
        
        $pickupTimeInput = isset($_POST['pickup_time']) ? trim($_POST['pickup_time']) : '';
        $dropOffTimeInput = isset($_POST['dropoff_time']) ? trim($_POST['dropoff_time']) : '';
        
        $pickupTime = null;
        $dropOffTime = null;
        
        if (!empty($pickupTimeInput) && $pickupTimeInput !== '00:00') {
            $pickupTime = $pickupTimeInput . ':00';
        }
        
        if (!empty($dropOffTimeInput) && $dropOffTimeInput !== '00:00') {
            $dropOffTime = $dropOffTimeInput . ':00';
        }
        
        $tripId = filter_input(INPUT_POST, 'trip_id', FILTER_VALIDATE_INT) ?: null;
        $tripDate = !empty($_POST['trip_date']) ? $_POST['trip_date'] : null;

        $departure = convertTo24Hour(
            $_POST['departure_hour'] ?? '', 
            $_POST['departure_minute'] ?? '', 
            $_POST['departure_ampm'] ?? ''
        );
        $arrival = convertTo24Hour(
            $_POST['arrival_hour'] ?? '', 
            $_POST['arrival_minute'] ?? '', 
            $_POST['arrival_ampm'] ?? ''
        );
        
        $airlineId = filter_input(INPUT_POST, 'airline_id', FILTER_VALIDATE_INT) ?: null;
        $tktNo = sanitizeString($_POST['tkt_no'] ?? null);
        $groupNumber = sanitizeString($_POST['group_number'] ?? null);
        $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT) ?: 0.0;
        $currencyId = filter_input(INPUT_POST, 'currency_id', FILTER_VALIDATE_INT) ?: null;
        $paymentMethodId = filter_input(INPUT_POST, 'payment_method_id', FILTER_VALIDATE_INT) ?: null;
        $paidStatusId = filter_input(INPUT_POST, 'paid_status_id', FILTER_VALIDATE_INT) ?: null;
        $paymentDate = !empty($_POST['payment_date']) ? $_POST['payment_date'] : null;
        $notes = sanitizeString($_POST['notes'] ?? null);

        $updateSql = "UPDATE bookings SET 
                     ClientID=?, HotelID=?, FromDate=?, ToDate=?, RoomTypeID=?, 
                     RoomNumber=?, BookedInID=?, ActivityID=?, ActivityDate=?, PickupTime=?, DropOffTime=?, 
                     TripID=?, TripDate=?, Departure=?, Arrival=?, AirlineID=?, TKTNo=?, GroupNumber=?, 
                     Amount=?, CurrencyID=?, PaymentMethodID=?, PaidStatusID=?, PaymentDate=?, Notes=?";
        
        $params = [
            $clientId, $hotelId, $fromDate, $toDate, $roomTypeId, $roomNumber, 
            $bookedInId, $activityId, $activityDate, $pickupTime, $dropOffTime,
            $tripId, $tripDate, $departure, $arrival, $airlineId, $tktNo, 
            $groupNumber, $amount, $currencyId, $paymentMethodId, $paidStatusId,
            $paymentDate, $notes
        ];
        
        $types = "iissisiisssisssissdiiiss";

        if ($hasUpdatedAt) {
            $updateSql .= ", UpdatedAt=NOW()";
        }
        if ($hasUpdatedBy) {
            $updateSql .= ", UpdatedBy=?";
            $params[] = $current_user_id;
            $types .= "i";
        }
        
        $updateSql .= " WHERE BookingID=?";
        $params[] = $bookingId;
        $types .= "i";

        $stmt = $conn->prepare($updateSql);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $bindNames = [$types];
        for ($i = 0; $i < count($params); $i++) {
            $bindNames[] = &$params[$i];
        }
        call_user_func_array([$stmt, 'bind_param'], $bindNames);

        if ($stmt->execute()) {
            $message = "Booking ID #{$bookingId} updated successfully!";
            $messageType = "success";
        } else {
            $message = "Error updating booking: " . htmlspecialchars($stmt->error);
            $messageType = "danger";
        }
        $stmt->close();
    } catch (Exception $e) {
        $message = "Unexpected error: " . htmlspecialchars($e->getMessage());
        $messageType = "danger";
    }
}

// =========================================================================
// SECURE DELETE REQUEST HANDLER (POST with CSRF)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_booking'])) {
    
    // CSRF validation
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $_SESSION['flash_message'] = "Security validation failed. Please try again.";
        $_SESSION['flash_type'] = "danger";
        header("Location: " . $_SERVER['PHP_SELF'] . "?view_all=1&per_page=" . $recordsPerPage);
        exit;
    }
    
    $deleteId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
    $deleteReason = sanitizeString($_POST['delete_reason'] ?? 'No reason provided');
    
    if (!$deleteId) {
        $_SESSION['flash_message'] = "Invalid booking ID.";
        $_SESSION['flash_type'] = "danger";
        header("Location: " . $_SERVER['PHP_SELF'] . "?view_all=1&per_page=" . $recordsPerPage);
        exit;
    }
    
    // Check for duplicate deletion
    if (isDuplicateDeletion($deleteId)) {
        $_SESSION['flash_message'] = "This booking was just deleted. Please wait before trying again.";
        $_SESSION['flash_type'] = "warning";
        header("Location: " . $_SERVER['PHP_SELF'] . "?view_all=1&per_page=" . $recordsPerPage);
        exit;
    }
    
    // Check permissions
    if (!canDeleteBooking($current_user_id, $conn)) {
        $_SESSION['flash_message'] = "You don't have permission to delete bookings. Only admins and managers can delete.";
        $_SESSION['flash_type'] = "danger";
        header("Location: " . $_SERVER['PHP_SELF'] . "?view_all=1&per_page=" . $recordsPerPage);
        exit;
    }
    
    try {
        // Check if booking exists
        if (!canDeleteBookingRecord($conn, $deleteId)) {
            $_SESSION['flash_message'] = "Booking ID #{$deleteId} not found or already deleted.";
            $_SESSION['flash_type'] = "warning";
            header("Location: " . $_SERVER['PHP_SELF'] . "?view_all=1&per_page=" . $recordsPerPage);
            exit;
        }
        
        // Fetch booking data for logging
        $stmt = $conn->prepare("SELECT b.*, c.FullName, c.RefNo 
                               FROM bookings b 
                               LEFT JOIN clients c ON b.ClientID = c.ClientID 
                               WHERE b.BookingID = ?");
        $stmt->bind_param("i", $deleteId);
        $stmt->execute();
        $result = $stmt->get_result();
        $bookingData = $result->fetch_assoc();
        $stmt->close();
        
        if ($bookingData) {
            // Log the deletion
            logDeletion($conn, 'bookings', $deleteId, $bookingData, $current_user_id, $deleteReason);
            
            // Perform deletion
            $stmt = $conn->prepare("DELETE FROM bookings WHERE BookingID = ?");
            $stmt->bind_param("i", $deleteId);
            
            if ($stmt->execute()) {
                // Record deletion success
                $_SESSION['last_delete_id'] = $deleteId;
                $_SESSION['last_delete_time'] = time();
                
                $_SESSION['flash_message'] = "Booking ID #{$deleteId} deleted successfully!";
                $_SESSION['flash_type'] = "success";
            } else {
                $_SESSION['flash_message'] = "Error deleting booking: " . htmlspecialchars($stmt->error);
                $_SESSION['flash_type'] = "danger";
            }
            $stmt->close();
        } else {
            $_SESSION['flash_message'] = "Booking data not found.";
            $_SESSION['flash_type'] = "warning";
        }
        
    } catch (Exception $e) {
        $_SESSION['flash_message'] = "Error: " . htmlspecialchars($e->getMessage());
        $_SESSION['flash_type'] = "danger";
        error_log("Deletion error: " . $e->getMessage() . " | User: " . $current_user_id . " | IP: " . $_SERVER['REMOTE_ADDR']);
    }
    
    header("Location: " . $_SERVER['PHP_SELF'] . "?view_all=1&per_page=" . $recordsPerPage . "&page=" . $currentPage);
    exit;
}

// Display flash messages
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    $messageType = $_SESSION['flash_type'];
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_type']);
}

// =========================================================================
// Build SQL query for display
// =========================================================================
$baseSql = "SELECT b.*, c.FullName, c.PhoneNumber, c.Company, c.RefNo,
            creator.FullName as CreatedByUserName, a.ActivityName, t.TripName,
            air.AirlineName, curr.CurrencyCode, pm.MethodName as PaymentMethodName,
            ps.StatusName as PaidStatusName, h.HotelName, rt.RoomTypeName,
            bi.Description as BookedInLocation";
if ($hasUpdatedBy) $baseSql .= ", updater.FullName as UpdatedByUserName";

$baseSql .= " FROM bookings b
            LEFT JOIN clients c ON b.ClientID = c.ClientID
            LEFT JOIN users creator ON b.BookedBy = creator.UserID";
if ($hasUpdatedBy) $baseSql .= " LEFT JOIN users updater ON b.UpdatedBy = updater.UserID";
$baseSql .= " LEFT JOIN activities a ON b.ActivityID = a.ActivityID
            LEFT JOIN trips t ON b.TripID = t.TripID
            LEFT JOIN airlines air ON b.AirlineID = air.AirlineID
            LEFT JOIN currencies curr ON b.CurrencyID = curr.CurrencyID
            LEFT JOIN payment_methods pm ON b.PaymentMethodID = pm.PaymentMethodID
            LEFT JOIN paid_status ps ON b.PaidStatusID = ps.PaidStatusID
            LEFT JOIN hotel h ON b.HotelID = h.idHotel
            LEFT JOIN room_types rt ON b.RoomTypeID = rt.RoomTypeID
            LEFT JOIN booked_in bi ON b.BookedInID = bi.BookedInID";

if (isset($_POST['search_activities']) || isset($_GET['view_all']) || isset($_POST['update_booking'])) {
    $showResults = true;
    
    $countSql = "SELECT COUNT(*) as total FROM bookings b
                LEFT JOIN clients c ON b.ClientID = c.ClientID
                LEFT JOIN users creator ON b.BookedBy = creator.UserID";
    if ($hasUpdatedBy) $countSql .= " LEFT JOIN users updater ON b.UpdatedBy = updater.UserID";
    $countSql .= " LEFT JOIN activities a ON b.ActivityID = a.ActivityID
                LEFT JOIN room_types rt ON b.RoomTypeID = rt.RoomTypeID
                LEFT JOIN hotel h ON b.HotelID = h.idHotel";
    
    $whereClause = "";
    $searchTerm = '';

    if (isset($_POST['search_activities']) && !empty(trim($_POST['searchTerm']))) {
        $searchTerm = trim($_POST['searchTerm']);
        $whereClause = " WHERE (c.FullName LIKE ? OR c.RefNo LIKE ? OR c.Company LIKE ? OR 
                        c.PhoneNumber LIKE ? OR a.ActivityName LIKE ? OR creator.FullName LIKE ? OR 
                        b.TKTNo LIKE ? OR rt.RoomTypeName LIKE ? OR b.RoomNumber LIKE ? OR h.HotelName LIKE ?)";
    }
    
    $countSql .= $whereClause;
    try {
        $stmtCount = $conn->prepare($countSql);
        if (!empty($whereClause)) {
            $searchPattern = "%" . $searchTerm . "%";
            $stmtCount->bind_param("ssssssssss", $searchPattern, $searchPattern, $searchPattern, 
                                   $searchPattern, $searchPattern, $searchPattern, $searchPattern, 
                                   $searchPattern, $searchPattern, $searchPattern);
        }
        $stmtCount->execute();
        $countResult = $stmtCount->get_result();
        $totalRecords = $countResult->fetch_assoc()['total'];
        $stmtCount->close();
        
        $totalPages = ceil($totalRecords / $recordsPerPage);
    } catch (Exception $e) {
        $message .= "Error counting records: " . htmlspecialchars($e->getMessage());
        $messageType = "danger";
    }
    
    $sql = $baseSql . $whereClause . " ORDER BY b.BookingID DESC LIMIT ? OFFSET ?";
    
    try {
        $stmt = $conn->prepare($sql);
        
        if (!empty($whereClause)) {
            $searchPattern = "%" . $searchTerm . "%";
            $stmt->bind_param("ssssssssssii", 
                $searchPattern, $searchPattern, $searchPattern, $searchPattern, 
                $searchPattern, $searchPattern, $searchPattern, $searchPattern, 
                $searchPattern, $searchPattern, $recordsPerPage, $offset
            );
        } else {
            $stmt->bind_param("ii", $recordsPerPage, $offset);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $searchResults[] = $row;
        }
        $stmt->close();
    } catch (Exception $e) {
        $message = "Error fetching data: " . htmlspecialchars($e->getMessage());
        $messageType = "danger";
    }
}

function changePerPage() {
    echo "<script>
        const perPage = document.getElementById('per_page').value;
        window.location.href = '?view_all=1&per_page=' + perPage + '&page=1';
    </script>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #1e3a8a;
            --secondary-color: #3b82f6;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --border-color: #cbd5e1;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 3rem 1rem;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .main-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 3rem;
            margin-bottom: 3rem;
            max-width: 100%;
            width: 100%;
        }

        .page-title {
            color: var(--primary-color);
            font-weight: 800;
            margin-bottom: 2.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 4px solid var(--secondary-color);
            text-align: center;
            font-size: 2.5rem;
            letter-spacing: 0.5px;
        }

        .search-section {
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
            padding: 2.5rem;
            border-radius: 15px;
            margin-bottom: 3rem;
            border: 2px solid var(--border-color);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .search-section label {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 0.8rem;
            display: block;
        }

        .btn-custom {
            padding: 0.75rem 2rem;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .btn-custom:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
        }

        .table-container {
            overflow-x: auto;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            border: 2px solid var(--border-color);
            margin-bottom: 2rem;
        }

        .table {
            margin-bottom: 0;
            border-collapse: collapse;
            width: 100%;
        }

        .table thead {
            background: #0d6efd;
            color: white;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .table thead th {
            border: 2px solid #000;
            padding: 1.2rem 0.8rem;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
            white-space: nowrap;
            font-size: 0.95rem;
            color: white;
            background: #0d6efd;
        }

        .table tbody td {
            border: 2px solid #000;
            padding: 1rem 0.8rem;
            vertical-align: middle;
            text-align: center;
            font-size: 0.95rem;
        }

        .table tbody tr:nth-child(even) {
            background-color: #dbeafe;
        }

        .table tbody tr:nth-child(odd) {
            background-color: #e0f2fe;
        }

        .table tbody tr:hover {
            background-color: #bfdbfe;
            transition: background-color 0.2s ease;
        }

        .action-buttons {
            white-space: nowrap;
            display: flex;
            gap: 0.5rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .action-buttons .btn {
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .action-buttons .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .modal-header {
            background: linear-gradient(135deg, #1e3a8a, #3b82f6);
            color: white;
            border: none;
            padding: 1.5rem;
        }

        .modal-header.bg-danger {
            background: linear-gradient(135deg, #dc2626, #ef4444) !important;
        }

        .modal-title {
            font-weight: 700;
            font-size: 1.3rem;
        }

        .form-label {
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 0.6rem;
        }

        .form-control, .form-select {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.7rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
        }

        .alert {
            border-radius: 12px;
            border: none;
            padding: 1.2rem 1.5rem;
            font-weight: 500;
            font-size: 1rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            animation: slideDown 0.3s ease;
        }

        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
            border-left: 5px solid #10b981;
        }

        .alert-danger {
            background-color: #fee2e2;
            color: #7f1d1d;
            border-left: 5px solid #ef4444;
        }

        .alert-warning {
            background-color: #fef3c7;
            color: #92400e;
            border-left: 5px solid #f59e0b;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .time-input-group {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .time-input-group span {
            font-weight: 600;
            color: #64748b;
        }

        .info-badge {
            display: inline-block;
            padding: 0.7rem 1.5rem;
            border-radius: 25px;
            font-size: 0.95rem;
            font-weight: 600;
            margin: 0.3rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .pagination {
            margin-top: 2rem;
            gap: 0.5rem;
        }

        .pagination .page-link {
            border: 2px solid var(--border-color);
            border-radius: 8px;
            color: var(--primary-color);
            font-weight: 600;
            transition: all 0.3s ease;
            padding: 0.6rem 1rem;
        }

        .pagination .page-link:hover:not(.disabled) {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            color: white;
            transform: translateY(-2px);
        }

        .pagination .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        .delete-warning {
            background-color: #fef2f2;
            border: 2px solid #fca5a5;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .delete-warning i {
            font-size: 2rem;
            color: #ef4444;
        }

        @media (max-width: 768px) {
            .main-container {
                padding: 1.5rem;
            }

            .page-title {
                font-size: 1.8rem;
            }

            .table thead th, .table tbody td {
                padding: 0.7rem 0.4rem;
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <h1 class="page-title">
            <i class="bi bi-calendar-check-fill"></i> Activity Management System
        </h1>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <strong><?php echo $messageType === 'success' ? '<i class="bi bi-check-circle-fill"></i>' : ($messageType === 'warning' ? '<i class="bi bi-exclamation-triangle-fill"></i>' : '<i class="bi bi-x-circle-fill"></i>'); ?></strong>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <script>
                setTimeout(function() {
                    var alert = document.querySelector('.alert');
                    if (alert) {
                        var bsAlert = new bootstrap.Alert(alert);
                        bsAlert.close();
                    }
                }, 5000);
            </script>
        <?php endif; ?>

        <div class="main-container">
            <div class="search-section">
                <form method="POST" action="" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <div class="col-lg-8 col-md-12">
                        <label for="searchTerm" class="form-label">
                            <i class="bi bi-search"></i> Search Bookings
                        </label>
                        <input type="text" class="form-control" id="searchTerm" name="searchTerm" 
                               placeholder="Search by Name, Ref, Company, Phone, Activity, Hotel..." 
                               value="<?php echo isset($_POST['searchTerm']) ? htmlspecialchars($_POST['searchTerm']) : ''; ?>">
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label for="per_page" class="form-label">Records Per Page</label>
                        <select class="form-select" id="per_page" name="per_page" onchange="changePerPage()">
                            <option value="5" <?php echo $recordsPerPage == 5 ? 'selected' : ''; ?>>5</option>
                            <option value="10" <?php echo $recordsPerPage == 10 ? 'selected' : ''; ?>>10</option>
                            <option value="15" <?php echo $recordsPerPage == 15 ? 'selected' : ''; ?>>15</option>
                            <option value="20" <?php echo $recordsPerPage == 20 ? 'selected' : ''; ?>>20</option>
                            <option value="50" <?php echo $recordsPerPage == 50 ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo $recordsPerPage == 100 ? 'selected' : ''; ?>>100</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6 d-flex align-items-end">
                        <button type="submit" name="search_activities" class="btn btn-primary btn-custom w-100">
                            <i class="bi bi-search"></i> Search
                        </button>
                    </div>
                </form>
                <div class="mt-3">
                    <a href="?view_all=1&per_page=<?php echo $recordsPerPage; ?>" class="btn btn-secondary btn-custom">
                        <i class="bi bi-list-ul"></i> View All
                    </a>
                </div>
            </div>

            <?php if ($showResults): ?>
                <div class="mb-4">
                    <span class="info-badge bg-primary text-white">
                        <i class="bi bi-database"></i> Total: <?php echo $totalRecords; ?>
                    </span>
                    <span class="info-badge bg-secondary text-white">
                        <i class="bi bi-file-earmark-text"></i> Page <?php echo $currentPage; ?> / <?php echo $totalPages; ?>
                    </span>
                </div>

                <div class="table-container">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Phone</th>
                                <th>Hotel</th>
                                <th>Check-In</th>
                                <th>Check-Out</th>
                                <th>Room</th>
                                <th>Activity</th>
                                <th>Pickup</th>
                                <th>Drop-Off</th>
                                <th>Trip</th>
                                <th>Airline</th>
                                <th>Amount</th>
                                <th>Created By</th>
                                <th>Created At</th>
                                <?php if ($hasUpdatedBy): ?>
                                <th>Updated By</th>
                                <?php endif; ?>
                                <?php if ($hasUpdatedAt): ?>
                                <th>Updated At</th>
                                <?php endif; ?>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($searchResults)): ?>
                                <tr>
                                    <td colspan="20" style="text-align:center; padding:3rem;">
                                        <i class="bi bi-inbox" style="font-size:3rem; color:#cbd5e1;"></i>
                                        <p class="mt-3" style="color:#94a3b8; font-size:1.1rem;">No records found</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($searchResults as $row): ?>
                                    <tr>
                                        <td><strong><?php echo $row['BookingID']; ?></strong></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($row['FullName']); ?></strong><br>
                                            <strong style="color: #ef4444;">Ref: <?php echo htmlspecialchars($row['RefNo'] ?? 'N/A'); ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['PhoneNumber'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['HotelName'] ?? 'N/A'); ?></td>
                                        <td><?php echo $row['FromDate'] ? date('d/m/Y', strtotime($row['FromDate'])) : 'N/A'; ?></td>
                                        <td><?php echo $row['ToDate'] ? date('d/m/Y', strtotime($row['ToDate'])) : 'N/A'; ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($row['RoomTypeName'] ?? 'N/A'); ?><br>
                                            <strong style="color: #ef4444;"><?php echo htmlspecialchars($row['RoomNumber'] ?? ''); ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['ActivityName'] ?? 'N/A'); ?></td>
                                        <td><?php echo $row['PickupTime'] ? date('h:i A', strtotime($row['PickupTime'])) : 'N/A'; ?></td>
                                        <td><?php echo $row['DropOffTime'] ? date('h:i A', strtotime($row['DropOffTime'])) : 'N/A'; ?></td>
                                        <td><?php echo htmlspecialchars($row['TripName'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['AirlineName'] ?? 'N/A'); ?></td>
                                        <td>
                                            <?php echo $row['Amount'] ? number_format($row['Amount'], 2) : '0.00'; ?> 
                                            <?php echo htmlspecialchars($row['CurrencyCode'] ?? ''); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['CreatedByUserName'] ?? 'N/A'); ?></td>
                                        <td><?php echo $row['CreatedAt'] ? date('d/m/Y H:i', strtotime($row['CreatedAt'])) : 'N/A'; ?></td>
                                        <?php if ($hasUpdatedBy): ?>
                                        <td><strong><?php echo htmlspecialchars($row['UpdatedByUserName'] ?? 'N/A'); ?></strong></td>
                                        <?php endif; ?>
                                        <?php if ($hasUpdatedAt): ?>
                                        <td><strong><?php echo $row['UpdatedAt'] ? date('d/m/Y H:i', strtotime($row['UpdatedAt'])) : 'N/A'; ?></strong></td>
                                        <?php endif; ?>
                                        <td class="action-buttons">
                                            <button class="btn btn-sm btn-warning" onclick='editBooking(<?php echo json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                                <i class="bi bi-pencil-fill"></i> Edit
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick='confirmDelete(<?php echo $row["BookingID"]; ?>, "<?php echo htmlspecialchars($row["FullName"], ENT_QUOTES); ?>", "<?php echo htmlspecialchars($row["RefNo"] ?? "", ENT_QUOTES); ?>")'>
                                                <i class="bi bi-trash-fill"></i> Delete
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav>
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $currentPage <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo max(1, $currentPage - 1); ?>&per_page=<?php echo $recordsPerPage; ?>&view_all=1">
                                    <i class="bi bi-chevron-left"></i> Previous
                                </a>
                            </li>
                            <?php for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++): ?>
                                <li class="page-item <?php echo $i == $currentPage ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&per_page=<?php echo $recordsPerPage; ?>&view_all=1"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $currentPage >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo min($totalPages, $currentPage + 1); ?>&per_page=<?php echo $recordsPerPage; ?>&view_all=1">
                                    Next <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Edit Booking</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <div class="modal-body">
                        <input type="hidden" name="booking_id" id="edit_booking_id">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Client *</label>
                                <select class="form-select" name="client_id" id="edit_client_id" required>
                                    <option value="">Select Client</option>
                                    <?php foreach ($clients as $client): ?>
                                        <option value="<?php echo $client['ClientID']; ?>">
                                            <?php echo htmlspecialchars($client['FullName']); ?> - <?php echo htmlspecialchars($client['RefNo']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Hotel</label>
                                <select class="form-select" name="hotel_id" id="edit_hotel_id">
                                    <option value="">Select Hotel</option>
                                    <?php foreach ($hotels as $hotel): ?>
                                        <option value="<?php echo $hotel['idHotel']; ?>"><?php echo htmlspecialchars($hotel['HotelName']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Check-In Date</label>
                                <input type="date" class="form-control" name="from_date" id="edit_from_date">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Check-Out Date</label>
                                <input type="date" class="form-control" name="to_date" id="edit_to_date">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Room Type</label>
                                <select class="form-select" name="room_type_id" id="edit_room_type_id">
                                    <option value="">Select Room Type</option>
                                    <?php foreach ($roomTypes as $rt): ?>
                                        <option value="<?php echo $rt['RoomTypeID']; ?>"><?php echo htmlspecialchars($rt['RoomTypeName']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Room Number</label>
                                <input type="text" class="form-control" name="room_number" id="edit_room_number">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Booked In</label>
                                <select class="form-select" name="booked_in_id" id="edit_booked_in_id">
                                    <option value="">Select Location</option>
                                    <?php foreach ($bookedInLocations as $loc): ?>
                                        <option value="<?php echo $loc['BookedInID']; ?>"><?php echo htmlspecialchars($loc['Description']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Activity</label>
                                <select class="form-select" name="activity_id" id="edit_activity_id">
                                    <option value="">Select Activity</option>
                                    <?php foreach ($activities as $act): ?>
                                        <option value="<?php echo $act['ActivityID']; ?>"><?php echo htmlspecialchars($act['ActivityName']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Activity Date</label>
                                <input type="date" class="form-control" name="activity_date" id="edit_activity_date">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pickup Time</label>
                                <input type="time" class="form-control" name="pickup_time" id="edit_pickup_time">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Drop-Off Time</label>
                                <input type="time" class="form-control" name="dropoff_time" id="edit_dropoff_time">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Trip</label>
                                <select class="form-select" name="trip_id" id="edit_trip_id">
                                    <option value="">Select Trip</option>
                                    <?php foreach ($trips as $trip): ?>
                                        <option value="<?php echo $trip['TripID']; ?>"><?php echo htmlspecialchars($trip['TripName']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Trip Date</label>
                                <input type="date" class="form-control" name="trip_date" id="edit_trip_date">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Departure Time</label>
                                <div class="time-input-group">
                                    <select class="form-select" name="departure_hour" id="edit_departure_hour">
                                        <option value="">HH</option>
                                        <?php for ($i = 1; $i <= 12; $i++): ?>
                                            <option value="<?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?>"><?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?></option>
                                        <?php endfor; ?>
                                    </select>
                                    <span>:</span>
                                    <select class="form-select" name="departure_minute" id="edit_departure_minute">
                                        <option value="">MM</option>
                                        <?php for ($i = 0; $i < 60; $i += 5): ?>
                                            <option value="<?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?>"><?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?></option>
                                        <?php endfor; ?>
                                    </select>
                                    <select class="form-select" name="departure_ampm" id="edit_departure_ampm">
                                        <option value="AM">AM</option>
                                        <option value="PM">PM</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Arrival Time</label>
                                <div class="time-input-group">
                                    <select class="form-select" name="arrival_hour" id="edit_arrival_hour">
                                        <option value="">HH</option>
                                        <?php for ($i = 1; $i <= 12; $i++): ?>
                                            <option value="<?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?>"><?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?></option>
                                        <?php endfor; ?>
                                    </select>
                                    <span>:</span>
                                    <select class="form-select" name="arrival_minute" id="edit_arrival_minute">
                                        <option value="">MM</option>
                                        <?php for ($i = 0; $i < 60; $i += 5): ?>
                                            <option value="<?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?>"><?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?></option>
                                        <?php endfor; ?>
                                    </select>
                                    <select class="form-select" name="arrival_ampm" id="edit_arrival_ampm">
                                        <option value="AM">AM</option>
                                        <option value="PM">PM</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Airline</label>
                                <select class="form-select" name="airline_id" id="edit_airline_id">
                                    <option value="">Select Airline</option>
                                    <?php foreach ($airlines as $air): ?>
                                        <option value="<?php echo $air['AirlineID']; ?>"><?php echo htmlspecialchars($air['AirlineName']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Ticket Number</label>
                                <input type="text" class="form-control" name="tkt_no" id="edit_tkt_no">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Group Number</label>
                                <input type="text" class="form-control" name="group_number" id="edit_group_number">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Amount</label>
                                <input type="number" step="0.01" class="form-control" name="amount" id="edit_amount">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Currency</label>
                                <select class="form-select" name="currency_id" id="edit_currency_id">
                                    <option value="">Select Currency</option>
                                    <?php foreach ($currencies as $curr): ?>
                                        <option value="<?php echo $curr['CurrencyID']; ?>"><?php echo htmlspecialchars($curr['CurrencyCode']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Payment Method</label>
                                <select class="form-select" name="payment_method_id" id="edit_payment_method_id">
                                    <option value="">Select Method</option>
                                    <?php foreach ($paymentMethods as $pm): ?>
                                        <option value="<?php echo $pm['PaymentMethodID']; ?>"><?php echo htmlspecialchars($pm['MethodName']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Paid Status</label>
                                <select class="form-select" name="paid_status_id" id="edit_paid_status_id">
                                    <option value="">Select Status</option>
                                    <?php foreach ($paidStatus as $ps): ?>
                                        <option value="<?php echo $ps['PaidStatusID']; ?>"><?php echo htmlspecialchars($ps['StatusName']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Payment Date</label>
                                <input type="date" class="form-control" name="payment_date" id="edit_payment_date">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Notes</label>
                                <textarea class="form-control" name="notes" id="edit_notes" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i> Cancel
                        </button>
                        <button type="submit" name="update_booking" class="btn btn-primary">
                            <i class="bi bi-save-fill"></i> Update Booking
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger">
                    <h5 class="modal-title"><i class="bi bi-exclamation-triangle-fill"></i> Confirm Deletion</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" id="deleteForm">
                    <div class="modal-body">
                        <div class="delete-warning text-center mb-3">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <h5 class="mt-2">Warning: This action cannot be undone!</h5>
                        </div>
                        
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="booking_id" id="delete_booking_id">
                        
                        <div class="mb-3">
                            <p><strong>You are about to delete:</strong></p>
                            <p class="mb-1"><strong>Booking ID:</strong> <span id="delete_booking_display_id" class="text-danger"></span></p>
                            <p class="mb-1"><strong>Client:</strong> <span id="delete_client_name"></span></p>
                            <p class="mb-3"><strong>Ref No:</strong> <span id="delete_client_ref"></span></p>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><strong>Reason for deletion: *</strong></label>
                            <textarea class="form-control" name="delete_reason" id="delete_reason" rows="3" placeholder="Please provide a reason..." required></textarea>
                            <small class="text-muted">This will be logged for audit purposes.</small>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="bi bi-info-circle-fill"></i> 
                            <strong>Note:</strong> The client record will NOT be deleted, only this booking.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i> Cancel
                        </button>
                        <button type="submit" name="delete_booking" class="btn btn-danger" id="confirmDeleteBtn">
                            <i class="bi bi-trash-fill"></i> Yes, Delete Booking
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // =====================================================================
        // PREVENT DOUBLE-CLICK DELETION
        // =====================================================================
        let isDeleting = false;
        const deleteForm = document.getElementById('deleteForm');
        
        deleteForm.addEventListener('submit', function(e) {
            if (isDeleting) {
                e.preventDefault();
                alert('Please wait, deletion is being processed...');
                return false;
            }
            
            isDeleting = true;
            
            // Disable submit button
            const submitBtn = document.getElementById('confirmDeleteBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Deleting...';
            
            // Safety timeout to re-enable (in case of network issues)
            setTimeout(() => {
                isDeleting = false;
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="bi bi-trash-fill"></i> Yes, Delete Booking';
            }, 5000);
        });

        // =====================================================================
        // CHANGE RECORDS PER PAGE
        // =====================================================================
        function changePerPage() {
            const perPage = document.getElementById('per_page').value;
            window.location.href = '?view_all=1&per_page=' + perPage + '&page=1';
        }

        // =====================================================================
        // EDIT BOOKING MODAL POPULATION
        // =====================================================================
        function editBooking(data) {
            document.getElementById('edit_booking_id').value = data.BookingID;
            document.getElementById('edit_client_id').value = data.ClientID || '';
            document.getElementById('edit_hotel_id').value = data.HotelID || '';
            document.getElementById('edit_from_date').value = data.FromDate || '';
            document.getElementById('edit_to_date').value = data.ToDate || '';
            document.getElementById('edit_room_type_id').value = data.RoomTypeID || '';
            document.getElementById('edit_room_number').value = data.RoomNumber || '';
            document.getElementById('edit_booked_in_id').value = data.BookedInID || '';
            document.getElementById('edit_activity_id').value = data.ActivityID || '';
            document.getElementById('edit_activity_date').value = data.ActivityDate || '';
            
            // Handle pickup time
            if (data.PickupTime) {
                const pickupParts = data.PickupTime.split(':');
                document.getElementById('edit_pickup_time').value = pickupParts[0] + ':' + pickupParts[1];
            } else {
                document.getElementById('edit_pickup_time').value = '';
            }
            
            // Handle dropoff time
            if (data.DropOffTime) {
                const dropoffParts = data.DropOffTime.split(':');
                document.getElementById('edit_dropoff_time').value = dropoffParts[0] + ':' + dropoffParts[1];
            } else {
                document.getElementById('edit_dropoff_time').value = '';
            }
            
            document.getElementById('edit_trip_id').value = data.TripID || '';
            document.getElementById('edit_trip_date').value = data.TripDate || '';
            
            // Handle departure time (convert from 24h to 12h format)
            if (data.Departure) {
                const depParts = data.Departure.split(':');
                let depHour = parseInt(depParts[0]);
                const depMin = depParts[1];
                const depAmPm = depHour >= 12 ? 'PM' : 'AM';
                depHour = depHour % 12 || 12;
                
                document.getElementById('edit_departure_hour').value = String(depHour).padStart(2, '0');
                document.getElementById('edit_departure_minute').value = depMin;
                document.getElementById('edit_departure_ampm').value = depAmPm;
            } else {
                document.getElementById('edit_departure_hour').value = '';
                document.getElementById('edit_departure_minute').value = '';
                document.getElementById('edit_departure_ampm').value = 'AM';
            }
            
            // Handle arrival time (convert from 24h to 12h format)
            if (data.Arrival) {
                const arrParts = data.Arrival.split(':');
                let arrHour = parseInt(arrParts[0]);
                const arrMin = arrParts[1];
                const arrAmPm = arrHour >= 12 ? 'PM' : 'AM';
                arrHour = arrHour % 12 || 12;
                
                document.getElementById('edit_arrival_hour').value = String(arrHour).padStart(2, '0');
                document.getElementById('edit_arrival_minute').value = arrMin;
                document.getElementById('edit_arrival_ampm').value = arrAmPm;
            } else {
                document.getElementById('edit_arrival_hour').value = '';
                document.getElementById('edit_arrival_minute').value = '';
                document.getElementById('edit_arrival_ampm').value = 'AM';
            }
            
            document.getElementById('edit_airline_id').value = data.AirlineID || '';
            document.getElementById('edit_tkt_no').value = data.TKTNo || '';
            document.getElementById('edit_group_number').value = data.GroupNumber || '';
            document.getElementById('edit_amount').value = data.Amount || '';
            document.getElementById('edit_currency_id').value = data.CurrencyID || '';
            document.getElementById('edit_payment_method_id').value = data.PaymentMethodID || '';
            document.getElementById('edit_paid_status_id').value = data.PaidStatusID || '';
            document.getElementById('edit_payment_date').value = data.PaymentDate || '';
            document.getElementById('edit_notes').value = data.Notes || '';
            
            // Show modal
            const editModal = new bootstrap.Modal(document.getElementById('editModal'));
            editModal.show();
        }

        // =====================================================================
        // DELETE CONFIRMATION MODAL
        // =====================================================================
        function confirmDelete(bookingId, clientName, refNo) {
            document.getElementById('delete_booking_id').value = bookingId;
            document.getElementById('delete_booking_display_id').textContent = bookingId;
            document.getElementById('delete_client_name').textContent = clientName;
            document.getElementById('delete_client_ref').textContent = refNo || 'N/A';
            document.getElementById('delete_reason').value = '';
            
            // Reset button state
            const submitBtn = document.getElementById('confirmDeleteBtn');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="bi bi-trash-fill"></i> Yes, Delete Booking';
            isDeleting = false;
            
            // Show modal
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
            deleteModal.show();
        }

        // =====================================================================
        // PREVENT FORM RESUBMISSION ON PAGE REFRESH
        // =====================================================================
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }

        // =====================================================================
        // AUTO-DISMISS ALERTS AFTER 5 SECONDS
        // =====================================================================
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
    </script>
</body>
</html>