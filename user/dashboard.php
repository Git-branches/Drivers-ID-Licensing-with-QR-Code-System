<?php
require_once '../config/database.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// Fetch applications
$stmt = $conn->prepare("SELECT id, license_type, submitted_at, status, pickup_ready, license_number, issue_date, expiry_date FROM applications WHERE user_id = ? ORDER BY submitted_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$applications = $stmt->get_result();
$stmt->close();

// Fetch application status counts
$stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM applications WHERE user_id = ? GROUP BY status");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$status_counts = $stmt->get_result();
$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
while ($row = $status_counts->fetch_assoc()) {
    $counts[$row['status']] = $row['count'];
}
$stmt->close();

// Fetch violation counts
$stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM violations WHERE user_id = ? GROUP BY status");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$violation_counts = $stmt->get_result();
$v_counts = ['pending' => 0, 'resolved' => 0];
while ($row = $violation_counts->fetch_assoc()) {
    $v_counts[$row['status']] = $row['count'];
}
$stmt->close();

$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success'], $_SESSION['error']);

$current_page = basename($_SERVER['SCRIPT_NAME']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Driver's ID Licensing</title>
    <link rel="icon" type="image/x-icon" href="driverslogo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
            backdrop-filter: blur(20px);
            box-shadow: 4px 0 24px rgba(0, 0, 0, 0.1);
            padding: 2rem 0;
            z-index: 1000;
            transition: transform 0.3s ease;
        }

        .sidebar-brand {
            padding: 0 2rem;
            margin-bottom: 3rem;
        }

        .brand-logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
        }

        .brand-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .brand-text h3 {
            font-size: 1.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0;
        }

        .brand-text p {
            font-size: 0.75rem;
            color: #6b7280;
            margin: 0;
        }

        .nav-section {
            padding: 0 1rem;
            margin-bottom: 2rem;
        }

        .nav-label {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #9ca3af;
            padding: 0 1rem;
            margin-bottom: 0.5rem;
            letter-spacing: 0.5px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1rem;
            color: #4b5563;
            text-decoration: none;
            border-radius: 12px;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
            position: relative;
            font-weight: 500;
        }

        .nav-item i {
            font-size: 1.25rem;
            width: 24px;
            text-align: center;
        }

        .nav-item:hover {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
            transform: translateX(4px);
        }

        .nav-item.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .nav-item.active i {
            animation: pulse 2s infinite;
        }

        .nav-item.disabled {
            opacity: 0.5;
            pointer-events: none;
            cursor: not-allowed;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .logout-section {
            position: absolute;
            bottom: 2rem;
            left: 0;
            right: 0;
            padding: 0 1rem;
        }

        .nav-item.logout {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        .nav-item.logout:hover {
            background: #ef4444;
            color: white;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
            position: relative;
            z-index: 1;
        }

        /* Top Header */
        .top-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            animation: slideDown 0.5s ease;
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

        .welcome-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .welcome-text h1 {
            font-size: 2rem;
            font-weight: 800;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .welcome-text p {
            color: #6b7280;
            font-size: 1rem;
            margin: 0;
        }

        .quick-action-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .quick-action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            padding: 1rem 1.5rem;
            box-shadow: 0 6px 24px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.5s ease both;
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }

        .stat-header {
            display: flex;
            justify-content: flex-start;
            align-items: center;
            gap: 10px;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            position: relative;
            z-index: 1;
        }

        .stat-card.pending .stat-icon {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            box-shadow: 0 6px 12px rgba(251, 191, 36, 0.3);
        }

        .stat-card.approved .stat-icon {
            background: linear-gradient(135deg, #10b981, #059669);
            box-shadow: 0 6px 12px rgba(16, 185, 129, 0.3);
        }

        .stat-card.rejected .stat-icon {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            box-shadow: 0 6px 12px rgba(239, 68, 68, 0.3);
        }

        .stat-card.violations .stat-icon {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            box-shadow: 0 6px 12px rgba(220, 38, 38, 0.3);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            line-height: 1;
            position: relative;
            z-index: 1;
        }

        .stat-label {
            font-size: 0.875rem;
            color: #6b7280;
            font-weight: 600;
            margin-top: 0.25rem;
            position: relative;
            z-index: 1;
        }

        /* Applications Table */
        .applications-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            animation: fadeInUp 0.5s ease 0.4s both;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1f2937;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .section-title i {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.25rem;
        }

        .table-container {
            overflow-x: auto;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            max-width: 100%;
        }

        .custom-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 0.2rem;
        }

        .custom-table thead th {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            font-weight: 600;
            padding: 0.5rem;
            text-align: left;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .custom-table thead th:first-child {
            border-radius: 6px 0 0 6px;
        }

        .custom-table thead th:last-child {
            border-radius: 0 6px 6px 0;
        }

        .custom-table tbody tr {
            background: white;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .custom-table tbody tr:hover {
            transform: translateX(4px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
        }

        .custom-table tbody td {
            padding: 0.5rem;
            color: #4b5563;
            font-weight: 500;
            font-size: 0.8rem;
        }

        .custom-table tbody td:first-child {
            border-radius: 6px 0 0 6px;
            font-weight: 700;
            color: #667eea;
        }

        .custom-table tbody td:last-child {
            border-radius: 0 6px 6px 0;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.3rem 0.6rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-badge.pending {
            background: rgba(251, 191, 36, 0.1);
            color: #f59e0b;
        }

        .status-badge.approved {
            background: rgba(16, 185, 129, 0.1);
            color: #059669;
        }

        .status-badge.rejected {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
        }

        .status-badge.ready {
            background: rgba(16, 185, 129, 0.1);
            color: #059669;
        }

        .status-badge.not-ready {
            background: rgba(156, 163, 175, 0.1);
            color: #6b7280;
        }

        .status-badge.resolved {
            background: rgba(16, 185, 129, 0.1);
            color: #059669;
        }

        .btn-view-app, .btn-view-violation {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-view-app:hover, .btn-view-violation:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }

        .empty-state i {
            font-size: 5rem;
            color: #d1d5db;
            margin-bottom: 1.5rem;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #4b5563;
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: #9ca3af;
            margin-bottom: 2rem;
        }

        .custom-alert {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 12px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
            animation: slideDown 0.3s ease;
            border-left: 4px solid;
        }

        .custom-alert.success {
            border-left-color: #10b981;
        }

        .custom-alert.error {
            border-left-color: #ef4444;
        }

        .custom-alert i {
            font-size: 1.5rem;
        }

        .custom-alert.success i {
            color: #10b981;
        }

        .custom-alert.error i {
            color: #ef4444;
        }

        .alert-content {
            flex: 1;
        }

        .alert-content strong {
            display: block;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }

        .alert-content.success strong {
            color: #065f46;
        }

        .alert-content.error strong {
            color: #991b1b;
        }

        .alert-close {
            background: none;
            border: none;
            color: #9ca3af;
            font-size: 1.25rem;
            cursor: pointer;
            padding: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .alert-close:hover {
            background: rgba(0, 0, 0, 0.05);
            color: #4b5563;
        }

        .mobile-toggle {
            display: none;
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
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-overlay.active {
            display: block;
            opacity: 1;
        }

        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 1.5rem;
            }

            .mobile-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .welcome-section {
                flex-direction: column;
                gap: 1.5rem;
                align-items: flex-start;
            }

            .quick-action-btn {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 768px) {
            .top-header {
                padding: 1.5rem;
            }

            .welcome-text h1 {
                font-size: 1.5rem;
            }

            .stat-number {
                font-size: 2.5rem;
            }

            .stat-icon {
                width: 56px;
                height: 56px;
                font-size: 1.75rem;
            }

            .applications-section {
                padding: 1.5rem;
            }

            .custom-table {
                font-size: 0.75rem;
            }

            .custom-table thead th,
            .custom-table tbody td {
                padding: 0.4rem;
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
                    <p>Driver's Portal</p>
                </div>
            </div>
        </div>

        <div class="nav-section">
            <div class="nav-label">Menu</div>
            <a href="dashboard.php" class="nav-item <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="apply.php" class="nav-item <?php echo $current_page === 'apply.php' ? 'active' : ''; ?>">
                <i class="fas fa-file-alt"></i>
                <span>New Application</span>
            </a>
            <a href="my-applications.php" class="nav-item <?php echo $current_page === 'my-applications.php' ? 'active' : ''; ?>">
                <i class="fas fa-list"></i>
                <span>My Applications</span>
            </a>
            <a href="renewals.php" class="nav-item <?php echo $current_page === 'renewals.php' ? 'active' : ''; ?>">
                <i class="fas fa-sync-alt"></i>
                <span>Renewals</span>
            </a>
            <?php
            $stmt = $conn->prepare("SELECT id FROM applications WHERE user_id = ? AND status = 'approved' ORDER BY submitted_at DESC LIMIT 1");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $approved_result = $stmt->get_result();
            $approved_app = $approved_result->fetch_assoc();
            $stmt->close();
            $license_link = $approved_app ? "view-license.php?id=" . $approved_app['id'] : "#";
            $license_disabled = $approved_app ? "" : "disabled";
            ?>
            <a href="<?php echo htmlspecialchars($license_link); ?>" class="nav-item <?php echo strpos($_SERVER['REQUEST_URI'], 'view-license.php') !== false ? 'active' : $license_disabled; ?>" <?php if ($license_disabled) echo 'data-tooltip="No approved license available"'; ?>>
                <i class="fas fa-id-card"></i>
                <span>My Driver License</span>
            </a>
            <a href="violations.php" class="nav-item <?php echo $current_page === 'violations.php' ? 'active' : ''; ?>">
                <i class="fas fa-exclamation-triangle"></i>
                <span>My Violations</span>
            </a>
            <?php if ($is_admin): ?>
            <a href="admin_violations.php" class="nav-item <?php echo $current_page === 'admin_violations.php' ? 'active' : ''; ?>">
                <i class="fas fa-gavel"></i>
                <span>Manage Violations</span>
            </a>
            <?php endif; ?>
        </div>

        <div class="logout-section">
            <a href="../auth/logout.php" class="nav-item logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>

    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Mobile Toggle Button -->
    <button class="mobile-toggle" id="mobileToggle">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Header -->
        <div class="top-header">
            <div class="welcome-section">
                <div class="welcome-text">
                    <h1>👋 Hello, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
                    <p>Here is a summary of your applications and violations</p>
                </div>
            </div>
        </div>

        <!-- Alerts -->
        <?php if ($success): ?>
        <div class="custom-alert success">
            <i class="fas fa-check-circle"></i>
            <div class="alert-content success">
                <strong>Success!</strong>
                <?php echo htmlspecialchars($success); ?>
            </div>
            <button class="alert-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="custom-alert error">
            <i class="fas fa-exclamation-circle"></i>
            <div class="alert-content error">
                <strong>Error!</strong>
                <?php echo htmlspecialchars($error); ?>
            </div>
            <button class="alert-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <?php endif; ?>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card pending">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo $counts['pending']; ?></div>
                    <div class="stat-label">Pending Applications</div>
                </div>
            </div>

            <div class="stat-card approved">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo $counts['approved']; ?></div>
                    <div class="stat-label">Approved Applications</div>
                </div>
            </div>

            <div class="stat-card rejected">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo $counts['rejected']; ?></div>
                    <div class="stat-label">Rejected Applications</div>
                </div>
            </div>

            <div class="stat-card violations">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-number"><?php echo $v_counts['pending']; ?></div>
                    <div class="stat-label">Pending Violations</div>
                </div>
            </div>
        </div>

        <!-- Applications Section -->
        <div class="applications-section">
            <div class="section-header">
                <div class="section-title">
                    <i class="fas fa-history"></i>
                    Recent Application
                </div>
            </div>

            <?php if ($applications->num_rows > 0): ?>
            <div class="table-container">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>License Type</th>
                            <th>License No.</th>
                            <th>Issue Date</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                            <th>Pickup</th>
                            <th>Submitted</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($app = $applications->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $app['id']; ?></td>
                            <td>
                                <?php
                                $license_map = [
                                    'non_professional' => 'Non Professional',
                                    'professional' => 'Professional',
                                    'motorcycle' => 'Non Professional',
                                    'car' => 'Non Professional',
                                    'truck' => 'Professional',
                                    'bus' => 'Professional',
                                    '' => 'Non Professional',
                                    null => 'Non Professional'
                                ];
                                echo htmlspecialchars($license_map[$app['license_type']] ?? 'Non Professional');
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($app['license_number'] ?? '-'); ?></td>
                            <td><?php echo $app['issue_date'] ? date('M d, Y', strtotime($app['issue_date'])) : '-'; ?></td>
                            <td><?php echo $app['expiry_date'] ? date('M d, Y', strtotime($app['expiry_date'])) : '-'; ?></td>
                            <td>
                                <span class="status-badge <?php echo strtolower($app['status']); ?>">
                                    <?php
                                    $status_icons = [
                                        'pending' => 'fa-clock',
                                        'approved' => 'fa-check-circle',
                                        'rejected' => 'fa-times-circle'
                                    ];
                                    $icon = $status_icons[$app['status']] ?? 'fa-circle';
                                    ?>
                                    <i class="fas <?php echo $icon; ?>"></i>
                                    <?php echo ucfirst($app['status']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $app['pickup_ready'] === 'yes' ? 'ready' : 'not-ready'; ?>">
                                    <i class="fas <?php echo $app['pickup_ready'] === 'yes' ? 'fa-check' : 'fa-hourglass-half'; ?>"></i>
                                    <?php echo $app['pickup_ready'] === 'yes' ? 'Ready' : 'Processing'; ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($app['submitted_at'])); ?></td>
                            <td>
                                <?php if ($app['status'] === 'approved'): ?>
                                    <a href="view-license.php?id=<?php echo $app['id']; ?>" class="btn-view-app">
                                        <i class="fas fa-id-card"></i>
                                        View License
                                    </a>
                                <?php else: ?>
                                    <a href="application-details.php?id=<?php echo $app['id']; ?>" class="btn-view-app">
                                        <i class="fas fa-eye"></i>
                                        View Details
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>No Application</h3>
                <p>Start by submitting your first application for a driver's license!</p>
                <a href="apply.php" class="quick-action-btn">
                    <i class="fas fa-plus"></i>
                    Apply Now
                </a>
            </div>
            <?php endif; ?>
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

        document.querySelectorAll('.nav-item').forEach(item => {
            item.addEventListener('click', (e) => {
                if (window.innerWidth <= 1024 && !item.classList.contains('disabled')) {
                    sidebar.classList.remove('active');
                    sidebarOverlay.classList.remove('active');
                    const icon = mobileToggle.querySelector('i');
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            });
        });

        function animateCounter(element, target) {
            let current = 0;
            const increment = target / 50;
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    element.textContent = target;
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(current);
                }
            }, 20);
        }

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.stat-number').forEach(counter => {
                const target = parseInt(counter.textContent);
                counter.textContent = '0';
                
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            animateCounter(counter, target);
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.5 });
                
                observer.observe(counter);
            });
        });

        document.querySelectorAll('.custom-alert').forEach(alert => {
            setTimeout(() => {
                alert.style.animation = 'slideDown 0.3s ease reverse';
                setTimeout(() => {
                    alert.remove();
                }, 300);
            }, 5000);
        });

        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        document.querySelectorAll('.custom-table tbody tr').forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.transition = 'all 0.3s ease';
            });
        });

        document.querySelectorAll('.btn-view-app, .btn-view-violation, .quick-action-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                if (!this.classList.contains('loading')) {
                    const originalText = this.innerHTML;
                    this.classList.add('loading');
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
                    setTimeout(() => {
                        this.classList.remove('loading');
                        this.innerHTML = originalText;
                    }, 1000);
                }
            });
        });

        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const tableObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateX(0)';
                    }, index * 50);
                    tableObserver.unobserve(entry.target);
                }
            });
        }, observerOptions);

        document.querySelectorAll('.custom-table tbody tr').forEach(row => {
            row.style.opacity = '0';
            row.style.transform = 'translateX(-20px)';
            row.style.transition = 'all 0.5s ease';
            tableObserver.observe(row);
        });

        document.querySelectorAll('.btn-view-app, .btn-view-violation, .quick-action-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.style.position = 'absolute';
                ripple.style.borderRadius = '50%';
                ripple.style.background = 'rgba(255, 255, 255, 0.6)';
                ripple.style.transform = 'scale(0)';
                ripple.style.animation = 'ripple 0.6s ease-out';
                ripple.style.pointerEvents = 'none';
                
                this.style.position = 'relative';
                this.style.overflow = 'hidden';
                this.appendChild(ripple);
                
                setTimeout(() => ripple.remove(), 600);
            });
        });

        const style = document.createElement('style');
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);

        document.querySelectorAll('[data-tooltip]').forEach(element => {
            element.addEventListener('mouseenter', function() {
                const tooltip = document.createElement('div');
                tooltip.className = 'custom-tooltip';
                tooltip.textContent = this.getAttribute('data-tooltip');
                document.body.appendChild(tooltip);
                
                const rect = this.getBoundingClientRect();
                tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
                tooltip.style.top = rect.top - tooltip.offsetHeight - 8 + 'px';
                tooltip.style.position = 'absolute';
                tooltip.style.background = '#1f2937';
                tooltip.style.color = 'white';
                tooltip.style.padding = '0.5rem';
                tooltip.style.borderRadius = '6px';
                tooltip.style.fontSize = '0.75rem';
                tooltip.style.zIndex = '1000';
            });
            
            element.addEventListener('mouseleave', function() {
                document.querySelectorAll('.custom-tooltip').forEach(t => t.remove());
            });
        });

        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                if (window.innerWidth > 1024) {
                    sidebar.classList.remove('active');
                    sidebarOverlay.classList.remove('active');
                    const icon = mobileToggle.querySelector('i');
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            }, 250);
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && window.innerWidth <= 1024) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
                const icon = mobileToggle.querySelector('i');
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        });

        document.querySelectorAll('a, button').forEach(element => {
            element.addEventListener('focus', function() {
                this.style.outline = '2px solid #667eea';
                this.style.outlineOffset = '2px';
            });
            
            element.addEventListener('blur', function() {
                this.style.outline = 'none';
            });
        });

        console.log('%c LicenseHub Dashboard ', 'background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 10px 20px; border-radius: 5px; font-weight: bold; font-size: 14px;');
        console.log('Dashboard loaded successfully! 🚗');
    </script>
</body>
</html> 