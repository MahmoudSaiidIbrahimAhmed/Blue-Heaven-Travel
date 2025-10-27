<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View All Clients</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #f8f9fa;
        }
        
        .card {
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            border: 1px solid rgba(0, 0, 0, 0.125);
        }
        
        .table th {
            background-color: #343a40 !important;
            color: white !important;
            border-color: #454d55 !important;
            font-weight: 600;
            font-size: 14px;
        }
        
        .table td {
            vertical-align: middle;
            font-size: 13px;
        }
        
        .table-striped > tbody > tr:nth-of-type(odd) > td {
            background-color: #f8f9fa;
        }
        
        .badge {
            font-size: 11px;
            font-weight: 500;
        }
        
        .stats-card {
            transition: transform 0.2s;
        }
        
        .stats-card:hover {
            transform: translateY(-2px);
        }
        
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
        }

        /* Print Styles */
        @media print {
            body {
                background-color: white !important;
            }
     
            .btn, .no-print {
                display: none !important;
            }
            .card {
                box-shadow: none !important;
                border: 1px solid #dee2e6 !important;
            }
      
            .chart-container {
                height: 250px;
            }
        } 
    </style>
</head>
<body>

<?php
session_start();
require_once __DIR__ . '/connection/config.php';



// Fetch all clients
$clients = [];
$clientsQuery = "SELECT ClientID, FullName, Birthdate, Age, PhoneNumber, OtherPhoneNumber, 
                        NationalID, Email, Company, RefNo, Notes, CreatedBy, CreatedAt, 
                        CurrentAgeCategory 
                 FROM clients 
                 ORDER BY CreatedAt DESC";

$clientsResult = $conn->query($clientsQuery);
if ($clientsResult && $clientsResult->num_rows > 0) {
    while ($row = $clientsResult->fetch_assoc()) {
        $clients[] = $row;
    }
}

// Age category statistics
$ageStats = ['INF' => 0, 'Child' => 0, 'Adult' => 0];
foreach ($clients as $client) {
    $category = $client['CurrentAgeCategory'] ?? '';
    if (isset($ageStats[$category])) {
        $ageStats[$category]++;
    }
}

$totalClients = count($clients);
?>

<!-- Header -->
<div class="page-header">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col">
                <h1 class="mb-0">
                    <i class="fas fa-users me-3"></i>
                    Client Management
                </h1>
                <p class="mb-0 mt-2">View all registered clients in the system</p>
            </div>
            <div class="col-auto no-print">
                <div class="d-flex gap-2">
                    <button onclick="window.print()" class="btn btn-light">
                        <i class="fas fa-print me-2"></i>Print Report
                    </button>
                    <a href="add_client.php" class="btn btn-light">
                        <i class="fas fa-plus me-2"></i>Add New Client
                    </a>
                    <a href="admin_dashboard.php" class="btn btn-outline-light">
                        <i class="fas fa-home me-2"></i>Admin Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
   
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card text-center" style="background: linear-gradient(45deg, #2196F3, #21CBF3);">
                <div class="card-body text-white">
                    <div class="h2 mb-0"><?= $ageStats['INF'] ?></div>
                    <small>Infants (Under 2)</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card text-center" style="background: linear-gradient(45deg, #FF9800, #FFC107);">
                <div class="card-body text-white">
                    <div class="h2 mb-0"><?= $ageStats['Child'] ?></div>
                    <small>Children (2-11)</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card text-center" style="background: linear-gradient(45deg, #4CAF50, #8BC34A);">
                <div class="card-body text-white">
                    <div class="h2 mb-0"><?= $ageStats['Adult'] ?></div>
                    <small>Adults (12+)</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card text-center" style="background: linear-gradient(45deg, #9C27B0, #673AB7);">
                <div class="card-body text-white">
                    <div class="h2 mb-0"><?= $totalClients ?></div>
                    <small>Total Clients</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
       
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-table me-2"></i>Clients List
                    </h5>
                    <div class="d-flex gap-2 align-items-center">
                        <span class="badge bg-primary fs-6">Total: <?= $totalClients ?></span>
                        <button onclick="printTable()" class="btn btn-sm btn-outline-primary no-print">
                            <i class="fas fa-print me-1"></i>Print Table
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0" id="clientsTable">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>Full Name</th>
                                    <th>Birthdate</th>
                                    <th>Age</th>
                                    <th>Category</th>
                                    <th>Phone</th>
                                    <th>Other Phone</th>
                                    <th>National ID</th>
                                    <th>Email</th>
                                    <th>Company</th>
                                    <th>Ref No</th>
                                    <th>Created By</th>
                                    <th>Created At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($clients)): ?>
                                    <tr>
                                        <td colspan="13" class="text-center py-5">
                                            <div class="text-muted">
                                                <i class="fas fa-users fa-3x mb-3 d-block"></i>
                                                <h5>No Clients Registered</h5>
                                                <p>Add a new client to start using the system</p>
                                                <a href="add_client.php" class="btn btn-primary no-print">
                                                    <i class="fas fa-plus me-2"></i>Add Client
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($clients as $index => $client): ?>
                                        <tr>
                                            <td><strong><?= $index + 1 ?></strong></td>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($client['FullName']) ?></div>
                                            </td>
                                            <td><?= htmlspecialchars($client['Birthdate']) ?></td>
                                            <td><?= htmlspecialchars($client['Age']) ?> years</td>
                                            <td>
                                                <?php
                                                $category = $client['CurrentAgeCategory'];
                                                $badgeClass = '';
                                                $categoryText = '';
                                                
                                                switch($category) {
                                                    case 'INF':
                                                        $badgeClass = 'bg-info';
                                                        $categoryText = 'Infant';
                                                        break;
                                                    case 'Child':
                                                        $badgeClass = 'bg-warning text-dark';
                                                        $categoryText = 'Child';
                                                        break;
                                                    case 'Adult':
                                                        $badgeClass = 'bg-success';
                                                        $categoryText = 'Adult';
                                                        break;
                                                    default:
                                                        $badgeClass = 'bg-secondary';
                                                        $categoryText = 'Unknown';
                                                }
                                                ?>
                                                <span class="badge <?= $badgeClass ?>"><?= $categoryText ?></span>
                                            </td>
                                            <td>
                                                <?= !empty($client['PhoneNumber']) ? htmlspecialchars($client['PhoneNumber']) : '<span class="text-muted">-</span>' ?>
                                            </td>
                                            <td>
                                                <?= !empty($client['OtherPhoneNumber']) ? htmlspecialchars($client['OtherPhoneNumber']) : '<span class="text-muted">-</span>' ?>
                                            </td>
                                            <td>
                                                <?= !empty($client['NationalID']) ? htmlspecialchars($client['NationalID']) : '<span class="text-muted">-</span>' ?>
                                            </td>
                                            <td>
                                                <?= !empty($client['Email']) ? htmlspecialchars($client['Email']) : '<span class="text-muted">-</span>' ?>
                                            </td>
                                            <td>
                                                <?= !empty($client['Company']) ? htmlspecialchars($client['Company']) : '<span class="text-muted">-</span>' ?>
                                            </td>
                                            <td>
                                                <?= !empty($client['RefNo']) ? htmlspecialchars($client['RefNo']) : '<span class="text-muted">-</span>' ?>
                                            </td>
                                            <td><?= htmlspecialchars($client['CreatedBy']) ?></td>
                                            <td>
                                                <small><?= date('Y-m-d', strtotime($client['CreatedAt'])) ?></small><br>
                                                <small class="text-muted"><?= date('H:i', strtotime($client['CreatedAt'])) ?></small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <?php if (!empty($clients)): ?>
                                <tfoot class="table-dark">
                                    <tr>
                                        <th colspan="13" class="text-center">
                                            📊 Total Clients: <?= $totalClients ?>
                                        </th>
                                    </tr>
                                </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>

       
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">📈 Age Distribution Chart</h5>
                    <button onclick="printChart()" class="btn btn-sm btn-outline-primary no-print">
                        <i class="fas fa-print me-1"></i>Print Chart
                    </button>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="ageChart"></canvas>
                    </div>
                    
                    
                    <div class="mt-4">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="border rounded p-2" style="background-color: #e3f2fd;">
                                    <div class="h4 mb-0 text-info"><?= $ageStats['INF'] ?></div>
                                    <small class="text-muted">Infants</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded p-2" style="background-color: #fff3e0;">
                                    <div class="h4 mb-0 text-warning"><?= $ageStats['Child'] ?></div>
                                    <small class="text-muted">Children</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded p-2" style="background-color: #e8f5e8;">
                                    <div class="h4 mb-0 text-success"><?= $ageStats['Adult'] ?></div>
                                    <small class="text-muted">Adults</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Print Summary for Chart -->
                    <div class="mt-4 d-none" id="printSummary">
                        <h6>Age Distribution Summary:</h6>
                        <ul class="list-unstyled">
                            <li><strong>Infants (Under 2 years):</strong> <?= $ageStats['INF'] ?> clients</li>
                            <li><strong>Children (2-11 years):</strong> <?= $ageStats['Child'] ?> clients</li>
                            <li><strong>Adults (12+ years):</strong> <?= $ageStats['Adult'] ?> clients</li>
                            <li class="border-top pt-2 mt-2"><strong>Total Clients:</strong> <?= $totalClients ?> clients</li>
                        </ul>
                        <p class="text-muted small">Report generated on: <?= date('Y-m-d H:i:s') ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Draw chart
let ageChart;
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('ageChart').getContext('2d');
    
    const ageData = {
        INF: <?= $ageStats['INF'] ?>,
        Child: <?= $ageStats['Child'] ?>,
        Adult: <?= $ageStats['Adult'] ?>
    };
    
    ageChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Infants (< 2 years)', 'Children (2-11 years)', 'Adults (12+ years)'],
            datasets: [{
                data: [ageData.INF, ageData.Child, ageData.Adult],
                backgroundColor: [
                    '#2196F3',  // Blue for infants
                    '#FF9800',  // Orange for children
                    '#4CAF50'   // Green for adults
                ],
                borderWidth: 2,
                borderColor: '#fff',
                hoverOffset: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        font: {
                            size: 11
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label;
                            const value = context.parsed;
                            const total = ageData.INF + ageData.Child + ageData.Adult;
                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            },
            animation: {
                animateRotate: true,
                duration: 2000
            }
        }
    });
});


function printTable() {
    const printWindow = window.open('', '_blank');
    const tableHtml = document.getElementById('clientsTable').outerHTML;
    const currentDate = new Date().toLocaleDateString();
    
    printWindow.document.write(`
        <html>
        <head>
            <title>Clients List - ${currentDate}</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>
                body { font-size: 12px; }
                .table th { background-color: #343a40 !important; color: white !important; -webkit-print-color-adjust: exact; }
                .badge { -webkit-print-color-adjust: exact; }
                .text-info { color: #0dcaf0 !important; }
                .text-warning { color: #ffc107 !important; }
                .text-success { color: #198754 !important; }
                .bg-info { background-color: #0dcaf0 !important; }
                .bg-warning { background-color: #ffc107 !important; }
                .bg-success { background-color: #198754 !important; }
                @page { margin: 1cm; }
            </style>
        </head>
        <body>
            <div class="container-fluid">
                <div class="text-center mb-4">
                    <h2>Client Management System</h2>
                    <h4>Clients List Report</h4>
                    <p>Generated on: ${currentDate}</p>
                </div>
                ${tableHtml}
            </div>
        </body>
        </html>
    `);
    
    printWindow.document.close();
    printWindow.focus();
    setTimeout(() => {
        printWindow.print();
        printWindow.close();
    }, 250);
}

function printChart() {
    
    document.getElementById('printSummary').classList.remove('d-none');
    
    const printWindow = window.open('', '_blank');
    const chartCanvas = document.getElementById('ageChart');
    const chartImage = chartCanvas.toDataURL('image/png');
    const summaryHtml = document.getElementById('printSummary').innerHTML;
    const currentDate = new Date().toLocaleDateString();
    
    printWindow.document.write(`
        <html>
        <head>
            <title>Age Distribution Chart - ${currentDate}</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>
                body { font-size: 14px; }
                .chart-image { max-width: 500px; height: auto; }
                @page { margin: 2cm; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="text-center mb-4">
                    <h2>Client Management System</h2>
                    <h4>Age Distribution Report</h4>
                    <p>Generated on: ${currentDate}</p>
                </div>
                <div class="text-center mb-4">
                    <img src="${chartImage}" class="chart-image" alt="Age Distribution Chart">
                </div>
                <div class="mt-4">
                    ${summaryHtml}
                </div>
            </div>
        </body>
        </html>
    `);
   
    printWindow.document.close();
    printWindow.focus();
    setTimeout(() => {
        printWindow.print();
        printWindow.close();
      
        document.getElementById('printSummary').classList.add('d-none');
    }, 250);
}


setInterval(function() {
    
}, 300000); 
</script>

</body>
</html>