<?php
require_once '../config/database.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$violation_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Check database connection
if (!isset($conn) || $conn->connect_error) {
    $_SESSION['error'] = "Database connection failed: " . mysqli_connect_error();
    header("Location: violations.php");
    exit();
}

// Fetch violation details
$violation = null;
if ($violation_id > 0) {
    $stmt = $conn->prepare("SELECT v.*, u.username FROM violations v JOIN users u ON v.user_id = u.id WHERE v.id = ? AND v.user_id = ?");
    if ($stmt === false) {
        $_SESSION['error'] = "Failed to prepare violation query: " . $conn->error;
        header("Location: violations.php");
        exit();
    }
    $stmt->bind_param("ii", $violation_id, $user_id);
    if (!$stmt->execute()) {
        $_SESSION['error'] = "Violation query execution failed: " . $stmt->error;
        $stmt->close();
        header("Location: violations.php");
        exit();
    }
    $violation = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$violation) {
    $_SESSION['error'] = "Violation not found or you do not have permission to view it.";
    header("Location: violations.php");
    exit();
}

// Get user info for sidebar
$user_stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
$user_name = 'User';
$user_email = 'user@example.com';
if ($user_stmt === false) {
    $_SESSION['error'] = "Failed to prepare user query: " . $conn->error;
} else {
    $user_stmt->bind_param("i", $user_id);
    if ($user_stmt->execute()) {
        $user = $user_stmt->get_result()->fetch_assoc();
        if ($user) {
            $user_name = $user['username'] ?? 'User';
            $user_email = $user['email'] ?? 'user@example.com';
        }
    } else {
        $_SESSION['error'] = "User query execution failed: " . $user_stmt->error;
    }
    $user_stmt->close();
}

$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success'], $_SESSION['error']);

// Handle payment form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_payment']) && $violation['status'] === 'pending') {
    $payment_method = trim($_POST['payment_method'] ?? '');
    $payment_reference = trim($_POST['payment_reference'] ?? '');

    // Validate payment method
    $allowed_methods = ['credit_card', 'paypal', 'bank_transfer'];
    if (!in_array($payment_method, $allowed_methods)) {
        $error = "Invalid payment method selected.";
    } elseif (empty($payment_reference)) {
        $error = "Payment reference is required.";
    } else {
        $payment_details = [];
        if ($payment_method === 'credit_card') {
            $card_number = trim($_POST['card_number'] ?? '');
            $card_expiry = trim($_POST['card_expiry'] ?? '');
            $card_cvv = trim($_POST['card_cvv'] ?? '');
            if (!preg_match('/^\d{16}$/', $card_number)) {
                $error = "Invalid card number. Must be 16 digits.";
            } elseif (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $card_expiry)) {
                $error = "Invalid expiry date. Use MM/YY format.";
            } elseif (!preg_match('/^\d{3,4}$/', $card_cvv)) {
                $error = "Invalid CVV. Must be 3 or 4 digits.";
            } else {
                // Mask card number (store only last 4 digits)
                $payment_details = [
                    'card_number' => '****-****-****-' . substr($card_number, -4),
                    'card_expiry' => $card_expiry,
                    'card_cvv' => '***'
                ];
            }
        } elseif ($payment_method === 'paypal') {
            $paypal_email = trim($_POST['paypal_email'] ?? '');
            if (!filter_var($paypal_email, FILTER_VALIDATE_EMAIL)) {
                $error = "Invalid PayPal email address.";
            } else {
                $payment_details = ['paypal_email' => $paypal_email];
            }
        } elseif ($payment_method === 'bank_transfer') {
            $bank_account = trim($_POST['bank_account'] ?? '');
            if (!preg_match('/^\d{10,20}$/', $bank_account)) {
                $error = "Invalid bank account number. Must be 10-20 digits.";
            } else {
                $payment_details = ['bank_account' => '****-****-****-' . substr($bank_account, -4)];
            }
        }

        if (empty($error)) {
            // Insert payment record
            $stmt = $conn->prepare("
                INSERT INTO payments (violation_id, user_id, payment_method, payment_details, payment_reference, payment_date, amount, status)
                VALUES (?, ?, ?, ?, ?, NOW(), ?, 'completed')
            ");
            if ($stmt === false) {
                $error = "Failed to prepare payment insert query: " . $conn->error;
            } else {
                $payment_details_json = json_encode($payment_details);
                $amount = $violation['fine_amount'];
                $stmt->bind_param("iisssd", $violation_id, $user_id, $payment_method, $payment_details_json, $payment_reference, $amount);
                if ($stmt->execute()) {
                    // Update violation status
                    $update_stmt = $conn->prepare("UPDATE violations SET status = 'paid' WHERE id = ?");
                    if ($update_stmt === false) {
                        $error = "Failed to prepare violation update query: " . $conn->error;
                    } else {
                        $update_stmt->bind_param("i", $violation_id);
                        if ($update_stmt->execute()) {
                            $_SESSION['success'] = "Payment submitted successfully.";
                            header("Location: violations.php");
                            exit();
                        } else {
                            $error = "Failed to update violation status: " . $update_stmt->error;
                        }
                        $update_stmt->close();
                    }
                } else {
                    $error = "Failed to submit payment: " . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
}

$current_page = basename($_SERVER['SCRIPT_NAME']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Violation Details - Driver's ID</title>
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

        /* Sidebar Overlay for Mobile */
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

        /* Mobile Toggle Button */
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
            animation: slideDown 0.3s ease;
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

        /* Alerts */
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

        /* Violation Details Section */
        .violation-details-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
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

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }

        .detail-item {
            padding: 1rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .detail-item label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #6b7280;
            margin-bottom: 0.25rem;
            display: block;
        }

        .detail-item span {
            font-size: 1rem;
            font-weight: 500;
            color: #1f2937;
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

        .status-badge.paid {
            background: rgba(16, 185, 129, 0.1);
            color: #059669;
        }

        .status-badge.disputed {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
        }

        /* Payment Form */
        .payment-form-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            animation: fadeInUp 0.5s ease 0.2s both;
            margin-top: 2rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .form-group input,
        .form-group select {
            padding: 0.5rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.875rem;
            color: #4b5563;
            background: rgba(255, 255, 255, 0.8);
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }

        .btn-submit {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.875rem;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.3s ease;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .btn-back {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
            color: white;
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

            .detail-grid,
            .form-grid {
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

            .violation-details-section,
            .payment-form-section {
                padding: 1.5rem;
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
                    <h1>Violation Details</h1>
                    <p>Details of your traffic violation</p>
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

        <!-- Violation Details Section -->
        <div class="violation-details-section">
            <div class="section-header">
                <div class="section-title">
                    <i class="fas fa-exclamation-triangle"></i>
                    Violation #<?php echo htmlspecialchars($violation['id']); ?>
                </div>
            </div>
            <div class="detail-grid">
                <div class="detail-item">
                    <label>Violation ID</label>
                    <span>#<?php echo htmlspecialchars($violation['id']); ?></span>
                </div>
                <div class="detail-item">
                    <label>User</label>
                    <span><?php echo htmlspecialchars($violation['username'] ?? 'Unknown'); ?></span>
                </div>
                <div class="detail-item">
                    <label>License Number</label>
                    <span><?php echo htmlspecialchars($violation['license_number'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-item">
                    <label>Violation Type</label>
                    <span><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $violation['violation_type'] ?? ''))); ?></span>
                </div>
                <div class="detail-item">
                    <label>Description</label>
                    <span><?php echo htmlspecialchars($violation['description'] ?? 'No description provided'); ?></span>
                </div>
                <div class="detail-item">
                    <label>Violation Date</label>
                    <span><?php echo isset($violation['violation_date']) ? date('M d, Y', strtotime($violation['violation_date'])) : 'N/A'; ?></span>
                </div>
                <div class="detail-item">
                    <label>Fine Amount</label>
                    <span>$<?php echo number_format($violation['fine_amount'] ?? 0, 2); ?></span>
                </div>
                <div class="detail-item">
                    <label>Status</label>
                    <span class="status-badge <?php echo strtolower($violation['status'] ?? 'pending'); ?>">
                        <i class="fas <?php echo $violation['status'] === 'pending' ? 'fa-clock' : ($violation['status'] === 'paid' ? 'fa-check-circle' : 'fa-times-circle'); ?>"></i>
                        <?php echo ucfirst($violation['status'] ?? 'Pending'); ?>
                    </span>
                </div>
            </div>
            <div style="margin-top: 2rem;">
                <a href="violations.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i>
                    Back to Violations
                </a>
            </div>
        </div>

        <!-- Payment Form Section -->
        <?php if ($violation['status'] === 'pending'): ?>
        <div class="payment-form-section">
            <div class="section-header">
                <div class="section-title">
                    <i class="fas fa-credit-card"></i>
                    Pay Violation Fine
                </div>
            </div>
            <form method="POST" id="paymentForm">
                <input type="hidden" name="submit_payment" value="1">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="payment_method">Payment Method</label>
                        <select id="payment_method" name="payment_method" required onchange="togglePaymentFields()">
                            <option value="">Select Payment Method</option>
                            <option value="credit_card">Credit Card</option>
                            <option value="paypal">PayPal</option>
                            <option value="bank_transfer">Bank Transfer</option>
                        </select>
                    </div>
                    <div class="form-group" id="credit_card_fields" style="display: none;">
                        <label for="card_number">Card Number</label>
                        <input type="text" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" maxlength="16">
                        <label for="card_expiry">Expiry Date</label>
                        <input type="text" id="card_expiry" name="card_expiry" placeholder="MM/YY" maxlength="5">
                        <label for="card_cvv">CVV</label>
                        <input type="text" id="card_cvv" name="card_cvv" placeholder="123" maxlength="4">
                    </div>
                    <div class="form-group" id="paypal_fields" style="display: none;">
                        <label for="paypal_email">PayPal Email</label>
                        <input type="email" id="paypal_email" name="paypal_email" placeholder="example@paypal.com">
                    </div>
                    <div class="form-group" id="bank_transfer_fields" style="display: none;">
                        <label for="bank_account">Bank Account Number</label>
                        <input type="text" id="bank_account" name="bank_account" placeholder="Enter account number" maxlength="20">
                    </div>
                    <div class="form-group">
                        <label for="payment_reference">Payment Reference</label>
                        <input type="text" id="payment_reference" name="payment_reference" placeholder="Enter payment reference" required>
                    </div>
                </div>
                <div style="margin-top: 1.5rem;">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i>
                        Submit Payment
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>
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

        // Auto-hide alerts
        document.querySelectorAll('.custom-alert').forEach(alert => {
            setTimeout(() => {
                alert.style.animation = 'slideDown 0.3s ease reverse';
                setTimeout(() => {
                    alert.remove();
                }, 300);
            }, 5000);
        });

        // Toggle payment fields based on payment method
        function togglePaymentFields() {
            const paymentMethod = document.getElementById('payment_method').value;
            document.getElementById('credit_card_fields').style.display = paymentMethod === 'credit_card' ? 'block' : 'none';
            document.getElementById('paypal_fields').style.display = paymentMethod === 'paypal' ? 'block' : 'none';
            document.getElementById('bank_transfer_fields').style.display = paymentMethod === 'bank_transfer' ? 'block' : 'none';
        }

        // Ripple effect for buttons
        document.querySelectorAll('.btn-back, .btn-submit').forEach(button => {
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

        // Animation for detail items and payment form
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const detailObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }, index * 100);
                    detailObserver.unobserve(entry.target);
                }
            });
        }, observerOptions);

        document.querySelectorAll('.detail-item, .payment-form-section').forEach(item => {
            item.style.opacity = '0';
            item.style.transform = 'translateY(20px)';
            item.style.transition = 'all 0.5s ease';
            detailObserver.observe(item);
        });

        // Tooltip for disabled links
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

        // Accessibility focus styles
        document.querySelectorAll('a, button, input, select').forEach(element => {
            element.addEventListener('focus', function() {
                this.style.outline = '2px solid #667eea';
                this.style.outlineOffset = '2px';
            });
            
            element.addEventListener('blur', function() {
                this.style.outline = 'none';
            });
        });

        console.log('%c LicenseHub Violation Details ', 'background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 10px 20px; border-radius: 5px; font-weight: bold; font-size: 14px;');
        console.log('Violation details page loaded successfully! 🚨');
    </script>
</body>
</html>
<?php
$conn->close();
?>