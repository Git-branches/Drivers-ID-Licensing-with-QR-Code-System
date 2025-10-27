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

// Validate violation
if ($violation_id <= 0) {
    $_SESSION['error'] = "Invalid violation ID.";
    header("Location: violations.php");
    exit();
}

// Check if violation exists and belongs to the user
$stmt = $conn->prepare("SELECT status, fine_amount FROM violations WHERE id = ? AND user_id = ?");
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

if (!$violation) {
    $_SESSION['error'] = "Violation not found or you do not have permission to pay it.";
    header("Location: violations.php");
    exit();
}

if ($violation['status'] !== 'pending') {
    $_SESSION['error'] = "This violation cannot be paid as it is already " . $violation['status'] . ".";
    header("Location: violations.php");
    exit();
}

// Simulate payment processing (replace with actual payment gateway logic if needed)
$payment_successful = true; // Simulated success

if ($payment_successful) {
    // Update violation status to paid
    $update_stmt = $conn->prepare("UPDATE violations SET status = 'paid' WHERE id = ? AND user_id = ?");
    if ($update_stmt === false) {
        $_SESSION['error'] = "Failed to prepare update query: " . $conn->error;
        header("Location: violations.php");
        exit();
    }

    $update_stmt->bind_param("ii", $violation_id, $user_id);
    if ($update_stmt->execute()) {
        $_SESSION['success'] = "Violation fine of $" . number_format($violation['fine_amount'], 2) . " paid successfully.";
    } else {
        $_SESSION['error'] = "Failed to update violation status: " . $update_stmt->error;
    }
    $update_stmt->close();
} else {
    $_SESSION['error'] = "Payment processing failed. Please try again.";
}

header("Location: violations.php");
exit();
?>