<?php
require_once '../config/database.php';
requireLogin();
requireAdmin();

// Initialize session variables with fallbacks
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success'], $_SESSION['error']);

// Initialize dashboard data with fallbacks
$total_apps = 0;
$pending_apps = 0;
$approved_apps = 0;
$rejected_apps = 0;
$recent_apps = null;

// Check database connection
if (!isset($conn) || $conn->connect_error) {
    $error = "Database connection failed. Please try again later.";
} else {
    // Fetch total applications
    $result = $conn->query("SELECT COUNT(*) as count FROM applications");
    if ($result && $result->num_rows > 0) {
        $total_apps = $result->fetch_assoc()['count'];
    } else {
        $error = $error ? $error . "<br>Failed to fetch total applications." : "Failed to fetch total applications.";
    }

    // Fetch pending applications
    $result = $conn->query("SELECT COUNT(*) as count FROM applications WHERE status='pending'");
    if ($result && $result->num_rows > 0) {
        $pending_apps = $result->fetch_assoc()['count'];
    } else {
        $error = $error ? $error . "<br>Failed to fetch pending applications." : "Failed to fetch pending applications.";
    }

    // Fetch approved applications
    $result = $conn->query("SELECT COUNT(*) as count FROM applications WHERE status='approved'");
    if ($result && $result->num_rows > 0) {
        $approved_apps = $result->fetch_assoc()['count'];
    } else {
        $error = $error ? $error . "<br>Failed to fetch approved applications." : "Failed to fetch approved applications.";
    }

    // Fetch rejected applications
    $result = $conn->query("SELECT COUNT(*) as count FROM applications WHERE status='rejected'");
    if ($result && $result->num_rows > 0) {
        $rejected_apps = $result->fetch_assoc()['count'];
    } else {
        $error = $error ? $error . "<br>Failed to fetch rejected applications." : "Failed to fetch rejected applications.";
    }

    // Fetch recent applications
    $recent_apps = $conn->query("
        SELECT a.*, u.username 
        FROM applications a 
        JOIN users u ON a.user_id = u.id 
        ORDER BY a.submitted_at DESC 
        LIMIT 10
    ");
    if (!$recent_apps) {
        $error = $error ? $error . "<br>Failed to fetch recent applications." : "Failed to fetch recent applications.";
    }
}

// Determine current page for active link
$current_page = basename($_SERVER['SCRIPT_NAME']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Driver's ID Licensing</title>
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

        .admin-badge {
            background: linear-gradient(135deg, #fcd34d, #f59e0b);
            color: #1e293b;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 0.5rem;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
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

        .stat-card.total .stat-icon {
            background: linear-gradient(135deg, #60a5fa, #22d3ee);
            box-shadow: 0 6px 12px rgba(96, 165, 250, 0.3);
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

        /* Applications Section */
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

        .btn-view-app {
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

        .btn-view-app:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .btn-all {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-all:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
            color: white;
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
                    <p>Admin Portal</p>
                </div>
            </div>
        </div>

        <div class="nav-section">
            <div class="nav-label">Menu</div>
            <a href="dashboard.php" class="nav-item <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="applications.php" class="nav-item <?php echo $current_page === 'applications.php' ? 'active' : ''; ?>">
                <i class="fas fa-file-alt"></i>
                <span>Applications</span>
            </a>
            <a href="renewals.php" class="nav-item <?php echo $current_page === 'renewals.php' ? 'active' : ''; ?>">
                <i class="fas fa-sync-alt"></i>
                <span>Renewals</span>
            </a>
            <a href="users.php" class="nav-item <?php echo $current_page === 'users.php' ? 'active' : ''; ?>">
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
                    <h1>👋 Welcome, <span class="admin-badge"><?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Admin'; ?>!</span></h1>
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
            <div class="stat-card total">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_apps; ?></div>
                    <div class="stat-label">Total Applications</div>
                </div>
            </div>

            <div class="stat-card pending">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                    <div class="stat-number"><?php echo $pending_apps; ?></div>
                    <div class="stat-label">Pending Applications</div>
                </div>
            </div>

            <div class="stat-card approved">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo $approved_apps; ?></div>
                    <div class="stat-label">Approved Applications</div>
                </div>
            </div>

            <div class="stat-card rejected">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo $rejected_apps; ?></div>
                    <div class="stat-label">Rejected Applications</div>
                </div>
            </div>
        </div>

        <!-- Applications Section -->
        <div class="applications-section">
            <div class="section-header">
                <div class="section-title">
                    <i class="fas fa-clock"></i>
                    Recent Applications
                </div>
                <a href="applications.php" class="btn-all">
                    <i class="fas fa-list"></i>
                    View All
                </a>
            </div>

            <div class="table-container">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Applicant</th>
                            <th>License Type</th>
                            <th>Submitted</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_apps && $recent_apps->num_rows > 0): ?>
                            <?php while ($app = $recent_apps->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo htmlspecialchars($app['id']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($app['full_name'] ?? 'Unknown'); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($app['username'] ?? 'Unknown'); ?></small>
                                </td>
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
                                    echo htmlspecialchars($license_map[$app['license_type'] ?? ''] ?? 'Non Professional');
                                    ?>
                                </td>
                                <td><?php echo isset($app['submitted_at']) ? date('M d, Y', strtotime($app['submitted_at'])) : 'N/A'; ?></td>
                                <td>
                                    <span class="status-badge <?php echo strtolower($app['status'] ?? 'pending'); ?>">
                                        <?php
                                        $status_icons = [
                                            'pending' => 'fa-clock',
                                            'approved' => 'fa-check-circle',
                                            'rejected' => 'fa-times-circle'
                                        ];
                                        $icon = $status_icons[$app['status'] ?? 'pending'] ?? 'fa-circle';
                                        ?>
                                        <i class="fas <?php echo $icon; ?>"></i>
                                        <?php echo ucfirst($app['status'] ?? 'Pending'); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="view_applications.php?id=<?php echo htmlspecialchars($app['id']); ?>" class="btn-view-app">
                                        <i class="fas fa-eye"></i>
                                        Review
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 1rem;">No recent applications found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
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

        // Close sidebar when clicking nav item on mobile
        document.querySelectorAll('.nav-item').forEach(item => {
            item.addEventListener('click', () => {
                if (window.innerWidth <= 1024) {
                    sidebar.classList.remove('active');
                    sidebarOverlay.classList.remove('active');
                    const icon = mobileToggle.querySelector('i');
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            });
        });

        // Counter Animation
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

        // Animate counters on page load
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.stat-number').forEach(counter => {
                const target = parseInt(counter.textContent) || 0;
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

        // Auto-hide alerts after 5 seconds
        document.querySelectorAll('.custom-alert').forEach(alert => {
            setTimeout(() => {
                alert.style.animation = 'slideDown 0.3s ease reverse';
                setTimeout(() => {
                    alert.remove();
                }, 300);
            }, 5000);
        });

        // Table row hover effect
        document.querySelectorAll('.custom-table tbody tr').forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.transition = 'all 0.3s ease';
            });
        });

        // Ripple effect for buttons
        document.querySelectorAll('.btn-view-app, .btn-all').forEach(button => {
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

        // Ripple animation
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

        // Table row entrance animations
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

        // Handle window resize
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

        // Keyboard navigation
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && window.innerWidth <= 1024) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
                const icon = mobileToggle.querySelector('i');
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        });

        // Focus styles for accessibility
        document.querySelectorAll('a, button').forEach(element => {
            element.addEventListener('focus', function() {
                this.style.outline = '2px solid #667eea';
                this.style.outlineOffset = '2px';
            });
            
            element.addEventListener('blur', function() {
                this.style.outline = 'none';
            });
        });

        console.log('%c LicenseHub Admin Dashboard ', 'background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 10px 20px; border-radius: 5px; font-weight: bold; font-size: 14px;');
        console.log('Admin Dashboard loaded successfully! 🚗');
    </script>
</body>
</html>