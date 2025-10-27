<?php
include 'partials/header.php';
include 'connection/config.php';


if (isset($_POST['delete_client'])) {
    $clientId = $_POST['client_id'];
    
    
    $stmt = $conn->prepare("SELECT FullName FROM `clients` WHERE ClientID = ?");
    $stmt->bind_param("i", $clientId);
    $stmt->execute();
    $result = $stmt->get_result();
    $clientName = $result->fetch_assoc()['FullName'] ?? '';
    
    if ($clientName) {
        $stmt = $conn->prepare("DELETE FROM `clients` WHERE ClientID = ?");
        $stmt->bind_param("i", $clientId);
        if ($stmt->execute()) {
            $successMessage = "Client " . htmlspecialchars($clientName) . " has been deleted successfully";
        }
    }
    $stmt->close();
}

if (isset($_POST['update_client'])) {
    $clientId = $_POST['client_id'];
    $fullName = $_POST['full_name'];
    $phone = $_POST['phone_number'];
    $otherPhone = $_POST['other_phone'];
    $email = $_POST['email'];
    $nationalId = $_POST['national_id'];
    $birthdate = $_POST['birthdate'];
    $company = $_POST['company'];
    $notes = $_POST['notes'];
    
    $stmt = $conn->prepare("UPDATE `clients` SET FullName = ?, PhoneNumber = ?, OtherPhoneNumber = ?, Email = ?, NationalID = ?, Birthdate = ?, Company = ?, Notes = ? WHERE ClientID = ?");
    $stmt->bind_param("ssssssssi", $fullName, $phone, $otherPhone, $email, $nationalId, $birthdate, $company, $notes, $clientId);
    
    if ($stmt->execute()) {
        $successMessage = "Client " . htmlspecialchars($fullName) . " has been updated successfully";
    }
    $stmt->close();
}


$searchName = isset($_GET['search_name']) ? $_GET['search_name'] : '';
$searchPhone = isset($_GET['search_phone']) ? $_GET['search_phone'] : '';

$whereClause = "1=1";
$params = [];
$types = "";

if (!empty($searchName)) {
    $whereClause .= " AND FullName LIKE ?";
    $params[] = '%' . $searchName . '%';
    $types .= "s";
}

if (!empty($searchPhone)) {
    $whereClause .= " AND (PhoneNumber LIKE ? OR OtherPhoneNumber LIKE ?)";
    $params[] = '%' . $searchPhone . '%';
    $params[] = '%' . $searchPhone . '%';
    $types .= "ss";
}

$sql = "SELECT * FROM `clients` WHERE $whereClause ORDER BY ClientID DESC";
$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$clients = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<link rel="stylesheet" href="assets/manage_clients.css">

<div class="page-header">
    <h2><i class="fas fa-users-cog"></i> Manage Clients</h2>
</div>

<?php if (isset($successMessage)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> <?php echo $successMessage; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>


<div class="search-container">
    <form method="GET" class="search-form">
        <div class="row g-3">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                    <input type="text" class="form-control" name="search_name" 
                           placeholder="Search by name or part of name" 
                           value="<?php echo htmlspecialchars($searchName); ?>">
                </div>
            </div>
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-phone"></i></span>
                    <input type="text" class="form-control" name="search_phone" 
                           placeholder="Search by phone number" 
                           value="<?php echo htmlspecialchars($searchPhone); ?>">
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search"></i> Search
                </button>
            </div>
        </div>
    </form>
</div>


<div class="table-container">
    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Birthdate</th>
                    <th>Age</th>
                    <th>Phone Number</th>
                    <th>Other Phone</th>
                    <th>National ID</th>
                    <th>Email</th>
                    <th>Company</th>
                    <th>Notes</th>
                    <th>Actions</th>
                    
                </tr>
            </thead>
            <tbody>
                <?php if (empty($clients)): ?>
                    <tr>
                        <td colspan="11" class="text-center text-muted">
                            <i class="fas fa-users"></i> No clients to display
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($clients as $client): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($client['ClientID']); ?></td>
                            <td><?php echo htmlspecialchars($client['FullName'] ?: 'N/A'); ?></td>
                            <td><?php echo $client['Birthdate'] ? date('Y-m-d', strtotime($client['Birthdate'])) : 'N/A'; ?></td>
                            <td><?php echo htmlspecialchars($client['Age'] ?: 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($client['PhoneNumber'] ?: 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($client['OtherPhoneNumber'] ?: 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($client['NationalID'] ?: 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($client['Email'] ?: 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($client['Company'] ?: 'N/A'); ?></td>
                            

                            <td><?php echo htmlspecialchars(substr($client['Notes'] ?: 'None', 0, 50)); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-sm btn-warning edit-btn" 
                                            data-client='<?php echo json_encode($client); ?>'>
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-danger delete-btn" 
                                            data-client-id="<?php echo $client['ClientID']; ?>"
                                            data-client-name="<?php echo htmlspecialchars($client['FullName']); ?>">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Client Information</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editForm" method="POST">
                    <input type="hidden" name="client_id" id="edit_client_id">
                    <input type="hidden" name="update_client" value="1">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_full_name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="edit_full_name" name="full_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_phone_number" class="form-label">Phone Number</label>
                            <input type="text" class="form-control" id="edit_phone_number" name="phone_number">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_other_phone" class="form-label">Other Phone</label>
                            <input type="text" class="form-control" id="edit_other_phone" name="other_phone">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="edit_email" name="email">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_national_id" class="form-label">National ID</label>
                            <input type="text" class="form-control" id="edit_national_id" name="national_id">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_birthdate" class="form-label">Birthdate</label>
                            <input type="date" class="form-control" id="edit_birthdate" name="birthdate">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_company" class="form-label">Company</label>
                            <input type="text" class="form-control" id="edit_company" name="company">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="edit_notes" name="notes" rows="3"></textarea>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="editForm" class="btn btn-primary">Update Client</button>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete client <strong id="delete_client_name"></strong>?</p>
                <p class="text-danger">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <form method="POST">
                    <input type="hidden" name="client_id" id="delete_client_id">
                    <input type="hidden" name="delete_client" value="1">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Client</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
<script src="js/manage_clients.js"></script>

<?php include 'partials/footer.php'; ?>