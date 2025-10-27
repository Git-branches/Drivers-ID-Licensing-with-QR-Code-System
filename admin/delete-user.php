<?php
require_once '../config/database.php';
requireLogin();
requireAdmin();

// Check if user ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = 'No user ID provided.';
    header('Location: users.php');
    exit();
}

$user_id = (int)$_GET['id'];

// Prevent self-deletion
if ($user_id === $_SESSION['user_id']) {
    $_SESSION['error'] = 'You cannot delete your own account.';
    header('Location: users.php');
    exit();
}

// Fetch user to check if exists and get details
$stmt = $conn->prepare("SELECT id, username FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    $_SESSION['error'] = 'User not found.';
    header('Location: users.php');
    exit();
}

// Begin transaction
$conn->begin_transaction();

// Delete user's applications first
$stmt = $conn->prepare("DELETE FROM applications WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
if (!$stmt->execute()) {
    $conn->rollback();
    $_SESSION['error'] = 'Failed to delete user applications.';
    header('Location: users.php');
    exit();
}
$stmt->close();

// Delete user
$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
if ($stmt->execute()) {
    $conn->commit();
    $_SESSION['success'] = 'User "' . htmlspecialchars($user['username']) . '" and their applications have been deleted successfully.';
} else {
    $conn->rollback();
    $_SESSION['error'] = 'Failed to delete user.';
}
$stmt->close();

// Redirect back to users page
header('Location: users.php');
exit();
?>