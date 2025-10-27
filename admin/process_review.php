<?php
require_once '../config/database.php';
requireLogin();
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit();
}

$application_id = $_POST['application_id'] ?? 0;
$status = $_POST['status'] ?? '';
$admin_notes = $_POST['admin_notes'] ?? '';

// Validate input
if (!in_array($status, ['approved', 'rejected'])) {
    $_SESSION['error'] = 'Invalid status selected.';
    header('Location: view_applications.php?id=' . $application_id);
    exit();
}

// Get application details
$stmt = $conn->prepare("SELECT * FROM applications WHERE id = ?");
$stmt->bind_param("i", $application_id);
$stmt->execute();
$application = $stmt->get_result()->fetch_assoc();

if (!$application) {
    $_SESSION['error'] = 'Application not found.';
    header('Location: applications.php');
    exit();
}

if ($application['status'] !== 'pending') {
    $_SESSION['error'] = 'This application has already been processed.';
    header('Location: view_applications.php?id=' . $application_id);
    exit();
}

// Update application status
$stmt = $conn->prepare("UPDATE applications SET status = ?, admin_notes = ?, processed_by = ? WHERE id = ?");
$stmt->bind_param("ssii", $status, $admin_notes, $_SESSION['user_id'], $application_id);

if ($stmt->execute()) {
    $_SESSION['success'] = 'Application has been ' . $status . ' successfully.';
    
    // Optional: Send email notification to user (you can implement this)
    // sendApplicationStatusEmail($application['user_id'], $status);
    
} else {
    $_SESSION['error'] = 'Failed to update application status.';
}

header('Location: view_applications.php?id=' . $application_id);
exit();
?>