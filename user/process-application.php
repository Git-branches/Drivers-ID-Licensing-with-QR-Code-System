<?php
require_once '../config/database.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $license_type = $_POST['license_type'] ?? '';
    $full_name = $_POST['full_name'] ?? '';
    $dob = $_POST['dob'] ?? '';
    $address = $_POST['address'] ?? '';
    $document = $_FILES['document'] ?? null;

    // Validate inputs
    $errors = [];
    if (empty($license_type) || !in_array($license_type, ['driver', 'business', 'professional'])) {
        $errors[] = "Invalid license type";
    }
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    if (empty($dob) || !strtotime($dob)) {
        $errors[] = "Valid date of birth is required";
    }
    if (empty($address)) {
        $errors[] = "Address is required";
    }

    // Handle file upload
    $document_path = null;
    if ($document && $document['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/';
        $document_path = $upload_dir . time() . '_' . basename($document['name']);
        if (!move_uploaded_file($document['tmp_name'], $document_path)) {
            $errors[] = "Failed to upload document";
        }
    } else {
        $errors[] = "Document upload is required";
    }

    if (empty($errors)) {
        // Insert application into database
        $stmt = $conn->prepare("INSERT INTO applications (user_id, license_type, full_name, dob, address, document_path, status, submitted_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
        $stmt->bind_param("isssss", $user_id, $license_type, $full_name, $dob, $address, $document_path);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Application submitted successfully!";
            header("Location: dashboard.php");
            exit();
        } else {
            $errors[] = "Failed to submit application. Please try again.";
        }
        $stmt->close();
    }

    // Store errors in session and redirect back to form
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        header("Location: apply.php");
        exit();
    }
} else {
    header("Location: apply.php");
    exit();
}
?>