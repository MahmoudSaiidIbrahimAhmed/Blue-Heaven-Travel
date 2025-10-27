<?php
// Start PHP session FIRST - before any includes or output
session_start();

// Include necessary files
include 'connection/config.php';
include 'partials/header.php';

// Debug: Check what session variables are available
// var_dump($_SESSION); // Uncomment this line to see all session variables

// Get the logged-in user's information - try different possible session variable names
$bookedBy = 'Guest User'; // Default value
$userID = null; // Will store the actual UserID from database
$bookedByDisplay = 'Guest User'; // For display purposes

// First, try to get UserID from session
if (isset($_SESSION['user_id'])) {
    $userID = $_SESSION['user_id'];
} elseif (isset($_SESSION['UserID'])) {
    $userID = $_SESSION['UserID'];
} elseif (isset($_SESSION['id'])) {
    $userID = $_SESSION['id'];
}

// If we have a UserID, get the full user information from database
if ($userID) {
    $stmt = $conn->prepare("SELECT UserID, FullName, Username, Role FROM users WHERE UserID = ?");
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $userData = $result->fetch_assoc();
        $bookedBy = $userData['UserID']; // Store UserID for database
        $bookedByDisplay = $userData['FullName']; // Store full name for display
        $userRole = $userData['Role']; // Get role from database
    }
    $stmt->close();
} else {
    // Fallback: try to get user info by username/fullname if UserID is not available
    $username = '';
    if (isset($_SESSION['user_fullname'])) {
        $username = $_SESSION['user_fullname'];
    } elseif (isset($_SESSION['fullname'])) {
        $username = $_SESSION['fullname'];
    } elseif (isset($_SESSION['FullName'])) {
        $username = $_SESSION['FullName'];
    } elseif (isset($_SESSION['username'])) {
        $username = $_SESSION['username'];
    } elseif (isset($_SESSION['user_name'])) {
        $username = $_SESSION['user_name'];
    }
    
    if ($username) {
        // Try to find user by FullName or Username
        $stmt = $conn->prepare("SELECT UserID, FullName, Username, Role FROM users WHERE FullName = ? OR Username = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $userData = $result->fetch_assoc();
            $bookedBy = $userData['UserID']; // Store UserID for database
            $bookedByDisplay = $userData['FullName']; // Store full name for display
            $userRole = $userData['Role']; // Get role from database
            
            // Update session with UserID for future use
            $_SESSION['user_id'] = $userData['UserID'];
        }

        /* Auto-hide alert script */ else {
            $bookedByDisplay = $username;
        }
        $stmt->close();
    }
}

// Determine user role if not already set
if (!isset($userRole)) {
    $userRole = 'Guest'; // Default role
    
    // Check for different possible role session variables
    if (isset($_SESSION['role'])) {
        $userRole = $_SESSION['role'];
    } elseif (isset($_SESSION['user_role'])) {
        $userRole = $_SESSION['user_role'];
    } elseif (isset($_SESSION['Role'])) {
        $userRole = $_SESSION['Role'];
    }
}

// Set the appropriate back URL based on user role
$backUrl = 'index.php'; // Default fallback
if (strtolower($userRole) === 'admin' || $userRole === '1') {
    $backUrl = 'admin_dashboard.php';
} elseif (strtolower($userRole) === 'employee' || $userRole === '2') {
    $backUrl = 'employee_dashboard.php';
}

$selectedClient = null;
$message = '';

// --- PART 1: Handle Client Search and Display ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['search_client'])) {
    $searchKey = '';
    $searchValue = '';

    if (!empty($_POST['fullName'])) {
        $searchKey = 'FullName';
        $searchValue = $_POST['fullName'];
    } elseif (!empty($_POST['refNo'])) {
        $searchKey = 'RefNo';
        $searchValue = $_POST['refNo'];
    } elseif (!empty($_POST['company'])) {
        $searchKey = 'Company';
        $searchValue = $_POST['company'];
    } elseif (!empty($_POST['phoneNumber'])) {
        $searchKey = 'PhoneNumber';
        $searchValue = $_POST['phoneNumber'];
    }

    if ($searchKey != '') {
        $stmt = $conn->prepare("SELECT * FROM clients WHERE $searchKey = ?");
        $stmt->bind_param("s", $searchValue);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $selectedClient = $result->fetch_assoc();
        } else {
            $message = "<div class='alert alert-danger'>No client found with this information.</div>";
        }
        $stmt->close();
    }
}

// --- PART 2: Handle Booking Form Submission ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_booking'])) {
    $clientID = $_POST['clientId'];
    if ($clientID) {
        // Collect form data and sanitize it
        $bookingDate = $_POST['bookingDate'];
        $hotelId = !empty($_POST['hotelId']) ? $_POST['hotelId'] : NULL;
        $fromDate = !empty($_POST['fromDate']) ? $_POST['fromDate'] : NULL;
        $toDate = !empty($_POST['toDate']) ? $_POST['toDate'] : NULL;
        $roomTypeId = !empty($_POST['roomTypeId']) ? $_POST['roomTypeId'] : NULL;
        $roomNumber = !empty($_POST['roomNumber']) ? $_POST['roomNumber'] : NULL;
        $bookedInId = !empty($_POST['bookedInId']) ? $_POST['bookedInId'] : NULL;
        $tktNo = !empty($_POST['tktNo']) ? $_POST['tktNo'] : NULL;
        $groupNumber = !empty($_POST['groupNumber']) ? $_POST['groupNumber'] : NULL;
        $activityId = !empty($_POST['activityId']) ? $_POST['activityId'] : NULL;
        $activityDate = !empty($_POST['activityDate']) ? $_POST['activityDate'] : NULL;
        $pickupTime = !empty($_POST['pickupTime']) ? $_POST['pickupTime'] : NULL;
        $dropOffTime = !empty($_POST['dropOffTime']) ? $_POST['dropOffTime'] : NULL;
        $tripId = !empty($_POST['tripId']) ? $_POST['tripId'] : NULL;
        $tripDate = !empty($_POST['tripDate']) ? $_POST['tripDate'] : NULL;
        $departure = !empty($_POST['departure']) ? $_POST['departure'] : NULL;
        $arrival = !empty($_POST['arrival']) ? $_POST['arrival'] : NULL;
        $airlineId = !empty($_POST['airlineId']) ? $_POST['airlineId'] : NULL;
        $amount = !empty($_POST['amount']) ? $_POST['amount'] : NULL;
        $currencyId = !empty($_POST['currencyId']) ? $_POST['currencyId'] : NULL;
        $paymentDate = !empty($_POST['paymentDate']) ? $_POST['paymentDate'] : NULL;
        $paymentMethodId = !empty($_POST['paymentMethodId']) ? $_POST['paymentMethodId'] : NULL;
        $paidStatusId = !empty($_POST['paidStatusId']) ? $_POST['paidStatusId'] : NULL;
        $notes = !empty($_POST['notes']) ? $_POST['notes'] : NULL;

        $createdAt = date('Y-m-d H:i:s');
        $employeeCount = 0;

        // Use prepared statement for better security
        $sql = "INSERT INTO bookings (
            BookingDate, ClientID, HotelID, FromDate, ToDate, RoomTypeID, 
            RoomNumber, BookedInID, TKTNo, GroupNumber, ActivityID, ActivityDate, 
            PickupTime, DropOffTime, TripID, TripDate, Departure, Arrival, 
            AirlineID, Amount, CurrencyID, PaymentDate, PaymentMethodID, 
            PaidStatusID, Notes, BookedBy, CreatedAt, EmployeeCount
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("sssssssssssssssssssssssssssi", 
                $bookingDate, $clientID, $hotelId, $fromDate, $toDate, $roomTypeId,
                $roomNumber, $bookedInId, $tktNo, $groupNumber, $activityId, $activityDate,
                $pickupTime, $dropOffTime, $tripId, $tripDate, $departure, $arrival,
                $airlineId, $amount, $currencyId, $paymentDate, $paymentMethodId,
                $paidStatusId, $notes, $bookedBy, $createdAt, $employeeCount
            );
            
            if ($stmt->execute()) {
                $message = "<div class='alert alert-success auto-hide'>Booking successfully recorded!<br><small>Booked by: " . htmlspecialchars($bookedByDisplay) . " (ID: " . htmlspecialchars($bookedBy) . ") on " . date('d/m/Y H:i:s') . "</small></div>";
            } else {
                $message = "<div class='alert alert-danger'>Error recording booking: " . $stmt->error . "</div>";
            }
            $stmt->close();
        } else {
            $message = "<div class='alert alert-danger'>Error preparing statement: " . $conn->error . "</div>";
        }
    } else {
        $message = "<div class='alert alert-danger'>You must select a client to make a booking.</div>";
    }
}

// Function to fetch data for dropdowns
function fetchData($conn, $table, $idColumn, $nameColumn) {
    $data = [];
    $sql = "SELECT $idColumn, $nameColumn FROM $table";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    return $data;
}

// Fetch all data for the booking form dropdowns
$hotels = fetchData($conn, 'hotel', 'idHotel', 'HotelName');
$roomTypes = fetchData($conn, 'room_types', 'RoomTypeID', 'RoomTypeName');
$bookedIn = fetchData($conn, 'booked_in', 'BookedInID', 'Description');
$activities = fetchData($conn, 'activities', 'ActivityID', 'ActivityName');
$trips = fetchData($conn, 'trips', 'TripID', 'TripName');
$airlines = fetchData($conn, 'airlines', 'AirlineID', 'AirlineName');
$currencies = fetchData($conn, 'currencies', 'CurrencyID', 'CurrencyCode');
$paymentMethods = fetchData($conn, 'payment_methods', 'PaymentMethodID', 'MethodName');
$paidStatus = fetchData($conn, 'paid_status', 'PaidStatusID', 'StatusName');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking System</title>
    <style>
        /* General Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
            line-height: 1.6;
            padding: 20px;
        }

        /* Container Styles */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        /* Header Navigation */
        .header-nav {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .back-button {
            background: linear-gradient(135deg, #ff7675 0%, #d63031 100%);
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .back-button:hover {
            background: linear-gradient(135deg, #e84858 0%, #b92929 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(214, 48, 49, 0.4);
        }

        .back-button:active {
            transform: translateY(0);
        }

        .back-button::before {
            content: '←';
            font-size: 1.2rem;
            font-weight: bold;
        }



        /* Card Styles */
        .card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }

        .card h2 {
            color: #333;
            font-size: 1.8rem;
            margin-bottom: 20px;
            text-align: center;
            padding-bottom: 10px;
            border-bottom: 3px solid #667eea;
            position: relative;
        }

        .card h2::after {
            content: '';
            position: absolute;
            bottom: -3px;
            left: 50%;
            transform: translateX(-50%);
            width: 50px;
            height: 3px;
            background: #764ba2;
            border-radius: 3px;
        }

        /* Grid Layouts */
        .search-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .booking-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        /* Form Group Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group.notes {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Input Styles */
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e8ed;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
            color: #333;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            transform: translateY(-2px);
        }

        .form-group input::placeholder {
            color: #999;
            font-style: italic;
        }

        /* Select Dropdown Styling */
        .form-group select {
            cursor: pointer;
            background-image: url("data:image/svg+xml;charset=utf8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 4 5'%3E%3Cpath fill='%23667eea' d='M2 0L0 2h4zm0 5L0 3h4z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 12px;
            padding-right: 40px;
            appearance: none;
        }

        /* Textarea Styling */
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
            font-family: inherit;
        }

        /* Button Container */
        .btn-container {
            text-align: center;
            margin-top: 30px;
        }

        /* Button Styles */
        .btn {
            display: inline-block;
            padding: 15px 30px;
            border: none;
            border-radius: 25px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        /* Client Information Section */
        .client-info {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            border-radius: 12px;
            padding: 20px;
            color: white;
            margin-top: 10px;
        }

        .client-info p {
            margin-bottom: 10px;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
        }

        .client-info p strong {
            min-width: 140px;
            margin-right: 10px;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 700;
        }

        /* Alert Styles */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin: 20px 0;
            font-weight: 600;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            animation: slideDown 0.5s ease;
            position: relative;
        }

        .alert.auto-hide {
            animation: slideDown 0.5s ease, fadeOut 0.5s ease 2s forwards;
        }

        .alert small {
            display: block;
            margin-top: 8px;
            font-weight: 400;
            opacity: 0.9;
            font-size: 0.85rem;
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

        @keyframes fadeOut {
            from {
                opacity: 1;
                transform: translateY(0);
            }
            to {
                opacity: 0;
                transform: translateY(-20px);
                height: 0;
                margin: 0;
                padding: 0;
            }
        }

        .alert-success {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            border-left: 5px solid #0f7b70;
        }

        .alert-danger {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            color: white;
            border-left: 5px solid #d63031;
        }

        /* Read-only inputs styling */
        input[readonly] {
            background-color: #f8f9fa !important;
            color: #6c757d !important;
            cursor: not-allowed;
            border-color: #dee2e6 !important;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .search-grid,
            .booking-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 15px;
            }
            
            .card {
                padding: 20px;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            
            .header-nav {
                flex-direction: column;
                gap: 15px;
                text-align: center;
                justify-content: center;
            }
            
            .search-grid,
            .booking-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .card {
                padding: 15px;
                margin-bottom: 15px;
            }
            
            .card h2 {
                font-size: 1.5rem;
            }
            
            .client-info p {
                flex-direction: column;
                align-items: flex-start;
                margin-bottom: 15px;
            }
            
            .client-info p strong {
                margin-bottom: 5px;
                margin-right: 0;
                min-width: auto;
            }
            
            .btn {
                width: 100%;
                padding: 12px 20px;
            }

            .back-button {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .card h2 {
                font-size: 1.3rem;
            }
            
            .form-group input,
            .form-group select,
            .form-group textarea {
                padding: 10px 12px;
                font-size: 0.95rem;
            }
            
            .client-info {
                padding: 15px;
            }
            
            .client-info p {
                font-size: 1rem;
            }
        }

        /* Accessibility Improvements */
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: 3px solid rgba(102, 126, 234, 0.5);
            outline-offset: 2px;
        }

        .btn:focus,
        .back-button:focus {
            outline: 3px solid rgba(102, 126, 234, 0.5);
            outline-offset: 2px;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        }
    </style>
</head>
<body>

<div class="container">
    <!-- Header Navigation -->
    <div class="header-nav">
        <a href="<?php echo htmlspecialchars($backUrl); ?>" class="back-button">
            Back to Dashboard
        </a>
    </div>

    <div class="card">
        <h2>1. Search Client</h2>
        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="search-grid">
                <div class="form-group">
                    <label for="fullName">Full Name:</label>
                    <input type="text" id="fullName" name="fullName" placeholder="Search by Full Name">
                </div>
                <div class="form-group">
                    <label for="refNo">Reference Number:</label>
                    <input type="text" id="refNo" name="refNo" placeholder="Search by RefNo">
                </div>
                <div class="form-group">
                    <label for="company">Company:</label>
                    <input type="text" id="company" name="company" placeholder="Search by Company">
                </div>
                <div class="form-group">
                    <label for="phoneNumber">Phone Number:</label>
                    <input type="text" id="phoneNumber" name="phoneNumber" placeholder="Search by Phone Number">
                </div>
            </div>
            <div class="btn-container">
                <button type="submit" name="search_client" class="btn btn-primary">Search</button>
            </div>
        </form>
    </div>

    <?php echo $message; ?>

    <?php if ($selectedClient): ?>
    <div class="card">
        <h2>2. Client Information</h2>
        <div class="client-info">
            <p><strong>Client Name:</strong> <?php echo htmlspecialchars($selectedClient['FullName']); ?></p>
            <p><strong>Phone Number:</strong> <?php echo htmlspecialchars($selectedClient['PhoneNumber']); ?></p>
            <p><strong>Company:</strong> <?php echo htmlspecialchars($selectedClient['Company']); ?></p>
            <p><strong>Reference Number:</strong> <?php echo htmlspecialchars($selectedClient['RefNo']); ?></p>
            <input type="hidden" form="bookingForm" name="clientId" value="<?php echo $selectedClient['ClientID']; ?>">
        </div>
    </div>

    <div class="card">
        <h2>3. New Booking & Activities</h2>
        <form id="bookingForm" method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="booking-grid">
                <div class="form-group">
                    <label for="bookingDate">Booking Date:</label>
                    <input type="date" id="bookingDate" name="bookingDate" required>
                </div>
                
                <div class="form-group">
                    <label for="hotelId">Hotel:</label>
                    <select id="hotelId" name="hotelId">
                        <option value="">Select a Hotel</option>
                        <?php foreach ($hotels as $hotel): ?>
                            <option value="<?php echo $hotel['idHotel']; ?>"><?php echo htmlspecialchars($hotel['HotelName']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="fromDate">From Date:</label>
                    <input type="date" id="fromDate" name="fromDate">
                </div>
                <div class="form-group">
                    <label for="toDate">To Date:</label>
                    <input type="date" id="toDate" name="toDate">
                </div>
                
                <div class="form-group">
                    <label for="roomTypeId">Room Type:</label>
                    <select id="roomTypeId" name="roomTypeId">
                        <option value="">Select a Room Type</option>
                        <?php foreach ($roomTypes as $roomType): ?>
                            <option value="<?php echo $roomType['RoomTypeID']; ?>"><?php echo htmlspecialchars($roomType['RoomTypeName']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="roomNumber">Room Number:</label>
                    <input type="number" id="roomNumber" name="roomNumber">
                </div>
                
                <div class="form-group">
                    <label for="bookedInId">Booked In:</label>
                    <select id="bookedInId" name="bookedInId">
                        <option value="">Select Booked In</option>
                        <?php foreach ($bookedIn as $item): ?>
                            <option value="<?php echo $item['BookedInID']; ?>"><?php echo htmlspecialchars($item['Description']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="tktNo">TKT No:</label>
                    <input type="number" id="tktNo" name="tktNo">
                </div>
                <div class="form-group">
                    <label for="groupNumber">Group Number:</label>
                    <input type="number" id="groupNumber" name="groupNumber">
                </div>

                <div class="form-group">
                    <label for="activityId">Activity Name:</label>
                    <select id="activityId" name="activityId">
                        <option value="">Select an Activity</option>
                        <?php foreach ($activities as $activity): ?>
                            <option value="<?php echo $activity['ActivityID']; ?>"><?php echo htmlspecialchars($activity['ActivityName']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="activityDate">Activity Date:</label>
                    <input type="date" id="activityDate" name="activityDate">
                </div>
                <div class="form-group">
                    <label for="pickupTime">Pickup Time:</label>
                    <input type="time" id="pickupTime" name="pickupTime">
                </div>
                <div class="form-group">
                    <label for="dropOffTime">Drop Off Time:</label>
                    <input type="time" id="dropOffTime" name="dropOffTime">
                </div>
                
                <div class="form-group">
                    <label for="tripId">Trip:</label>
                    <select id="tripId" name="tripId">
                        <option value="">Select a Trip</option>
                        <?php foreach ($trips as $trip): ?>
                            <option value="<?php echo $trip['TripID']; ?>"><?php echo htmlspecialchars($trip['TripName']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="tripDate">Trip Date:</label>
                    <input type="date" id="tripDate" name="tripDate">
                </div>
                <div class="form-group">
                    <label for="departure">Departure Time:</label>
                    <input type="time" id="departure" name="departure">
                </div>
                <div class="form-group">
                    <label for="arrival">Arrival Time:</label>
                    <input type="time" id="arrival" name="arrival">
                </div>

                <div class="form-group">
                    <label for="airlineId">Airline:</label>
                    <select id="airlineId" name="airlineId">
                        <option value="">Select an Airline</option>
                        <?php foreach ($airlines as $airline): ?>
                            <option value="<?php echo $airline['AirlineID']; ?>"><?php echo htmlspecialchars($airline['AirlineName']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="amount">Amount:</label>
                    <input type="number" id="amount" name="amount" step="0.01">
                </div>

                <div class="form-group">
                    <label for="currencyId">Currency Type:</label>
                    <select id="currencyId" name="currencyId">
                        <option value="">Select Currency</option>
                        <?php foreach ($currencies as $currency): ?>
                            <option value="<?php echo $currency['CurrencyID']; ?>"><?php echo htmlspecialchars($currency['CurrencyCode']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="paymentDate">Payment Date:</label>
                    <input type="date" id="paymentDate" name="paymentDate">
                </div>
                <div class="form-group">
                    <label for="paymentMethodId">Payment Method:</label>
                    <select id="paymentMethodId" name="paymentMethodId">
                        <option value="">Select Payment Method</option>
                        <?php foreach ($paymentMethods as $method): ?>
                            <option value="<?php echo $method['PaymentMethodID']; ?>"><?php echo htmlspecialchars($method['MethodName']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="paidStatusId">Paid Status:</label>
                    <select id="paidStatusId" name="paidStatusId">
                        <option value="">Select Status</option>
                        <?php foreach ($paidStatus as $status): ?>
                            <option value="<?php echo $status['PaidStatusID']; ?>"><?php echo htmlspecialchars($status['StatusName']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="bookedByDisplay">Booked By:</label>
                    <input type="text" id="bookedByDisplay" name="bookedByDisplay" value="<?php echo htmlspecialchars($bookedByDisplay); ?>" readonly>
                </div>
                <div class="form-group">
                    <label for="createdAtDisplay">Registration Date & Time:</label>
                    <input type="text" id="createdAtDisplay" name="createdAtDisplay" value="<?php echo date('d/m/Y H:i:s'); ?>" readonly>
                </div>

                <div class="form-group notes">
                    <label for="notes">Notes:</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="Enter any notes or comments..."></textarea>
                </div>
            </div>
            
            <div class="btn-container">
                <button type="submit" name="submit_booking" class="btn btn-primary">Save Booking</button>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>

<script>
// Auto-hide success alerts after 2 seconds
document.addEventListener('DOMContentLoaded', function() {
    const autoHideAlerts = document.querySelectorAll('.alert.auto-hide');
    autoHideAlerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.transition = 'all 0.5s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-20px)';
            setTimeout(function() {
                if (alert.parentNode) {
                    alert.parentNode.removeChild(alert);
                }
            }, 500);
        }, 2000);
    });
});
</script>

</body>
</html>

<?php
$conn->close();
include 'partials/footer.php';
?>