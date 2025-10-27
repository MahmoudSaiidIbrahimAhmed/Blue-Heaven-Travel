<?php

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");

session_start();


if (!isset($_SESSION['user_id'])) {
  
}

$current_user_id = $_SESSION['user_id'] ?? 15; 


require_once 'connection/config.php';

if (!isset($conn) || $conn->connect_error) {
    die("Database connection failed.");
}

$message = "";

if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}


$showResults = false;
$searchResults = [];
$hotels = $roomTypes = [];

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
    $hotels = fetchData($conn, "SELECT idHotel, HotelName FROM hotel ORDER BY HotelName ASC");
    $roomTypes = fetchData($conn, "SELECT RoomTypeID, RoomTypeName FROM room_types ORDER BY RoomTypeName ASC");
} catch (Exception $e) {
    $message .= "<div class='alert alert-danger'>Could not fetch dropdown data.</div>";
}


$baseSql = "SELECT 
                b.BookingID,
                b.ClientID,
                b.HotelID,
                b.FromDate,
                b.ToDate,
                b.RoomTypeID,
                b.RoomNumber,
                c.FullName, 
                c.RefNo,
                c.Age,
                c.CurrentAgeCategory,
                h.HotelName,
                rt.RoomTypeName
            FROM bookings b
            LEFT JOIN clients c ON b.ClientID = c.ClientID
            LEFT JOIN hotel h ON b.HotelID = h.idHotel
            LEFT JOIN room_types rt ON b.RoomTypeID = rt.RoomTypeID";


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search_bookings']) || isset($_GET['view_all'])) {
    $showResults = true;
    $sql = $baseSql;

    $conditions = [];
    $bindParams = [];
    $bindTypes = "";


    if (isset($_POST['search_bookings']) && !empty(trim($_POST['searchTerm']))) {
        $searchTerm = trim($_POST['searchTerm']);
        $searchPattern = "%" . $searchTerm . "%";
        $conditions[] = "(c.FullName LIKE ? OR h.HotelName LIKE ? OR c.RefNo LIKE ?)";
        $bindParams[] = $searchPattern;
        $bindParams[] = $searchPattern;
        $bindParams[] = $searchPattern;
        $bindTypes .= "sss";
    }

    
    if (isset($_POST['search_bookings'])) {
        if (!empty($_POST['fromDate'])) {
            $conditions[] = "b.FromDate >= ?";
            $bindParams[] = $_POST['fromDate'];
            $bindTypes .= "s";
        }
        
        if (!empty($_POST['toDate'])) {
            $conditions[] = "b.ToDate <= ?";
            $bindParams[] = $_POST['toDate'];
            $bindTypes .= "s";
        }
    }

    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $sql .= " ORDER BY b.BookingID DESC";

    try {
        $stmt = $conn->prepare($sql);
        if (!empty($bindParams)) {
            $stmt->bind_param($bindTypes, ...$bindParams);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) { 
            $searchResults[] = $row; 
        }
        $stmt->close();

        if (empty($searchResults) && isset($_POST['search_bookings'])) {
             $message .= "<div class='alert alert-warning'>No bookings found.</div>";
        }
    } catch (Exception $e) {
        $message .= "<div class='alert alert-danger'>DB Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// Count total guests
$totalGuests = count($searchResults);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Search</title>

    <!-- Security and cache prevention headers -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta name="robots" content="noindex, nofollow">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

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
            border-radius: 15px 15px 0 0;
        }
        .table th { 
            font-size: 0.8rem; 
            white-space: nowrap; 
            background-color: #343a40;
            color: white;
        }
        .table td { 
            font-size: 0.85rem; 
        }
        .search-form {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
        }
        @media print { 
            .no-print { display: none !important; } 
            body * { visibility: hidden; }
            .printable-area, .printable-area * { visibility: visible; }
            .printable-area { 
                position: absolute; 
                left: 0; 
                top: 0; 
                width: 100%; 
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid mt-4">
        <div class="main-card">
            <div class="header-section no-print">
                <h1 class="page-title">
                    <i class="bi bi-search"></i> Search Bookings by Hotel
                </h1>
            </div>

            
            <div class="p-4 no-print">
                <form method="post" action="" class="search-form" autocomplete="off">
                    <div class="row align-items-end g-3">
                        <div class="col-md-4">
                            <label for="searchTerm" class="form-label">
                                <strong><i class="bi bi-search"></i> Search</strong>
                            </label>
                            <input 
                                type="text" 
                                id="searchTerm" 
                                class="form-control" 
                                placeholder="Full Name, Hotel Name, Reference Number..." 
                                name="searchTerm" 
                                value="<?php echo isset($_POST["searchTerm"]) ? htmlspecialchars($_POST["searchTerm"]) : ''; ?>"
                                autocomplete="off">
                        </div>
                        <div class="col-md-3">
                            <label for="fromDate" class="form-label">
                                <strong><i class="bi bi-calendar"></i> From Date</strong>
                            </label>
                            <input 
                                type="date" 
                                id="fromDate" 
                                class="form-control" 
                                name="fromDate" 
                                value="<?php echo isset($_POST["fromDate"]) ? htmlspecialchars($_POST["fromDate"]) : ''; ?>"
                                autocomplete="off">
                        </div>
                        <div class="col-md-3">
                            <label for="toDate" class="form-label">
                                <strong><i class="bi bi-calendar"></i> To Date</strong>
                            </label>
                            <input 
                                type="date" 
                                id="toDate" 
                                class="form-control" 
                                name="toDate" 
                                value="<?php echo isset($_POST["toDate"]) ? htmlspecialchars($_POST["toDate"]) : ''; ?>"
                                autocomplete="off">
                        </div>
                        <div class="col-md-2">
                            <div class="d-grid gap-2">
                                <button class="btn btn-primary" type="submit" name="search_bookings">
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
            
            <!-- Results Section -->
            <div class="p-4">
                <?php if ($message): ?>
                    <div id="message-container" class="no-print"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <?php if ($showResults && !empty($searchResults)): ?>
                <div class="d-flex justify-content-between align-items-center mb-3 no-print">
                    <h3 class="text-primary">
                        <i class="bi bi-table"></i> Search Results (<?php echo $totalGuests; ?> Guest<?php echo $totalGuests != 1 ? 's' : ''; ?>)
                    </h3>
                    <button onclick="window.print()" class="btn btn-secondary">
                        <i class="bi bi-printer"></i> Print
                    </button>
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
                                <th>Age</th>
                                <th>Age Category</th>
                                <th>Reference No</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($searchResults as $row): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-primary">#<?php echo htmlspecialchars($row["BookingID"]); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($row["FullName"]); ?></td>
                                <td><?php echo htmlspecialchars($row["HotelName"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["FromDate"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["ToDate"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["RoomTypeName"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["RoomNumber"] ?? "-"); ?></td>
                                <td><?php echo htmlspecialchars($row["Age"] ?? "-"); ?></td>
                                <td>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($row["CurrentAgeCategory"] ?? "-"); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($row["RefNo"] ?? "-"); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-info">
                                <td colspan="10" class="text-center">
                                    <strong>Total Guests: <?php echo $totalGuests; ?></strong>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        
        (function() {
            
            window.history.pushState(null, "", window.location.href);        
            window.onpopstate = function() {
                window.history.pushState(null, "", window.location.href);
            };
            
            
            window.onpageshow = function(event) {
                if (event.persisted) {
                    window.location.reload();
                }
            };
            
            // Clear form data on page unload
            window.addEventListener('beforeunload', function() {
                const form = document.querySelector('form');
                if (form) {
                    form.reset();
                }
            });
            
                document.addEventListener('DOMContentLoaded', function() {
                const messageContainer = document.getElementById('message-container');
                if (messageContainer) {
                    setTimeout(() => {
                        messageContainer.style.transition = 'opacity 0.5s ease';
                        messageContainer.style.opacity = '0';
                        setTimeout(() => messageContainer.remove(), 500);
                    }, 5000);
                }
                
                
                if (performance.navigation.type === 2) {
                    window.location.reload();
                }
        
            });
                     
            if (typeof(Storage) !== "undefined") {
                sessionStorage.clear();
            }
            
            let inactivityTimeout;
            const INACTIVITY_LIMIT = 300000; 
            function resetInactivityTimer() {
                clearTimeout(inactivityTimeout);
                inactivityTimeout = setTimeout(() => {
                   
                    window.close();
                    
                    if (!window.closed) {
                        alert('Session closed due to inactivity.');
                        window.location.href = 'logout.php'; 
                    }
                }, INACTIVITY_LIMIT);
            }
            document.addEventListener('mousemove', resetInactivityTimer);
            document.addEventListener('keydown', resetInactivityTimer);
            document.addEventListener('scroll', resetInactivityTimer);
            document.addEventListener('click', resetInactivityTimer);
            document.addEventListener('touchstart', resetInactivityTimer); 

             resetInactivityTimer();
        })();
    </script>
</body>
</html>