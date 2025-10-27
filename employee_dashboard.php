<?php
session_start();

if (!isset($_SESSION['UserID']) || $_SESSION['Role'] !== 'Employee') {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard - Blue Heaven Travel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #2E8B57 0%, #20B2AA 100%);
            --card-gradient: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }

        body {
            background: linear-gradient(135deg, #e8f5f3 0%, #c3e6dc 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        /* Navigation */
        .navbar {
            background: var(--primary-gradient) !important;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            border-bottom: 3px solid #FFD700;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.6rem;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }

        /* Welcome Section */
        .welcome-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin: 30px 0;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            border-left: 5px solid #2E8B57;
            animation: fadeInUp 0.6s ease;
        }

        .welcome-title {
            color: #2E8B57;
            font-weight: 700;
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .welcome-subtitle {
            color: #6c757d;
            font-size: 1.2rem;
        }

        /* Dashboard Cards */
        .dashboard-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: none;
            overflow: hidden;
            margin-bottom: 30px;
            animation: fadeInUp 0.6s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 35px rgba(0,0,0,0.15);
        }

        .card-header {
            background: var(--card-gradient);
            border-bottom: 3px solid #2E8B57;
            padding: 20px 25px;
        }

        .card-title {
            color: #2E8B57;
            font-weight: 600;
            font-size: 1.3rem;
            margin: 0;
        }

        .card-body {
            padding: 25px;
        }

        /* Action Buttons */
        .action-buttons {
            display: grid;
            gap: 12px;
        }

        .action-btn {
            padding: 15px 20px;
            border-radius: 10px;
            border: 2px solid #e9ecef;
            background: white;
            transition: all 0.3s ease;
            text-decoration: none;
            color: #495057;
            display: flex;
            align-items: center;
            gap: 15px;
            font-weight: 500;
        }

        .action-btn:hover {
            border-color: #2E8B57;
            background: #2E8B57;
            color: white;
            transform: translateX(8px);
            box-shadow: 0 4px 15px rgba(46, 139, 87, 0.3);
        }

        .action-btn i:first-child {
            font-size: 1.3rem;
            width: 28px;
            text-align: center;
        }

        .action-btn span {
            flex: 1;
        }

        .new-tab-indicator {
            font-size: 0.8em;
            opacity: 0.6;
            transition: opacity 0.3s ease;
        }

        .action-btn:hover .new-tab-indicator {
            opacity: 1;
        }

        /* Border indicators for cards */
        .card-reports {
            border-top: 4px solid #2E8B57;
        }

        .card-booking {
            border-top: 4px solid #20B2AA;
        }

        /* Animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* User welcome badge */
        .user-badge {
            background: rgba(255,255,255,0.2);
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 500;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .welcome-section {
                margin: 20px 0;
                padding: 20px;
            }
            
            .welcome-title {
                font-size: 1.5rem;
            }
            
            .dashboard-card {
                margin-bottom: 20px;
            }
        }
    </style>
</head>
<body>

<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">
            <i class="fas fa-plane me-2"></i>Blue Heaven Travel
        </a>
        <div class="d-flex align-items-center">
            <span class="text-white me-3 user-badge">
                <i class="fas fa-user-circle me-2"></i>
                <?php echo htmlspecialchars($_SESSION['Username']); ?>
            </span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-sign-out-alt me-1"></i>Logout
            </a>
        </div>
    </div>
</nav>

<!-- Main Content -->
<div class="container mt-4 mb-5">
    <!-- Welcome Section -->
    <div class="welcome-section">
        <h2 class="welcome-title">
            <i class="fas fa-tachometer-alt me-2"></i>
            Employee Dashboard
        </h2>
        <p class="welcome-subtitle mb-0">
            Access your tools and reports
        </p>
    </div>

    <!-- Dashboard Content -->
    <div class="row">
        <!-- Reports & Analytics -->
        <div class="col-lg-6 col-md-12">
            <div class="dashboard-card card-reports">
                <div class="card-header">
                    <h5 class="card-title">
                        <i class="fas fa-chart-bar me-2"></i>
                        Reports & Analytics
                    </h5>
                </div>
                <div class="card-body">
                    <div class="action-buttons">
                        <a href="view_client.php" target="_blank" class="action-btn">
                            <i class="fas fa-users"></i>
                            <span>View All Clients</span>
                            <i class="fas fa-external-link-alt new-tab-indicator"></i>
                        </a>
                        <a href="SearchByHotel.php" target="_blank" class="action-btn">
                            <i class="fas fa-hotel"></i>
                            <span>Search by Hotel</span>
                            <i class="fas fa-external-link-alt new-tab-indicator"></i>
                        </a>
                        <a href="client_print.php" target="_blank" class="action-btn">
                            <i class="fas fa-search"></i>
                            <span>Advanced Client Search</span>
                            <i class="fas fa-external-link-alt new-tab-indicator"></i>
                        </a>
                        <a href="activityreport.php" target="_blank" class="action-btn">
                            <i class="fas fa-clipboard-list"></i>
                            <span>Activity Report</span>
                            <i class="fas fa-external-link-alt new-tab-indicator"></i>
                        </a>
                        <a href="FlightReports.php" target="_blank" class="action-btn">
                            <i class="fas fa-plane-departure"></i>
                            <span>Flight Report</span>
                            <i class="fas fa-external-link-alt new-tab-indicator"></i>
                        </a>
                        <a href="GroupReport.php" target="_blank" class="action-btn">
                            <i class="fas fa-user-friends"></i>
                            <span>Group Report</span>
                            <i class="fas fa-external-link-alt new-tab-indicator"></i>
                        </a>
                        <a href="BookingReference.php" target="_blank" class="action-btn">
                            <i class="fas fa-bookmark"></i>
                            <span>Booking Reference</span>
                            <i class="fas fa-external-link-alt new-tab-indicator"></i>
                        </a>
                        <a href="CustomerTotalPayments.php" target="_blank" class="action-btn">
                            <i class="fas fa-dollar-sign"></i>
                            <span>Customer Payments</span>
                            <i class="fas fa-external-link-alt new-tab-indicator"></i>
                        </a>
                        
                         <a href="activity%20managementemp.php" target="_blank" class="action-btn">
                            <i class="fas fa-dollar-sign"></i>
                            <span>Activity Management</span>
                            <i class="fas fa-external-link-alt new-tab-indicator"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Booking Management -->
        <div class="col-lg-6 col-md-12">
            <div class="dashboard-card card-booking">
                <div class="card-header">
                    <h5 class="card-title">
                        <i class="fas fa-calendar-check me-2"></i>
                        Booking Management
                    </h5>
                </div>
                <div class="card-body">
                    <div class="action-buttons">
                        <a href="bookings.php" target="_blank" class="action-btn">
                            <i class="fas fa-list-alt"></i>
                            <span>My Bookings</span>
                            <i class="fas fa-external-link-alt new-tab-indicator"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Add click feedback for action buttons
        const actionBtns = document.querySelectorAll('.action-btn');
        actionBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                this.style.opacity = '0.7';
                setTimeout(() => {
                    this.style.opacity = '1';
                }, 200);
            });
        });
    });
</script>

</body>
</html>