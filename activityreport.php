<?php

session_start();

// Check if user is logged in, if not redirect to login
// Uncomment the lines below when you want to enable session checking
/*
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
*/

// Get user role to determine back button destination
// Check multiple possible session variables for role
$user_role = $_SESSION['role'] ?? $_SESSION['user_role'] ?? $_SESSION['user_type'] ?? null;

// If no role in session, try to get it from database
if (!$user_role && isset($_SESSION['user_id'])) {
    try {
        $user_id = $_SESSION['user_id'];
        $roleQuery = "SELECT role FROM users WHERE UserID = ?";
        $stmt = $conn->prepare($roleQuery);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $user_role = $row['role'];
        }
        $stmt->close();
    } catch (Exception $e) {
        // If database query fails, default to employee
        $user_role = 'employee';
    }
}

// Determine back URL based on role
if (strtolower($user_role) === 'admin' || strtolower($user_role) === 'administrator') {
    $back_url = 'admin_dashboard.php';
} else {
    $back_url = 'employee_dashboard.php';
}

// For testing/debugging - uncomment to see what role is detected
echo "<!-- Debug: User role detected: " . htmlspecialchars($user_role ?? 'none') . " -->";

// Current user ID (use session if available, otherwise default)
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
$activitiesList = [];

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

try {
    $activitiesList = fetchData($conn, "SELECT ActivityID, ActivityName FROM activities ORDER BY ActivityName ASC");
} catch (Exception $e) {
    $message .= "<div class='alert alert-danger'>Could not fetch dropdown data.</div>";
}

// Build base SQL query for simplified report with Reference No
$baseSql = "SELECT 
                b.BookingID,
                c.FullName,
                c.RefNo,
                a.ActivityName,
                b.ActivityDate,
                h.HotelName,
                b.RoomNumber,
                b.PickupTime,
                b.DropOffTime,
                pm.MethodName as PaymentMethodName,
                b.Amount,
                curr.CurrencyCode
            FROM bookings b
            LEFT JOIN clients c ON b.ClientID = c.ClientID
            LEFT JOIN activities a ON b.ActivityID = a.ActivityID
            LEFT JOIN hotel h ON b.HotelID = h.idHotel
            LEFT JOIN payment_methods pm ON b.PaymentMethodID = pm.PaymentMethodID
            LEFT JOIN currencies curr ON b.CurrencyID = curr.CurrencyID";

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['view_all'])) {
    $showResults = true;
    $sql = $baseSql;
    $whereConditions = [];
    $params = [];
    $types = "";

    // Search by Activity Name
    if (isset($_POST['activity_search']) && !empty(trim($_POST['activity_search']))) {
        $activitySearch = trim($_POST['activity_search']);
        $whereConditions[] = "a.ActivityName LIKE ?";
        $params[] = "%" . $activitySearch . "%";
        $types .= "s";
    }

    // Search by Activity Date
    if (isset($_POST['activity_date']) && !empty($_POST['activity_date'])) {
        $whereConditions[] = "b.ActivityDate = ?";
        $params[] = $_POST['activity_date'];
        $types .= "s";
    }

    // Search by Client Name
    if (isset($_POST['client_name']) && !empty(trim($_POST['client_name']))) {
        $clientName = trim($_POST['client_name']);
        $whereConditions[] = "c.FullName LIKE ?";
        $params[] = "%" . $clientName . "%";
        $types .= "s";
    }

    if (!empty($whereConditions)) {
        $sql .= " WHERE " . implode(" AND ", $whereConditions);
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

        if (empty($searchResults) && $_SERVER['REQUEST_METHOD'] === 'POST') {
             $message .= "<div class='alert alert-warning'>No bookings found matching your search criteria.</div>";
        }
    } catch (Exception $e) {
        $message .= "<div class='alert alert-danger'>DB Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// Calculate activity totals
$activityTotals = [];
if (!empty($searchResults)) {
    foreach ($searchResults as $row) {
        $activityName = $row['ActivityName'] ?? 'N/A';
        if (!isset($activityTotals[$activityName])) {
            $activityTotals[$activityName] = 0;
        }
        $activityTotals[$activityName]++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { 
            font-family: 'Segoe UI', sans-serif; 
            background-color: #f4f7f6; 
        }
        .main-card { 
            background: white; 
            border-radius: 15px; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.08); 
            margin-top: 20px; 
        }
        .header-section { 
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); 
            color: white; 
            padding: 25px; 
            text-align: center; 
            position: relative; 
        }
        .table th { 
            font-size: 0.9rem; 
            white-space: nowrap; 
            background-color: #1a365d !important;
            color: white !important;
            border-color: #2c5aa0 !important;
        }
        .table-dark th {
            background-color: #1a365d !important;
            border-color: #2c5aa0 !important;
        }
        .table td { 
            font-size: 0.85rem; 
        }
        .back-button { 
            position: absolute; 
            top: 20px; 
            left: 20px; 
        }
        .totals-section {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
        @media print { 
            .no-print { display: none !important; } 
            body * { visibility: hidden; }
            .printable-area, .printable-area * { visibility: visible; }
            .printable-area { position: absolute; left: 0; top: 0; width: 100%; }
            .main-card { box-shadow: none; margin-top: 0; }
        }
    </style>
</head>
<body>
    <div class="container-fluid mt-4">
        <div class="main-card">
            <div class="header-section no-print">
                <h1 class="page-title"><i class="bi bi-graph-up"></i> Activity Report</h1>
            </div>
            
            <div class="p-4 no-print">
                <form method="post" action="" class="p-3 bg-light border rounded-3">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="activity_search" class="form-label">
                                <strong><i class="bi bi-search"></i> Activity Name</strong>
                            </label>
                            <input type="text" id="activity_search" class="form-control" 
                                   placeholder="Search by activity name..." 
                                   name="activity_search" 
                                   value="<?php echo isset($_POST["activity_search"]) ? htmlspecialchars($_POST["activity_search"]) : ''; ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="activity_date" class="form-label">
                                <strong><i class="bi bi-calendar"></i> Activity Date</strong>
                            </label>
                            <input type="date" id="activity_date" class="form-control" 
                                   name="activity_date" 
                                   value="<?php echo isset($_POST["activity_date"]) ? htmlspecialchars($_POST["activity_date"]) : ''; ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="client_name" class="form-label">
                                <strong><i class="bi bi-person"></i> Client Name</strong>
                            </label>
                            <input type="text" id="client_name" class="form-control" 
                                   placeholder="Search by client name..." 
                                   name="client_name" 
                                   value="<?php echo isset($_POST["client_name"]) ? htmlspecialchars($_POST["client_name"]) : ''; ?>">
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                <button class="btn btn-primary me-md-2" type="submit">
                                    <i class="bi bi-search"></i> Search
                                </button>
                                <a href="?view_all=1" class="btn btn-outline-secondary">
                                    <i class="bi bi-list-ul"></i> View All
                                </a>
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
                <div class="d-flex justify-content-between align-items-center mb-3 no-print">
                    <h3 class="text-primary">
                        <i class="bi bi-table"></i> Activity Results 
                        <span class="badge bg-primary"><?php echo count($searchResults); ?> Records</span>
                    </h3>
                    <button onclick="window.print()" class="btn btn-secondary">
                        <i class="bi bi-printer"></i> Print Report
                    </button>
                </div>

                <?php if (!empty($searchResults)): ?>
                <div class="table-responsive printable-area">
                    <table class="table table-striped table-hover table-bordered mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Reference No</th>
                                <th>Activity</th>
                                <th>Activity Date</th>
                                <th>Hotel</th>
                                <th>Room No</th>
                                <th>Pickup</th>
                                <th>DropOff</th>
                                <th>Payment Method</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($searchResults as $row): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-primary">#<?php echo $row["BookingID"]; ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($row["FullName"] ?? "-"); ?></td>
                                <td>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($row["RefNo"] ?? "-"); ?></span>
                                </td>
                                <td>
                                    <strong class="text-info"><?php echo htmlspecialchars($row["ActivityName"] ?? "-"); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($row["ActivityDate"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["HotelName"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["RoomNumber"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["PickupTime"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["DropOffTime"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["PaymentMethodName"] ?? "-"); ?></td>
                                <td>
                                    <strong class="text-success">
                                        <?php echo htmlspecialchars($row["CurrencyCode"] ?? "$") . " " . number_format($row["Amount"] ?? 0, 2); ?>
                                    </strong>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Activity Totals Section with Chart -->
                <?php if (!empty($activityTotals)): ?>
                <div class="totals-section printable-area">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="text-primary mb-0">
                            <i class="bi bi-bar-chart"></i> Activity Summary
                        </h4>
                        <button onclick="printChart()" class="btn btn-outline-primary btn-sm no-print">
                            <i class="bi bi-printer"></i> Print Chart
                        </button>
                    </div>
                    
                    <!-- Chart Container -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <canvas id="activityChart" width="400" height="200"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Data Table -->
                    <div class="row">
                        <?php foreach ($activityTotals as $activityName => $count): ?>
                        <div class="col-md-6 col-lg-4 mb-2">
                            <div class="card border-left-primary">
                                <div class="card-body py-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?php echo htmlspecialchars($activityName); ?></strong>
                                        </div>
                                        <div>
                                            <span class="badge bg-success"><?php echo $count; ?> bookings</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <hr>
                    <div class="text-center">
                        <h5 class="text-primary">
                            <i class="bi bi-calculator"></i> Total Activities: 
                            <span class="badge bg-primary"><?php echo array_sum($activityTotals); ?> bookings</span>
                        </h5>
                    </div>
                </div>
                <?php endif; ?>

                <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox display-1 text-muted"></i>
                    <h4 class="text-muted mt-3">No records found</h4>
                    <p class="text-muted">Try adjusting your search criteria or view all records.</p>
                </div>
                <?php endif; ?>
                
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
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

            // Create Chart if data exists
            <?php if (!empty($activityTotals)): ?>
            const ctx = document.getElementById('activityChart').getContext('2d');
            const activityData = {
                labels: [<?php echo implode(',', array_map(function($name) { return '"' . addslashes($name) . '"'; }, array_keys($activityTotals))); ?>],
                datasets: [{
                    label: 'Number of Bookings',
                    data: [<?php echo implode(',', array_values($activityTotals)); ?>],
                    backgroundColor: [
                        '#007bff', '#28a745', '#ffc107', '#dc3545', '#6f42c1',
                        '#fd7e14', '#20c997', '#e83e8c', '#6c757d', '#17a2b8'
                    ],
                    borderColor: '#ffffff',
                    borderWidth: 2
                }]
            };

            const config = {
                type: 'doughnut',
                data: activityData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Activity Distribution',
                            font: {
                                size: 16,
                                weight: 'bold'
                            }
                        },
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true
                            }
                        }
                    }
                }
            };

            const activityChart = new Chart(ctx, config);

            // Store chart reference globally for printing
            window.activityChart = activityChart;
            <?php endif; ?>
        });

        // Enhanced print functionality
        function printReport() {
            const printWindow = window.open('', '_blank');
            const printContent = document.querySelector('.printable-area').innerHTML;
            const styles = `
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; }
                    table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                    th, td { padding: 8px; border: 1px solid #ddd; text-align: left; }
                    th { background-color: #1a365d !important; color: white !important; font-weight: bold; }
                    .badge { padding: 2px 6px; border-radius: 3px; font-size: 0.8em; }
                    .bg-primary { background-color: #007bff !important; color: white; }
                    .bg-info { background-color: #17a2b8 !important; color: white; }
                    .bg-success { background-color: #28a745 !important; color: white; }
                    .text-success { color: #28a745 !important; }
                    .text-info { color: #17a2b8 !important; }
                    .totals-section { margin-top: 20px; padding: 15px; border: 1px solid #ddd; }
                    .card { border: 1px solid #ddd; margin-bottom: 10px; padding: 10px; }
                    @page { margin: 1cm; }
                </style>
            `;
            
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Activity Report</title>
                    ${styles}
                </head>
                <body>
                    <h1 style="text-align: center; color: #007bff;">Activity Report</h1>
                    <p style="text-align: center; color: #666;">Generated on ${new Date().toLocaleDateString()}</p>
                    ${printContent}
                </body>
                </html>
            `);
            
            printWindow.document.close();
            printWindow.focus();
            printWindow.print();
        }

        // Print chart functionality
        function printChart() {
            if (window.activityChart) {
                const chartCanvas = document.getElementById('activityChart');
                const printWindow = window.open('', '_blank');
                const chartImage = chartCanvas.toDataURL('image/png');
                
                printWindow.document.write(`
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Activity Chart</title>
                        <style>
                            body { 
                                font-family: Arial, sans-serif; 
                                margin: 20px; 
                                text-align: center; 
                            }
                            .chart-container { 
                                margin: 20px auto; 
                                max-width: 800px; 
                            }
                            .chart-title { 
                                color: #007bff; 
                                margin-bottom: 20px; 
                            }
                            img { 
                                max-width: 100%; 
                                height: auto; 
                            }
                            @page { margin: 1cm; }
                        </style>
                    </head>
                    <body>
                        <h1 class="chart-title">Activity Summary Chart</h1>
                        <p style="color: #666;">Generated on ${new Date().toLocaleDateString()}</p>
                        <div class="chart-container">
                            <img src="${chartImage}" alt="Activity Chart" />
                        </div>
                    </body>
                    </html>
                `);
                
                printWindow.document.close();
                printWindow.focus();
                setTimeout(() => {
                    printWindow.print();
                }, 100);
            }
        }

        // Override the onclick handler for print button
        if (document.querySelector('[onclick="window.print()"]')) {
            document.querySelector('[onclick="window.print()"]').onclick = printReport;
        }
    </script>
</body>
</html>