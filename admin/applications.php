<?php
require_once '../config/database.php';
requireLogin();
requireAdmin();

// Handle delete
if (isset($_POST['delete_id'])) {
    $delete_id = (int)$_POST['delete_id'];
    $stmt = $conn->prepare("DELETE FROM applications WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = 'Application deleted successfully.';
    } else {
        $_SESSION['error'] = 'Failed to delete application.';
    }
    $stmt->close();
    header('Location: applications.php');
    exit();
}

// Filter
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$query = "SELECT a.*, u.username FROM applications a JOIN users u ON a.user_id = u.id WHERE 1=1";
$params = [];
$types = "";

if ($filter !== 'all') {
    $query .= " AND a.status = ?";
    $params[] = $filter;
    $types .= "s";
}

if (!empty($search)) {
    $query .= " AND (a.full_name LIKE ? OR a.email LIKE ? OR u.username LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

$query .= " ORDER BY a.submitted_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$applications = $stmt->get_result();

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
    <title>Applications - Driver's ID Admin</title>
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
            padding: 0;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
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
            padding: 2rem;
            min-height: 100vh;
            position: relative;
            z-index: 1;
        }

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

        /* Filters Card */
        .filters-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 6px 24px rgba(0, 0, 0, 0.08);
            animation: fadeInUp 0.5s ease 0.1s both;
        }

        .filter-tabs {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 0.625rem 1.25rem;
            border-radius: 10px;
            border: 2px solid #e5e7eb;
            background: white;
            color: #4b5563;
            font-weight: 600;
            font-size: 0.875rem;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filter-btn:hover {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.05);
            color: #667eea;
            transform: translateY(-2px);
        }

        .filter-btn.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-color: transparent;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .search-box {
            display: flex;
            gap: 0.75rem;
        }

        .search-input {
            flex: 1;
            padding: 0.75rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .search-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn-search {
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-search:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        /* Applications Table */
        .table-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            animation: fadeInUp 0.5s ease 0.2s both;
        }

        .table-container {
            overflow-x: auto;
            border-radius: 12px;
        }

        .custom-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 0.5rem;
        }

        .custom-table thead th {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            font-weight: 600;
            padding: 1rem;
            text-align: left;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
        }

        .custom-table thead th:first-child {
            border-radius: 10px 0 0 10px;
        }

        .custom-table thead th:last-child {
            border-radius: 0 10px 10px 0;
        }

        .custom-table tbody tr {
            background: white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .custom-table tbody tr:hover {
            transform: translateX(4px);
            box-shadow: 0 4px 16px rgba(102, 126, 234, 0.15);
        }

        .custom-table tbody td {
            padding: 1rem;
            color: #4b5563;
            font-weight: 500;
            border: none;
        }

        .custom-table tbody td:first-child {
            border-radius: 10px 0 0 10px;
            font-weight: 700;
            color: #667eea;
        }

        .custom-table tbody td:last-child {
            border-radius: 0 10px 10px 0;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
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

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-view, .btn-delete {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-view {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .btn-delete {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            cursor: pointer;
        }

        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
        }

        .custom-alert {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 12px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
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

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }

        .empty-state i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }

        .empty-state h5 {
            color: #6b7280;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .filter-tabs {
                justify-content: center;
            }

            .action-buttons {
                flex-direction: column;
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .top-nav {
    background: white;
    padding: 1.25rem 2rem;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
    display: flex
;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    top: 0;
    z-index: 100;
}
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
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

    <!-- Main Content -->
    <div class="main-content">
    
                

        <!-- Header -->
        <div class="top-header">
            <div class="page-title">
                <h1>All Applications</h1>
                <p>Manage and review driver license applications</p>
            </div>
        </div>

        <!-- Alerts -->
        <?php if ($success): ?>
        <div class="custom-alert success">
            <i class="fas fa-check-circle"></i>
            <div class="flex-grow-1">
                <strong>Success!</strong><br>
                <?php echo htmlspecialchars($success); ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="custom-alert error">
            <i class="fas fa-exclamation-circle"></i>
            <div class="flex-grow-1">
                <strong>Error!</strong><br>
                <?php echo htmlspecialchars($error); ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="filters-card">
            <div class="row align-items-center g-3">
                <div class="col-lg-6">
                    <form method="GET" class="search-box">
                        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                        <input type="text" class="search-input" name="search" placeholder="Search by name, email, username..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn-search">
                            <i class="fas fa-search me-2"></i>
                            Search
                        </button>
                    </form>
                </div>
                <div class="col-lg-6">
                    <div class="filter-tabs justify-content-lg-end">
                        <a href="?filter=all" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">
                            <i class="fas fa-list"></i>
                            All
                        </a>
                        <a href="?filter=pending" class="filter-btn <?php echo $filter === 'pending' ? 'active' : ''; ?>">
                            <i class="fas fa-clock"></i>
                            Pending
                        </a>
                        <a href="?filter=approved" class="filter-btn <?php echo $filter === 'approved' ? 'active' : ''; ?>">
                            <i class="fas fa-check-circle"></i>
                            Approved
                        </a>
                        <a href="?filter=rejected" class="filter-btn <?php echo $filter === 'rejected' ? 'active' : ''; ?>">
                            <i class="fas fa-times-circle"></i>
                            Rejected
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Applications Table -->
        <div class="table-card">
            <?php if ($applications->num_rows > 0): ?>
                <div class="table-container">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Applicant</th>
                                <th>Contact</th>
                                <th>License Type</th>
                                <th>Submitted</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($app = $applications->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $app['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($app['full_name']); ?></strong><br>
                                    <small style="color: #9ca3af;">@<?php echo htmlspecialchars($app['username']); ?></small>
                                </td>
                                <td>
                                    <small>
                                        <i class="fas fa-envelope" style="color: #9ca3af;"></i> <?php echo htmlspecialchars($app['email']); ?><br>
                                        <i class="fas fa-phone" style="color: #9ca3af;"></i> <?php echo htmlspecialchars($app['phone']); ?>
                                    </small>
                                </td>
                                <td><?php echo ucfirst(str_replace('_', ' ', $app['license_type'])); ?></td>
                                <td><?php echo date('M d, Y', strtotime($app['submitted_at'])); ?></td>
                                <td>
                                    <?php
                                    $status_icons = [
                                        'pending' => 'fa-clock',
                                        'approved' => 'fa-check-circle',
                                        'rejected' => 'fa-times-circle'
                                    ];
                                    ?>
                                    <span class="status-badge <?php echo $app['status']; ?>">
                                        <i class="fas <?php echo $status_icons[$app['status']]; ?>"></i>
                                        <?php echo ucfirst($app['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="view_applications.php?id=<?php echo $app['id']; ?>" class="btn-view">
                                            <i class="fas fa-eye"></i>
                                            Review
                                        </a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this application?');">
                                            <input type="hidden" name="delete_id" value="<?php echo $app['id']; ?>">
                                            <button type="submit" class="btn-delete">
                                                <i class="fas fa-trash"></i>
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h5>No applications found</h5>
                    <p style="color: #9ca3af;">Try adjusting your search or filter criteria</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-hide alerts
        document.querySelectorAll('.custom-alert').forEach(alert => {
            setTimeout(() => {
                alert.style.animation = 'slideDown 0.3s ease reverse';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });
    </script>
</body>
</html>