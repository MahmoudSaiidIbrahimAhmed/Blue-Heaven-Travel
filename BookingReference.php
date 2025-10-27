<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    // Session check - redirect if needed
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
$totalClients = 0;

// Build base SQL query
$baseSql = "SELECT 
                b.BookingID,
                c.FullName as ClientName,
                c.Age,
                c.CurrentAgeCategory,
                c.RefNo,
                c.Company,
                h.HotelName,
                b.FromDate,
                b.ToDate,
                rt.RoomTypeName,
                b.RoomNumber,
                b.PickupTime,
                a.ActivityName,
                b.ActivityDate
            FROM bookings b
            LEFT JOIN clients c ON b.ClientID = c.ClientID
            LEFT JOIN hotel h ON b.HotelID = h.idHotel
            LEFT JOIN room_types rt ON b.RoomTypeID = rt.RoomTypeID
            LEFT JOIN activities a ON b.ActivityID = a.ActivityID";

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['view_all'])) {
    $showResults = true;
    $sql = $baseSql;
    $conditions = [];
    $params = [];
    $types = "";

    // Search by Client Name
    if (isset($_POST['search_report']) && !empty(trim($_POST['clientName']))) {
        $clientName = "%" . trim($_POST['clientName']) . "%";
        $conditions[] = "c.FullName LIKE ?";
        $params[] = $clientName;
        $types .= "s";
    }

    // Search by RefNo
    if (isset($_POST['search_report']) && !empty(trim($_POST['refNo']))) {
        $refNo = "%" . trim($_POST['refNo']) . "%";
        $conditions[] = "c.RefNo LIKE ?";
        $params[] = $refNo;
        $types .= "s";
    }

    // Add WHERE clause if conditions exist
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $sql .= " ORDER BY b.BookingID DESC";

    try {
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) { 
            $searchResults[] = $row; 
        }
        $stmt->close();

        // Calculate total clients
        $totalClients = count($searchResults);

        if (empty($searchResults) && isset($_POST['search_report'])) {
             $message .= "<div class='alert alert-warning'>No records found.</div>";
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
    <title>Hotel & Activity Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f7f6; }
        .main-card { background: white; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-top: 20px; }
        .header-section { background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; padding: 25px; text-align: center; }
        .table th { font-size: 0.85rem; white-space: nowrap; background-color: #0056b3; color: white; }
        .table td { font-size: 0.85rem; }
        .stats-card { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 20px; border-radius: 10px; text-align: center; margin-bottom: 20px; }
        .stats-card h2 { font-size: 2.5rem; font-weight: bold; margin: 0; }
        .stats-card p { margin: 0; font-size: 1.1rem; }
        @media print { 
            .no-print { display: none !important; } 
            body * { visibility: hidden; }
            .printable-area, .printable-area * { visibility: visible; }
            .printable-area { position: absolute; left: 0; top: 0; width: 100%; }
            .table th { background-color: #0056b3 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="container-fluid mt-4">
        <div class="main-card">
            <div class="header-section no-print">
                <h1 class="page-title"> Booking Reference</h1>
            </div>
            
            <div class="p-4 no-print">
                <form method="post" action="" class="p-3 bg-light border rounded-3">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="clientName" class="form-label"><strong><i class="bi bi-person"></i> Client Name</strong></label>
                            <input type="text" id="clientName" class="form-control" placeholder="Enter client name..." name="clientName" value="<?php echo isset($_POST["clientName"]) ? htmlspecialchars($_POST["clientName"]) : ''; ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="refNo" class="form-label"><strong><i class="bi bi-hash"></i> Reference Number</strong></label>
                            <input type="text" id="refNo" class="form-control" placeholder="Enter reference number..." name="refNo" value="<?php echo isset($_POST["refNo"]) ? htmlspecialchars($_POST["refNo"]) : ''; ?>">
                        </div>
                        <div class="col-12">
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <button class="btn btn-primary" type="submit" name="search_report"><i class="bi bi-search"></i> Search</button>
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
                
                <?php if ($showResults): ?>
                    <div class="row no-print">
                        <div class="col-md-4 mx-auto">
                            <div class="stats-card">
                                <h2><?php echo $totalClients; ?></h2>
                                <p><i class="bi bi-people-fill"></i> Total Clients</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($showResults && !empty($searchResults)): ?>
                <div class="d-flex justify-content-between align-items-center mb-3 no-print">
                    <h3 class="text-primary"><i class="bi bi-table"></i> Report Results</h3>
                    <button onclick="window.print()" class="btn btn-secondary"><i class="bi bi-printer"></i> Print</button>
                </div>
                <div class="table-responsive printable-area">
                    <table class="table table-striped table-hover table-bordered mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Age</th>
                                <th>Age Category</th>
                                <th>Ref No</th>
                                <th>Company</th>
                                <th>Hotel</th>
                                <th>From Date</th>
                                <th>To Date</th>
                                <th>Room Type</th>
                                <th>Room No</th>
                                <th>Pickup</th>
                                <th>Activity</th>
                                <th>Activity Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($searchResults as $row): ?>
                            <tr>
                                <td><span class="badge bg-primary">#<?php echo $row["BookingID"]; ?></span></td>
                                <td><?php echo htmlspecialchars($row["ClientName"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["Age"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["CurrentAgeCategory"] ?? "-"); ?></td>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row["RefNo"] ?? "-"); ?></span></td>
                                <td><?php echo htmlspecialchars($row["Company"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["HotelName"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["FromDate"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["ToDate"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["RoomTypeName"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["RoomNumber"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["PickupTime"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["ActivityName"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["ActivityDate"] ?? "-"); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php elseif ($showResults && empty($searchResults)): ?>
                    <div class="alert alert-info text-center">
                        <i class="bi bi-info-circle"></i> No records found. Try adjusting your search criteria.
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