<?php

session_start();

if (!isset($_SESSION['user_id'])) {
 
}

$current_user_id = $_SESSION['user_id'] ?? 15; 

require_once 'connection/config.php';

if (!isset($conn) || $conn->connect_error) {
    die("Database connection failed.");
}

$message = "";
$showResults = false;
$searchResults = [];

// Handle view all
if (isset($_GET['view_all']) && $_GET['view_all'] == '1') {
    $showResults = true;
    
    $sql = "SELECT 
                b.BookingID,
                c.FullName,
                c.Age,
                c.CurrentAgeCategory,
                c.Company,
                c.RefNo,
                h.HotelName,
                t.TripName,
                b.TripDate,
                b.Departure,
                b.Arrival,
                air.AirlineName,
                b.Amount,
                curr.CurrencyCode,
                ps.StatusName as PaidStatusName
            FROM bookings b
            LEFT JOIN clients c ON b.ClientID = c.ClientID
            LEFT JOIN hotel h ON b.HotelID = h.idHotel
            LEFT JOIN trips t ON b.TripID = t.TripID
            LEFT JOIN airlines air ON b.AirlineID = air.AirlineID
            LEFT JOIN currencies curr ON b.CurrencyID = curr.CurrencyID
            LEFT JOIN paid_status ps ON b.PaidStatusID = ps.PaidStatusID
            WHERE b.TripDate IS NOT NULL
            ORDER BY b.TripDate DESC";
    
    try {
        $result = $conn->query($sql);
        if ($result) {
            while ($row = $result->fetch_assoc()) { 
                $searchResults[] = $row; 
            }
        }
    } catch (Exception $e) {
        $message = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
    }
}

// Handle search
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_trips'])) {
    $showResults = true;
    $searchResults = [];
    $search_type = $_POST['search_type'];
    
    if ($search_type == 'date_range') {
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        
        if (!empty($start_date) && !empty($end_date)) {
            $sql = "SELECT 
                        b.BookingID,
                        c.FullName,
                        c.Age,
                        c.CurrentAgeCategory,
                        c.Company,
                        c.RefNo,
                        h.HotelName,
                        t.TripName,
                        b.TripDate,
                        b.Departure,
                        b.Arrival,
                        air.AirlineName,
                        b.Amount,
                        curr.CurrencyCode,
                        ps.StatusName as PaidStatusName
                    FROM bookings b
                    LEFT JOIN clients c ON b.ClientID = c.ClientID
                    LEFT JOIN hotel h ON b.HotelID = h.idHotel
                    LEFT JOIN trips t ON b.TripID = t.TripID
                    LEFT JOIN airlines air ON b.AirlineID = air.AirlineID
                    LEFT JOIN currencies curr ON b.CurrencyID = curr.CurrencyID
                    LEFT JOIN paid_status ps ON b.PaidStatusID = ps.PaidStatusID
                    WHERE b.TripDate IS NOT NULL 
                    AND DATE(b.TripDate) >= ? 
                    AND DATE(b.TripDate) <= ?
                    ORDER BY b.TripDate DESC";
            
            try {
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $start_date, $end_date);
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) { 
                    $searchResults[] = $row; 
                }
                $stmt->close();
                $message = "<div class='alert alert-success'>Found " . count($searchResults) . " trip(s) between " . $start_date . " and " . $end_date . "</div>";
            } catch (Exception $e) {
                $message = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
            }
        } else {
            $message = "<div class='alert alert-danger'>Please enter both start and end dates</div>";
        }
    } elseif ($search_type == 'general') {
        $search_term = trim($_POST['search_term'] ?? '');
        
        if (!empty($search_term)) {
            $sql = "SELECT 
                        b.BookingID,
                        c.FullName,
                        c.Age,
                        c.CurrentAgeCategory,
                        c.Company,
                        c.RefNo,
                        h.HotelName,
                        t.TripName,
                        b.TripDate,
                        b.Departure,
                        b.Arrival,
                        air.AirlineName,
                        b.Amount,
                        curr.CurrencyCode,
                        ps.StatusName as PaidStatusName
                    FROM bookings b
                    LEFT JOIN clients c ON b.ClientID = c.ClientID
                    LEFT JOIN hotel h ON b.HotelID = h.idHotel
                    LEFT JOIN trips t ON b.TripID = t.TripID
                    LEFT JOIN airlines air ON b.AirlineID = air.AirlineID
                    LEFT JOIN currencies curr ON b.CurrencyID = curr.CurrencyID
                    LEFT JOIN paid_status ps ON b.PaidStatusID = ps.PaidStatusID
                    WHERE (c.FullName LIKE ? 
                    OR t.TripName LIKE ? 
                    OR air.AirlineName LIKE ?)
                    AND b.TripDate IS NOT NULL
                    ORDER BY b.TripDate DESC";
            
            $searchPattern = "%$search_term%";
            try {
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sss", $searchPattern, $searchPattern, $searchPattern);
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) { 
                    $searchResults[] = $row; 
                }
                $stmt->close();
                $message = "<div class='alert alert-success'>Found " . count($searchResults) . " trip(s) matching '" . htmlspecialchars($search_term) . "'</div>";
            } catch (Exception $e) {
                $message = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
            }
        } else {
            $message = "<div class='alert alert-danger'>Please enter search term</div>";
        }
    }
}

// Calculate total trips
$total_trips = count($searchResults);

// Analyze data for charts
$age_category_stats = [];
$hotel_stats = [];

foreach ($searchResults as $row) {
    // Age Category statistics
    $age_cat = $row['CurrentAgeCategory'] ?? 'Unknown';
    if (!isset($age_category_stats[$age_cat])) {
        $age_category_stats[$age_cat] = 0;
    }
    $age_category_stats[$age_cat]++;
    
    // Hotel statistics
    $hotel = $row['HotelName'] ?? 'Unknown';
    if (!isset($hotel_stats[$hotel])) {
        $hotel_stats[$hotel] = 0;
    }
    $hotel_stats[$hotel]++;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trip Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f7f6; }
        .main-card { background: white; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-top: 20px; }
        .header-section { background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; padding: 25px; text-align: center; position: relative; border-radius: 15px 15px 0 0; }
        .table th { font-size: 0.85rem; white-space: nowrap; background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; }
        .table td { font-size: 0.85rem; }
        .search-box { background: #f8f9fa; border-radius: 10px; padding: 1.5rem; margin-bottom: 1rem; border: 1px solid #dee2e6; }
        .badge-paid { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); padding: 0.4rem 0.8rem; border-radius: 10px; font-weight: 500; color: white; }
        .badge-unpaid { background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); padding: 0.4rem 0.8rem; border-radius: 10px; font-weight: 500; color: white; }
        .chart-container { background: white; border-radius: 10px; padding: 1.5rem; margin-top: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border: 1px solid #dee2e6; max-width: 500px; margin-left: auto; margin-right: auto; }
        .chart-title { font-size: 1.1rem; font-weight: 600; color: #333; margin-bottom: 1rem; text-align: center; }
        .print-chart-btn { margin-top: 1rem; }
        .total-trips-footer { background: linear-gradient(135deg, #6f42c1 0%, #5a32a3 100%); color: white; font-weight: 600; font-size: 1rem; }
        .table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        
        /* Print Styles - الجزء المهم */
        @media print {
            /* إخفاء كل شيء افتراضياً */
            body * {
                visibility: hidden;
            }
            
            /* إخفاء عناصر معينة تماماً */
            .no-print {
                display: none !important;
            }
            
            /* إظهار الجدول فقط عند طباعة الجدول */
            body.print-table .printable-table,
            body.print-table .printable-table * {
                visibility: visible !important;
            }
            
            body.print-table .printable-table {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            
            /* إظهار الرسوم البيانية فقط عند طباعة الرسوم */
            body.print-charts .chart-section,
            body.print-charts .chart-section * {
                visibility: visible !important;
            }
            
            body.print-charts .chart-section {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            
            /* تنسيق الطباعة */
            .table { 
                font-size: 10px !important; 
            }
            
            .chart-container { 
                max-width: 100%; 
                box-shadow: none; 
                page-break-inside: avoid; 
                margin: 20px auto;
            }
            
            canvas { 
                max-width: 100% !important; 
                height: auto !important; 
            }
        }
        
        @media (max-width: 1200px) {
            .table { min-width: 1400px; }
        }
        @media (max-width: 992px) {
            .container-fluid { padding: 0.5rem; }
            .main-card { margin-top: 10px; border-radius: 10px; }
            .header-section { padding: 15px; border-radius: 10px 10px 0 0; }
            .header-section h1 { font-size: 1.5rem; }
            .search-box { padding: 1rem; }
            .search-box h6 { font-size: 0.95rem; }
            .chart-container { padding: 1rem; }
        }
        @media (max-width: 576px) {
            .header-section h1 { font-size: 1.2rem; }
            .search-box { padding: 0.8rem; margin-bottom: 0.8rem; }
            .search-box h6 { font-size: 0.9rem; }
            .btn { font-size: 0.85rem; padding: 0.5rem 0.8rem; }
            .chart-container { padding: 0.8rem; }
            .chart-title { font-size: 1rem; }
        }
    </style>
</head>
<body>
    <div class="container-fluid mt-4">
        <div class="main-card">
            <div class="header-section no-print">
                <h1 class="page-title"><i class="bi bi-file-text"></i> Trip Report</h1>
            </div>
            
            <div class="p-4">
                <?php if ($message): ?>
                    <div id="message-container" class="no-print"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <!-- View All Button -->
                <div class="search-box no-print">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="bi bi-search"></i> Search Options</h6>
                        <a href="?view_all=1" class="btn btn-primary">
                            <i class="bi bi-list-ul"></i> View All Trips
                        </a>
                    </div>
                </div>
                
                <!-- Search by Date Range -->
                <div class="search-box no-print">
                    <h6 class="mb-3"><i class="bi bi-calendar-range"></i> Search by Date Range</h6>
                    <form method="POST">
                        <input type="hidden" name="search_type" value="date_range">
                        <div class="row g-3">
                            <div class="col-md-5 col-12">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" name="start_date" required>
                            </div>
                            <div class="col-md-5 col-12">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" name="end_date" required>
                            </div>
                            <div class="col-md-2 col-12">
                                <label class="form-label d-none d-md-block">&nbsp;</label>
                                <button type="submit" name="search_trips" class="btn btn-primary w-100">
                                    <i class="bi bi-search"></i> Search
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <div class="search-box no-print">
                    <h6 class="mb-3"><i class="bi bi-search"></i> Search by Client / Trip / Airline</h6>
                    <form method="POST">
                        <input type="hidden" name="search_type" value="general">
                        <div class="row g-3">
                            <div class="col-md-10 col-12">
                                <input type="text" class="form-control" name="search_term" placeholder="Enter client name, trip name, or airline name" required>
                                <small class="text-muted">Search will look for matches in client names, trip names, and airline names</small>
                            </div>
                            <div class="col-md-2 col-12">
                                <button type="submit" name="search_trips" class="btn btn-primary w-100">
                                    <i class="bi bi-search"></i> Search
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <?php if ($showResults && !empty($searchResults)): ?>
                
                <!-- Print Buttons -->
                <div class="text-end mb-3 no-print">
                    <button onclick="printTable()" class="btn btn-success me-2">
                        <i class="bi bi-printer"></i> Print Table
                    </button>
                    <button onclick="printCharts()" class="btn btn-info">
                        <i class="bi bi-printer"></i> Print Charts
                    </button>
                </div>
                
                <!-- Results Table -->
                <div class="table-responsive printable-table">
                    <table class="table table-striped table-hover table-bordered mb-0">
                        <thead>
                            <tr>
                                <th class="text-center">#</th>
                                <th>Client</th>
                                <th>Age</th>
                                <th>Category</th>
                                <th>Company</th>
                                <th>Ref No</th>
                                <th>Hotel</th>
                                <th>Trip</th>
                                <th>Trip Date</th>
                                <th>Departure</th>
                                <th>Arrival</th>
                                <th>Airline</th>
                                <th>Amount</th>
                                <th>Paid Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($searchResults as $index => $row): ?>
                            <tr>
                                <td class="text-center"><strong><?php echo $index + 1; ?></strong></td>
                                <td><?php echo htmlspecialchars($row['FullName'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['Age'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['CurrentAgeCategory'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['Company'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['RefNo'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['HotelName'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['TripName'] ?? 'N/A'); ?></td>
                                <td><?php echo !empty($row['TripDate']) ? date('Y-m-d', strtotime($row['TripDate'])) : 'N/A'; ?></td>
                                <td><?php echo htmlspecialchars($row['Departure'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['Arrival'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['AirlineName'] ?? 'N/A'); ?></td>
                                <td><strong><?php echo htmlspecialchars($row['CurrencyCode'] ?? '$') . number_format($row['Amount'] ?? 0, 2); ?></strong></td>
                                <td>
                                    <?php if ($row['PaidStatusName'] == 'Yes' || $row['PaidStatusName'] == 'Paid'): ?>
                                        <span class="badge badge-paid">Paid</span>
                                    <?php else: ?>
                                        <span class="badge badge-unpaid">Unpaid</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="total-trips-footer">
                                <td colspan="14" class="text-center py-3">
                                    <i class="bi bi-airplane-fill"></i> Total Trips: <?php echo $total_trips; ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <!-- Charts Section -->
                <div class="row mt-4 chart-section">
                    <!-- Age Category Chart -->
                    <div class="col-lg-6 col-12 mb-3">
                        <div class="chart-container">
                            <div class="chart-title">
                                <i class="bi bi-pie-chart-fill text-primary"></i> Trips by Age Category
                            </div>
                            <canvas id="ageCategoryChart"></canvas>
                        </div>
                    </div>
                    
                    <!-- Hotel Chart -->
                    <div class="col-lg-6 col-12 mb-3">
                        <div class="chart-container">
                            <div class="chart-title">
                                <i class="bi bi-pie-chart-fill text-success"></i> Trips by Hotel
                            </div>
                            <canvas id="hotelChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <?php elseif ($showResults): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-search" style="font-size: 4rem; color: #6c757d;"></i>
                        <h5 class="text-muted mt-3">No trips found</h5>
                        <p class="text-muted">Try different search criteria</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Print Table Function
        function printTable() {
            document.body.classList.add('print-table');
            document.body.classList.remove('print-charts');
            window.print();
            setTimeout(() => {
                document.body.classList.remove('print-table');
            }, 100);
        }
        
        // Print Charts Function
        function printCharts() {
            document.body.classList.add('print-charts');
            document.body.classList.remove('print-table');
            window.print();
            setTimeout(() => {
                document.body.classList.remove('print-charts');
            }, 100);
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide messages
            const messageContainer = document.getElementById('message-container');
            if (messageContainer) {
                setTimeout(() => {
                    messageContainer.style.transition = 'opacity 0.5s ease';
                    messageContainer.style.opacity = '0';
                    setTimeout(() => messageContainer.remove(), 500);
                }, 5000);
            }
            
            <?php if ($showResults && !empty($searchResults)): ?>
            
            // Age Category Chart
            const ageCategoryData = <?php echo json_encode($age_category_stats); ?>;
            const ageCategoryLabels = Object.keys(ageCategoryData);
            const ageCategoryValues = Object.values(ageCategoryData);
            
            const ageCategoryCtx = document.getElementById('ageCategoryChart').getContext('2d');
            new Chart(ageCategoryCtx, {
                type: 'pie',
                data: {
                    labels: ageCategoryLabels,
                    datasets: [{
                        data: ageCategoryValues,
                        backgroundColor: [
                            '#dc3545',
                            '#28a745',
                            '#007bff',
                            '#ffc107',
                            '#17a2b8',
                            '#6610f2',
                            '#fd7e14',
                            '#20c997'
                        ],
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 15,
                                font: {
                                    size: 12
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.parsed || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = ((value / total) * 100).toFixed(1);
                                    return label + ': ' + value + ' (' + percentage + '%)';
                                }
                            }
                        },
                        datalabels: {
                            color: '#fff',
                            font: {
                                weight: 'bold',
                                size: 14
                            },
                            formatter: function(value, context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return value + '\n(' + percentage + '%)';
                            }
                        }
                    }
                },
                plugins: [ChartDataLabels]
            });
            
            
            // Hotel Chart
            const hotelData = <?php echo json_encode($hotel_stats); ?>;
            const hotelLabels = Object.keys(hotelData);
            const hotelValues = Object.values(hotelData);
            
            const hotelCtx = document.getElementById('hotelChart').getContext('2d');
            new Chart(hotelCtx, {
                type: 'pie',
                data: {
                    labels: hotelLabels,
                    datasets: [{
                        data: hotelValues,
                        backgroundColor: [
                            '#28a745',
                            '#17a2b8',
                            '#ffc107',
                            '#dc3545',
                            '#6610f2',
                            '#fd7e14',
                            '#20c997',
                            '#6c757d'
                        ],
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 15,
                                font: {
                                    size: 12
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.parsed || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = ((value / total) * 100).toFixed(1);
                                    return label + ': ' + value + ' (' + percentage + '%)';
                                }
                            }
                        },
                        datalabels: {
                            color: '#fff',
                            font: {
                                weight: 'bold',
                                size: 14
                            },
                            formatter: function(value, context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return value + '\n(' + percentage + '%)';
                            }
                        }
                    }
                },
                plugins: [ChartDataLabels]
            });
            
            <?php endif; ?>
        });
    </script>
</body>
</html>