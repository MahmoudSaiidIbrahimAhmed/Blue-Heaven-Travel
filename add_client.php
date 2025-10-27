<?php
session_start();
require_once __DIR__ . '/connection/config.php';

// Set charset to UTF-8 for proper international character handling
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}
if (function_exists('mb_http_output')) {
    mb_http_output('UTF-8');
}

$username = $_SESSION['Username'] ?? 'System';

$companies = [];
$cmpRes = $conn->query("SELECT CompanyID, CompanyName FROM companies ORDER BY CompanyName ASC");
if ($cmpRes && $cmpRes->num_rows) {
    while ($r = $cmpRes->fetch_assoc()) {
        $companies[] = $r;
    }
}

$success = isset($_GET['success']) ? (int)$_GET['success'] : 0;
$errorMsg = isset($_GET['err']) ? $_GET['err'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName    = trim($_POST['fullName'] ?? '');
    $birthdate   = $_POST['birthdate'] ?? '';
    $phone       = trim($_POST['phoneNumber'] ?? '');
    $otherPhone  = trim($_POST['otherPhone'] ?? '');
    $nationalID  = trim($_POST['nationalID'] ?? '');
    $email       = trim($_POST['email'] ?? '');
   
    $companyName = '';
    if (!empty($_POST['company'])) {
        $cid = (int)$_POST['company'];
        foreach ($companies as $c) {
            if ((int)$c['CompanyID'] === $cid) {
                $companyName = $c['CompanyName'];
                break;
            }
        }
    }
    $refNo       = trim($_POST['refNo'] ?? '');
    $notes       = trim($_POST['notes'] ?? '');
    
    $errors = [];
    
    // Enhanced validation for names with international characters
    if (empty($fullName)) {
        $errors[] = 'Full Name is required.';
    } else {
        // Comprehensive name validation function
        function validateInternationalName($name) {
            // Check length
            $nameLength = mb_strlen($name, 'UTF-8');
            if ($nameLength < 2) {
                return 'Full Name must be at least 2 characters long.';
            }
            if ($nameLength > 100) {
                return 'Full Name cannot exceed 100 characters.';
            }
            
            // Check for leading/trailing spaces
            if ($name !== trim($name)) {
                return 'Full Name cannot have leading or trailing spaces.';
            }
            
            // Check for multiple consecutive spaces
            if (preg_match('/\s{2,}/', $name)) {
                return 'Full Name cannot have multiple consecutive spaces.';
            }
            
            // Check for valid Unicode letters and single spaces only
            // This pattern supports all international characters including áíóúñðþ etc.
            if (!preg_match('/^[\p{L}\p{Mn}\p{Mc}]+(?: [\p{L}\p{Mn}\p{Mc}]+)*$/u', $name)) {
                return 'Full Name must contain only letters and single spaces.';
            }
            
            return null; // No errors
        }
        
        $nameValidationError = validateInternationalName($fullName);
        if ($nameValidationError) {
            $errors[] = $nameValidationError;
        }
    }
   
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address.';
    }
  
    if ($phone !== '' && !preg_match('/^(010|011|012|015)[0-9]{8}$/', $phone)) {
        $errors[] = 'Phone must be Egyptian format (e.g., 010xxxxxxxx).';
    }
    if ($otherPhone !== '' && !preg_match('/^(010|011|012|015)[0-9]{8}$/', $otherPhone)) {
        $errors[] = 'Other Phone must be Egyptian format (e.g., 011xxxxxxxx).';
    }
 
    if ($birthdate === '') {
        $errors[] = 'Birthdate is required.';
    }
    
    $age = null;
    $ageCategory = null;
    if ($birthdate !== '') {
        try {
            $dob = new DateTime($birthdate);
            $today = new DateTime();
            $age = (int)$today->diff($dob)->y;
            if ($age < 2)        $ageCategory = 'INF';
            elseif ($age < 12)   $ageCategory = 'Child';
            else                 $ageCategory = 'Adult';
        } catch (Exception $e) {
            $errors[] = 'Invalid birthdate value.';
        }
    }

    // Check for duplicate names or national IDs
    if (empty($errors)) {
        if ($fullName !== '') {
            $checkName = $conn->prepare("SELECT ClientID FROM clients WHERE FullName = ?");
            if ($checkName) {
                $checkName->bind_param("s", $fullName);
                $checkName->execute();
                $resultName = $checkName->get_result();
                if ($resultName->num_rows > 0) {
                    $errors[] = 'This name already exists in the system.';
                }
                $checkName->close();
            }
        }

        if ($nationalID !== '') {
            // Validate National ID format (14 digits)
            if (!preg_match('/^[0-9]{14}$/', $nationalID)) {
                $errors[] = 'National ID must be exactly 14 digits.';
            } else {
                $checkNID = $conn->prepare("SELECT ClientID FROM clients WHERE NationalID = ?");
                if ($checkNID) {
                    $checkNID->bind_param("s", $nationalID);
                    $checkNID->execute();
                    $resultNID = $checkNID->get_result();
                    if ($resultNID->num_rows > 0) {
                        $errors[] = 'This National ID already exists in the system.';
                    }
                    $checkNID->close();
                }
            }
        }
    }

    if (!empty($errors)) {
        header('Location: add_client.php?err=' . urlencode(implode(' | ', $errors)));
        exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO clients
        (FullName, Birthdate, Age, PhoneNumber, OtherPhoneNumber, NationalID, Email, Company, RefNo, Notes, CreatedBy, CreatedAt, CurrentAgeCategory)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)"
    );
    if (!$stmt) {
        header('Location: add_client.php?err=' . urlencode('DB prepare failed: ' . $conn->error));
        exit;
    }
    $stmt->bind_param(
        "ssisssssssss",
        $fullName, $birthdate, $age, $phone, $otherPhone, $nationalID, $email, $companyName, $refNo, $notes, $username, $ageCategory
    );
    if ($stmt->execute()) {
        header('Location: add_client.php?success=1');
        exit;
    } else {
        header('Location: add_client.php?err=' . urlencode('DB insert failed: ' . $stmt->error));
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Client - Professional Dashboard</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --background-color: #f8fafc;
            --card-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            --border-radius: 12px;
        }
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
        }
        
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header-card {
            background: linear-gradient(135deg, #1e40af 0%, #7c3aed 100%);
            color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .header-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .header-card::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }
        
        .form-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            padding: 2.5rem;
            position: relative;
        }
        
        .form-section {
            margin-bottom: 2.5rem;
        }
        
        .section-title {
            color: var(--primary-color);
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
            position: relative;
        }
        
        .section-title::before {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 60px;
            height: 2px;
            background: var(--primary-color);
        }
        
        .form-label {
            font-weight: 500;
            color: #374151;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }
        
        .form-control, .form-select {
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: #fafbfc;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(37, 99, 235, 0.15);
            background: white;
        }
        
        .form-control:hover, .form-select:hover {
            border-color: #cbd5e1;
        }
        
        .btn {
            padding: 12px 24px;
            font-weight: 500;
            border-radius: 8px;
            transition: all 0.3s ease;
            border: none;
            font-size: 0.95rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, #3b82f6 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4);
            background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #94a3b8 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(100, 116, 139, 0.3);
        }
        
        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(100, 116, 139, 0.4);
            background: linear-gradient(135deg, #475569 0%, #64748b 100%);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success-color) 0%, #22c55e 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }
        
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
        }
        
        .alert {
            border: none;
            border-radius: 10px;
            padding: 1rem 1.25rem;
            margin-bottom: 2rem;
            font-weight: 500;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
            border-left: 4px solid var(--success-color);
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
            border-left: 4px solid var(--danger-color);
        }
        
        .readonly-field {
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%) !important;
            color: var(--secondary-color);
            cursor: not-allowed;
        }
        
        .form-text {
            font-size: 0.8rem;
            color: #6b7280;
            margin-top: 0.25rem;
        }
        
        .action-buttons {
            background: #f8fafc;
            padding: 2rem;
            border-radius: var(--border-radius);
            margin-top: 2rem;
            text-align: center;
            border: 1px dashed #cbd5e1;
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            text-align: center;
            border-left: 4px solid var(--primary-color);
        }
        
        .animated-icon {
            animation: bounce 2s infinite;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-10px);
            }
            60% {
                transform: translateY(-5px);
            }
        }
        
        .floating-help {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: var(--primary-color);
            color: white;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.3);
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 1000;
        }
        
        .floating-help:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(37, 99, 235, 0.4);
        }
        
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            
            .form-card {
                padding: 1.5rem;
            }
            
            .header-card {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>

<div class="main-container">
    <!-- Header -->
    <div class="header-card">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="mb-2">
                    <i class="fas fa-user-plus animated-icon me-3"></i>
                    Add New Client
                </h1>
                
            </div>
            <div class="d-flex gap-2">
                <a href="view_client.php" class="btn btn-success">
                    <i class="fas fa-eye me-2"></i>View Client
                </a>
                <a href="admin_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-home me-2"></i>Dashboard
                </a>
                  <a href="client_search.php" class="btn btn-secondary">
                 <i class="fas fa-search me-2"></i> Search
                </a>
            </div>
        </div>
    </div>

    <!-- Alerts -->
    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i>
            Client saved successfully! The information has been added to the system.
        </div>
    <?php endif; ?>

    <?php if ($errorMsg): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?= htmlspecialchars($errorMsg) ?>
        </div>
    <?php endif; ?>

    <!-- Main Form -->
    <div class="form-card">
        <form method="POST" id="clientForm" novalidate>
            
            <!-- Personal Information Section -->
            <div class="form-section">
                <h3 class="section-title">
                    <i class="fas fa-user me-2"></i>Personal Information
                </h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="fas fa-signature me-1"></i>Full Name *
                        </label>
                        <input type="text" name="fullName" id="fullName" class="form-control" required>
                        <div class="form-text">Supports international characters (letters and single spaces only)</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="fas fa-calendar-alt me-1"></i>Birthdate *
                        </label>
                        <input type="date" name="birthdate" id="birthdate" class="form-control" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-hourglass-half me-1"></i>Age
                        </label>
                        <input type="text" id="age" class="form-control readonly-field" readonly>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-tags me-1"></i>Category
                        </label>
                        <input type="text" id="ageCategory" class="form-control readonly-field" readonly>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="fas fa-id-card me-1"></i>National ID
                        </label>
                        <input type="text" name="nationalID" id="nationalID" class="form-control" placeholder="14 digits" maxlength="14">
                        <div class="form-text">Egyptian National ID (14 digits)</div>
                    </div>
                </div>
            </div>

            <!-- Contact Information Section -->
            <div class="form-section">
                <h3 class="section-title">
                    <i class="fas fa-address-book me-2"></i>Contact Information
                </h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="fas fa-phone me-1"></i>Phone Number
                        </label>
                        <input type="text" name="phoneNumber" id="phoneNumber" class="form-control" placeholder="010xxxxxxxx" maxlength="11">
                        <div class="form-text">Egyptian mobile format (010/011/012/015)</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="fas fa-mobile-alt me-1"></i>Alternative Phone
                        </label>
                        <input type="text" name="otherPhone" id="otherPhone" class="form-control" placeholder="011xxxxxxxx" maxlength="11">
                    </div>

                    <div class="col-12">
                        <label class="form-label">
                            <i class="fas fa-envelope me-1"></i>Email Address
                        </label>
                        <input type="email" name="email" id="email" class="form-control" placeholder="name@example.com">
                    </div>
                </div>
            </div>

            <!-- Business Information Section -->
            <div class="form-section">
                <h3 class="section-title">
                    <i class="fas fa-building me-2"></i>Business Information
                </h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="fas fa-briefcase me-1"></i>Company
                        </label>
                        <select name="company" id="company" class="form-select">
                            <option value="">-- Select Company --</option>
                            <?php foreach ($companies as $c): ?>
                                <option value="<?= (int)$c['CompanyID'] ?>">
                                    <?= htmlspecialchars($c['CompanyName']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="fas fa-hashtag me-1"></i>Reference Number
                        </label>
                        <input type="text" name="refNo" id="refNo" class="form-control" placeholder="REF-001">
                    </div>
                </div>
            </div>

            <!-- Additional Information Section -->
            <div class="form-section">
                <h3 class="section-title">
                    <i class="fas fa-sticky-note me-2"></i>Additional Information
                </h3>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">
                            <i class="fas fa-comment me-1"></i>Notes
                        </label>
                        <textarea name="notes" id="notes" class="form-control" rows="3" placeholder="Add any additional notes or comments..."></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="fas fa-user-tie me-1"></i>Created By
                        </label>
                        <input type="text" class="form-control readonly-field" value="<?= htmlspecialchars($username) ?>" readonly>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-2"></i>Save Client
                    </button>
                    <button type="reset" class="btn btn-secondary">
                        <i class="fas fa-eraser me-2"></i>Clear Form
                    </button>
                    <a href="view_client.php" class="btn btn-success">
                        <i class="fas fa-list me-2"></i>View All Clients
                    </a>
                </div>
                <p class="text-muted mt-3 mb-0">
                    <i class="fas fa-info-circle me-1"></i>
                    Fields marked with * are required
                </p>
            </div>
        </form>
    </div>
</div>

<!-- Floating Help Button -->
<div class="floating-help" data-bs-toggle="tooltip" data-bs-placement="left" title="Need help? Click for assistance">
    <i class="fas fa-question"></i>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

// Auto calculate age when birthdate is selected
document.getElementById('birthdate').addEventListener('change', function() {
    const birthDate = new Date(this.value);
    const today = new Date();
    
    if (birthDate && birthDate <= today) {
        const age = Math.floor((today - birthDate) / (365.25 * 24 * 60 * 60 * 1000));
        document.getElementById('age').value = age;
        
        // Set age category
        let category;
        if (age < 2) category = 'INF';
        else if (age < 12) category = 'Child';
        else category = 'Adult';
        
        document.getElementById('ageCategory').value = category;
    }
});

// Auto-hide alerts
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
            alert.style.opacity = '0';
            alert.style.transform = 'translateX(100%)';
            setTimeout(function() {
                alert.style.display = 'none';
            }, 500);
        }, 5000);
    });
});

// Enhanced form validation with international character support
document.getElementById('clientForm').addEventListener('submit', function(e) {
    const fullName = document.getElementById('fullName').value.trim();
    const birthdate = document.getElementById('birthdate').value;
    
    let errors = [];
    
    // Validate full name with international character support
    if (!fullName) {
        errors.push('Full Name is required');
    } else if (fullName.length < 2) {
        errors.push('Full Name must be at least 2 characters long');
    } else {
        // Check for multiple spaces
        if (/\s{2,}/.test(fullName)) {
            errors.push('Full Name cannot have multiple consecutive spaces');
        }
        // Note: We removed the character validation from JavaScript since PHP handles it better
    }
    
    // Validate birthdate
    if (!birthdate) {
        errors.push('Birthdate is required');
    }
    
    // Validate National ID if provided
    const nationalID = document.getElementById('nationalID').value.trim();
    if (nationalID && !/^[0-9]{14}$/.test(nationalID)) {
        errors.push('National ID must be exactly 14 digits');
    }
    
    // Validate phone numbers if provided
    const phone = document.getElementById('phoneNumber').value.trim();
    if (phone && !/^(010|011|012|015)[0-9]{8}$/.test(phone)) {
        errors.push('Phone must be Egyptian format (010/011/012/015 + 8 digits)');
    }
    
    const otherPhone = document.getElementById('otherPhone').value.trim();
    if (otherPhone && !/^(010|011|012|015)[0-9]{8}$/.test(otherPhone)) {
        errors.push('Alternative Phone must be Egyptian format (010/011/012/015 + 8 digits)');
    }
    
    if (errors.length > 0) {
        e.preventDefault();
        alert('Please fix the following errors:\n\n• ' + errors.join('\n• '));
        return false;
    }
});

// Real-time validation feedback
document.querySelectorAll('.form-control, .form-select').forEach(field => {
    field.addEventListener('blur', function() {
        this.classList.remove('is-invalid', 'is-valid');
        
        if (this.hasAttribute('required') && !this.value.trim()) {
            this.classList.add('is-invalid');
        } else if (this.value.trim()) {
            // Additional specific validations
            if (this.name === 'nationalID' && this.value.trim() && !/^[0-9]{14}$/.test(this.value.trim())) {
                this.classList.add('is-invalid');
            } else if ((this.name === 'phoneNumber' || this.name === 'otherPhone') && this.value.trim() && !/^(010|011|012|015)[0-9]{8}$/.test(this.value.trim())) {
                this.classList.add('is-invalid');
            } else if (this.name === 'email' && this.value.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.value.trim())) {
                this.classList.add('is-invalid');
            } else {
                this.classList.add('is-valid');
            }
        }
    });
    
    field.addEventListener('input', function() {
        if (this.classList.contains('is-invalid')) {
            this.classList.remove('is-invalid');
        }
    });
});

// Floating help button functionality
document.querySelector('.floating-help').addEventListener('click', function() {
    const helpText = `Help Information:

Personal Information:
• Full Name: Enter complete name (supports international characters like Maríanna, José, François)
• Birthdate: Select date of birth (age will be calculated automatically)
• National ID: Egyptian ID number (14 digits, optional)

Contact Information:
• Phone Numbers: Egyptian format (010/011/012/015 + 8 digits)
• Email: Valid email address (optional)

Business Information:
• Company: Select from available companies (optional)
• Reference Number: Internal reference code (optional)

Additional Information:
• Notes: Any additional comments or information

Required fields are marked with *

Examples of supported names:
• Maríanna Ósk Jóhannsdóttir
• José María González
• François Müller
• Ahmed Ali Mohammed

Contact support for more assistance.`;
    
    alert(helpText);
});

// Input formatting for National ID (numbers only, max 14 digits)
document.getElementById('nationalID').addEventListener('input', function() {
    let value = this.value.replace(/\D/g, '');
    if (value.length > 14) {
        value = value.substring(0, 14);
    }
    this.value = value;
});

// Input formatting for phone numbers (numbers only, max 11 digits)
['phoneNumber', 'otherPhone'].forEach(function(fieldName) {
    const field = document.getElementById(fieldName);
    if (field) {
        field.addEventListener('input', function() {
            let value = this.value.replace(/\D/g, '');
            if (value.length > 11) {
                value = value.substring(0, 11);
            }
            this.value = value;
        });
    }
});

// Form reset functionality
document.querySelector('button[type="reset"]').addEventListener('click', function() {
    // Reset all validation classes
    document.querySelectorAll('.form-control, .form-select').forEach(field => {
        field.classList.remove('is-valid', 'is-invalid');
    });
    
    // Clear calculated fields
    document.getElementById('age').value = '';
    document.getElementById('ageCategory').value = '';
    
    // Confirm reset
    if (!confirm('Are you sure you want to clear all form data?')) {
        event.preventDefault();
    }
});

// Prevent form submission on Enter key in text inputs (except textarea)
document.querySelectorAll('input[type="text"], input[type="email"], input[type="date"]').forEach(input => {
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            // Move to next input
            const inputs = Array.from(document.querySelectorAll('input, select, textarea'));
            const currentIndex = inputs.indexOf(this);
            if (currentIndex < inputs.length - 1) {
                inputs[currentIndex + 1].focus();
            }
        }
    });
});

// Auto-focus on first input
document.addEventListener('DOMContentLoaded', function() {
    const firstInput = document.getElementById('fullName');
    if (firstInput) {
        firstInput.focus();
    }
});

// Enhanced name validation message
document.getElementById('fullName').addEventListener('blur', function() {
    const name = this.value.trim();
    if (name && name.length >= 2) {
        // Check if name contains only letters and single spaces
        const hasInvalidChars = /[^a-zA-ZÀ-ÿĀ-žА-я\u0100-\u017F\u0180-\u024F\u1E00-\u1EFF\s]/.test(name);
        const hasMultipleSpaces = /\s{2,}/.test(name);
        
        if (hasInvalidChars || hasMultipleSpaces) {
            this.classList.add('is-invalid');
            this.setAttribute('title', 'Name must contain only letters and single spaces. International characters are supported.');
        } else {
            this.classList.remove('is-invalid');
            this.classList.add('is-valid');
            this.removeAttribute('title');
        }
    }
});

// Live character count for name field
document.getElementById('fullName').addEventListener('input', function() {
    const maxLength = 100;
    const currentLength = this.value.length;
    const helpText = this.nextElementSibling;
    
    if (currentLength > maxLength - 20) {
        helpText.innerHTML = `Supports international characters (letters and single spaces only) - ${currentLength}/${maxLength} characters`;
        if (currentLength > maxLength) {
            this.classList.add('is-invalid');
        }
    } else {
        helpText.innerHTML = 'Supports international characters (letters and single spaces only)';
    }
});

// Validate email format on input
document.getElementById('email').addEventListener('input', function() {
    if (this.value.trim()) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (emailRegex.test(this.value.trim())) {
            this.classList.remove('is-invalid');
            this.classList.add('is-valid');
        } else {
            this.classList.remove('is-valid');
            this.classList.add('is-invalid');
        }
    } else {
        this.classList.remove('is-valid', 'is-invalid');
    }
});

// Phone number formatting and validation
function formatPhoneInput(input) {
    input.addEventListener('input', function() {
        let value = this.value.replace(/\D/g, '');
        
        // Limit to 11 digits
        if (value.length > 11) {
            value = value.substring(0, 11);
        }
        
        this.value = value;
        
        // Validate Egyptian phone format
        if (value.length === 11 && /^(010|011|012|015)/.test(value)) {
            this.classList.remove('is-invalid');
            this.classList.add('is-valid');
        } else if (value.length > 0) {
            this.classList.remove('is-valid');
            this.classList.add('is-invalid');
        } else {
            this.classList.remove('is-valid', 'is-invalid');
        }
    });
}

formatPhoneInput(document.getElementById('phoneNumber'));
formatPhoneInput(document.getElementById('otherPhone'));

// Success message auto-scroll
if (document.querySelector('.alert-success')) {
    document.querySelector('.alert-success').scrollIntoView({ 
        behavior: 'smooth', 
        block: 'center' 
    });
}

// Add loading state to submit button
document.getElementById('clientForm').addEventListener('submit', function() {
    const submitBtn = this.querySelector('button[type="submit"]');
    if (submitBtn) {
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
        submitBtn.disabled = true;
        
        // Re-enable button after 5 seconds (in case of errors)
        setTimeout(function() {
            submitBtn.innerHTML = '<i class="fas fa-save me-2"></i>Save Client';
            submitBtn.disabled = false;
        }, 5000);
    }
});

// Enhanced error display
window.addEventListener('load', function() {
    const errorAlert = document.querySelector('.alert-danger');
    if (errorAlert) {
        errorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
        
        // Add shake animation
        errorAlert.style.animation = 'shake 0.5s ease-in-out';
        
        // Remove animation after it completes
        setTimeout(function() {
            errorAlert.style.animation = '';
        }, 500);
    }
});

// Add shake animation CSS
const style = document.createElement('style');
style.textContent = `
    @keyframes shake {
        0%, 20%, 40%, 60%, 80%, 100% { transform: translateX(0); }
        10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
    }
`;
document.head.appendChild(style);

</script>

</body>
</html>