<?php
include 'connection/config.php';
include 'partials/header.php';

$success_message = '';
$error_message = '';

// Handle AJAX requests for delete and update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Delete client
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['client_id'])) {
        $clientId = intval($_POST['client_id']);
        $deleteSql = "DELETE FROM clients WHERE ClientID = ?";
        $stmt = $conn->prepare($deleteSql);
        if ($stmt) {
            $stmt->bind_param("i", $clientId);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Client deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error deleting client']);
            }
            $stmt->close();
        }
        exit();
    }
    
    // Update client
    if (isset($_POST['action']) && $_POST['action'] === 'update') {
        $clientId = intval($_POST['client_id']);
        $fullName = trim($_POST['fullname']);
        $birthdate = $_POST['birthdate'];
        $phoneNumber = trim($_POST['phone']);
        $otherPhoneNumber = trim($_POST['other_phone']);
        $nationalId = trim($_POST['national_id']);
        $email = trim($_POST['email']);
        $company = trim($_POST['company']);
        $refNo = trim($_POST['refno']);
        $notes = trim($_POST['notes']);
        
        // Calculate age from birthdate
        $age = 0;
        if (!empty($birthdate)) {
            $birthDate = new DateTime($birthdate);
            $today = new DateTime();
            $age = $today->diff($birthDate)->y;
        }
        
        // Determine age category
        $ageCategory = '';
        if ($age >= 0 && $age <= 17) {
            $ageCategory = 'Child';
        } elseif ($age >= 18 && $age <= 59) {
            $ageCategory = 'Adult';
        } else {
            $ageCategory = 'Senior';
        }
        
        $updateSql = "UPDATE clients SET 
                      FullName = ?, Birthdate = ?, Age = ?, PhoneNumber = ?, 
                      OtherPhoneNumber = ?, NationalID = ?, Email = ?, 
                      Company = ?, RefNo = ?, Notes = ?, CurrentAgeCategory = ?
                      WHERE ClientID = ?";
        
        $stmt = $conn->prepare($updateSql);
        if ($stmt) {
            $stmt->bind_param("ssissssssssi", 
                $fullName, $birthdate, $age, $phoneNumber, $otherPhoneNumber, 
                $nationalId, $email, $company, $refNo, $notes, $ageCategory, $clientId);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Client updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error updating client']);
            }
            $stmt->close();
        }
        exit();
    }
}

// Get client data for editing
if (isset($_GET['get_client']) && isset($_GET['id'])) {
    $clientId = intval($_GET['id']);
    $sql = "SELECT * FROM clients WHERE ClientID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $clientId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $client = $result->fetch_assoc();
        echo json_encode($client);
    } else {
        echo json_encode(['error' => 'Client not found']);
    }
    $stmt->close();
    exit();
}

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
        .btn-back {
            background-color: #6c757d;
            border-color: #6c757d;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
            justify-content: center;
        }
        .btn-edit {
            background-color: #007bff;
            border-color: #007bff;
            color: white;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
        .btn-delete {
            background-color: #dc3545;
            border-color: #dc3545;
            color: white;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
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
            .action-buttons {
                flex-direction: column;
                gap: 3px;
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
                        <button onclick="goBack()" class="btn btn-back">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
                        </button>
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
                                        <th class="no-print">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result && $result->num_rows > 0): ?>
                                        <?php while($client = $result->fetch_assoc()): ?>
                                            <tr id="row-<?php echo $client['ClientID']; ?>">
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
                                                <td class="no-print">
                                                    <div class="action-buttons">
                                                        <button onclick="editClient(<?php echo $client['ClientID']; ?>)" 
                                                                class="btn btn-edit" title="Edit Client">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button onclick="deleteClient(<?php echo $client['ClientID']; ?>)" 
                                                                class="btn btn-delete" title="Delete Client">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="15" class="text-center">No search results found</td>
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

    <!-- Edit Client Modal -->
    <div class="modal fade" id="editClientModal" tabindex="-1" aria-labelledby="editClientModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editClientModalLabel">
                        <i class="fas fa-edit"></i> Edit Client
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editClientForm">
                        <input type="hidden" id="edit_client_id" name="client_id">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_fullname" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="edit_fullname" name="fullname" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_birthdate" class="form-label">Birth Date</label>
                                    <input type="date" class="form-control" id="edit_birthdate" name="birthdate">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="edit_phone" name="phone">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_other_phone" class="form-label">Other Phone</label>
                                    <input type="tel" class="form-control" id="edit_other_phone" name="other_phone">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_national_id" class="form-label">National ID</label>
                                    <input type="text" class="form-control" id="edit_national_id" name="national_id">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="edit_email" name="email">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_company" class="form-label">Company</label>
                                    <input type="text" class="form-control" id="edit_company" name="company">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_refno" class="form-label">Reference No</label>
                                    <input type="text" class="form-control" id="edit_refno" name="refno">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="edit_notes" name="notes" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="updateClient()">
                        <i class="fas fa-save"></i> Update Client
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showAlert(message, type = 'success') {
            const alertContainer = document.getElementById('alertContainer');
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            alertContainer.appendChild(alertDiv);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }

        function printClient() {
            window.print();
        }
        
        function goBack() {
            window.location.href = 'admin_dashboard.php';
        }
        
        function editClient(clientId) {
            // Fetch client data
            fetch(`?get_client=1&id=${clientId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        showAlert(data.error, 'danger');
                        return;
                    }
                    
                    // Populate form fields
                    document.getElementById('edit_client_id').value = data.ClientID;
                    document.getElementById('edit_fullname').value = data.FullName || '';
                    document.getElementById('edit_birthdate').value = data.Birthdate || '';
                    document.getElementById('edit_phone').value = data.PhoneNumber || '';
                    document.getElementById('edit_other_phone').value = data.OtherPhoneNumber || '';
                    document.getElementById('edit_national_id').value = data.NationalID || '';
                    document.getElementById('edit_email').value = data.Email || '';
                    document.getElementById('edit_company').value = data.Company || '';
                    document.getElementById('edit_refno').value = data.RefNo || '';
                    document.getElementById('edit_notes').value = data.Notes || '';
                    
                    // Show modal
                    const modal = new bootstrap.Modal(document.getElementById('editClientModal'));
                    modal.show();
                })
                .catch(error => {
                    showAlert('Error loading client data', 'danger');
                });
        }

        function updateClient() {
            const form = document.getElementById('editClientForm');
            const formData = new FormData(form);
            formData.append('action', 'update');
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    const modal = bootstrap.Modal.getInstance(document.getElementById('editClientModal'));
                    modal.hide();
                    // Refresh the page to show updated data
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showAlert(data.message, 'danger');
                }
            })
            .catch(error => {
                showAlert('Error updating client', 'danger');
            });
        }

        function deleteClient(clientId) {
            if (confirm('Are you sure you want to delete this client? This action cannot be undone.')) {
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('client_id', clientId);
                
                fetch('', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert(data.message, 'success');
                        // Remove row from table
                        const row = document.getElementById(`row-${clientId}`);
                        if (row) {
                            row.remove();
                        }
                    } else {
                        showAlert(data.message, 'danger');
                    }
                })
                .catch(error => {
                    showAlert('Error deleting client', 'danger');
                });
            }
        }
    </script>
</body>
</html>

<?php
// Close database connection
$conn->close();
?>