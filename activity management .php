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

// --- ACTION: HANDLE DELETE ---
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $bookingID_to_delete = intval($_GET['id']);
    if ($bookingID_to_delete > 0) {
        try {
            $sql = "DELETE FROM bookings WHERE BookingID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $bookingID_to_delete);
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $message = "<div class='alert alert-success'>Booking #{$bookingID_to_delete} has been deleted successfully.</div>";
            } else {
                $message = "<div class='alert alert-warning'>Could not delete booking #{$bookingID_to_delete}.</div>";
            }
            $stmt->close();
        } catch (Exception $e) {
            $message = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
        }
    }
}

// --- ACTION: HANDLE UPDATE ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'update') {
    $bookingID = intval($_POST['bookingID']);
    
    // Extract all data from POST
    $hotelId = $_POST['hotelId'] ? intval($_POST['hotelId']) : null;
    $fromDate = $_POST['fromDate'] ?: null;
    $toDate = $_POST['toDate'] ?: null;
    $roomTypeId = $_POST['roomTypeId'] ? intval($_POST['roomTypeId']) : null;
    $roomNumber = $_POST['roomNumber'] ?: null;
    $bookedInId = $_POST['bookedInId'] ? intval($_POST['bookedInId']) : null;
    $activityID = $_POST['activityID'] ? intval($_POST['activityID']) : null;
    $activityDate = $_POST['activityDate'] ?: null;
    $pickupTime = $_POST['pickupTime'] ?: null;
    $dropOffTime = $_POST['dropOffTime'] ?: null;
    $tripId = $_POST['tripId'] ? intval($_POST['tripId']) : null;
    $tripDate = $_POST['tripDate'] ?: null;
    $departure = $_POST['departure'] ?: null;
    $arrival = $_POST['arrival'] ?: null;
    $airlineId = $_POST['airlineId'] ? intval($_POST['airlineId']) : null;
    $tktNo = $_POST['tktNo'] ?: null;
    $groupNumber = $_POST['groupNumber'] ?: null;
    $amount = $_POST['amount'] ?: null;
    $currencyId = $_POST['currencyId'] ? intval($_POST['currencyId']) : null;
    $paymentDate = $_POST['paymentDate'] ?: null;
    $paymentMethodId = $_POST['paymentMethodId'] ? intval($_POST['paymentMethodId']) : null;
    $paidStatusId = $_POST['paidStatusId'] ? intval($_POST['paidStatusId']) : null;
    $notes = $_POST['notes'];

    if (empty($bookingID)) {
        $message = "<div class='alert alert-danger'>Update failed. Booking ID is missing.</div>";
    } else {
        try {
            // Check if UpdatedAt and UpdatedBy columns exist
            $columnsQuery = "SHOW COLUMNS FROM bookings LIKE 'UpdatedAt'";
            $columnsResult = $conn->query($columnsQuery);
            $hasUpdatedAt = $columnsResult->num_rows > 0;
            
            $columnsQuery = "SHOW COLUMNS FROM bookings LIKE 'UpdatedBy'";
            $columnsResult = $conn->query($columnsQuery);
            $hasUpdatedBy = $columnsResult->num_rows > 0;
            
            // Build UPDATE query and parameters array
            $updateFields = [
                "HotelID=?", "FromDate=?", "ToDate=?", "RoomTypeID=?", "RoomNumber=?", "BookedInID=?",
                "ActivityID=?", "ActivityDate=?", "PickupTime=?", "DropOffTime=?",
                "TripID=?", "TripDate=?", "Departure=?", "Arrival=?", "AirlineID=?", "TKTNo=?", "GroupNumber=?",
                "Amount=?", "CurrencyID=?", "PaymentDate=?", "PaymentMethodID=?", "PaidStatusID=?",
                "Notes=?"
            ];
            
            $params = [
                $hotelId, $fromDate, $toDate, $roomTypeId, $roomNumber, $bookedInId,
                $activityID, $activityDate, $pickupTime, $dropOffTime,
                $tripId, $tripDate, $departure, $arrival, $airlineId, $tktNo, $groupNumber,
                $amount, $currencyId, $paymentDate, $paymentMethodId, $paidStatusId,
                $notes
            ];
            
            $types = "ississississssissdisiis";
            
            // Add UpdatedAt if column exists
            if ($hasUpdatedAt) {
                $updateFields[] = "UpdatedAt=NOW()";
            }
            
            // Add UpdatedBy if column exists
            if ($hasUpdatedBy) {
                $updateFields[] = "UpdatedBy=?";
                $params[] = $current_user_id;
                $types .= "i";
            }
            
            // Add BookingID for WHERE clause
            $params[] = $bookingID;
            $types .= "i";
            
            $sql = "UPDATE bookings SET " . implode(", ", $updateFields) . " WHERE BookingID = ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            
            if ($stmt->execute()) {
                $message = "<div class='alert alert-success'>Booking #{$bookingID} updated successfully!</div>";
            } else {
                $message = "<div class='alert alert-danger'>Failed to update booking: " . $stmt->error . "</div>";
            }
            $stmt->close();
        } catch (Exception $e) {
            $message = "<div class='alert alert-danger'>Database error: " . $e->getMessage() . "</div>";
        }
    }
}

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

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['view_all']) || isset($_GET['action'])) {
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
    <title>Ultimate Booking Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f7f6; }
        .main-card { background: white; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08 ); margin-top: 20px; }
        .header-section { background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; padding: 25px; text-align: center; position: relative; }
        .table th { font-size: 0.8rem; white-space: nowrap; }
        .table td { font-size: 0.85rem; }
        .back-button { position: absolute; top: 20px; left: 20px; }
        .modal-body h6 { font-weight: bold; color: #0056b3; border-bottom: 2px solid #007bff; padding-bottom: 5px; margin-top: 1rem; margin-bottom: 1rem; }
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
                <a href="admin_dashboard.php" class="btn btn-light back-button" title="Back to Dashboard"><i class="bi bi-arrow-left-circle"></i> Back</a>
                <h1 class="page-title"> Booking Management</h1>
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
                                <th class="no-print">Actions</th>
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
                                <td class="no-print">
                                    <button class="btn btn-sm btn-warning" onclick='editBooking(<?php echo json_encode($row); ?>)'><i class="bi bi-pencil-square"></i></button>
                                    <a href="?action=delete&id=<?php echo $row['BookingID']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?');"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <form id="editForm" method="post" action="">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Booking</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" id="editBookingID" name="bookingID">
                        
                        <h6><i class="bi bi-building"></i> Hotel & Room</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">Hotel</label><select class="form-select" id="editHotelId" name="hotelId"><option value="">Select</option><?php foreach ($hotels as $item): ?><option value="<?php echo $item['idHotel']; ?>"><?php echo htmlspecialchars($item['HotelName']); ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Booked In</label><select class="form-select" id="editBookedInId" name="bookedInId"><option value="">Select</option><?php foreach ($bookedInLocations as $item): ?><option value="<?php echo $item['BookedInID']; ?>"><?php echo htmlspecialchars($item['Description']); ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-4 mb-3"><label class="form-label">From Date</label><input type="date" class="form-control" id="editFromDate" name="fromDate"></div>
                            <div class="col-md-4 mb-3"><label class="form-label">To Date</label><input type="date" class="form-control" id="editToDate" name="toDate"></div>
                            <div class="col-md-4 mb-3"><label class="form-label">Room No</label><input type="text" class="form-control" id="editRoomNumber" name="roomNumber"></div>
                            <div class="col-md-12 mb-3"><label class="form-label">Room Type</label><select class="form-select" id="editRoomTypeId" name="roomTypeId"><option value="">Select</option><?php foreach ($roomTypes as $item): ?><option value="<?php echo $item['RoomTypeID']; ?>"><?php echo htmlspecialchars($item['RoomTypeName']); ?></option><?php endforeach; ?></select></div>
                        </div>

                        <h6><i class="bi bi-person-walking"></i> Activity</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">Activity</label><select class="form-select" id="editActivityID" name="activityID"><option value="">Select</option><?php foreach ($activitiesList as $item): ?><option value="<?php echo $item['ActivityID']; ?>"><?php echo htmlspecialchars($item['ActivityName']); ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Activity Date</label><input type="date" class="form-control" id="editActivityDate" name="activityDate"></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Pickup</label><input type="time" class="form-control" id="editPickupTime" name="pickupTime"></div>
                            <div class="col-md-6 mb-3"><label class="form-label">DropOff</label><input type="time" class="form-control" id="editDropOffTime" name="dropOffTime"></div>
                        </div>

                        <h6><i class="bi bi-airplane"></i> Trip & Flight</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">Trip</label><select class="form-select" id="editTripId" name="tripId"><option value="">Select</option><?php foreach ($trips as $item): ?><option value="<?php echo $item['TripID']; ?>"><?php echo htmlspecialchars($item['TripName']); ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Trip Date</label><input type="date" class="form-control" id="editTripDate" name="tripDate"></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Departure</label><input type="time" class="form-control" id="editDeparture" name="departure"></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Arrival</label><input type="time" class="form-control" id="editArrival" name="arrival"></div>
                            <div class="col-md-12 mb-3"><label class="form-label">Airline</label><select class="form-select" id="editAirlineId" name="airlineId"><option value="">Select</option><?php foreach ($airlines as $item): ?><option value="<?php echo $item['AirlineID']; ?>"><?php echo htmlspecialchars($item['AirlineName']); ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-6 mb-3"><label class="form-label">TKT No</label><input type="text" class="form-control" id="editTktNo" name="tktNo"></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Group No</label><input type="text" class="form-control" id="editGroupNumber" name="groupNumber"></div>
                        </div>

                        <h6><i class="bi bi-cash-coin"></i> Payment</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">Amount</label><input type="number" step="0.01" class="form-control" id="editAmount" name="amount"></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Currency</label><select class="form-select" id="editCurrencyId" name="currencyId"><option value="">Select</option><?php foreach ($currencies as $item): ?><option value="<?php echo $item['CurrencyID']; ?>"><?php echo htmlspecialchars($item['CurrencyCode']); ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-4 mb-3"><label class="form-label">Payment Method</label><select class="form-select" id="editPaymentMethodId" name="paymentMethodId"><option value="">Select</option><?php foreach ($paymentMethods as $item): ?><option value="<?php echo $item['PaymentMethodID']; ?>"><?php echo htmlspecialchars($item['MethodName']); ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-4 mb-3"><label class="form-label">Paid Status</label><select class="form-select" id="editPaidStatusId" name="paidStatusId"><option value="">Select</option><?php foreach ($paidStatus as $item): ?><option value="<?php echo $item['PaidStatusID']; ?>"><?php echo htmlspecialchars($item['StatusName']); ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-4 mb-3"><label class="form-label">Payment Date</label><input type="date" class="form-control" id="editPaymentDate" name="paymentDate"></div>
                        </div>

                        <h6><i class="bi bi-journal-text"></i> Notes</h6>
                        <div class="row">
                            <div class="col-12 mb-3"><textarea class="form-control" id="editNotes" name="notes" rows="3"></textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <div class="me-auto text-muted small">
                            Created by: <strong id="modalCreator"></strong>
                            <?php if ($hasUpdatedBy): ?>
                            | Last updated by: <strong id="modalUpdater"></strong>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const editModal = new bootstrap.Modal(document.getElementById('editModal' ));
        const hasUpdatedBy = <?php echo $hasUpdatedBy ? 'true' : 'false'; ?>;

        function editBooking(data) {
            const setValue = (id, value) => {
                const el = document.getElementById(id);
                if (el) el.value = value === null ? '' : value;
            };

            setValue('editBookingID', data.BookingID);
            
            // Hotel Info
            setValue('editHotelId', data.HotelID);
            setValue('editFromDate', data.FromDate);
            setValue('editToDate', data.ToDate);
            setValue('editRoomTypeId', data.RoomTypeID);
            setValue('editRoomNumber', data.RoomNumber);
            setValue('editBookedInId', data.BookedInID);

            // Activity Info
            setValue('editActivityID', data.ActivityID);
            setValue('editActivityDate', data.ActivityDate);
            setValue('editPickupTime', data.PickupTime);
            setValue('editDropOffTime', data.DropOffTime);

            // Trip & Flight Info
            setValue('editTripId', data.TripID);
            setValue('editTripDate', data.TripDate);
            setValue('editDeparture', data.Departure);
            setValue('editArrival', data.Arrival);
            setValue('editAirlineId', data.AirlineID);
            setValue('editTktNo', data.TKTNo);
            setValue('editGroupNumber', data.GroupNumber);

            // Payment Info
            setValue('editAmount', data.Amount);
            setValue('editCurrencyId', data.CurrencyID);
            setValue('editPaymentMethodId', data.PaymentMethodID);
            setValue('editPaidStatusId', data.PaidStatusID);
            setValue('editPaymentDate', data.PaymentDate);
            
            setValue('editNotes', data.Notes);

            // Set creator and updater info in modal footer
            document.getElementById('modalCreator').textContent = data.BookedByUserName || 'N/A';
            if (hasUpdatedBy) {
                const updaterElement = document.getElementById('modalUpdater');
                if (updaterElement) {
                    updaterElement.textContent = data.UpdatedByUserName || 'N/A';
                }
            }
            
            editModal.show();
        }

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