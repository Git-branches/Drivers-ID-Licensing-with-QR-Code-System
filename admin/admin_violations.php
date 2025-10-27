<?php
require_once '../config/database.php';
requireLogin();
requireAdmin();

// Initialize session variables with fallbacks
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success'], $_SESSION['error']);

// Determine current page for active link
$current_page = basename($_SERVER['SCRIPT_NAME']);

// Check database connection
if (!isset($conn) || $conn->connect_error) {
    $error = "Database connection failed. Please try again later.";
} else {
    // Handle POST request for adding a violation
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_violation'])) {
        $user_id = $_POST['user_id'] ?? '';
        $license_number = $_POST['license_number'] ?? '';
        $violation_type = $_POST['violation_type'] ?? '';
        $description = $_POST['description'] ?? '';
        $violation_date = $_POST['violation_date'] ?? '';
        $fine_amount = $_POST['fine_amount'] ?? '';

        // Validate inputs
        if (empty($user_id) || empty($violation_type) || empty($violation_date) || empty($fine_amount)) {
            $error = "All required fields must be filled.";
        } else {
            // Validate license_number (optional, but must match an approved application if provided)
            if (!empty($license_number)) {
                $stmt = $conn->prepare("SELECT id FROM applications WHERE user_id = ? AND license_number = ? AND status = 'approved'");
                if ($stmt === false) {
                    $error = "Database error: Failed to prepare license validation query.";
                } else {
                    $stmt->bind_param("is", $user_id, $license_number);
                    $stmt->execute();
                    $license_result = $stmt->get_result();
                    if ($license_result->num_rows === 0) {
                        $error = "Invalid license number for the selected user.";
                    }
                    $stmt->close();
                }
            }

            // Insert violation if no errors
            if (empty($error)) {
                $stmt = $conn->prepare("INSERT INTO violations (user_id, license_number, violation_type, description, violation_date, fine_amount, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
                if ($stmt === false) {
                    $error = "Database error: Failed to prepare insert query.";
                } else {
                    $stmt->bind_param("issssd", $user_id, $license_number, $violation_type, $description, $violation_date, $fine_amount);
                    if ($stmt->execute()) {
                        $_SESSION['success'] = "Violation added successfully.";
                    } else {
                        $error = "Failed to add violation: " . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }

        // Redirect to avoid form resubmission
        header("Location: admin_violations.php");
        exit();
    }

    // Fetch all users for the dropdown
    $users = $conn->query("SELECT id, username FROM users ORDER BY username");
    if (!$users) {
        $error = $error ? $error . "<br>Failed to fetch users." : "Failed to fetch users.";
    }

    // Fetch violations data
    $violations = $conn->query("
        SELECT v.*, u.username 
        FROM violations v 
        JOIN users u ON v.user_id = u.id 
        ORDER BY v.violation_date DESC
    ");
    if (!$violations) {
        $error = $error ? $error . "<br>Failed to fetch violations." : "Failed to fetch violations.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Violations - Driver's ID</title>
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

        .admin-badge {
            background: linear-gradient(135deg, #fcd34d, #f59e0b);
            color: #1e293b;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 0.5rem;
        }

        /* Violation Form */
        .violation-form-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 1rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
            animation: fadeInUp 0.5s ease;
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

        .form-grid {
            display: grid;
            gap: 0.5rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 0.75rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.2rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 0.3rem;
            border: 1px solid #e5e7eb;
            border-radius: 5px;
            font-size: 0.75rem;
            color: #4b5563;
            background: rgba(255, 255, 255, 0.8);
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 1px rgba(102, 126, 234, 0.2);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 60px;
        }

        .btn-submit {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.75rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        /* Form Section Styling */
        .form-section {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 8px;
            padding: 0.75rem;
            margin-bottom: 0.3rem;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .section-subtitle {
            font-size: 0.8rem;
            font-weight: 600;
            font-weight: bolder;
            color: #1f2937;
            margin-bottom: 0.3rem;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 0.2rem;
        }

        .form-subgrid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 0.5rem;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 0.5rem;
        }

        .required {
            color: #ef4444;
            font-size: 0.75rem;
        }

        /* Violations Table */
        .violations-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            animation: fadeInUp 0.5s ease 0.2s both;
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

        .btn-view {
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

        .btn-view:hover {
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

            .form-subgrid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .top-header {
                padding: 1.5rem;
            }

            .welcome-text h1 {
                font-size: 1.5rem;
            }

            .violation-form-section,
            .violations-section {
                padding: 1rem;
            }

            .form-section {
                padding: 0.5rem;
            }

            .form-actions {
                justify-content: center;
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
                    <h1>Manage Violations <span class="admin-badge"><?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Admin'; ?></span></h1>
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

        <!-- Violation Form -->
        <div class="violation-form-section">
            <div class="section-header">
                <div class="section-title">
                    <i class="fas fa-plus-circle"></i>
                    Add New Violation
                </div>
            </div>
            <form method="POST">
                <input type="hidden" name="add_violation" value="1">
                <div class="form-grid">
                    <!-- User Information Section -->
                    <div class="form-group form-section">
                        <h4 class="section-subtitle">User Information</h4>
                        <div class="form-subgrid">
                            <div class="form-group">
                                <label for="user_id">User <span class="required">*</span></label>
                                <select name="user_id" id="user_id" required>
                                    <option value="">Select User</option>
                                    <?php if (isset($users) && $users->num_rows > 0): ?>
                                        <?php while ($user = $users->fetch_assoc()): ?>
                                            <option value="<?php echo htmlspecialchars($user['id']); ?>">
                                                <?php echo htmlspecialchars($user['username']); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <option value="" disabled>No users available</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="license_number">License Number (Optional)</label>
                                <input type="text" name="license_number" id="license_number" placeholder="Enter license number">
                            </div>
                        </div>
                    </div>

                    <!-- Violation Details Section -->
                    <div class="form-group form-section">
                        <h4 class="section-subtitle">Violation Details</h4>
                        <div class="form-subgrid">
                            <div class="form-group">
                                <label for="violation_type">Violation Type <span class="required">*</span></label>
                                <select name="violation_type" id="violation_type" required>
                                    <option value="">Select Violation Type</option>
                                    <option value="speeding">Speeding</option>
                                    <option value="parking">Parking Violation</option>
                                    <option value="reckless_driving">Reckless Driving</option>
                                    <option value="dui">DUI</option>
                                    <option value="no_license">Driving without License</option>
                                    <option value="no_seatbelt">No Seatbelt</option>
                                    <option value="no_helmet">No Helmet</option>
                                    <option value="unauthorized_modification">Unauthorized Vehicle Modification</option>
                                    <option value="no_signal">No Signal When Turning</option>
                                    <option value="overloading">Overloading</option>
                                    <option value="smoke_belching">Smoke Belching</option>
                                    <option value="using_phone">Using Phone While Driving</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea name="description" id="description" placeholder="Describe the violation"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Date and Fine Section -->
                    <div class="form-group form-section">
                        <h4 class="section-subtitle">Date and Fine</h4>
                        <div class="form-subgrid">
                            <div class="form-group">
                                <label for="violation_date">Violation Date <span class="required">*</span></label>
                                <input type="date" name="violation_date" id="violation_date" required>
                            </div>
                            <div class="form-group">
                                <label for="fine_amount">Fine Amount (₱) <span class="required">*</span></label>
                                <input type="number" name="fine_amount" id="fine_amount" step="0.01" min="0" required placeholder="Enter fine amount">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Add Violation
                    </button>
                </div>
            </form>
        </div>

        <!-- Violations Table -->
        <div class="violations-section">
            <div class="section-header">
                <div class="section-title">
                    <i class="fas fa-exclamation-triangle"></i>
                    All Violations
                </div>
            </div>
            <div class="table-container">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>License Number</th>
                            <th>Violation Type</th>
                            <th>Date</th>
                            <th>Fine</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (isset($violations) && $violations->num_rows > 0): ?>
                            <?php while ($violation = $violations->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo htmlspecialchars($violation['id']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($violation['username'] ?? 'Unknown'); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($violation['license_number'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $violation['violation_type'] ?? ''))); ?></td>
                                <td><?php echo isset($violation['violation_date']) ? date('M d, Y', strtotime($violation['violation_date'])) : 'N/A'; ?></td>
                                <td>$<?php echo number_format($violation['fine_amount'] ?? 0, 2); ?></td>
                                <td>
                                    <span class="status-badge <?php echo strtolower($violation['status'] ?? 'pending'); ?>">
                                        <?php
                                        $status_icons = [
                                            'pending' => 'fa-clock',
                                            'approved' => 'fa-check-circle',
                                            'rejected' => 'fa-times-circle'
                                        ];
                                        $icon = $status_icons[$violation['status'] ?? 'pending'] ?? 'fa-circle';
                                        ?>
                                        <i class="fas <?php echo $icon; ?>"></i>
                                        <?php echo ucfirst($violation['status'] ?? 'Pending'); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="view_violation.php?id=<?php echo htmlspecialchars($violation['id']); ?>" class="btn-view">
                                        <i class="fas fa-eye"></i>
                                        View
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 1rem;">No violations found.</td>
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
        document.querySelectorAll('.btn-submit, .btn-view').forEach(button => {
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

        console.log('%c LicenseHub Admin Violations ', 'background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 10px 20px; border-radius: 5px; font-weight: bold; font-size: 14px;');
        console.log('Violations Management loaded successfully! 🚨');
    </script>
</body>
</html>