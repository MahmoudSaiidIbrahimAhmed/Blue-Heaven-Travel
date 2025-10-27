<?php 
session_start();

// ========================================================================
// SECURITY: Prevent caching and browser history
// ========================================================================
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

// Prevent clickjacking
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");

// ========================================================================
// Check authentication and authorization
// ========================================================================
if (!isset($_SESSION['UserID']) || $_SESSION['Role'] !== 'Admin') {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

// Regenerate session ID for security
if (!isset($_SESSION['CREATED'])) {
    $_SESSION['CREATED'] = time();
} else if (time() - $_SESSION['CREATED'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['CREATED'] = time();
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Admin Dashboard - Blue Heaven Travel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #0d6efd 0%, #6c5ce7 100%);
            --success-gradient: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            --danger-gradient: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
            --card-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Navigation Bar */
        .navbar {
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            padding: 1rem 0;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            letter-spacing: 0.5px;
        }

        .welcome-text {
            font-weight: 500;
            background: rgba(255,255,255,0.2);
            padding: 8px 16px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
        }

        /* Dashboard Header */
        .dashboard-header {
            background: var(--primary-gradient);
            color: white;
            border: none;
            border-radius: 15px;
            padding: 2.5rem;
            box-shadow: 0 8px 25px rgba(13, 110, 253, 0.3);
            margin-bottom: 2rem;
        }

        .dashboard-header h2 {
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        /* Cards */
        .card-hover {
            transition: all 0.3s ease;
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            background: white;
            height: 100%;
        }
        
        .card-hover:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 35px rgba(0,0,0,0.15);
        }

        .card-users { 
            border-top: 5px solid #0d6efd;
        }
        
        .card-booking { 
            border-top: 5px solid #28a745;
        }
        
        .card-reports { 
            border-top: 5px solid #dc3545;
        }
        
        .card-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .card-body {
            padding: 2rem;
        }

        .card-title {
            font-weight: 700;
            margin-bottom: 0.75rem;
            font-size: 1.4rem;
        }

        .card-text {
            font-size: 0.95rem;
            line-height: 1.6;
        }

        /* Buttons */
        .btn-professional {
            border-radius: 8px;
            font-weight: 600;
            padding: 10px 16px;
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            font-size: 0.9rem;
        }

        .btn-professional:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.2);
        }

        .btn-professional.btn-sm {
            padding: 8px 12px;
            font-size: 0.85rem;
        }

        /* Section Dividers */
        .section-divider {
            border-left: 4px solid #0d6efd;
            padding-left: 12px;
            margin: 1.5rem 0 1rem 0;
            background: rgba(13, 110, 253, 0.05);
            padding: 10px 12px;
            border-radius: 0 8px 8px 0;
        }

        .section-divider small {
            color: #0d6efd;
            font-weight: 700;
            letter-spacing: 1px;
            font-size: 0.75rem;
        }

        .btn-group-section {
            margin-bottom: 1rem;
        }

        .new-tab-indicator {
            font-size: 0.7em;
            opacity: 0.7;
            margin-left: 4px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .card-body {
                padding: 1.5rem;
            }
            
            .dashboard-header {
                padding: 1.5rem;
            }

            .dashboard-header h2 {
                font-size: 1.5rem;
            }

            .card-title {
                font-size: 1.2rem;
            }

            .navbar-brand {
                font-size: 1.2rem;
            }

            .welcome-text {
                font-size: 0.9rem;
                padding: 6px 12px;
            }
        }

        @media (max-width: 576px) {
            .btn-professional {
                font-size: 0.8rem;
                padding: 8px 12px;
            }

            .card-icon {
                font-size: 2.5rem;
            }
        }

        /* Print styles - hide when printing */
        @media print {
            body {
                display: none;
            }
        }
    </style>
</head>

<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-plane me-2"></i>Blue Heaven Travel
            </a>
            <div class="d-flex align-items-center">
                <span class="text-white me-3 welcome-text">
                    <i class="fas fa-user-shield me-2"></i>
                    <?php echo htmlspecialchars($_SESSION['Username']); ?>
                </span>
                <a href="logout.php" class="btn btn-outline-light btn-sm" onclick="return confirm('Are you sure you want to logout?');">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4 mb-5">
        <!-- Dashboard Header -->
        <div class="dashboard-header text-center">
            <h2>
                <i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard
            </h2>
            <p class="mb-0 fs-5">Complete System Control Panel</p>
        </div>

        <!-- Dashboard Cards -->
        <div class="row g-4">
            <!-- User Management Card -->
            <div class="col-lg-4 col-md-6">
                <div class="card shadow-sm card-hover card-users">
                    <div class="card-body text-center">
                        <i class="fas fa-users card-icon"></i>
                        <h5 class="card-title text-primary">User Management</h5>
                        <p class="card-text text-muted mb-4">Manage system users, roles, and permissions</p>
                        
                        <div class="d-grid gap-2">
                            <a href="manage_users.php" target="_blank" class="btn btn-primary btn-professional">
                                <i class="fas fa-cogs me-2"></i>Manage Users
                                <i class="fas fa-external-link-alt new-tab-indicator"></i>
                            </a>
                            <a href="MonitorPage.php" target="_blank" class="btn btn-outline-primary btn-professional">
                                <i class="fas fa-desktop me-2"></i>Monitor
                                <i class="fas fa-external-link-alt new-tab-indicator"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Registration & Booking Card -->
            <div class="col-lg-4 col-md-6">
                <div class="card shadow-sm card-hover card-booking">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <i class="fas fa-clipboard-list card-icon"></i>
                            <h5 class="card-title text-success">Registration & Booking</h5>
                            <p class="card-text text-muted">Complete booking and service management</p>
                        </div>

                        <!-- Client & Booking -->
                        <div class="btn-group-section">
                            <div class="row g-2">
                                <div class="col-6">
                                    <a href="add_client.php" target="_blank" class="btn btn-success btn-professional btn-sm w-100">
                                        <i class="fas fa-user-plus me-1"></i>Add Client
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="bookings.php" target="_blank" class="btn btn-success btn-professional btn-sm w-100">
                                        <i class="fas fa-calendar-check me-1"></i>Booking
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Accommodation & Travel -->
                        <div class="section-divider">
                            <small>ACCOMMODATION & TRAVEL</small>
                        </div>
                        <div class="btn-group-section">
                            <div class="row g-2">
                                <div class="col-6">
                                    <a href="Hotel Management.php" target="_blank" class="btn btn-warning btn-professional btn-sm w-100">
                                        <i class="fas fa-hotel me-1"></i>Hotels
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="Room Types Management.php" target="_blank" class="btn btn-outline-warning btn-professional btn-sm w-100">
                                        <i class="fas fa-bed me-1"></i>Rooms
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="Airline_Management.php" target="_blank" class="btn btn-primary btn-professional btn-sm w-100">
                                        <i class="fas fa-plane me-1"></i>Airlines
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="trip_management.php" target="_blank" class="btn btn-outline-primary btn-professional btn-sm w-100">
                                        <i class="fas fa-route me-1"></i>Trips
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Business & Activities -->
                        <div class="section-divider">
                            <small>BUSINESS & ACTIVITIES</small>
                        </div>
                        <div class="btn-group-section">
                            <div class="row g-2">
                                <div class="col-6">
                                    <a href="Company Management.php" target="_blank" class="btn btn-secondary btn-professional btn-sm w-100">
                                        <i class="fas fa-building me-1"></i>Companies
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="Add_activity.php" target="_blank" class="btn btn-outline-secondary btn-professional btn-sm w-100">
                                        <i class="fas fa-tasks me-1"></i>Activities
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                                
                            </div>
                        </div>

                        <!-- Financial Management -->
                        <div class="section-divider">
                            <small>FINANCIAL MANAGEMENT</small>
                        </div>
                        <div class="btn-group-section">
                            <div class="row g-2">
                                <div class="col-6">
                                    <a href="add_payment.php" target="_blank" class="btn btn-dark btn-professional btn-sm w-100">
                                        <i class="fas fa-credit-card me-1"></i>Payments
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="add_currency.php" target="_blank" class="btn btn-outline-dark btn-professional btn-sm w-100">
                                        <i class="fas fa-dollar-sign me-1"></i>Currency
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                                <div class="col-12">
                                    <a href="payment_status.php" target="_blank" class="btn btn-success btn-professional btn-sm w-100">
                                        <i class="fas fa-check-circle me-1"></i>Payment Status
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reports & Management Card -->
            <div class="col-lg-4 col-md-6">
                <div class="card shadow-sm card-hover card-reports">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <i class="fas fa-chart-bar card-icon"></i>
                            <h5 class="card-title text-danger">Reports & Analytics</h5>
                            <p class="card-text text-muted">Comprehensive reporting and data management</p>
                        </div>

                        <!-- Activity Management -->
                        <div class="btn-group-section">
                            <a href="activity%20management%20.php" target="_blank" class="btn btn-danger btn-professional btn-sm w-100">
                                <i class="fas fa-tasks me-1"></i>Activity Management
                                <i class="fas fa-external-link-alt new-tab-indicator"></i>
                            </a>
                        </div>
                        <div class="col-12">
                                    <a href="test.php" target="_blank" class="btn btn-info btn-professional btn-sm w-100">
                                        <i class="fas fa-flask me-1"></i>Test Page
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>

                        <!-- Client Management -->
                        <div class="section-divider">
                            <small>CLIENT MANAGEMENT</small>
                        </div>
                        <div class="btn-group-section">
                            <div class="row g-2">
                                <div class="col-6">
                                    <a href="client_search.php" target="_blank" class="btn btn-outline-primary btn-professional btn-sm w-100">
                                        <i class="fas fa-search me-1"></i>Search
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="view_client.php" target="_blank" class="btn btn-outline-success btn-professional btn-sm w-100">
                                        <i class="fas fa-eye me-1"></i>View All
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Reports & Analytics -->
                        <div class="section-divider">
                            <small>REPORTS & ANALYTICS</small>
                        </div>
                        <div class="btn-group-section">
                            <div class="row g-2">
                                <div class="col-12">
                                    <a href="SearchByHotel.php" target="_blank" class="btn btn-info btn-professional btn-sm w-100">
                                        <i class="fas fa-hotel me-1"></i>Hotel Search
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                                <div class="col-12">
                                    <a href="activityreport.php" target="_blank" class="btn btn-outline-info btn-professional btn-sm w-100">
                                        <i class="fas fa-file-alt me-1"></i>Activity Report
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                                <div class="col-12">
                                    <a href="FlightReports.php" target="_blank" class="btn btn-outline-info btn-professional btn-sm w-100">
                                        <i class="fas fa-plane-departure me-1"></i>Flight Reports
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                                <div class="col-12">
                                    <a href="GroupReport.php" target="_blank" class="btn btn-outline-info btn-professional btn-sm w-100">
                                        <i class="fas fa-users me-1"></i>Group Report
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                                <div class="col-12">
                                    <a href="BookingReference.php" target="_blank" class="btn btn-outline-info btn-professional btn-sm w-100">
                                        <i class="fas fa-bookmark me-1"></i>Booking Reference
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                                <div class="col-12">
                                    <a href="CustomerTotalPayments.php" target="_blank" class="btn btn-outline-info btn-professional btn-sm w-100">
                                        <i class="fas fa-dollar-sign me-1"></i>Customer Payments
                                        <i class="fas fa-external-link-alt new-tab-indicator"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Prevent page caching in browser
        window.onload = function() {
            window.history.forward();
        };
        
        // Clear history on page unload
        window.onunload = function() {
            window.history.forward();
        };
        
        // Disable back button
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                window.location.reload();
            }
        });

        // Prevent caching
        window.onpageshow = function(event) {
            if (event.persisted) {
                window.location.reload();
            }
        };

        // Disable right-click context menu (optional security)
        // document.addEventListener('contextmenu', event => event.preventDefault());
    </script>
</body>
</html>