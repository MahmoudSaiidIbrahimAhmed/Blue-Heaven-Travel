<?php
include 'connection/config.php';
include 'partials/header.php';

// Handle adding new booked in record
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_booked_in'])) {
    $description = trim($_POST['description']);
    
    if (!empty($description)) {
        // Check if description already exists
        $checkStmt = $conn->prepare("SELECT BookedInID FROM booked_in WHERE Description = ?");
        $checkStmt->bind_param("s", $description);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        
        if ($result->num_rows > 0) {
            $error_message = "Description already exists";
        } else {
            $stmt = $conn->prepare("INSERT INTO booked_in (Description) VALUES (?)");
            $stmt->bind_param("s", $description);
            
            if ($stmt->execute()) {
                $success_message = "Booked In record added successfully";
            } else {
                $error_message = "Error adding booked in record: " . $conn->error;
            }
            $stmt->close();
        }
        $checkStmt->close();
    } else {
        $error_message = "Please enter description";
    }
}

// Handle editing booked in record
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_booked_in'])) {
    $bookedInId = (int)$_POST['booked_in_id'];
    $description = trim($_POST['description']);
    
    if (!empty($description) && $bookedInId > 0) {
        // Check if description already exists (excluding current record)
        $checkStmt = $conn->prepare("SELECT BookedInID FROM booked_in WHERE Description = ? AND BookedInID != ?");
        $checkStmt->bind_param("si", $description, $bookedInId);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        
        if ($result->num_rows > 0) {
            $error_message = "Description already exists";
        } else {
            $stmt = $conn->prepare("UPDATE booked_in SET Description = ? WHERE BookedInID = ?");
            $stmt->bind_param("si", $description, $bookedInId);
            
            if ($stmt->execute()) {
                $success_message = "Booked In record updated successfully";
            } else {
                $error_message = "Error updating booked in record: " . $conn->error;
            }
            $stmt->close();
        }
        $checkStmt->close();
    } else {
        $error_message = "Please enter all required data";
    }
}

// Handle deleting booked in record
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['delete_id'])) {
    $bookedInId = (int)$_GET['delete_id'];
    
    if ($bookedInId > 0) {
        $stmt = $conn->prepare("DELETE FROM booked_in WHERE BookedInID = ?");
        $stmt->bind_param("i", $bookedInId);
        
        if ($stmt->execute()) {
            $success_message = "Booked In record deleted successfully";
        } else {
            $error_message = "Error deleting booked in record: " . $conn->error;
        }
        $stmt->close();
    }
}

// Fetch all booked in records
$booked_in_records = [];
$result = $conn->query("SELECT BookedInID, Description FROM booked_in ORDER BY BookedInID DESC");
if ($result) {
    $booked_in_records = $result->fetch_all(MYSQLI_ASSOC);
}
?>

<style>
/* Modern Custom Styles */
.gradient-bg {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 20px 0;
}

.card {
    border: none;
    border-radius: 20px;
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
    backdrop-filter: blur(10px);
    background: rgba(255, 255, 255, 0.95);
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
}

.card-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 20px 20px 0 0 !important;
    padding: 1.5rem;
    border: none;
}

.btn {
    border-radius: 10px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
}

.btn-warning {
    background: linear-gradient(135deg, #f39c12 0%, #f1c40f 100%);
    border: none;
    color: white;
}

.btn-danger {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    border: none;
    color: white;
}

.btn-success {
    background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
    border: none;
    color: white;
}

.btn-secondary {
    background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);
    border: none;
    color: white;
}

.table {
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
}

.table-dark {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.table-striped tbody tr:nth-of-type(odd) {
    background-color: rgba(102, 126, 234, 0.05);
}

.form-control {
    border-radius: 10px;
    border: 2px solid #e9ecef;
    padding: 12px 15px;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
}

.alert {
    border-radius: 15px;
    border: none;
}

.back-btn {
    position: fixed;
    top: 20px;
    left: 20px;
    z-index: 1000;
    border-radius: 10px;
    padding: 10px 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(10px);
    color: #667eea;
    border: 2px solid #667eea;
    text-decoration: none;
}

.back-btn:hover {
    background: #667eea;
    color: white;
    transform: translateY(-2px);
    text-decoration: none;
}

.add-form-card {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(255, 255, 255, 0.7) 100%);
    border-radius: 15px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
}

.booked-in-count-badge {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 20px;
    padding: 0.5rem 1rem;
    font-size: 0.9rem;
    font-weight: 500;
}

.action-buttons {
    display: flex;
    gap: 5px;
    justify-content: center;
}

.modal-content {
    border-radius: 20px;
    border: none;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
}

.modal-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 20px 20px 0 0;
    border: none;
}

.page-container {
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .gradient-bg {
        padding: 10px;
    }
    
    .page-container {
        padding: 10px;
    }
    
    .back-btn {
        position: relative;
        top: auto;
        left: auto;
        margin-bottom: 1rem;
        width: auto;
        height: auto;
        border-radius: 10px;
        padding: 10px 20px;
    }
    
    .card-header h3 {
        font-size: 1.2rem;
    }
    
    .table-responsive {
        font-size: 0.85rem;
    }
    
    .btn-group {
        flex-direction: column;
        width: 100%;
    }
    
    .btn-group .btn {
        margin-bottom: 2px;
        border-radius: 5px !important;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 2px;
    }
    
    .add-form-card {
        padding: 1rem;
    }
    
    .booked-in-count-badge {
        font-size: 0.8rem;
        padding: 0.3rem 0.8rem;
    }
}

/* Tablet Responsive */
@media (min-width: 768px) and (max-width: 1024px) {
    .page-container {
        max-width: 95%;
    }
    
    .table-responsive {
        font-size: 0.9rem;
    }
    
    .btn-group .btn {
        padding: 0.4rem 0.8rem;
        font-size: 0.85rem;
    }
}

/* Animation for table rows */
.table tbody tr {
    transition: all 0.3s ease;
}

.table tbody tr:hover {
    background-color: rgba(102, 126, 234, 0.1) !important;
    transform: scale(1.01);
}

/* Loading animation */
.btn.loading {
    position: relative;
    color: transparent;
}

.btn.loading::after {
    content: "";
    position: absolute;
    width: 16px;
    height: 16px;
    margin: auto;
    border: 2px solid transparent;
    border-top-color: currentColor;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    top: 0;
    left: 0;
    bottom: 0;
    right: 0;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>

<div class="gradient-bg">
    <a href="admin_dashboard.php" class="btn back-btn">
        <i class="fas fa-arrow-left me-2"></i>
        Back
    </a>
    
    <div class="page-container">
        <div class="card">
            <div class="card-header text-center">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <h3 class="card-title mb-0">
                        <i class="fas fa-calendar-check me-2"></i>
                        Booked In Management 
                    </h3>
                    <span class="booked-in-count-badge">
                        Total: <?php echo count($booked_in_records); ?> Records
                    </span>
                </div>
            </div>
            <div class="card-body p-4">
                
                <!-- Success/Error Messages -->
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Add Booked In Form -->
                <div class="add-form-card">
                    <h5 class="mb-3">
                        <i class="fas fa-plus-circle me-2"></i>
                        Add New Booked In Record
                    </h5>
                    <form method="POST" class="row g-3">
                        <div class="col-md-8 col-12">
                            <input type="text" 
                                   class="form-control" 
                                   name="description" 
                                   placeholder="Enter description (e.g., Online Booking, Phone Booking, Walk-in)" 
                                   required
                                   maxlength="255">
                        </div>
                        <div class="col-md-4 col-12">
                            <button type="submit" name="add_booked_in" class="btn btn-primary w-100">
                                <i class="fas fa-plus me-1"></i> Add Record
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Booked In Table -->
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th width="15%" class="text-center">
                                    <i class="fas fa-hashtag me-1"></i>
                                    ID
                                </th>
                                <th width="55%">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Description
                                </th>
                                <th width="30%" class="text-center">
                                    <i class="fas fa-cogs me-1"></i>
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($booked_in_records)): ?>
                                <tr>
                                    <td colspan="3" class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="fas fa-calendar-check fa-3x mb-3 d-block"></i>
                                            <h5>No booked in records found</h5>
                                            <p>Add your first record using the form above</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($booked_in_records as $index => $record): ?>
                                    <tr data-id="<?php echo $record['BookedInID']; ?>">
                                        <td class="text-center fw-bold">
                                            #<?php echo htmlspecialchars($record['BookedInID']); ?>
                                        </td>
                                        <td>
                                            <div class="description-display-<?php echo $record['BookedInID']; ?>">
                                                <i class="fas fa-calendar-check text-primary me-2"></i>
                                                <span class="fw-semibold">
                                                    <?php echo htmlspecialchars($record['Description']); ?>
                                                </span>
                                            </div>
                                            <form method="POST" class="description-edit-form-<?php echo $record['BookedInID']; ?> d-none">
                                                <input type="hidden" name="booked_in_id" value="<?php echo $record['BookedInID']; ?>">
                                                <div class="input-group">
                                                    <span class="input-group-text">
                                                        <i class="fas fa-edit"></i>
                                                    </span>
                                                    <input type="text" 
                                                           class="form-control" 
                                                           name="description" 
                                                           value="<?php echo htmlspecialchars($record['Description']); ?>" 
                                                           required
                                                           maxlength="255">
                                                </div>
                                            </form>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <!-- Edit Button -->
                                                <button type="button" 
                                                        class="btn btn-warning btn-sm edit-btn" 
                                                        data-id="<?php echo $record['BookedInID']; ?>"
                                                        title="Edit Record">
                                                    <i class="fas fa-edit"></i>
                                                    <span class="d-none d-lg-inline ms-1">Edit</span>
                                                </button>
                                                
                                                <!-- Save Button -->
                                                <button type="button" 
                                                        class="btn btn-success btn-sm save-btn d-none" 
                                                        data-id="<?php echo $record['BookedInID']; ?>"
                                                        title="Save Changes">
                                                    <i class="fas fa-save"></i>
                                                    <span class="d-none d-lg-inline ms-1">Save</span>
                                                </button>
                                                
                                                <!-- Cancel Button -->
                                                <button type="button" 
                                                        class="btn btn-secondary btn-sm cancel-btn d-none" 
                                                        data-id="<?php echo $record['BookedInID']; ?>"
                                                        title="Cancel Edit">
                                                    <i class="fas fa-times"></i>
                                                    <span class="d-none d-lg-inline ms-1">Cancel</span>
                                                </button>
                                                
                                                <!-- Delete Button -->
                                                <button type="button" 
                                                        class="btn btn-danger btn-sm delete-btn" 
                                                        data-id="<?php echo $record['BookedInID']; ?>" 
                                                        data-description="<?php echo htmlspecialchars($record['Description']); ?>"
                                                        title="Delete Record">
                                                    <i class="fas fa-trash"></i>
                                                    <span class="d-none d-lg-inline ms-1">Delete</span>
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
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Delete Booked In Record
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <div class="mb-3">
                    <i class="fas fa-trash-alt fa-3x text-danger mb-3"></i>
                    <p class="mb-2">Are you sure you want to delete this record?</p>
                    <strong class="text-danger" id="deleteDescription"></strong>
                </div>
                <div class="alert alert-warning">
                    <i class="fas fa-warning me-2"></i>
                    This action cannot be undone!
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i> Cancel
                </button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger">
                    <i class="fas fa-trash me-1"></i> Delete Record
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // Handle edit button click
    document.querySelectorAll('.edit-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            
            // Add loading state
            this.classList.add('loading');
            
            setTimeout(() => {
                // Hide display span and show form
                document.querySelector('.description-display-' + id).classList.add('d-none');
                document.querySelector('.description-edit-form-' + id).classList.remove('d-none');
                
                // Hide edit button, show save/cancel buttons
                this.classList.add('d-none');
                this.classList.remove('loading');
                document.querySelector('.save-btn[data-id="' + id + '"]').classList.remove('d-none');
                document.querySelector('.cancel-btn[data-id="' + id + '"]').classList.remove('d-none');
                
                // Focus on input field
                const input = document.querySelector('.description-edit-form-' + id + ' input[name="description"]');
                input.focus();
                input.select();
            }, 300);
        });
    });
    
    // Handle save button click
    document.querySelectorAll('.save-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const form = document.querySelector('.description-edit-form-' + id);
            const input = form.querySelector('input[name="description"]');
            
            if (input.value.trim() === '') {
                input.focus();
                input.classList.add('is-invalid');
                return;
            }
            
            // Add loading state
            this.classList.add('loading');
            
            // Add submit button to form and submit
            const submitBtn = document.createElement('input');
            submitBtn.type = 'hidden';
            submitBtn.name = 'edit_booked_in';
            submitBtn.value = '1';
            form.appendChild(submitBtn);
            
            form.submit();
        });
    });
    
    // Handle cancel button click
    document.querySelectorAll('.cancel-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            
            // Show display span and hide form
            document.querySelector('.description-display-' + id).classList.remove('d-none');
            document.querySelector('.description-edit-form-' + id).classList.add('d-none');
            
            // Show edit button, hide save/cancel buttons
            document.querySelector('.edit-btn[data-id="' + id + '"]').classList.remove('d-none');
            this.classList.add('d-none');
            document.querySelector('.save-btn[data-id="' + id + '"]').classList.add('d-none');
        });
    });
    
    // Handle delete button click
    document.querySelectorAll('.delete-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const description = this.getAttribute('data-description');
            
            document.getElementById('deleteDescription').textContent = description;
            document.getElementById('confirmDeleteBtn').href = '?delete_id=' + id;
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
            modal.show();
        });
    });
    
    // Handle form validation
    document.querySelectorAll('input[name="description"]').forEach(function(input) {
        input.addEventListener('input', function() {
            this.classList.remove('is-invalid');
        });
    });
    
    // Auto-hide alerts after 3 seconds
    setTimeout(function() {
        document.querySelectorAll('.alert').forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 3000);
    
    // Add smooth scroll to top when form is submitted
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('delete_id') || document.querySelector('.alert')) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
});
</script>

<?php
include 'partials/footer.php';
?>