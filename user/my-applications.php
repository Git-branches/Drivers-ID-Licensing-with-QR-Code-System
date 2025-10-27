<?php
require_once '../config/database.php';
requireLogin();

// Get filter parameter
$filter = $_GET['filter'] ?? 'all';

// Build query based on filter
$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM applications WHERE user_id = ?";
$params = [$user_id];
$types = "i";

if (in_array($filter, ['pending', 'approved', 'rejected'])) {
    $query .= " AND status = ?";
    $params[] = $filter;
    $types .= "s";
}

$query .= " ORDER BY submitted_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$applications = $stmt->get_result();
$stmt->close();

// Count applications by status
$stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM applications WHERE user_id = ? GROUP BY status");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$status_counts = $stmt->get_result();
$counts = ['all' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
while ($row = $status_counts->fetch_assoc()) {
    $counts[$row['status']] = $row['count'];
    $counts['all'] += $row['count'];
}
$stmt->close();

$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
unset($_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications - Driver's ID</title>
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

        /* Page Header */
        .page-header {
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

        .page-title-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-title h1 {
            font-size: 2rem;
            font-weight: 800;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .page-title p {
            color: #6b7280;
            margin: 0;
        }

        .header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .btn-new-app {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 0.875rem 1.75rem;
            border-radius: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .btn-new-app:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
            color: white;
        }

        /* Filter Pills */
        .filter-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            animation: fadeInUp 0.5s ease 0.1s both;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .filter-pills {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
            justify-content: flex-start;
        }

        .filter-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            border: 2px solid #e5e7eb;
            background: white;
            color: #6b7280;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .filter-pill::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, #667eea, #764ba2);
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: -1;
        }

        .filter-pill:hover {
            border-color: #667eea;
            color: #667eea;
            transform: translateY(-2px);
        }

        .filter-pill.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-color: #667eea;
            color: white;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .filter-pill.active::before {
            opacity: 1;
        }

        .filter-count {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 700;
        }

        .filter-pill.active .filter-count {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Application Cards */
        .applications-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.25rem;
        }

        .app-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 12px;
            padding: 1.25rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.5s ease both;
            display: flex; /* Use flexbox for layout */
            flex-direction: column; /* Stack children vertically */
            min-height: 320px; /* Minimum height to ensure consistent card size */
        }

        .app-card:nth-child(1) { animation-delay: 0.2s; }
        .app-card:nth-child(2) { animation-delay: 0.3s; }
        .app-card:nth-child(3) { animation-delay: 0.4s; }
        .app-card:nth-child(4) { animation-delay: 0.5s; }
        .app-card:nth-child(5) { animation-delay: 0.6s; }

        .app-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .app-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 16px 48px rgba(0, 0, 0, 0.15);
        }

        .app-card:hover::before {
            opacity: 1;
        }

        .app-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .app-icon-wrapper {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 16px rgba(102, 126, 234, 0.3);
            transition: transform 0.3s ease;
        }

        .app-card:hover .app-icon-wrapper {
            transform: scale(1.1) rotate(5deg);
        }

        .app-icon-wrapper i {
            font-size: 1.75rem;
            color: white;
        }

        .app-status {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .app-status.pending {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            color: white;
            box-shadow: 0 4px 12px rgba(251, 191, 36, 0.3);
        }

        .app-status.approved {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .app-status.rejected {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }

        .app-card-body {
            flex: 1; /* Allow body to take available space */
        }

        .app-card-body h3 {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .app-applicant {
            color: #6b7280;
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .app-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
            margin-bottom: 1rem;
            min-height: 100px; /* Ensure consistent height for details */
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem;
            background: rgba(102, 126, 234, 0.05);
            border-radius: 8px;
        }

        .detail-icon {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.8rem;
        }

        .detail-content {
            flex: 1;
        }

        .detail-label {
            font-size: 0.75rem;
            color: #9ca3af;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .detail-value {
            font-size: 0.8rem;
            color: #1f2937;
            font-weight: 600;
        }

        .app-card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            padding-top: 1rem;
            border-top: 2px solid #f3f4f6;
            margin-top: auto; /* Push footer to bottom of card */
        }

        .app-id {
            font-weight: 700;
            color: #667eea;
            font-size: 1rem;
        }

        .btn-view-details {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-view-details:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(102, 126, 234, 0.4);
            color: white;
        }

        /* Empty State */
        .empty-state {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 4rem 2rem;
            text-align: center;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            animation: fadeInUp 0.5s ease 0.2s both;
        }

        .empty-state-icon {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
        }

        .empty-state-icon i {
            font-size: 4rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .empty-state h3 {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.75rem;
        }

        .empty-state p {
            color: #6b7280;
            font-size: 1.125rem;
            margin-bottom: 2rem;
        }

        /* Alert */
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
            border-left: 4px solid #10b981;
        }

        .custom-alert i {
            font-size: 1.5rem;
            color: #10b981;
        }

        .alert-content {
            flex: 1;
        }

        .alert-content strong {
            display: block;
            font-weight: 700;
            color: #065f46;
            margin-bottom: 0.25rem;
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

        /* Mobile Toggle */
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

        /* Responsive */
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

            .page-title-section {
                flex-direction: column;
                gap: 1.5rem;
                align-items: flex-start;
            }

            .header-actions {
                width: 100%;
            }

            .btn-new-app {
                width: 100%;
                justify-content: center;
            }

            .app-details {
                grid-template-columns: 1fr;
                min-height: auto; /* Reset min-height for mobile */
            }

            .app-card-footer {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }

            .btn-view-details {
                width: 100%;
                justify-content: center;
            }

            .app-card {
                min-height: 280px; /* Smaller min-height for tablet */
            }
        }

        @media (max-width: 768px) {
            .page-header {
                padding: 1.5rem;
            }

            .page-title h1 {
                font-size: 1.5rem;
            }

            .filter-pills {
                flex-direction: column;
            }

            .filter-pill {
                width: 100%;
                justify-content: space-between;
                padding: 0.5rem 1rem;
            }

            .app-card {
                padding: 1rem;
                min-height: 260px; /* Smaller min-height for mobile */
            }

            .app-icon-wrapper {
                width: 48px;
                height: 48px;
            }

            .app-icon-wrapper i {
                font-size: 1.5rem;
            }

            .app-card-body h3 {
                font-size: 1.1rem;
            }

            .app-status {
                padding: 0.4rem 0.8rem;
                font-size: 0.75rem;
            }

            .btn-view-details {
                padding: 0.4rem 0.8rem;
                font-size: 0.7rem;
            }

            .detail-item {
                padding: 0.4rem;
            }

            .detail-icon {
                width: 28px;
                height: 28px;
                font-size: 0.7rem;
            }

            .detail-label {
                font-size: 0.7rem;
            }

            .detail-value {
                font-size: 0.75rem;
            }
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
                    <h3>LicenseHub</h3>
                    <p>Driver's Portal</p>
                </div>
            </div>
        </div>

        <div class="nav-section">
            <div class="nav-label">Menu</div>
            <a href="dashboard.php" class="nav-item">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="apply.php" class="nav-item">
                <i class="fas fa-file-alt"></i>
                <span>New Application</span>
            </a>
            <a href="my-applications.php" class="nav-item active">
                <i class="fas fa-list"></i>
                <span>My Applications</span>
            </a>
            <a href="renewals.php" class="nav-item <?php echo $current_page === 'renewals.php' ? 'active' : ''; ?>">
                <i class="fas fa-sync-alt"></i>
                <span>Renewals</span>
            </a>
             <a href="view-license.php" class="nav-item">
                <i class="fas fa-id-card"></i>
                <span>My Driver License</span>
            </a>
            <a href="violations.php" class="nav-item <?php echo $current_page === 'violations.php' ? 'active' : ''; ?>">
                <i class="fas fa-exclamation-triangle"></i>
                <span>My Violations</span>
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

    <!-- Main Content -->
    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-title-section">
                <div class="page-title">
                    <h1>📋 My Application</h1>
                    <p>Track and manage your applications</p>
                </div>
                <div class="header-actions">
                    <a href="apply.php" class="btn-new-app">
                        <i class="fas fa-plus"></i>
                        New Application
                    </a>
                </div>
            </div>
        </div>

        <!-- Alert -->
        <?php if ($success): ?>
        <div class="custom-alert">
            <i class="fas fa-check-circle"></i>
            <div class="alert-content">
                <strong>Success!</strong>
                <?php echo htmlspecialchars($success); ?>
            </div>
            <button class="alert-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <?php endif; ?>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-pills">
                <a href="?filter=all" class="filter-pill <?php echo $filter === 'all' ? 'active' : ''; ?>">
                    <i class="fas fa-layer-group"></i>
                    <span>All</span>
                    <span class="filter-count"><?php echo $counts['all']; ?></span>
                </a>
                <a href="?filter=pending" class="filter-pill <?php echo $filter === 'pending' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i>
                    <span>Pending</span>
                    <span class="filter-count"><?php echo $counts['pending']; ?></span>
                </a>
                <a href="?filter=approved" class="filter-pill <?php echo $filter === 'approved' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle"></i>
                    <span>Approved</span>
                    <span class="filter-count"><?php echo $counts['approved']; ?></span>
                </a>
                <a href="?filter=rejected" class="filter-pill <?php echo $filter === 'rejected' ? 'active' : ''; ?>">
                    <i class="fas fa-times-circle"></i>
                    <span>Rejected</span>
                    <span class="filter-count"><?php echo $counts['rejected']; ?></span>
                </a>
            </div>
        </div>

        <!-- Applications Grid -->
        <?php if ($applications->num_rows > 0): ?>
        <div class="applications-grid">
            <?php while ($app = $applications->fetch_assoc()): ?>
            <div class="app-card">
                <div class="app-card-header">
                    <div class="app-icon-wrapper">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <span class="app-status <?php echo strtolower($app['status']); ?>">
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
                </div>

                <div class="app-card-body">
                    <h3><?php echo ucfirst($app['license_type']); ?> License</h3>
                    <div class="app-applicant">
                        <i class="fas fa-user"></i>
                        <?php echo htmlspecialchars($app['full_name']); ?>
                    </div>

                    <div class="app-details">
                        <div class="detail-item">
                            <div class="detail-icon">
                                <i class="fas fa-calendar-plus"></i>
                            </div>
                            <div class="detail-content">
                                <div class="detail-label">Submitted</div>
                                <div class="detail-value"><?php echo date('M d, Y', strtotime($app['submitted_at'])); ?></div>
                            </div>
                        </div>

                        <?php if ($app['processed_at']): ?>
                        <div class="detail-item">
                            <div class="detail-icon">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="detail-content">
                                <div class="detail-label">Processed</div>
                                <div class="detail-value"><?php echo date('M d, Y', strtotime($app['processed_at'])); ?></div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($app['license_number']): ?>
                        <div class="detail-item">
                            <div class="detail-icon">
                                <i class="fas fa-barcode"></i>
                            </div>
                            <div class="detail-content">
                                <div class="detail-label">License No.</div>
                                <div class="detail-value"><?php echo htmlspecialchars($app['license_number']); ?></div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($app['pickup_ready']): ?>
                        <div class="detail-item">
                            <div class="detail-icon">
                                <i class="fas <?php echo $app['pickup_ready'] === 'yes' ? 'fa-box-open' : 'fa-hourglass-half'; ?>"></i>
                            </div>
                            <div class="detail-content">
                                <div class="detail-label">Pickup Status</div>
                                <div class="detail-value"><?php echo $app['pickup_ready'] === 'yes' ? 'Ready' : 'Processing'; ?></div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="app-card-footer">
                    <div class="app-id">
                        <i class="fas fa-hashtag"></i><?php echo $app['id']; ?>
                    </div>
                    <?php if ($app['status'] === 'approved'): ?>
                        <a href="view-license.php?id=<?php echo $app['id']; ?>" class="btn-view-details">
                            <i class="fas fa-id-card"></i>
                            View License
                        </a>
                    <?php else: ?>
                        <a href="application-details.php?id=<?php echo $app['id']; ?>" class="btn-view-details">
                            <i class="fas fa-eye"></i>
                            View Details
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <!-- Empty State -->
        <div class="empty-state">
            <div class="empty-state-icon">
                <i class="fas fa-inbox"></i>
            </div>
            <h3>
                <?php if ($filter === 'all'): ?>
                    No Applications
                <?php else: ?>
                    No <?php echo ucfirst($filter); ?> Applications
                <?php endif; ?>
            </h3>
            <p>
                <?php if ($filter === 'all'): ?>
                    Start by submitting your first application for a driver's license!
                <?php else: ?>
                    No <?php echo $filter; ?> applications found. Try a different filter..
                <?php endif; ?>
            </p>
            <?php if ($filter === 'all'): ?>
            <a href="apply.php" class="">
            </a>
            <?php else: ?>
            <a href="?filter=all" class="btn-new-app">
                <i class="fas fa-layer-group"></i>
                Tingnan Lahat
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Mobile Toggle -->
    <button class="mobile-toggle" id="mobileToggle">
        <i class="fas fa-bars"></i>
    </button>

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

        // Auto-hide alerts after 5 seconds
        document.querySelectorAll('.custom-alert').forEach(alert => {
            setTimeout(() => {
                alert.style.animation = 'slideDown 0.3s ease reverse';
                setTimeout(() => {
                    alert.remove();
                }, 300);
            }, 5000);
        });

        // Add ripple effect to buttons
        document.querySelectorAll('.btn-view-details, .btn-new-app, .filter-pill').forEach(button => {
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

        // Add ripple animation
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

        // Intersection Observer for card animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all app cards
        document.querySelectorAll('.app-card').forEach(card => {
            observer.observe(card);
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

        // Add focus styles for accessibility
        document.querySelectorAll('a, button').forEach(element => {
            element.addEventListener('focus', function() {
                this.style.outline = '2px solid #667eea';
                this.style.outlineOffset = '2px';
            });
            
            element.addEventListener('blur', function() {
                this.style.outline = 'none';
            });
        });

        // Smooth card hover effects
        document.querySelectorAll('.app-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
            });
        });

        // Filter pill animations
        document.querySelectorAll('.filter-pill').forEach(pill => {
            pill.addEventListener('mouseenter', function() {
                if (!this.classList.contains('active')) {
                    this.style.transform = 'translateY(-2px) scale(1.02)';
                }
            });
            
            pill.addEventListener('mouseleave', function() {
                if (!this.classList.contains('active')) {
                    this.style.transform = 'translateY(0) scale(1)';
                }
            });
        });

        // Add loading state to view buttons
        document.querySelectorAll('.btn-view-details').forEach(button => {
            button.addEventListener('click', function(e) {
                if (!this.classList.contains('loading')) {
                    const originalText = this.innerHTML;
                    this.classList.add('loading');
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
                    
                    // The page will navigate, so no need to restore
                }
            });
        });

        // Count up animation for filter counts
        function animateCount(element, target) {
            let current = 0;
            const increment = target / 30;
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    element.textContent = target;
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(current);
                }
            }, 30);
        }

        // Animate filter counts on page load
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.filter-count').forEach(counter => {
                const target = parseInt(counter.textContent);
                if (target > 0) {
                    counter.textContent = '0';
                    
                    const observer = new IntersectionObserver((entries) => {
                        entries.forEach(entry => {
                            if (entry.isIntersecting) {
                                animateCount(counter, target);
                                observer.unobserve(entry.target);
                            }
                        });
                    }, { threshold: 0.5 });
                    
                    observer.observe(counter);
                }
            });
        });

        // Add parallax effect to page header
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const header = document.querySelector('.page-header');
            if (header) {
                header.style.transform = `translateY(${scrolled * 0.3}px)`;
                header.style.opacity = 1 - (scrolled / 500);
            }
        });

        // Dynamic background pattern
        function createFloatingShapes() {
            const shapes = ['circle', 'square', 'triangle'];
            const colors = ['rgba(102, 126, 234, 0.05)', 'rgba(118, 75, 162, 0.05)'];
            
            for (let i = 0; i < 5; i++) {
                const shape = document.createElement('div');
                const size = Math.random() * 100 + 50;
                const left = Math.random() * 100;
                const duration = Math.random() * 20 + 10;
                
                shape.style.position = 'fixed';
                shape.style.width = size + 'px';
                shape.style.height = size + 'px';
                shape.style.left = left + '%';
                shape.style.bottom = '-100px';
                shape.style.background = colors[Math.floor(Math.random() * colors.length)];
                shape.style.borderRadius = shapes[Math.floor(Math.random() * shapes.length)] === 'circle' ? '50%' : '10px';
                shape.style.opacity = '0.5';
                shape.style.animation = `float ${duration}s linear infinite`;
                shape.style.pointerEvents = 'none';
                shape.style.zIndex = '0';
                
                document.body.appendChild(shape);
            }
        }

        // Add float animation
        const floatStyle = document.createElement('style');
        floatStyle.textContent = `
            @keyframes float {
                0% {
                    transform: translateY(0) rotate(0deg);
                    bottom: -100px;
                }
                100% {
                    transform: translateY(-20px) rotate(360deg);
                    bottom: 100vh;
                }
            }
        `;
        document.head.appendChild(floatStyle);

        // Uncomment to enable floating shapes
        // createFloatingShapes();

        console.log('%c LicenseHub Applications ', 'background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 10px 20px; border-radius: 5px; font-weight: bold; font-size: 14px;');
        console.log('My Applications page loaded successfully! 📋');
    </script>
</body>
</html>