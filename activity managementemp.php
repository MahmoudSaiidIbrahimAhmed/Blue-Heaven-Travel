<?php

session_start();

if (!isset($_SESSION['user_id'])) {
 
}

// If a session is not active, we'll use a default user ID for demonstration.
$current_user_id = $_SESSION['user_id'] ?? 15; 

// Include database connection
require_once 'connection/config.php';

if (!isset($conn) || $conn->connect_error) {
    die("Database connection failed.");
}

$message = "";

// --- DATA FETCHING LOGIC ---
$showResults = false;
$searchResults = [];
$activitiesList = $trips = $airlines = $currencies = $paymentMethods = $paidStatus = $hotels = $roomTypes = $bookedInLocations = [];

function fetchData($conn, $query) {
    $data = [];
    $result = $conn->query($query);
    if ($result) { while ($row = $result->fetch_assoc()) { $data[] = $row; } }
    return $data;
}

try {
    $activitiesList = fetchData($conn, "SELECT ActivityID, ActivityName FROM activities ORDER BY ActivityName ASC");
    $trips = fetchData($conn, "SELECT TripID, TripName FROM trips ORDER BY TripName ASC");
    $airlines = fetchData($conn, "SELECT AirlineID, AirlineName FROM airlines ORDER BY AirlineName ASC");
    $currencies = fetchData($conn, "SELECT CurrencyID, CurrencyCode FROM currencies ORDER BY CurrencyCode ASC");
    $paymentMethods = fetchData($conn, "SELECT PaymentMethodID, MethodName FROM payment_methods ORDER BY MethodName ASC");
    $paidStatus = fetchData($conn, "SELECT PaidStatusID, StatusName FROM paid_status ORDER BY StatusName ASC");
    $hotels = fetchData($conn, "SELECT idHotel, HotelName FROM hotel ORDER BY HotelName ASC");
    $roomTypes = fetchData($conn, "SELECT RoomTypeID, RoomTypeName FROM room_types ORDER BY RoomTypeName ASC");
    $bookedInLocations = fetchData($conn, "SELECT BookedInID, Description FROM booked_in ORDER BY Description ASC");
} catch (Exception $e) {
    $message .= "<div class='alert alert-danger'>Could not fetch dropdown data.</div>";
}

// Check which columns exist in the bookings table
$hasUpdatedAt = false;
$hasUpdatedBy = false;
try {
    $columnsQuery = "SHOW COLUMNS FROM bookings LIKE 'UpdatedAt'";
    $columnsResult = $conn->query($columnsQuery);
    $hasUpdatedAt = $columnsResult->num_rows > 0;
    
    $columnsQuery = "SHOW COLUMNS FROM bookings LIKE 'UpdatedBy'";
    $columnsResult = $conn->query($columnsQuery);
    $hasUpdatedBy = $columnsResult->num_rows > 0;
} catch (Exception $e) {
    // Ignore error, will use default columns
}

// Build base SQL query based on available columns
$baseSql = "SELECT 
                b.*,
                c.FullName, c.PhoneNumber, c.Company, c.RefNo,
                creator.FullName as BookedByUserName,
                a.ActivityName,
                t.TripName,
                air.AirlineName,
                curr.CurrencyCode,
                pm.MethodName as PaymentMethodName,
                ps.StatusName as PaidStatusName,
                h.HotelName,
                rt.RoomTypeName,
                bi.Description as BookedInLocation";

// Add UpdatedBy user name if column exists
if ($hasUpdatedBy) {
    $baseSql .= ", updater.FullName as UpdatedByUserName";
}

$baseSql .= " FROM bookings b
            LEFT JOIN clients c ON b.ClientID = c.ClientID
            LEFT JOIN users creator ON b.BookedBy = creator.UserID";

// Add UpdatedBy join if column exists
if ($hasUpdatedBy) {
    $baseSql .= " LEFT JOIN users updater ON b.UpdatedBy = updater.UserID";
}

$baseSql .= " LEFT JOIN activities a ON b.ActivityID = a.ActivityID
            LEFT JOIN trips t ON b.TripID = t.TripID
            LEFT JOIN airlines air ON b.AirlineID = air.AirlineID
            LEFT JOIN currencies curr ON b.CurrencyID = curr.CurrencyID
            LEFT JOIN payment_methods pm ON b.PaymentMethodID = pm.PaymentMethodID
            LEFT JOIN paid_status ps ON b.PaidStatusID = ps.PaidStatusID
            LEFT JOIN hotel h ON b.HotelID = h.idHotel
            LEFT JOIN room_types rt ON b.RoomTypeID = rt.RoomTypeID
            LEFT JOIN booked_in bi ON b.BookedInID = bi.BookedInID";

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['view_all'])) {
    $showResults = true;
    $sql = $baseSql;

    if (isset($_POST['search_activities']) && !empty(trim($_POST['searchTerm']))) {
        $searchTerm = trim($_POST['searchTerm']);
        $searchPattern = "%" . $searchTerm . "%";
        $sql .= " WHERE (c.FullName LIKE ? OR c.RefNo LIKE ? OR c.Company LIKE ? OR c.PhoneNumber LIKE ? OR a.ActivityName LIKE ? OR creator.FullName LIKE ? OR b.TKTNo LIKE ? OR rt.RoomTypeName LIKE ? OR b.RoomNumber LIKE ?)";
    }

    $sql .= " ORDER BY b.BookingID DESC";

    try {
        $stmt = $conn->prepare($sql);
        if (isset($searchPattern)) {
            $stmt->bind_param("sssssssss", $searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) { $searchResults[] = $row; }
        $stmt->close();

        if (empty($searchResults) && isset($_POST['search_activities'])) {
             $message .= "<div class='alert alert-warning'>No bookings found.</div>";
        }
    } catch (Exception $e) {
        $message .= "<div class='alert alert-danger'>DB Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f7f6; }
        .main-card { background: white; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-top: 20px; }
        .header-section { background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; padding: 25px; text-align: center; position: relative; }
        .table th { font-size: 0.8rem; white-space: nowrap; }
        .table td { font-size: 0.85rem; }
        .back-button { position: absolute; top: 20px; left: 20px; }
        @media print { 
            .no-print { display: none !important; } 
            body * { visibility: hidden; }
            .printable-area, .printable-area * { visibility: visible; }
            .printable-area { position: absolute; left: 0; top: 0; width: 100%; }
        }
    </style>
</head>
<body>
    <div class="container-fluid mt-4">
        <div class="main-card">
            <div class="header-section no-print">
                <a href="employee_dashboard.php" class="btn btn-light back-button" title="Back to Dashboard"><i class="bi bi-arrow-left-circle"></i> Back</a>
                <h1 class="page-title">Booking Management</h1>
            </div>
            
            <div class="p-4 no-print">
                <form method="post" action="" class="p-3 bg-light border rounded-3">
                    <div class="row align-items-end g-3">
                        <div class="col-md-8">
                            <label for="searchTerm" class="form-label"><strong><i class="bi bi-search"></i> Search...</strong></label>
                            <input type="text" id="searchTerm" class="form-control" placeholder="Client Name, Ref No, Company, Phone, Activity, TKT No, Room Type, Room No..." name="searchTerm" value="<?php echo isset($_POST["searchTerm"]) ? htmlspecialchars($_POST["searchTerm"]) : ''; ?>">
                        </div>
                        <div class="col-md-4">
                            <div class="d-grid gap-2">
                                <button class="btn btn-primary" type="submit" name="search_activities"><i class="bi bi-search"></i> Search</button>
                                <a href="?view_all=1" class="btn btn-outline-secondary"><i class="bi bi-list-ul"></i> View All</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="p-4">
                <?php if ($message): ?>
                    <div id="message-container" class="no-print"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <?php if ($showResults && !empty($searchResults)): ?>
                <div class="d-flex justify-content-between align-items-center mb-3 no-print">
                    <h3 class="text-primary"><i class="bi bi-table"></i> Results</h3>
                    <button onclick="window.print()" class="btn btn-secondary"><i class="bi bi-printer"></i> Print</button>
                </div>
                <div class="table-responsive printable-area">
                    <table class="table table-striped table-hover table-bordered mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Hotel</th>
                                <th>From Date</th>
                                <th>To Date</th>
                                <th>Room Type</th>
                                <th>Room No</th>
                                <th>Booked In</th>
                                <th>Activity</th>
                                <th>Activity Date</th>
                                <th>Pickup</th>
                                <th>DropOff</th>
                                <th>Trip</th>
                                <th>Trip Date</th>
                                <th>Departure</th>
                                <th>Arrival</th>
                                <th>Airline</th>
                                <th>TKT No</th>
                                <th>Group No</th>
                                <th>Amount</th>
                                <th>Currency</th>
                                <th>Payment Method</th>
                                <th>Paid Status</th>
                                <th>Payment Date</th>
                                <th>Notes</th>
                                <th>Created By</th>
                                <th>Created At</th>
                                <?php if ($hasUpdatedAt): ?>
                                <th>Updated At</th>
                                <?php endif; ?>
                                <?php if ($hasUpdatedBy): ?>
                                <th>Updated By</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($searchResults as $row): ?>
                            <tr>
                                <td><span class="badge bg-primary">#<?php echo $row["BookingID"]; ?></span></td>
                                <td><?php echo htmlspecialchars($row["FullName"]); ?></td>
                                <td><?php echo htmlspecialchars($row["HotelName"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["FromDate"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["ToDate"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["RoomTypeName"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["RoomNumber"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["BookedInLocation"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["ActivityName"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["ActivityDate"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["PickupTime"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["DropOffTime"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["TripName"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["TripDate"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["Departure"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["Arrival"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["AirlineName"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["TKTNo"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["GroupNumber"] ?? "-"); ?></td>
                                <td><strong class="text-success"><?php echo htmlspecialchars($row["CurrencyCode"] ?? "$") . number_format($row["Amount"] ?? 0, 2); ?></strong></td>
                                <td><?php echo htmlspecialchars($row["CurrencyCode"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["PaymentMethodName"] ?? "-"); ?></td>
                                <td><span class="badge <?php echo ($row["PaidStatusName"] ?? "") === "Yes" ? "bg-success" : "bg-danger"; ?>"><?php echo htmlspecialchars($row["PaidStatusName"] ?? "N/A"); ?></span></td>
                                <td><?php echo htmlspecialchars($row["PaymentDate"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["Notes"] ?? "-"); ?></td>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row["BookedByUserName"] ?? "N/A"); ?></span></td>
                                <td><?php echo $row["CreatedAt"] ? date("Y-m-d H:i", strtotime($row["CreatedAt"])) : "-"; ?></td>
                                <?php if ($hasUpdatedAt): ?>
                                <td><?php echo isset($row["UpdatedAt"]) && $row["UpdatedAt"] ? date("Y-m-d H:i", strtotime($row["UpdatedAt"])) : "-"; ?></td>
                                <?php endif; ?>
                                <?php if ($hasUpdatedBy): ?>
                                <td><span class="badge bg-info"><?php echo htmlspecialchars($row["UpdatedByUserName"] ?? "N/A"); ?></span></td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const messageContainer = document.getElementById('message-container');
            if (messageContainer) {
                setTimeout(() => {
                    messageContainer.style.transition = 'opacity 0.5s ease';
                    messageContainer.style.opacity = '0';
                    setTimeout(() => messageContainer.remove(), 500);
                }, 3000);
            }
        });
    </script>
</body>
</html>