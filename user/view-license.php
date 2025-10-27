<?php
require_once '../config/database.php'; // Adjust if the path differs
requireLogin();

$application_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];
$current_page = basename($_SERVER['SCRIPT_NAME']);

if ($application_id <= 0) {
    $_SESSION['error'] = 'Invalid application ID.';
    header('Location: ../dashboard.php'); // Adjust if the path differs
    exit();
}

$stmt = $conn->prepare("SELECT id, full_name, date_of_birth, address, license_type, license_number, photo_path, signature_path, status, pickup_ready, issue_date, expiry_date, height, weight FROM applications WHERE id = ? AND user_id = ? AND status = 'approved'");
$stmt->bind_param("ii", $application_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$license = $result->fetch_assoc();
$stmt->close();

if (!$license) {
    $_SESSION['error'] = 'License not found or not approved.';
    header('Location: ../dashboard.php'); // Adjust if the path differs
    exit();
}

// Debug: Log the $license array to verify contents
error_log("License data: " . print_r($license, true));

$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success'], $_SESSION['error']);

// Debug signature path issues
$signature_path = $license['signature_path'] ? '../' . $license['signature_path'] : null;
$signature_exists = $signature_path && file_exists($signature_path);
if (!$signature_exists && $license['signature_path']) {
    error_log("Signature file not found: $signature_path");
} elseif (!$license['signature_path']) {
    error_log("Signature path is empty for application ID: $application_id");
}

// Parse name (assuming format: Last Name, First Name Middle Name)
$name_parts = explode(',', $license['full_name']);
$last_name = trim($name_parts[0] ?? '');
$first_middle = trim($name_parts[1] ?? '');
$full_name_display = strtoupper($last_name . ' ' . $first_middle);

// Generate QR code content
$qr_content = "Driver's License Information:\n\n";
$qr_content .= "Full Name: " . $license['full_name'] . "\n";
$qr_content .= "Date of Birth: " . date('Y-m-d', strtotime($license['date_of_birth'])) . "\n";
$qr_content .= "Address: " . $license['address'] . "\n";
$qr_content .= "License Type: " . strtoupper($license['license_type']) . "\n";
$qr_content .= "License Number: " . $license['license_number'] . "\n";
$qr_content .= "Issue Date: " . ($license['issue_date'] ? date('Y-m-d', strtotime($license['issue_date'])) : 'N/A') . "\n";
$qr_content .= "Expiry Date: " . ($license['expiry_date'] ? date('Y-m-d', strtotime($license['expiry_date'])) : 'N/A') . "\n";
$qr_content .= "Height: " . $license['height'] . " m\n";
$qr_content .= "Weight: " . $license['weight'] . " kg\n";
$qr_content .= "Nationality: Filipino\n";
$qr_content .= "Sex: M\n";  // Hardcoded as per original
$qr_content .= "Blood Type: --\n";  // Hardcoded as per original
$qr_content .= "Eyes Color: BLACK\n";  // Hardcoded as per original
$qr_content .= "Restrictions: 1,2\n";  // Hardcoded as per original
$qr_content .= "Conditions: NONE\n";  // Hardcoded as per original

// Include phpqrcode library
require_once '../lib/phpqrcode/qrlib.php';

$qr_dir = 'qrcodes';
if (!file_exists($qr_dir)) {
    mkdir($qr_dir, 0777, true);
}

$qr_file = isset($license['id']) ? $qr_dir . '/qr_' . $license['id'] . '.png' : null;
$qr_data = "Driver's License\nName: {$license['full_name']}\nLicense #: {$license['license_number']}\nExpiry: {$license['expiry_date']}";

if ($qr_file && !file_exists($qr_file)) {
    try {
        QRcode::png($qr_data, $qr_file, 'H', 4, 2);
        if (!file_exists($qr_file)) {
            error_log("Failed to generate QR code file: $qr_file");
            $_SESSION['error'] = 'Unable to generate QR code for the license.';
        }
    } catch (Exception $e) {
        error_log("QR code generation error: " . $e->getMessage());
        $_SESSION['error'] = 'Unable to generate QR code for the license.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Driver's ID License - Driver's ID</title>
    <link rel="icon" type="image/x-icon" href="../driverslogo.png"> <!-- Adjust path if needed -->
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

        /* Philippine Driver's License Card */
        .ph-license-card {
            width: 640px;
            height: 405px;
            background: linear-gradient(135deg, #7ec8e3 0%, #a8d5e2 50%, #f5e6d3 100%);
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            position: relative;
            margin: 2rem auto;
            overflow: hidden;
            font-family: Arial, sans-serif;
        }

        /* Security pattern background */
        .ph-license-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                repeating-linear-gradient(45deg, transparent, transparent 2px, rgba(255,255,255,0.1) 2px, rgba(255,255,255,0.1) 4px),
                repeating-linear-gradient(-45deg, transparent, transparent 2px, rgba(255,255,255,0.1) 2px, rgba(255,255,255,0.1) 4px);
            opacity: 0.5;
        }

        .license-header {
            background: rgba(0, 0, 0, 0.96);
            padding: 10px 20px;
            text-align: center;
            position: relative;
            z-index: 2;
            border-bottom: 2px solid #003f87;
        }

        .ph-flag {
            position: absolute;
            left: 20px;
            top: 10px;
            width: 45px;
            height: 30px;
        }

        .lto-seal {
            position: absolute;
            right: 20px;
            top: 5px;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #003f87;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 8px;
            text-align: center;
            border: 2px solid #ffd700;
        }

        .license-title {
            margin: 0;
            font-size: 10px;
            font-weight: bold;
            color: #ffffffff;
            line-height: 1.3;
        }

        .license-type-banner {
            background: #003f87;
            color: white;
            padding: 6px;
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 1.5px;
            position: relative;
            z-index: 2;
        }

        .license-body {
            display: flex;
            padding: 15px 20px;
            position: relative;
            z-index: 2;
        }

        .photo-section {
            width: 150px;
            margin-right: 15px;
        }

        .license-photo {
            width: 135px;
            height: 165px;
            border: 2px solid #003f87;
            background: white;
            overflow: hidden;
            margin-bottom: 8px;
        }

        .license-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .signature-box {
            text-align: center;
            font-size: 8px;
            font-weight: bold;
        }

        .signature-box img {
            max-width: 135px;
            height: 40px;
            object-fit: contain;
            margin-bottom: 5px;
            display: block;
            margin-left: auto;
            margin-right: auto;
        }

        .signature-line {
            border-top: 1.5px solid #000;
            margin-top: 5px;
            padding-top: 3px;
        }

        .signature-fallback {
            color: #666;
            font-style: italic;
            font-size: 8px;
        }

        .info-section {
            flex: 1;
            color: #000;
        }

        .info-label {
            font-size: 7px;
            color: #003f87;
            font-weight: bold;
            margin-bottom: 1px;
        }

        .info-value {
            font-size: 11px;
            font-weight: bold;
            color: #000;
            margin-bottom: 6px;
            text-transform: uppercase;
        }

        .info-row {
            display: flex;
            gap: 10px;
            margin-bottom: 6px;
        }

        .info-col {
            flex: 1;
        }

        .info-col-small {
            flex: 0.5;
        }

        .license-number {
            font-size: 14px !important;
            color: #d32f2f;
            letter-spacing: 0.5px;
        }

        .license-footer {
            position: absolute;
            bottom: 15px;
            right: 20px;
            text-align: right;
            z-index: 2;
        }

        .official-signature {
            border-top: 1.5px solid #000000ff;
            padding-top: 3px;
            font-size: 9px;
            font-weight: bold;
            margin-top: 10px;
        }

        .agency-code {
            position: absolute;
            bottom: 15px;
            left: 20px;
            font-size: 18px;
            font-weight: bold;
            color: #003f87;
            z-index: 2;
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

        @media (max-width: 992px) {
            .ph-license-card {
                width: 100%;
                max-width: 600px;
                height: auto;
                aspect-ratio: 856/540;
            }

            .license-body {
                padding: 15px;
            }

            .photo-section {
                width: 150px;
            }

            .license-photo {
                width: 140px;
                height: 180px;
            }

            .signature-box img {
                max-width: 140px;
                height: 35px;
            }

            .info-value {
                font-size: 13px;
            }

            .license-number {
                font-size: 16px !important;
            }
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
        }

        @media (max-width: 576px) {
            .ph-license-card {
                max-width: 100%;
                margin: 1rem auto;
            }

            .license-body {
                flex-direction: column;
                padding: 10px;
            }

            .photo-section {
                width: 100%;
                margin-bottom: 15px;
                display: flex;
                flex-direction: column;
                align-items: center;
            }

            .license-photo {
                width: 120px;
                height: 150px;
            }

            .signature-box img {
                max-width: 120px;
                height: 30px;
            }

            .info-value {
                font-size: 11px;
            }

            .info-label {
                font-size: 9px;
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
                    <img src="../driverslogo.png" alt="Driver's ID Licensing Logo" width="65" height="65" onerror="this.style.display='none'"> <!-- Adjust path -->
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
            // Fetch the latest approved application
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
        </div>

        <div class="logout-section">
            <a href="auth/logout.php" class="nav-item logout">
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

    <div class="main-content">
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i> <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="text-center mb-4">
            <h2>Your Digital Driver's License</h2>
            <p class="text-muted">Philippine Driver's License</p>
        </div>

        <!-- Philippine Driver's License Card -->
        <div class="ph-license-card">
            <!-- Header -->
            <div class="license-header">
                <!-- Philippine Flag -->
                <div class="ph-flag">
                    <svg viewBox="0 0 60 40" style="width:100%;height:100%">
                        <rect width="60" height="20" fill="#0042c7ff"/>
                        <rect y="20" width="60" height="20" fill="#ce1126"/>
                        <polygon points="0,0 30,20 0,40" fill="white"/>
                        <polygon points="15,20 9,25 12,18 9,15 16,15 15,20" fill="#fcd116"/>
                    </svg>
                </div>

                <!-- LTO Seal -->
                <div class="lto-seal">
                    <img src="../driverslogo.png" alt="LTO Logo" style="width: 50px; height: 50px; object-fit: contain;"> <!-- Adjust path -->
                </div>

                <!-- Header Text -->
                <div style="padding-top: 5px;">
                    <div class="license-title">REPUBLIC OF THE PHILIPPINES</div>
                    <div class="license-title">DEPARTMENT OF TRANSPORTATION</div>
                    <div class="license-title">LAND TRANSPORTATION OFFICE</div>
                </div>
            </div>

            <!-- License Type Banner -->
            <div class="license-type-banner">
                <?php 
                $license_type_map = [
                    'professional' => 'PROFESSIONAL DRIVER\'S LICENSE',
                    'non_professional' => 'NON-PROFESSIONAL DRIVER\'S LICENSE',
                    'student' => 'STUDENT PERMIT'
                ];
                echo $license_type_map[$license['license_type']] ?? 'NON-PROFESSIONAL DRIVER\'S LICENSE';
                ?>
            </div>

            <!-- License Body -->
            <div class="license-body">
                <!-- Photo Section -->
                <div class="photo-section">
                    <div class="license-photo">
                        <?php if ($license['photo_path'] && file_exists('../' . $license['photo_path'])): ?>
                            <img src="../<?php echo htmlspecialchars($license['photo_path']); ?>" alt="Photo">
                        <?php else: ?>
                            <div style="display:flex;align-items:center;justify-content:center;height:100%;background:#e0e0e0;">
                                <i class="fas fa-user fa-4x text-muted"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="signature-box">
                        <?php if ($signature_exists): ?>
                            <img src="../<?php echo htmlspecialchars($license['signature_path']); ?>" alt="Signature">
                        <?php else: ?>
                            <div class="signature-fallback">No signature available</div>
                        <?php endif; ?>
                        <div class="signature-line">
                            <div style="font-style: italic;">Signature of Licensee</div>
                        </div>
                    </div>
                </div>

                <!-- Information Section -->
                <div class="info-section">
                    <!-- Name -->
                    <div>
                        <div class="info-label">Last Name, First Name, Middle Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($full_name_display); ?></div>
                    </div>

                    <!-- Personal Info Row -->
                    <div class="info-row">
                        <div class="info-col-small">
                            <div class="info-label">Nationality</div>
                            <div class="info-value">Filipino</div>
                        </div>
                        <div class="info-col-small">
                            <div class="info-label">Sex</div>
                            <div class="info-value">M</div>
                        </div>
                        <div class="info-col">
                            <div class="info-label">Date of Birth</div>
                            <div class="info-value"><?php echo date('Y/m/d', strtotime($license['date_of_birth'])); ?></div>
                        </div>
                        <div class="info-col-small">
                            <div class="info-label">Weight (kg)</div>
                            <div class="info-value"><?php echo htmlspecialchars(number_format($license['weight'], 0)); ?></div>
                        </div>
                        <div class="info-col-small">
                            <div class="info-label">Height (m)</div>
                            <div class="info-value"><?php echo htmlspecialchars(number_format($license['height'], 2)); ?></div>
                        </div>
                    </div>

                    <!-- Address -->
                    <div>
                        <div class="info-label">Address</div>
                        <div class="info-value" style="font-size: 9px;"><?php echo strtoupper(htmlspecialchars($license['address'])); ?></div>
                    </div>

                    <!-- License Details Row -->
                    <div class="info-row">
                        <div class="info-col">
                            <div class="info-label">License No.</div>
                            <div class="info-value license-number"><?php echo htmlspecialchars($license['license_number'] ?? 'N/A'); ?></div>
                        </div>
                        <div class="info-col">
                            <div class="info-label">Expiration Date</div>
                            <div class="info-value"><?php echo $license['expiry_date'] ? date('Y/m/d', strtotime($license['expiry_date'])) : 'N/A'; ?></div>
                        </div>
                        <div class="info-col-small">
                            <div class="info-label">Agency Code</div>
                            <div class="info-value">D24</div>
                        </div>
                    </div>

                    <!-- Additional Info Row -->
                    <div class="info-row">
                        <div class="info-col-small">
                            <div class="info-label">Blood Type</div>
                            <div class="info-value">--</div>
                        </div>
                        <div class="info-col-small">
                            <div class="info-label">Eyes Color</div>
                            <div class="info-value">BLACK</div>
                        </div>
                        <div class="info-col-small">
                            <div class="info-label">Restrictions</div>
                            <div class="info-value">1,2</div>
                        </div>
                        <div class="info-col">
                            <div class="info-label">Conditions</div>
                            <div class="info-value">NONE</div>
                        </div>
                    </div>

                    <!-- Official Signature -->
                    <div class="official-signature">
                        <div style="font-style: italic; margin-bottom: 15px; margin-top: 8px;">
                            <span style="font-family: cursive; font-size: 13px;"></span>
                        </div>
                        <div style="font-size: 7px;"></div>
                    </div>
                </div>
            </div>

            <!-- QR Code (positioned at bottom right, scan to show personal info as text) -->
            <div style="position: absolute; bottom: 10px; right: 20px; width: 80px; height: 80px; z-index: 2;">
                <?php if ($qr_file && file_exists($qr_file)): ?>
                    <img src="<?php echo htmlspecialchars($qr_file); ?>" alt="QR Code" style="width: 100%; height: 100%;" 
                         onerror="this.style.display='none'; console.log('QR Code failed to load');">
                <?php else: ?>
                    <div style="display:flex;align-items:center;justify-content:center;height:100%;background:#e0e0e0;">
                        <i class="fas fa-qrcode fa-2x text-muted"></i>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Agency Code -->
            <div class="agency-code">D24</div>
        </div>

        <!-- Pickup Status -->
        <div class="text-center mt-4">
            <p><strong>Pickup Status:</strong>
                <span class="badge <?php echo $license['pickup_ready'] === 'yes' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                    <?php echo $license['pickup_ready'] === 'yes' ? 'Ready for Pickup' : 'Not Ready'; ?>
                </span>
            </p>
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

        // Close sidebar when clicking nav item on mobile, but allow navigation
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

        // Auto-hide alerts after 5 seconds
        document.querySelectorAll('.alert').forEach(alert => {
            setTimeout(() => {
                alert.classList.remove('show');
                setTimeout(() => {
                    alert.remove();
                }, 300);
            }, 5000);
        });

        // Tooltip functionality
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
                tooltip.style.border-radius = '6px';
                tooltip.style.font-size = '0.75rem';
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

        console.log('%c LicenseHub License View ', 'background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 10px 20px; border-radius: 5px; font-weight: bold; font-size: 14px;');
        console.log('License view loaded successfully! 🚗');
    </script>
</body>
</html>