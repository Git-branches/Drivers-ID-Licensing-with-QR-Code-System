<?php
require_once '../config/database.php';
requireLogin();
requireAdmin();

// Function to generate unique license number
function generateLicenseNumber($conn, $attempts = 0, $max_attempts = 10) {
    if ($attempts >= $max_attempts) {
        throw new Exception('Unable to generate unique license number.');
    }
    $prefix = 'D23-52-';
    $random = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $license_number = $prefix . $random;
    
    $stmt = $conn->prepare("SELECT id FROM applications WHERE license_number = ?");
    $stmt->bind_param("s", $license_number);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $stmt->close();
        return generateLicenseNumber($conn, $attempts + 1, $max_attempts);
    }
    
    $stmt->close();
    return $license_number;
}

$app_id = isset($_GET['id']) && $_GET['id'] > 0 ? (int)$_GET['id'] : 0;

// Handle application status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['application_id'])) {
    $application_id = (int)$_POST['application_id'];
    $status = $_POST['status'] ?? '';
    $pickup_ready = $_POST['pickup_ready'] ?? 'no';
    $admin_notes = $_POST['admin_notes'] ?? '';

    if (!in_array($status, ['pending', 'approved', 'rejected'])) {
        $_SESSION['error'] = 'Invalid status.';
    } elseif (!in_array($pickup_ready, ['no', 'yes'])) {
        $_SESSION['error'] = 'Invalid pickup readiness.';
    } else {
        $license_number = null;
        $issue_date = null;
        $expiry_date = null;
        
        if ($status === 'approved') {
            $stmt_check = $conn->prepare("SELECT license_number, issue_date, expiry_date FROM applications WHERE id = ?");
            $stmt_check->bind_param("i", $application_id);
            $stmt_check->execute();
            $result = $stmt_check->get_result();
            $current = $result->fetch_assoc() ?? [];
            $stmt_check->close();
            
            $license_number = !empty($current['license_number']) ? $current['license_number'] : generateLicenseNumber($conn);
            $issue_date = !empty($current['issue_date']) ? $current['issue_date'] : date('Y-m-d');
            $expiry_date = !empty($current['expiry_date']) ? $current['expiry_date'] : date('Y-m-d', strtotime('+3 years'));
        }
        
        $stmt = $conn->prepare("UPDATE applications SET status = ?, pickup_ready = ?, license_number = ?, issue_date = ?, expiry_date = ?, admin_notes = ?, processed_at = NOW() WHERE id = ?");
        $stmt->bind_param("ssssssi", $status, $pickup_ready, $license_number, $issue_date, $expiry_date, $admin_notes, $application_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Application updated successfully.';
        } else {
            error_log('Database error: ' . $stmt->error, 3, '../logs/error.log');
            $_SESSION['error'] = 'Failed to update application.';
        }
        $stmt->close();
    }
    
    header("Location: view_applications.php?id=$application_id");
    exit();
}

// Get application details
$stmt = $conn->prepare("
    SELECT a.*, u.username, u.email 
    FROM applications a 
    JOIN users u ON a.user_id = u.id 
    WHERE a.id = ?
");
$stmt->bind_param("i", $app_id);
$stmt->execute();
$app = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$app) {
    $_SESSION['error'] = 'Application not found.';
    header('Location: applications.php');
    exit();
}

$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Review #<?php echo $app['id']; ?> - Driver's ID</title>
    <link rel="icon" type="image/x-icon" href="driverslogo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #b0b0b0, #f5f5f5);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><defs><pattern id="grid" width="100" height="100" patternUnits="userSpaceOnUse"><path d="M 100 0 L 0 0 0 100" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            pointer-events: none;
            z-index: 0;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 280px;
            background: rgba(255, 255, 255, 0.95);
            padding: 0;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .sidebar-brand {
            padding: 2rem 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .brand-logo {
            display: flex;
            align-items: center;
            gap: 1rem;
            text-decoration: none;
        }

        .brand-icon {
            width: 45px;
            height: 45px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .brand-text h3 {
            font-size: 1.4rem;
            font-weight: 700;
            color: white;
            margin: 0;
            letter-spacing: -0.5px;
        }

        .brand-text p {
            font-size: 0.75rem;
            color: rgba(255,255,255,0.8);
            margin: 0;
            font-weight: 500;
        }

        .nav-section {
            padding: 1.5rem 1rem;
        }

        .nav-label {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #718096;
            padding: 0 1rem;
            margin-bottom: 0.75rem;
            letter-spacing: 1px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 0.875rem;
            padding: 0.875rem 1rem;
            color: #424a55;
            text-decoration: none;
            border-radius: 10px;
            margin-bottom: 0.25rem;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 0.95rem;
        }

        .nav-item i {
            font-size: 1.15rem;
            width: 22px;
            text-align: center;
        }

        .nav-item:hover {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .nav-item.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .logout-section {
            position: absolute;
            bottom: 1.5rem;
            left: 0;
            right: 0;
            padding: 0 1rem;
        }

        .nav-item.logout {
            background: rgba(245, 101, 101, 0.1);
            color: #f56565;
        }

        .nav-item.logout:hover {
            background: #f56565;
            color: white;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            min-height: 100vh;
            background: #f5f7fa;
        }

        /* Top Navigation Bar */
        .top-nav {
            background: white;
            padding: 1.25rem 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.04);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .breadcrumb-nav {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
        }

        .breadcrumb-nav a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }

        .breadcrumb-nav a:hover {
            color: #764ba2;
        }

        .breadcrumb-nav span {
            color: #a0aec0;
        }

        .breadcrumb-nav .current {
            color: #2d3748;
            font-weight: 600;
        }

        .status-chip {
            padding: 0.5rem 1.25rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-chip.pending {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fbbf24;
        }

        .status-chip.approved {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #10b981;
        }

        .status-chip.rejected {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #ef4444;
        }

        /* Content Container */
        .content-wrapper {
            padding: 2rem;
            max-width: 1600px;
            margin: 0 auto;
            background: linear-gradient(135deg, #b0b0b0, #f5f5f5);
        }

        /* Page Header */
        .page-header {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .page-header h1 {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1a202c;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            color: #718096;
            font-size: 0.95rem;
            margin: 0;
        }

        /* Alert Styling */
        .alert-custom {
            border-radius: 10px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .alert-custom.success {
            background: #d1fae5;
            color: #065f46;
        }

        .alert-custom.error {
            background: #fee2e2;
            color: #991b1b;
        }

        .alert-custom i {
            font-size: 1.25rem;
        }

        /* Main Grid Layout */
        .application-grid {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 2rem;
            align-items: start;
        }

        /* Information Card */
        .info-section {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }

        .section-header {
            padding: 1.5rem 2rem;
            border-bottom: 2px solid #f7fafc;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .section-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.1rem;
        }

        .section-header h2 {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1a202c;
            margin: 0;
        }

        .section-body {
            padding: 2rem;
        }

        /* Professional Table */
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .data-table tr {
            border-bottom: 1px solid #e2e8f0;
        }

        .data-table tr:last-child {
            border-bottom: none;
        }

        .data-table td {
            padding: 1.25rem 0;
            vertical-align: top;
        }

        .data-table td:first-child {
            font-size: 0.8rem;
            font-weight: 700;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            width: 180px;
            padding-right: 2rem;
        }

        .data-table td:last-child {
            font-size: 0.95rem;
            color: #2d3748;
            font-weight: 500;
            line-height: 1.6;
        }

        .license-badge {
            display: inline-block;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        /* Document Section */
        .document-card {
            background: linear-gradient(135deg, #f7fafc, #edf2f7);
            border: 2px dashed #cbd5e0;
            border-radius: 12px;
            padding: 2.5rem;
            text-align: center;
            transition: all 0.3s ease;
        }

        .document-card:hover {
            border-color: #667eea;
            background: linear-gradient(135deg, #edf2f7, #e2e8f0);
            transform: translateY(-2px);
        }

        .document-icon {
            font-size: 3.5rem;
            color: #e53e3e;
            margin-bottom: 1rem;
        }

        .document-card h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1a202c;
            margin-bottom: 0.5rem;
        }

        .document-card p {
            color: #718096;
            font-size: 0.875rem;
            margin-bottom: 1.5rem;
        }

        .btn-download {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 0.875rem 2rem;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.3s ease;
            border: none;
            font-size: 0.95rem;
        }

        .btn-download:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
            color: white;
        }

        /* Sidebar Actions */
        .action-panel {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            overflow: hidden;
            position: sticky;
            top: 100px;
        }

        .action-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 1.5rem;
        }

        .action-header h3 {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0;
        }

        .action-body {
            padding: 1.5rem;
        }

        .user-info-box {
            background: #f7fafc;
            border-radius: 10px;
            padding: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .user-info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .user-info-row:last-child {
            margin-bottom: 0;
        }

        .user-info-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .user-info-value {
            font-size: 0.9rem;
            color: #2d3748;
            font-weight: 600;
            text-align: right;
            word-break: break-all;
        }

        .action-divider {
            height: 1px;
            background: #e2e8f0;
            margin: 1.5rem 0;
        }

        .form-select {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.75rem;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.3s;
            background: white;
            cursor: pointer;
        }

        .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            outline: none;
        }

        .form-select:hover {
            border-color: #667eea;
        }

        .select-status {
            background: linear-gradient(135deg, rgba(251, 191, 36, 0.08), rgba(251, 191, 36, 0.03));
            border-color: #fbbf24;
        }

        .select-status:focus {
            border-color: #f59e0b;
            box-shadow: 0 0 0 3px rgba(251, 191, 36, 0.15);
        }

        .select-pickup {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.08), rgba(16, 185, 129, 0.03));
            border-color: #10b981;
        }

        .select-pickup:focus {
            border-color: #059669;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15);
        }

        .btn-save {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
        }

        .processed-box {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            border: 2px solid #10b981;
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
        }

        .processed-box i {
            font-size: 3.5rem;
            color: #065f46;
            margin-bottom: 1rem;
        }

        .processed-box h4 {
            color: #065f46;
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }

        .processed-box p {
            color: #047857;
            margin: 0;
            font-size: 0.9rem;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .application-grid {
                grid-template-columns: 1fr;
            }

            .action-panel {
                position: static;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .content-wrapper {
                padding: 1rem;
            }

            .data-table td:first-child {
                width: 120px;
                padding-right: 1rem;
            }

            .mobile-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
                position: fixed;
                bottom: 2rem;
                right: 2rem;
                width: 56px;
                height: 56px;
                background: linear-gradient(135deg, #667eea, #764ba2);
                border: none;
                border-radius: 50%;
                color: white;
                font-size: 1.5rem;
                box-shadow: 0 8px 24px rgba(102, 126, 234, 0.4);
                cursor: pointer;
                z-index: 1001;
                transition: all 0.3s ease;
            }

            .mobile-toggle:hover {
                transform: scale(1.1);
            }

            .sidebar-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.5);
                z-index: 999;
            }

            .sidebar-overlay.active {
                display: block;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-logo">
                <div class="">
                    <i class=""></i>
                     <img src="driverslogo.png" alt="Driver's ID Licensing Logo" width="65" height="65" onerror="this.style.display='none'">
                </div>
                <div class="brand-text">
                    <h3>Driver's ID</h3>
                    <p>Admin Portal</p>
                </div>
            </div>
        </div>

        <div class="nav-section">
            <div class="nav-label">MENU</div>
            <a href="dashboard.php" class="nav-item">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="applications.php" class="nav-item active">
                <i class="fas fa-file-alt"></i>
                <span>Applications</span>
            </a>
            <a href="renewals.php" class="nav-item <?php echo $current_page === 'renewals.php' ? 'active' : ''; ?>">
                <i class="fas fa-sync-alt"></i>
                <span>Renewals</span>
            </a>
            <a href="users.php" class="nav-item">
                <i class="fas fa-users"></i>
                <span>Users</span>
            </a>
            <a href="admin_violations.php" class="nav-item <?php echo $current_page === 'admin_violations.php' ? 'active' : ''; ?>">
                <i class="fas fa-exclamation-triangle"></i>
                <span>Violations</span>
            </a>
        </div>

        <div class="logout-section">
            <a href="../auth/logout.php" class="nav-item logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Mobile Toggle -->
    <button class="mobile-toggle" id="mobileToggle">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navigation -->
        <div class="top-nav">
            <div class="breadcrumb-nav">
                <a href="dashboard.php">Dashboard</a>
                <span>/</span>
                <a href="applications.php">Applications</a>
                <span>/</span>
                <span class="current">Review #<?php echo $app['id']; ?></span>
            </div>
            <div class="status-chip <?php echo $app['status']; ?>">
                <?php echo ucfirst($app['status']); ?>
            </div>
        </div>

        <!-- Content Wrapper -->
        <div class="content-wrapper">
            <!-- Page Header -->
            <div class="page-header">
                <h1>Application Review #<?php echo $app['id']; ?></h1>
                <p>Complete application details and review controls</p>
            </div>

            <!-- Alerts -->
            <?php if ($success): ?>
            <div class="alert-custom success">
                <i class="fas fa-check-circle"></i>
                <div><strong>Success!</strong> <?php echo htmlspecialchars($success); ?></div>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert-custom error">
                <i class="fas fa-exclamation-circle"></i>
                <div><strong>Error!</strong> <?php echo htmlspecialchars($error); ?></div>
            </div>
            <?php endif; ?>

            <!-- Main Grid -->
            <div class="application-grid">
                <!-- Left Column - Application Details -->
                <div class="left-content">
                    <!-- Personal Information -->
                    <div class="info-section">
                        <div class="section-header">
                            <div class="section-icon">
                                <i class="fas fa-user"></i>
                            </div>
                            <h2>Personal Information</h2>
                        </div>
                        <div class="section-body">
                            <table class="data-table">
                                <tr>
                                    <td>Full Name</td>
                                    <td><?php echo htmlspecialchars($app['full_name']); ?></td>
                                </tr>
                                <tr>
                                    <td>Date of Birth</td>
                                    <td><?php echo date('F d, Y', strtotime($app['date_of_birth'])); ?> 
                                        <span style="color: #718096; font-size: 0.85rem;">(<?php 
                                            $dob = new DateTime($app['date_of_birth']);
                                            $now = new DateTime();
                                            echo $now->diff($dob)->y; 
                                        ?> years old)</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Gender</td>
                                    <td><?php echo ucfirst(htmlspecialchars($app['gender'])); ?></td>
                                </tr>
                                <tr>
                                    <td>Height</td>
                                    <td><?php echo htmlspecialchars($app['height']) . 'm'; ?></td>
                                </tr>
                                <tr>
                                    <td>Weight</td>
                                    <td><?php echo htmlspecialchars($app['weight']) . 'kg'; ?></td>
                                </tr>
                                <tr>
                                    <td>Address</td>
                                    <td><?php echo htmlspecialchars($app['address']); ?></td>
                                </tr>
                                <tr>
                                    <td>Contact Number</td>
                                    <td><?php echo htmlspecialchars($app['phone'] ?? 'Not provided'); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <!-- License Information -->
                    <div class="info-section">
                        <div class="section-header">
                            <div class="section-icon">
                                <i class="fas fa-id-card"></i>
                            </div>
                            <h2>License Information</h2>
                        </div>
                        <div class="section-body">
                            <table class="data-table">
                                <tr>
                                    <td>License Type</td>
                                    <td><span class="license-badge"><?php echo strtoupper($app['license_type']); ?></span></td>
                                </tr>
                                <tr>
                                    <td>Application ID</td>
                                    <td>#<?php echo str_pad($app['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                </tr>
                                <tr>
                                    <td>License Number</td>
                                    <td><?php echo htmlspecialchars($app['license_number'] ?? 'N/A'); ?></td>
                                </tr>
                                <tr>
                                    <td>Issue Date</td>
                                    <td><?php echo $app['issue_date'] ? date('F d, Y', strtotime($app['issue_date'])) : 'N/A'; ?></td>
                                </tr>
                                <tr>
                                    <td>Expiry Date</td>
                                    <td><?php echo $app['expiry_date'] ? date('F d, Y', strtotime($app['expiry_date'])) : 'N/A'; ?></td>
                                </tr>
                                <tr>
                                    <td>Submitted Date</td>
                                    <td><?php echo date('F d, Y \a\t g:i A', strtotime($app['submitted_at'])); ?></td>
                                </tr>
                                <tr>
                                    <td>Current Status</td>
                                    <td><span class="status-chip <?php echo $app['status']; ?>"><?php echo ucfirst($app['status']); ?></span></td>
                                </tr>
                                <tr>
                                    <td>Pickup Status</td>
                                    <td><span class="status-chip <?php echo $app['pickup_ready'] === 'yes' ? 'approved' : 'pending'; ?>">
                                        <?php echo $app['pickup_ready'] === 'yes' ? 'Ready' : 'Not Ready'; ?>
                                    </span></td>
                                </tr>
                                <?php if ($app['processed_at']): ?>
                                <tr>
                                    <td>Processed Date</td>
                                    <td><?php echo date('F d, Y \a\t g:i A', strtotime($app['processed_at'])); ?></td>
                                </tr>
                                <?php endif; ?>
                                <?php if ($app['admin_notes']): ?>
                                <tr>
                                    <td>Admin Notes</td>
                                    <td><?php echo nl2br(htmlspecialchars($app['admin_notes'])); ?></td>
                                </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>

                    <!-- Submitted Documents -->
                    <div class="info-section">
                        <div class="section-header">
                            <div class="section-icon">
                                <i class="fas fa-file-pdf"></i>
                            </div>
                            <h2>Submitted Documents</h2>
                        </div>
                        <div class="section-body">
                            <?php if ($app['photo_path'] && $app['id_proof_path']): ?>
                                <div class="document-card">
                                    <div class="document-icon">
                                        <i class="fas fa-camera"></i>
                                    </div>
                                    <h3>2x2 Photo</h3>
                                    <p>Photo submitted by the applicant</p>
                                    <a href="../<?php echo htmlspecialchars($app['photo_path']); ?>" class="btn-download" target="_blank">
                                        <i class="fas fa-download"></i>
                                        <span>Download Photo</span>
                                    </a>
                                </div>
                                <div class="document-card mt-3">
                                    <div class="document-icon">
                                        <i class="fas fa-id-card-alt"></i>
                                    </div>
                                    <h3>Valid ID Proof</h3>
                                    <p>ID proof submitted by the applicant</p>
                                    <a href="../<?php echo htmlspecialchars($app['id_proof_path']); ?>" class="btn-download" target="_blank">
                                        <i class="fas fa-download"></i>
                                        <span>Download ID Proof</span>
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="alert-custom error">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <div>No documents have been uploaded for this application</div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Actions -->
                <div class="right-content">
                    <div class="action-panel">
                        <div class="action-header">
                            <h3><i class="fas fa-user-circle me-2"></i>Applicant Details</h3>
                        </div>
                        <div class="action-body">
                            <div class="user-info-box">
                                <div class="user-info-row">
                                    <span class="user-info-label">Username</span>
                                    <span class="user-info-value"><?php echo htmlspecialchars($app['username']); ?></span>
                                </div>
                                <div class="user-info-row">
                                    <span class="user-info-label">Email</span>
                                    <span class="user-info-value"><?php echo htmlspecialchars($app['email']); ?></span>
                                </div>
                            </div>

                            <div class="action-divider"></div>
                            <h4 style="font-size: 0.9rem; font-weight: 700; color: #2d3748; margin-bottom: 1rem; text-transform: uppercase; letter-spacing: 0.5px;">
                                <i class="fas fa-tasks me-2"></i>Update Application
                            </h4>
                            <form method="POST">
                                <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                    <select name="status" class="form-select select-status" required>
                                        <option value="" disabled <?php echo empty($app['status']) ? 'selected' : ''; ?>>Select Status</option>
                                        <option value="pending" <?php echo $app['status'] === 'pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                                        <option value="approved" <?php echo $app['status'] === 'approved' ? 'selected' : ''; ?>>✅ Approved</option>
                                        <option value="rejected" <?php echo $app['status'] === 'rejected' ? 'selected' : ''; ?>>❌ Rejected</option>
                                    </select>
                                    <select name="pickup_ready" class="form-select select-pickup" required>
                                        <option value="" disabled <?php echo empty($app['pickup_ready']) ? 'selected' : ''; ?>>Select Pickup</option>
                                        <option value="no" <?php echo $app['pickup_ready'] === 'no' ? 'selected' : ''; ?>>📦 Not Ready</option>
                                        <option value="yes" <?php echo $app['pickup_ready'] === 'yes' ? 'selected' : ''; ?>>✓ Ready</option>
                                    </select>
                                    <button type="submit" class="btn-save">
                                        <i class="fas fa-save me-2"></i>Update Application
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mobile Menu Toggle
        const sidebar = document.getElementById('sidebar');
        const mobileToggle = document.getElementById('mobileToggle');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        mobileToggle.addEventListener('click', () => {
            sidebar.classList.toggle('active');
            sidebarOverlay.classList.toggle('active');
            const icon = mobileToggle.querySelector('i');
            if (sidebar.classList.contains('active')) {
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-times');
            } else {
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        });

        sidebarOverlay.addEventListener('click', () => {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
            const icon = mobileToggle.querySelector('i');
            icon.classList.remove('fa-times');
            icon.classList.add('fa-bars');
        });

        // Auto-hide alerts after 5 seconds
        document.querySelectorAll('.alert-custom').forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                alert.style.transition = 'all 0.3s ease';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });

        // Form submission confirmation
        document.querySelectorAll('form').forEach(form => {
            const originalStatus = form.querySelector('[name="status"]').value;
            const originalPickup = form.querySelector('[name="pickup_ready"]').value;
            const originalNotes = form.querySelector('[name="admin_notes"]').value;

            form.addEventListener('submit', function(e) {
                const status = this.querySelector('[name="status"]').value;
                const pickup = this.querySelector('[name="pickup_ready"]').value;
                const notes = this.querySelector('[name="admin_notes"]').value;

                if (status === originalStatus && pickup === originalPickup && notes === originalNotes) {
                    e.preventDefault();
                    alert('No changes made to the application.');
                    return;
                }

                if (!confirm(`Are you sure you want to update this application?\n\nStatus: ${status.charAt(0).toUpperCase() + status.slice(1)}\nPickup: ${pickup === 'yes' ? 'Ready' : 'Not Ready'}`)) {
                    e.preventDefault();
                }
            });
        });

        // Smooth scroll to top on page load
        window.scrollTo({ top: 0, behavior: 'smooth' });
    </script>
</body>
</html>