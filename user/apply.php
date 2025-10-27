<?php
require_once '../config/database.php';
requireLogin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $user_id = $_SESSION['user_id'];
        $full_name = trim($_POST['full_name'] ?? '');
        $dob = $_POST['date_of_birth'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $height = $_POST['height'] ?? '';
        $weight = $_POST['weight'] ?? '';
        $address = trim($_POST['address'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $license_type = $_POST['license_type'] ?? '';
        $signature_data = $_POST['signature'] ?? '';

        // Validate inputs
        if (empty($full_name) || empty($dob) || empty($gender) || empty($height) || empty($weight) || empty($address) || empty($phone) || empty($email) || empty($license_type)) {
            throw new Exception('All fields are required.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email format.');
        }
        if (!in_array($license_type, ['non_professional', 'professional'])) {
            throw new Exception('Invalid license type.');
        }
        if (!in_array($gender, ['male', 'female', 'other'])) {
            throw new Exception('Invalid gender selection.');
        }
        if (!preg_match('/^\+?\d{10,15}$/', $phone)) {
            throw new Exception('Invalid phone number format.');
        }
        
        // Validate height and weight
        $height = floatval($height);
        $weight = floatval($weight);
        if ($height < 1.0 || $height > 2.5) {
            throw new Exception('Height must be between 1.0m and 2.5m.');
        }
        if ($weight < 30 || $weight > 200) {
            throw new Exception('Weight must be between 30kg and 200kg.');
        }

        // File upload handling
        $upload_dir = '../Uploads/';
        $photo_path = '';
        $id_proof_path = '';
        $signature_path = '';
        $max_file_size = 2 * 1024 * 1024; // 2MB

        if (!file_exists($upload_dir . 'photos')) mkdir($upload_dir . 'photos', 0777, true);
        if (!file_exists($upload_dir . 'documents')) mkdir($upload_dir . 'documents', 0777, true);
        if (!file_exists($upload_dir . 'signatures')) mkdir($upload_dir . 'signatures', 0777, true);

        // Validate photo
        if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Photo is required.');
        }
        $photo_ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (!in_array($photo_ext, ['jpg', 'jpeg', 'png'])) {
            throw new Exception('Photo must be JPG or PNG.');
        }
        if ($_FILES['photo']['size'] > $max_file_size) {
            throw new Exception('Photo size exceeds 2MB.');
        }
        $photo_name = 'photo_' . $user_id . '_' . time() . '.' . $photo_ext;
        $photo_path = 'Uploads/photos/' . $photo_name;
        if (!move_uploaded_file($_FILES['photo']['tmp_name'], '../' . $photo_path)) {
            throw new Exception('Failed to upload photo.');
        }

        // Validate ID proof
        if (!isset($_FILES['id_proof']) || $_FILES['id_proof']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('ID proof is required.');
        }
        $id_ext = strtolower(pathinfo($_FILES['id_proof']['name'], PATHINFO_EXTENSION));
        if (!in_array($id_ext, ['jpg', 'jpeg', 'png', 'pdf'])) {
            throw new Exception('ID proof must be JPG, PNG, or PDF.');
        }
        if ($_FILES['id_proof']['size'] > $max_file_size) {
            throw new Exception('ID proof size exceeds 2MB.');
        }
        $id_name = 'id_' . $user_id . '_' . time() . '.' . $id_ext;
        $id_proof_path = 'Uploads/documents/' . $id_name;
        if (!move_uploaded_file($_FILES['id_proof']['tmp_name'], '../' . $id_proof_path)) {
            throw new Exception('Failed to upload ID proof.');
        }

        // Validate and save signature
        if (empty($signature_data)) {
            throw new Exception('Signature is required.');
        }
        // Check if signature is not blank
        if (strpos($signature_data, 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAAC0lEQVR42mNk+A8AAQABowEV3jQAAA==') === 0) {
            throw new Exception('Signature cannot be blank.');
        }
        // Decode and save signature
        $signature_data = str_replace('data:image/png;base64,', '', $signature_data);
        $signature_data = str_replace(' ', '+', $signature_data);
        $signature_binary = base64_decode($signature_data);
        if ($signature_binary === false) {
            throw new Exception('Invalid signature data.');
        }
        if (strlen($signature_binary) > $max_file_size) {
            throw new Exception('Signature size exceeds 2MB.');
        }
        $signature_name = 'signature_' . $user_id . '_' . time() . '.png';
        $signature_path = 'Uploads/signatures/' . $signature_name;
        if (!file_put_contents('../' . $signature_path, $signature_binary)) {
            throw new Exception('Failed to save signature.');
        }

        // Insert into database
        $stmt = $conn->prepare("
            INSERT INTO applications (user_id, full_name, date_of_birth, gender, height, weight, address, phone, email, license_type, photo_path, id_proof_path, signature_path, status, submitted_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->bind_param("isssddsssssss", $user_id, $full_name, $dob, $gender, $height, $weight, $address, $phone, $email, $license_type, $photo_path, $id_proof_path, $signature_path);
        if (!$stmt->execute()) {
            throw new Exception('Failed to submit application.');
        }
        $stmt->close();

        $_SESSION['success'] = 'Application submitted successfully!';
        header('Location: dashboard.php');
        exit();
    } catch (Exception $e) {
        $error = $e->getMessage();
        error_log("Application submission error: " . $error, 3, '../logs/errors.log');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver's License Application - Driver's ID</title>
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
            background: #374151;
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

        .main-container {
            max-width: 700px;
            width: 90%;
            margin: 0 auto;
            padding: 1rem 0.5rem;
            position: relative;
            z-index: 1;
        }

        .app-header {
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .app-header h1 {
            font-size: 1.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.25rem;
        }

        .app-header p {
            color: rgba(253, 251, 251, 1);
            font-size: 0.85rem;
            font-weight: 500;
        }

        /* Progress Steps */
        .progress-container {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 0.5rem;
            padding: 0.75rem;
            margin-bottom: 1.5rem;
        }

        .steps-indicator {
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }

        .steps-indicator::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 0;
            right: 0;
            height: 4px;
            background: rgba(255, 255, 255, 0.2);
            z-index: 0;
        }

        .step-progress-line {
            position: absolute;
            top: 15px;
            left: 0;
            height: 4px;
            background: linear-gradient(90deg, #10b981, #3b82f6);
            transition: width 0.4s ease;
            z-index: 1;
        }

        .step-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            z-index: 2;
            flex: 1;
        }

        .step-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            margin-bottom: 0.35rem;
        }

        .step-item.active .step-circle {
            background: linear-gradient(135deg, #10b981, #3b82f6);
            border-color: #10b981;
            box-shadow: 0 0 15px rgba(16, 185, 129, 0.5);
            transform: scale(1.1);
        }

        .step-item.completed .step-circle {
            background: #10b981;
            border-color: #10b981;
        }

        .step-label {
            font-size: 0.65rem;
            color: rgba(239, 239, 239, 1);
            font-weight: 500;
            text-align: center;
            transition: color 0.3s ease;
            font-weight: bolder;
        }

        .step-item.active .step-label,
        .step-item.completed .step-label {
            color: #34f603ff;
            font-weight: 600;
        }

        /* Form Card */
        .form-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-step {
            display: none;
        }

        .form-step.active {
            display: block;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.35rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .section-subtitle {
            color: #6b7280;
            font-size: 0.85rem;
            margin-bottom: 1.25rem;
            text-align: center;
        }

        /* Form Elements */
        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.35rem;
            font-size: 0.8rem;
        }

        .form-label .required {
            color: #ef4444;
        }

        .form-control {
            width: 100%;
            padding: 0.6rem 0.85rem;
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            font-size: 0.8rem;
            transition: all 0.3s ease;
            background: #fff;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 8px rgba(102, 126, 234, 0.3);
        }

        .form-control:disabled {
            background: #f3f4f6;
            cursor: not-allowed;
        }

        .form-control:invalid:focus {
            border-color: #ef4444;
            box-shadow: 0 0 8px rgba(239, 68, 68, 0.3);
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .form-help-text {
            font-size: 0.7rem;
            color: #6b7280;
            margin-top: 0.2rem;
        }

        /* License Type Selection */
        .license-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 0.75rem;
            margin-bottom: 0.75rem;
        }

        .license-card {
            position: relative;
            padding: 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #fff;
        }

        .license-card:hover {
            border-color: #667eea;
            transform: translateY(-4px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
        }

        .license-card.selected {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.1);
            box-shadow: 0 6px 15px rgba(102, 126, 234, 0.2);
        }

        .license-card input[type="radio"] {
            position: absolute;
            opacity: 0;
        }

        .license-card i {
            font-size: 2rem;
            color: #667eea;
            margin-bottom: 0.5rem;
        }

        .license-card h5 {
            font-size: 0.95rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.2rem;
        }

        .license-card p {
            font-size: 0.75rem;
            color: #6b7280;
            margin: 0;
        }

        /* File Upload */
        .file-upload-box {
            border: 2px dashed #e5e7eb;
            border-radius: 0.5rem;
            padding: 1.25rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #f8fafc;
            position: relative;
        }

        .file-upload-box:hover {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.05);
        }

        .file-upload-box.has-file {
            border-color: #10b981;
            background: rgba(16, 185, 129, 0.05);
        }

        .file-upload-box.uploading {
            border-color: #f59e0b;
            background: rgba(245, 158, 11, 0.05);
        }

        .file-upload-box i {
            font-size: 2rem;
            color: #94a3b8;
            margin-bottom: 0.35rem;
            display: block;
        }

        .file-upload-box.has-file i {
            color: #10b981;
        }

        .file-upload-box.uploading i {
            color: #f59e0b;
            animation: pulse 1.5s infinite;
        }

        .file-upload-box strong {
            display: block;
            color: #1f2937;
            font-size: 0.85rem;
            margin-bottom: 0.35rem;
        }

        .file-upload-box small {
            color: #6b7280;
            font-size: 0.7rem;
        }

        .file-name {
            margin-top: 0.5rem;
            color: #10b981;
            font-weight: 600;
            font-size: 0.75rem;
        }

        .file-upload-box.uploading .file-name {
            color: #f59e0b;
        }

        input[type="file"] {
            display: none;
        }

        /* Signature Canvas */
        .signature-box {
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            padding: 1rem;
            background: #fff;
            text-align: center;
            position: relative;
        }

        .signature-box canvas {
            border: 1px dashed #e5e7eb;
            border-radius: 0.25rem;
            width: 100%;
            height: 150px;
            background: #f8fafc;
            cursor: crosshair;
        }

        .signature-box.has-signature {
            border-color: #10b981;
        }

        .signature-actions {
            margin-top: 1rem;
            display: flex;
            justify-content: center;
            gap: 1rem;
        }

        .btn-signature {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 0.5rem;
            font-weight: 600;
            font-size: 0.75rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-clear {
            background: #e5e7eb;
            color: #374151;
        }

        .btn-clear:hover {
            background: #d1d5db;
            transform: translateY(-2px);
        }

        .btn-confirm {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
        }

        .btn-confirm:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        /* Review Section */
        .review-section {
            background: #f9fafb;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .review-section h6 {
            font-size: 0.9rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .review-section h6 i {
            color: #667eea;
        }

        .review-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .review-item:last-child {
            border-bottom: none;
        }

        .review-label {
            font-weight: 600;
            color: #6b7280;
            font-size: 0.75rem;
        }

        .review-value {
            color: #1f2937;
            font-weight: 500;
            text-align: right;
            font-size: 0.75rem;
        }

        .file-preview {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem;
            background: #fff;
            border-radius: 0.4rem;
            margin-bottom: 0.6rem;
            border: 1px solid #e5e7eb;
        }

        .file-preview img {
            max-width: 100px;
            max-height: 100px;
            border-radius: 0.25rem;
        }

        .file-preview i {
            color: #10b981;
            font-size: 1.25rem;
        }

        .file-preview-info {
            flex: 1;
        }

        .file-preview-info strong {
            display: block;
            color: #1f2937;
            font-size: 0.8rem;
        }

        .file-preview-info small {
            color: #6b7280;
            font-size: 0.7rem;
        }

        .edit-link {
            color: #667eea;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            font-size: 0.75rem;
            transition: color 0.3s ease;
        }

        .edit-link:hover {
            color: #764ba2;
            text-decoration: underline;
        }

        /* Buttons */
        .btn-actions {
            display: flex;
            justify-content: space-between;
            gap: 0.75rem;
            margin-top: 1.25rem;
        }

        .btn-custom {
            padding: 0.6rem 1.25rem;
            border: none;
            border-radius: 0.5rem;
            font-weight: 600;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            justify-content: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            flex: 1;
        }

        .btn-primary:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #374151;
            flex: 1;
        }

        .btn-secondary:hover {
            background: #d1d5db;
            transform: translateY(-4px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: #fff;
            flex: 1;
            justify-content: center;
        }

        .btn-success:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 15px rgba(16, 185, 129, 0.4);
        }

        .btn-success:disabled {
            background: #6b7280;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Alert */
        .custom-alert {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 0.75rem;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
            border-left: 4px solid;
        }

        .custom-alert.error {
            border-left-color: #ef4444;
            background: rgba(239, 68, 68, 0.1);
        }

        .custom-alert.info {
            border-left-color: #10b981;
            background: rgba(16, 185, 129, 0.1);
        }

        .custom-alert i {
            font-size: 1.5rem;
        }

        .custom-alert.error i {
            color: #ef4444;
        }

        .custom-alert.info i {
            color: #10b981;
        }

        .alert-content {
            flex: 1;
        }

        .alert-content strong {
            display: block;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }

        .alert-content.error strong {
            color: #991b1b;
        }

        .alert-content.info strong {
            color: #065f46;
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

        /* Animations */
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .main-container {
                width: 95%;
                padding: 0 0.75rem;
            }

            .app-header h1 {
                font-size: 1.5rem;
            }

            .app-header p {
                font-size: 0.9rem;
            }

            .form-card {
                padding: 1.5rem;
            }

            .steps-indicator {
                flex-wrap: wrap;
            }

            .step-item {
                margin-bottom: 1rem;
            }

            .step-label {
                font-size: 0.65rem;
            }

            .section-title {
                font-size: 1.25rem;
            }

            .section-subtitle {
                font-size: 0.9rem;
            }

            .form-control {
                padding: 0.6rem 0.8rem;
                font-size: 0.85rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .license-options {
                grid-template-columns: 1fr;
            }

            .btn-actions {
                flex-direction: column-reverse;
                gap: 0.75rem;
            }

            .btn-custom {
                padding: 0.6rem 1rem;
                font-size: 0.85rem;
            }

            .signature-box canvas {
                height: 120px;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="app-header">
            <h1><i class="fas fa-id-card-alt me-2"></i> Driver's License Application</h1>
            <p>Complete all required information to apply</p>
        </div>

        <?php if ($error): ?>
        <div class="custom-alert error">
            <i class="fas fa-exclamation-circle"></i>
            <div class="alert-content error">
                <strong>Error</strong>
                <?php echo htmlspecialchars($error); ?>
            </div>
            <button class="alert-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <?php endif; ?>

        <!-- Progress Steps -->
        <div class="progress-container">
            <div class="steps-indicator">
                <div class="step-progress-line" id="progressLine"></div>
                <div class="step-item active" data-step="0">
                    <div class="step-circle"><i class="fas fa-user"></i></div>
                    <span class="step-label">Personal Info</span>
                </div>
                <div class="step-item" data-step="1">
                    <div class="step-circle"><i class="fas fa-address-book"></i></div>
                    <span class="step-label">Contact</span>
                </div>
                <div class="step-item" data-step="2">
                    <div class="step-circle"><i class="fas fa-id-card"></i></div>
                    <span class="step-label">License Type</span>
                </div>
                <div class="step-item" data-step="3">
                    <div class="step-circle"><i class="fas fa-paperclip"></i></div>
                    <span class="step-label">Documents</span>
                </div>
                <div class="step-item" data-step="4">
                    <div class="step-circle"><i class="fas fa-signature"></i></div>
                    <span class="step-label">Signature</span>
                </div>
                <div class="step-item" data-step="5">
                    <div class="step-circle"><i class="fas fa-check"></i></div>
                    <span class="step-label">Review</span>
                </div>
            </div>
        </div>

        <!-- Form -->
        <div class="form-card">
            <form id="applicationForm" method="POST" enctype="multipart/form-data">
                <!-- Step 1: Personal Information -->
                <div class="form-step active" data-step="0">
                    <div class="section-title">
                        <i class="fas fa-user"></i> Personal Information
                    </div>
                    <p class="section-subtitle">Fill in your personal details</p>

                    <div class="form-group">
                        <label class="form-label">Last name, First name, Middle initial <span class="required">*</span></label>
                        <input type="text" name="full_name" id="full_name" class="form-control" 
                               placeholder="Dela Cruz, Juan, G" required 
                               value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Date of Birth <span class="required">*</span></label>
                        <input type="date" name="date_of_birth" id="date_of_birth" class="form-control" required 
                               value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Gender <span class="required">*</span></label>
                        <select name="gender" id="gender" class="form-control" required>
                            <option value="">Select Gender</option>
                            <option value="male" <?php echo ($_POST['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo ($_POST['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo ($_POST['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Height (meters) <span class="required">*</span></label>
                            <input type="number" name="height" id="height" class="form-control" 
                                   step="0.01" min="1.00" max="2.50" 
                                   placeholder="e.g., 1.65" required 
                                   value="<?php echo htmlspecialchars($_POST['height'] ?? ''); ?>">
                            <small class="form-help-text">Enter height in meters (e.g., 1.65 for 5'5")</small>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Weight (kg) <span class="required">*</span></label>
                            <input type="number" name="weight" id="weight" class="form-control" 
                                   step="0.1" min="30" max="200" 
                                   placeholder="e.g., 65" required 
                                   value="<?php echo htmlspecialchars($_POST['weight'] ?? ''); ?>">
                            <small class="form-help-text">Enter weight in kilograms</small>
                        </div>
                    </div>

                    <div class="btn-actions">
                        <button type="button" class="btn-custom btn-secondary" onclick="window.location.href='dashboard.php'">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
                        </button>
                        <button type="button" class="btn-custom btn-primary" onclick="nextStep()">Next <i class="fas fa-arrow-right"></i></button>
                    </div>
                </div>

                <!-- Step 2: Contact Information -->
                <div class="form-step" data-step="1">
                    <div class="section-title">
                        <i class="fas fa-address-book"></i> Contact Information
                    </div>
                    <p class="section-subtitle">Provide your contact details</p>

                    <div class="form-group">
                        <label class="form-label">Phone Number <span class="required">*</span></label>
                        <input type="tel" name="phone" id="phone" class="form-control" 
                               placeholder="+639123456789" required 
                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Email Address <span class="required">*</span></label>
                        <input type="email" name="email" id="email" class="form-control" 
                               placeholder="juan@example.com" required 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Complete Address <span class="required">*</span></label>
                        <textarea name="address" id="address" class="form-control" rows="4" 
                                  placeholder="House No., Street, Barangay, City, Province" 
                                  required><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                    </div>

                    <div class="btn-actions">
                        <button type="button" class="btn-custom btn-secondary" onclick="prevStep()">
                            <i class="fas fa-arrow-left"></i> Previous
                        </button>
                        <button type="button" class="btn-custom btn-primary" onclick="nextStep()">Next <i class="fas fa-arrow-right"></i></button>
                    </div>
                </div>

                <!-- Step 3: License Type -->
                <div class="form-step" data-step="2">
                    <div class="section-title">
                        <i class="fas fa-id-card"></i> License Type
                    </div>
                    <p class="section-subtitle">Select your license type</p>

                    <div class="license-options">
                        <div class="license-card" onclick="selectLicense('non_professional')">
                            <input type="radio" name="license_type" id="non_professional" value="non_professional" 
                                   <?php echo ($_POST['license_type'] ?? '') === 'non_professional' ? 'checked' : ''; ?> required>
                            <i class="fas fa-car"></i>
                            <h5>Non-Professional</h5>
                            <p>For private vehicles</p>
                        </div>
                        <div class="license-card" onclick="selectLicense('professional')">
                            <input type="radio" name="license_type" id="professional" value="professional" 
                                   <?php echo ($_POST['license_type'] ?? '') === 'professional' ? 'checked' : ''; ?> required>
                            <i class="fas fa-bus"></i>
                            <h5>Professional</h5>
                            <p>For commercial vehicles</p>
                        </div>
                    </div>

                    <div class="btn-actions">
                        <button type="button" class="btn-custom btn-secondary" onclick="prevStep()">
                            <i class="fas fa-arrow-left"></i> Previous
                        </button>
                        <button type="button" class="btn-custom btn-primary" onclick="nextStep()">Next <i class="fas fa-arrow-right"></i></button>
                    </div>
                </div>

                <!-- Step 4: Upload Documents -->
                <div class="form-step" data-step="3">
                    <div class="section-title">
                        <i class="fas fa-paperclip"></i> Upload Documents
                    </div>
                    <p class="section-subtitle">Upload required documents</p>

                    <div class="form-group">
                        <label class="form-label">2x2 Photo <span class="required">*</span></label>
                        <div class="file-upload-box" onclick="document.getElementById('photo').click()">
                            <i class="fas fa-camera"></i>
                            <strong>Click to upload 2x2 Photo</strong>
                            <small>JPG or PNG (Max 2MB)</small>
                            <input type="file" id="photo" name="photo" accept="image/jpeg,image/jpg,image/png" 
                                   required onchange="handleFileUpload('photo', 'photo-preview')">
                            <div class="file-name" id="photo-preview"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Valid ID <span class="required">*</span></label>
                        <div class="file-upload-box" onclick="document.getElementById('id_proof').click()">
                            <i class="fas fa-id-card-alt"></i>
                            <strong>Click to upload Valid ID</strong>
                            <small>JPG, PNG, or PDF (Max 2MB)</small>
                            <input type="file" id="id_proof" name="id_proof" 
                                   accept="image/jpeg,image/jpg,image/png,application/pdf" 
                                   required onchange="handleFileUpload('id_proof', 'id-preview')">
                            <div class="file-name" id="id-preview"></div>
                        </div>
                    </div>

                    <div class="btn-actions">
                        <button type="button" class="btn-custom btn-secondary" onclick="prevStep()">
                            <i class="fas fa-arrow-left"></i> Previous
                        </button>
                        <button type="button" class="btn-custom btn-primary" onclick="nextStep()">Next <i class="fas fa-arrow-right"></i></button>
                    </div>
                </div>

                <!-- Step 5: Signature Capture -->
                <div class="form-step" data-step="4">
                    <div class="section-title">
                        <i class="fas fa-signature"></i> Signature
                    </div>
                    <p class="section-subtitle">Provide your digital signature</p>

                    <div class="form-group">
                        <label class="form-label">Digital Signature <span class="required">*</span></label>
                        <div class="signature-box" id="signatureBox">
                            <canvas id="signatureCanvas"></canvas>
                            <input type="hidden" name="signature" id="signatureInput">
                            <div class="signature-actions">
                                <button type="button" class="btn-signature btn-clear" onclick="clearSignature()">
                                    <i class="fas fa-eraser"></i> Clear
                                </button>
                                <button type="button" class="btn-signature btn-confirm" onclick="confirmSignature()">
                                    <i class="fas fa-check"></i> Confirm
                                </button>
                            </div>
                        </div>
                        <small class="form-help-text">Draw your signature above using your mouse or touch input.</small>
                    </div>

                    <div class="btn-actions">
                        <button type="button" class="btn-custom btn-secondary" onclick="prevStep()">
                            <i class="fas fa-arrow-left"></i> Previous
                        </button>
                        <button type="button" class="btn-custom btn-primary" onclick="nextStep()">Next <i class="fas fa-arrow-right"></i></button>
                    </div>
                </div>

                <!-- Step 6: Review & Submit -->
                <div class="form-step" data-step="5">
                    <div class="section-title">
                        <i class="fas fa-check-circle"></i> Review Your Application
                    </div>
                    <p class="section-subtitle">Verify your details before submitting</p>

                    <div class="review-section">
                        <h6><i class="fas fa-user"></i> Personal Information</h6>
                        <div class="review-item">
                            <span class="review-label">Full Name:</span>
                            <span class="review-value" id="review-name">-</span>
                        </div>
                        <div class="review-item">
                            <span class="review-label">Date of Birth:</span>
                            <span class="review-value" id="review-dob">-</span>
                        </div>
                        <div class="review-item">
                            <span class="review-label">Gender:</span>
                            <span class="review-value" id="review-gender">-</span>
                        </div>
                        <div class="review-item">
                            <span class="review-label">Height:</span>
                            <span class="review-value" id="review-height">-</span>
                        </div>
                        <div class="review-item">
                            <span class="review-label">Weight:</span>
                            <span class="review-value" id="review-weight">-</span>
                        </div>
                        <a class="edit-link float-end mt-1" onclick="goToStep(0)">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                    </div>

                    <div class="review-section">
                        <h6><i class="fas fa-address-book"></i> Contact Information</h6>
                        <div class="review-item">
                            <span class="review-label">Phone:</span>
                            <span class="review-value" id="review-phone">-</span>
                        </div>
                        <div class="review-item">
                            <span class="review-label">Email:</span>
                            <span class="review-value" id="review-email">-</span>
                        </div>
                        <div class="review-item">
                            <span class="review-label">Address:</span>
                            <span class="review-value" id="review-address">-</span>
                        </div>
                        <a class="edit-link float-end mt-1" onclick="goToStep(1)">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                    </div>

                    <div class="review-section">
                        <h6><i class="fas fa-id-card"></i> License Type</h6>
                        <div class="review-item">
                            <span class="review-label">License Type:</span>
                            <span class="review-value" id="review-license">-</span>
                        </div>
                        <a class="edit-link float-end mt-1" onclick="goToStep(2)">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                    </div>

                    <div class="review-section">
                        <h6><i class="fas fa-paperclip"></i> Uploaded Documents</h6>
                        <div class="file-preview" id="photo-file-preview" style="display:none;">
                            <i class="fas fa-file-image"></i>
                            <div class="file-preview-info">
                                <strong>2x2 Photo</strong>
                                <small id="photo-file-name">-</small>
                            </div>
                        </div>
                        <div class="file-preview" id="id-file-preview" style="display:none;">
                            <i class="fas fa-file-alt"></i>
                            <div class="file-preview-info">
                                <strong>Valid ID</strong>
                                <small id="id-file-name">-</small>
                            </div>
                        </div>
                        <a class="edit-link float-end mt-1" onclick="goToStep(3)">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                    </div>

                    <div class="review-section">
                        <h6><i class="fas fa-signature"></i> Signature</h6>
                        <div class="file-preview" id="signature-preview" style="display:none;">
                            <img id="signature-image" src="" alt="Signature">
                            <div class="file-preview-info">
                                <strong>Digital Signature</strong>
                            </div>
                        </div>
                        <a class="edit-link float-end mt-1" onclick="goToStep(4)">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                    </div>

                    <div class="custom-alert info">
                        <i class="fas fa-info-circle"></i>
                        <div class="alert-content info">
                            <strong>Review Carefully</strong>
                            Ensure all information is correct before submitting. You can edit details by clicking the "Edit" links above.
                        </div>
                        <button type="button" class="alert-close" onclick="this.parentElement.remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <div class="btn-actions">
                        <button type="button" class="btn-custom btn-secondary" onclick="prevStep()">
                            <i class="fas fa-arrow-left"></i> Previous
                        </button>
                        <button type="submit" class="btn-custom btn-success" id="submitBtn">
                            <i class="fas fa-paper-plane"></i> Submit Application
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentStep = 0;
        const totalSteps = 6;
        let isSubmitting = false;
        let isDrawing = false;
        let lastX, lastY;
        let signatureConfirmed = false;

        function updateProgress() {
            try {
                const progressLine = document.getElementById('progressLine');
                const stepItems = document.querySelectorAll('.step-item');
                const formSteps = document.querySelectorAll('.form-step');

                const progressPercent = (currentStep / (totalSteps - 1)) * 100;
                progressLine.style.width = progressPercent + '%';

                stepItems.forEach((item, index) => {
                    if (index < currentStep) {
                        item.classList.add('completed');
                        item.classList.remove('active');
                    } else if (index === currentStep) {
                        item.classList.add('active');
                        item.classList.remove('completed');
                    } else {
                        item.classList.remove('active', 'completed');
                    }
                });

                formSteps.forEach((step, index) => {
                    if (index === currentStep) {
                        step.classList.add('active');
                    } else {
                        step.classList.remove('active');
                    }
                });

                if (currentStep === 4) {
                    initSignatureCanvas();
                }

                if (currentStep === 5) {
                    updateReview();
                }

                console.log(`Current step: ${currentStep}`);
            } catch (err) {
                console.error('Error in updateProgress:', err);
            }
        }

        function nextStep() {
            try {
                if (validateCurrentStep()) {
                    if (currentStep < totalSteps - 1) {
                        currentStep++;
                        updateProgress();
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                }
            } catch (err) {
                console.error('Error in nextStep:', err);
            }
        }

        function prevStep() {
            try {
                if (currentStep > 0) {
                    currentStep--;
                    updateProgress();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            } catch (err) {
                console.error('Error in prevStep:', err);
            }
        }

        function goToStep(step) {
            try {
                currentStep = parseInt(step);
                updateProgress();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } catch (err) {
                console.error('Error in goToStep:', err);
            }
        }

        function validateCurrentStep() {
            try {
                const currentFormStep = document.querySelector(`.form-step[data-step="${currentStep}"]`);
                const inputs = currentFormStep.querySelectorAll('input[required], select[required], textarea[required]');
                let isValid = true;
                const errors = [];

                inputs.forEach(input => {
                    if (input.type === 'radio') return;
                    if (!input.value.trim()) {
                        isValid = false;
                        errors.push(`Field "${input.name}" is empty`);
                        input.style.borderColor = '#ef4444';
                        setTimeout(() => {
                            input.style.borderColor = '#e5e7eb';
                        }, 2000);
                    }
                });

                // Validate height and weight on step 0
                if (currentStep === 0) {
                    const height = parseFloat(document.getElementById('height').value);
                    const weight = parseFloat(document.getElementById('weight').value);
                    
                    if (height && (height < 1.0 || height > 2.5)) {
                        isValid = false;
                        errors.push('Height must be between 1.0m and 2.5m');
                        document.getElementById('height').style.borderColor = '#ef4444';
                        setTimeout(() => {
                            document.getElementById('height').style.borderColor = '#e5e7eb';
                        }, 2000);
                    }
                    
                    if (weight && (weight < 30 || weight > 200)) {
                        isValid = false;
                        errors.push('Weight must be between 30kg and 200kg');
                        document.getElementById('weight').style.borderColor = '#ef4444';
                        setTimeout(() => {
                            document.getElementById('weight').style.borderColor = '#e5e7eb';
                        }, 2000);
                    }
                }

                if (currentStep === 2) {
                    const licenseType = document.querySelector('input[name="license_type"]:checked');
                    if (!licenseType) {
                        isValid = false;
                        errors.push('License type not selected');
                        document.querySelectorAll('.license-card').forEach(card => {
                            card.style.borderColor = '#ef4444';
                            setTimeout(() => {
                                card.style.borderColor = '#e5e7eb';
                            }, 2000);
                        });
                    }
                }

                if (currentStep === 3) {
                    const photo = document.getElementById('photo');
                    const idProof = document.getElementById('id_proof');
                    if (!photo.files.length) {
                        isValid = false;
                        errors.push('2x2 Photo not uploaded');
                        photo.closest('.file-upload-box').style.borderColor = '#ef4444';
                        setTimeout(() => {
                            photo.closest('.file-upload-box').style.borderColor = '#e5e7eb';
                        }, 2000);
                    }
                    if (!idProof.files.length) {
                        isValid = false;
                        errors.push('Valid ID not uploaded');
                        idProof.closest('.file-upload-box').style.borderColor = '#ef4444';
                        setTimeout(() => {
                            idProof.closest('.file-upload-box').style.borderColor = '#e5e7eb';
                        }, 2000);
                    }
                }

                if (currentStep === 4) {
                    if (!signatureConfirmed) {
                        isValid = false;
                        errors.push('Please confirm your signature');
                        document.getElementById('signatureBox').style.borderColor = '#ef4444';
                        setTimeout(() => {
                            document.getElementById('signatureBox').style.borderColor = '#e5e7eb';
                        }, 2000);
                    }
                }

                if (!isValid) {
                    alert(`Please correct the following errors:\n- ${errors.join('\n- ')}`);
                    console.warn('Validation failed:', errors);
                }

                return isValid;
            } catch (err) {
                console.error('Error in validateCurrentStep:', err);
                return false;
            }
        }

        function selectLicense(type) {
            try {
                document.querySelectorAll('.license-card').forEach(card => {
                    card.classList.remove('selected');
                });
                const card = document.getElementById(type).closest('.license-card');
                card.classList.add('selected');
                document.getElementById(type).checked = true;
                console.log(`Selected license type: ${type}`);
            } catch (err) {
                console.error('Error in selectLicense:', err);
            }
        }

        function handleFileUpload(inputId, previewId) {
            try {
                const input = document.getElementById(inputId);
                const preview = document.getElementById(previewId);
                const uploadBox = input.closest('.file-upload-box');

                uploadBox.classList.add('uploading');
                setTimeout(() => {
                    if (input.files && input.files[0]) {
                        const file = input.files[0];
                        const fileSize = (file.size / 1024 / 1024).toFixed(2);

                        const maxSize = 2;
                        const allowedPhotoTypes = ['image/jpeg', 'image/jpg', 'image/png'];
                        const allowedIdTypes = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];

                        if (inputId === 'photo' && !allowedPhotoTypes.includes(file.type)) {
                            alert('Photo must be JPG or PNG.');
                            input.value = '';
                            uploadBox.classList.remove('has-file', 'uploading');
                            preview.innerHTML = '';
                            return;
                        }
                        if (inputId === 'id_proof' && !allowedIdTypes.includes(file.type)) {
                            alert('Valid ID must be JPG, PNG, or PDF.');
                            input.value = '';
                            uploadBox.classList.remove('has-file', 'uploading');
                            preview.innerHTML = '';
                            return;
                        }
                        if (file.size > maxSize * 1024 * 1024) {
                            alert(`${inputId === 'photo' ? 'Photo' : 'Valid ID'} size exceeds 2MB.`);
                            input.value = '';
                            uploadBox.classList.remove('has-file', 'uploading');
                            preview.innerHTML = '';
                            return;
                        }

                        uploadBox.classList.add('has-file');
                        uploadBox.classList.remove('uploading');
                        preview.innerHTML = `<i class="fas fa-check-circle me-2"></i>${file.name} (${fileSize} MB)`;
                        console.log(`File uploaded for ${inputId}: ${file.name}`);
                    } else {
                        uploadBox.classList.remove('has-file', 'uploading');
                        preview.innerHTML = '';
                    }
                }, 500);
            } catch (err) {
                console.error('Error in handleFileUpload:', err);
                uploadBox.classList.remove('has-file', 'uploading');
                preview.innerHTML = '';
            }
        }

        function initSignatureCanvas() {
            try {
                const canvas = document.getElementById('signatureCanvas');
                const ctx = canvas.getContext('2d');
                canvas.width = canvas.offsetWidth;
                canvas.height = 150;

                ctx.strokeStyle = '#1f2937';
                ctx.lineWidth = 2;
                ctx.lineCap = 'round';

                canvas.addEventListener('mousedown', startDrawing);
                canvas.addEventListener('mousemove', draw);
                canvas.addEventListener('mouseup', stopDrawing);
                canvas.addEventListener('mouseout', stopDrawing);

                canvas.addEventListener('touchstart', (e) => {
                    e.preventDefault();
                    startDrawing(getTouchPos(e));
                });
                canvas.addEventListener('touchmove', (e) => {
                    e.preventDefault();
                    draw(getTouchPos(e));
                });
                canvas.addEventListener('touchend', stopDrawing);

                function getTouchPos(e) {
                    const rect = canvas.getBoundingClientRect();
                    return {
                        clientX: e.touches[0].clientX - rect.left,
                        clientY: e.touches[0].clientY - rect.top
                    };
                }

                function startDrawing(e) {
                    isDrawing = true;
                    const rect = canvas.getBoundingClientRect();
                    lastX = e.clientX - rect.left;
                    lastY = e.clientY - rect.top;
                }

                function draw(e) {
                    if (!isDrawing) return;
                    const rect = canvas.getBoundingClientRect();
                    const x = e.clientX - rect.left;
                    const y = e.clientY - rect.top;

                    ctx.beginPath();
                    ctx.moveTo(lastX, lastY);
                    ctx.lineTo(x, y);
                    ctx.stroke();
                    lastX = x;
                    lastY = y;

                    document.getElementById('signatureBox').classList.add('has-signature');
                }

                function stopDrawing() {
                    isDrawing = false;
                }

                console.log('Signature canvas initialized');
            } catch (err) {
                console.error('Error in initSignatureCanvas:', err);
            }
        }

        function clearSignature() {
            try {
                const canvas = document.getElementById('signatureCanvas');
                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                document.getElementById('signatureInput').value = '';
                document.getElementById('signatureBox').classList.remove('has-signature');
                signatureConfirmed = false;
                console.log('Signature cleared');
            } catch (err) {
                console.error('Error in clearSignature:', err);
            }
        }

        function confirmSignature() {
            try {
                const canvas = document.getElementById('signatureCanvas');
                const dataUrl = canvas.toDataURL('image/png');
                document.getElementById('signatureInput').value = dataUrl;
                signatureConfirmed = true;
                document.getElementById('signatureBox').classList.add('has-signature');
                console.log('Signature confirmed');
            } catch (err) {
                console.error('Error in confirmSignature:', err);
            }
        }

        function updateReview() {
            try {
                document.getElementById('review-name').textContent = 
                    document.getElementById('full_name').value || '-';
                const dob = document.getElementById('date_of_birth').value;
                document.getElementById('review-dob').textContent = dob ? new Date(dob).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' }) : '-';
                const gender = document.getElementById('gender').value;
                document.getElementById('review-gender').textContent = 
                    gender === 'male' ? 'Male' : gender === 'female' ? 'Female' : gender === 'other' ? 'Other' : '-';
                
                const height = document.getElementById('height').value;
                document.getElementById('review-height').textContent = height ? `${parseFloat(height).toFixed(2)}m` : '-';
                
                const weight = document.getElementById('weight').value;
                document.getElementById('review-weight').textContent = weight ? `${parseFloat(weight).toFixed(1)}kg` : '-';

                document.getElementById('review-phone').textContent = 
                    document.getElementById('phone').value || '-';
                document.getElementById('review-email').textContent = 
                    document.getElementById('email').value || '-';
                document.getElementById('review-address').textContent = 
                    document.getElementById('address').value || '-';

                const licenseType = document.querySelector('input[name="license_type"]:checked');
                document.getElementById('review-license').textContent = 
                    licenseType ? (licenseType.value === 'non_professional' ? 'Non-Professional' : 'Professional') : '-';

                const photoFile = document.getElementById('photo').files[0];
                if (photoFile) {
                    document.getElementById('photo-file-preview').style.display = 'flex';
                    document.getElementById('photo-file-name').textContent = photoFile.name;
                } else {
                    document.getElementById('photo-file-preview').style.display = 'none';
                }

                const idFile = document.getElementById('id_proof').files[0];
                if (idFile) {
                    document.getElementById('id-file-preview').style.display = 'flex';
                    document.getElementById('id-file-name').textContent = idFile.name;
                } else {
                    document.getElementById('id-file-preview').style.display = 'none';
                }

                const signatureData = document.getElementById('signatureInput').value;
                if (signatureData) {
                    document.getElementById('signature-preview').style.display = 'flex';
                    document.getElementById('signature-image').src = signatureData;
                } else {
                    document.getElementById('signature-preview').style.display = 'none';
                }

                console.log('Review section updated');
            } catch (err) {
                console.error('Error in updateReview:', err);
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            try {
                updateProgress();

                const selectedLicense = document.querySelector('input[name="license_type"]:checked');
                if (selectedLicense) {
                    const card = selectedLicense.closest('.license-card');
                    if (card) card.classList.add('selected');
                }

                ['photo', 'id_proof'].forEach(id => {
                    const input = document.getElementById(id);
                    if (input.files && input.files[0]) {
                        handleFileUpload(id, `${id}-preview`);
                    }
                });

                const form = document.getElementById('applicationForm');
                const submitBtn = document.getElementById('submitBtn');
                form.addEventListener('submit', function(e) {
                    if (isSubmitting) {
                        e.preventDefault();
                        console.warn('Prevented multiple submissions');
                        return;
                    }

                    if (!validateAllSteps()) {
                        e.preventDefault();
                        console.warn('Form validation failed');
                        return;
                    }

                    isSubmitting = true;
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Submitting...';

                    setTimeout(() => {
                        isSubmitting = false;
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Application';
                    }, 2000);
                });

                document.querySelectorAll('.custom-alert').forEach(alert => {
                    setTimeout(() => {
                        alert.style.animation = 'fadeOut 0.3s ease forwards';
                        setTimeout(() => alert.remove(), 300);
                    }, 5000);
                });

                console.log('%c LicenseHub Application Form ', 'background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 10px 20px; border-radius: 5px; font-weight: bold; font-size: 14px;');
                console.log('Application form loaded successfully! 📝');
            } catch (err) {
                console.error('Error during initialization:', err);
            }
        });

        function validateAllSteps() {
            try {
                let isValid = true;
                const errors = [];

                const requiredFields = [
                    { id: 'full_name', name: 'Full Name' },
                    { id: 'date_of_birth', name: 'Date of Birth' },
                    { id: 'gender', name: 'Gender' },
                    { id: 'height', name: 'Height' },
                    { id: 'weight', name: 'Weight' },
                    { id: 'phone', name: 'Phone Number' },
                    { id: 'email', name: 'Email Address' },
                    { id: 'address', name: 'Address' }
                ];

                requiredFields.forEach(field => {
                    const input = document.getElementById(field.id);
                    if (!input.value.trim()) {
                        isValid = false;
                        errors.push(`${field.name} is required`);
                    }
                });

                const email = document.getElementById('email').value;
                if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                    isValid = false;
                    errors.push('Invalid email format');
                }

                const phone = document.getElementById('phone').value;
                if (phone && !/^\+?\d{10,15}$/.test(phone)) {
                    isValid = false;
                    errors.push('Invalid phone number format');
                }

                const height = parseFloat(document.getElementById('height').value);
                if (height && (height < 1.0 || height > 2.5)) {
                    isValid = false;
                    errors.push('Height must be between 1.0m and 2.5m');
                }

                const weight = parseFloat(document.getElementById('weight').value);
                if (weight && (weight < 30 || weight > 200)) {
                    isValid = false;
                    errors.push('Weight must be between 30kg and 200kg');
                }

                const licenseType = document.querySelector('input[name="license_type"]:checked');
                if (!licenseType) {
                    isValid = false;
                    errors.push('License type is required');
                }

                const photo = document.getElementById('photo');
                const idProof = document.getElementById('id_proof');
                if (!photo.files.length) {
                    isValid = false;
                    errors.push('2x2 Photo is required');
                }
                if (!idProof.files.length) {
                    isValid = false;
                    errors.push('Valid ID is required');
                }

                const signatureData = document.getElementById('signatureInput').value;
                if (!signatureData) {
                    isValid = false;
                    errors.push('Signature is required');
                } else if (signatureData === 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAAC0lEQVR42mNk+A8AAQABowEV3jQAAA==') {
                    isValid = false;
                    errors.push('Signature cannot be blank');
                }

                if (!isValid) {
                    alert(`Please correct the following errors:\n- ${errors.join('\n- ')}`);
                    console.warn('Full form validation failed:', errors);
                }

                return isValid;
            } catch (err) {
                console.error('Error in validateAllSteps:', err);
                return false;
            }
        }

        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeOut {
                from { opacity: 1; }
                to { opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>