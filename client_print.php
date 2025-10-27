<?php
include 'connection/config.php';
include 'partials/header.php';

$success_message = '';
$error_message = '';

// Initialize search variables
$fullname_search = isset($_GET['fullname']) ? trim($_GET['fullname']) : '';
$refno_search = isset($_GET['refno']) ? trim($_GET['refno']) : '';

// Build the SQL query
$sql = "SELECT ClientID, FullName, Birthdate, Age, PhoneNumber, OtherPhoneNumber, NationalID, Email, Company, RefNo, Notes, CreatedBy, CreatedAt, CurrentAgeCategory FROM clients WHERE 1=1";

// Add search conditions
if (!empty($fullname_search)) {
    $sql .= " AND FullName LIKE '%" . $conn->real_escape_string($fullname_search) . "%'";
}

if (!empty($refno_search)) {
    $sql .= " AND RefNo LIKE '%" . $conn->real_escape_string($refno_search) . "%'";
}

$sql .= " ORDER BY ClientID ASC";

// Execute query
$result = $conn->query($sql);

if (!$result) {
    $error_message = "Search error: " . $conn->error;
}
?>

<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Search</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        .search-container {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        .search-container .form-label {
            color: white;
            font-weight: bold;
        }
        .search-container .form-control {
            border-radius: 8px;
            border: none;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            overflow: hidden;
        }
        .table th {
            background-color: #343a40 !important;
            color: white;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }
        .table td {
            text-align: center;
            vertical-align: middle;
            padding: 12px 8px;
        }
        .table-hover tbody tr:hover {
            background-color: #f8f9fa;
            transform: scale(1.01);
            transition: all 0.2s ease;
        }
        .btn {
            border-radius: 8px;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        .btn-print {
            background-color: #28a745;
            border-color: #28a745;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: white !important;
            }
            .search-container,
            .table-container {
                box-shadow: none !important;
                border: 1px solid #ddd;
            }
            .table {
                font-size: 10px;
            }
            .table th,
            .table td {
                padding: 5px 3px;
            }
        }
        @media (max-width: 768px) {
            .table-responsive {
                font-size: 12px;
            }
            .btn-sm {
                padding: 0.25rem 0.5rem;
                font-size: 0.75rem;
            }
            .search-container .row > div {
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <h2 class="text-center mb-4">
                    <i class="fas fa-search"></i> Client Search
                </h2>
                
                <!-- Success/Error Messages -->
                <div id="alertContainer"></div>
                
                <!-- Search Form -->
                <div class="search-container">
                    <form method="GET" action="client_search.php">
                        <div class="row">
                            <div class="col-md-4">
                                <label for="fullname" class="form-label">Full Name:</label>
                                <input type="text" class="form-control" id="fullname" name="fullname" 
                                       value="<?php echo htmlspecialchars($fullname_search); ?>" 
                                       placeholder="Enter full name">
                            </div>
                            <div class="col-md-4">
                                <label for="refno" class="form-label">Reference No:</label>
                                <input type="text" class="form-control" id="refno" name="refno" 
                                       value="<?php echo htmlspecialchars($refno_search); ?>" 
                                       placeholder="Enter reference number">
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-search"></i> Search
                                </button>
                                <a href="client_search.php" class="btn btn-secondary">
                                    <i class="fas fa-eraser"></i> Clear
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Action Buttons -->
                <div class="row mb-3 no-print">
                    <div class="col-12">
                        <button onclick="printClient()" class="btn btn-print">
                            <i class="fas fa-print"></i> Print
                        </button>
                    </div>
                </div>

                <!-- Results Table -->
                <div class="table-container">
                    <?php if (isset($error_message) && !empty($error_message)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php echo $error_message; ?>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="clientsTable">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Client ID</th>
                                        <th>Full Name</th>
                                        <th>Birthdate</th>
                                        <th>Age</th>
                                        <th>Phone Number</th>
                                        <th>Other Phone</th>
                                        <th>National ID</th>
                                        <th>Email</th>
                                        <th>Company</th>
                                        <th>Reference No</th>
                                        <th>Notes</th>
                                        <th>Created By</th>
                                        <th>Created At</th>
                                        <th>Age Category</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result && $result->num_rows > 0): ?>
                                        <?php while($client = $result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($client['ClientID']); ?></td>
                                                <td><?php echo htmlspecialchars($client['FullName']); ?></td>
                                                <td><?php echo htmlspecialchars($client['Birthdate']); ?></td>
                                                <td><?php echo htmlspecialchars($client['Age']); ?></td>
                                                <td><?php echo htmlspecialchars($client['PhoneNumber'] ?: '*NULL*'); ?></td>
                                                <td><?php echo htmlspecialchars($client['OtherPhoneNumber'] ?: '*NULL*'); ?></td>
                                                <td><?php echo htmlspecialchars($client['NationalID'] ?: '*NULL*'); ?></td>
                                                <td><?php echo htmlspecialchars($client['Email'] ?: '*NULL*'); ?></td>
                                                <td><?php echo htmlspecialchars($client['Company'] ?: '*NULL*'); ?></td>
                                                <td><?php echo htmlspecialchars($client['RefNo'] ?: '*NULL*'); ?></td>
                                                <td><?php echo htmlspecialchars($client['Notes'] ?: '*NULL*'); ?></td>
                                                <td><?php echo htmlspecialchars($client['CreatedBy'] ?: '*NULL*'); ?></td>
                                                <td><?php echo htmlspecialchars($client['CreatedAt']); ?></td>
                                                <td><?php echo htmlspecialchars($client['CurrentAgeCategory']); ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="14" class="text-center">No search results found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <?php if ($result && $result->num_rows > 0): ?>
                            <div class="mt-3">
                                <p class="text-muted">
                                    <i class="fas fa-info-circle"></i> 
                                    Found <?php echo $result->num_rows; ?> client(s)
                                </p>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function printClient() {
            window.print();
        }
    </script>
</body>
</html>

<?php
// Close database connection
$conn->close();
?>