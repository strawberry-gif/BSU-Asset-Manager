<?php
include 'config.php';
requireStaff();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validateCSRFToken($_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Invalid request or security token.'); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id']) || !is_numeric($_POST['id'])) {
    header("Location: staff_notifications.php?error=Invalid request");
    exit();
}

$notif_id = (int)$_POST['id'];

// Verify ownership bago mag-delete
$checkStmt = $conn->prepare("SELECT id FROM notifications WHERE id = ? AND user_id = ?");
$checkStmt->bind_param("ii", $notif_id, $_SESSION['user_id']);
$checkStmt->execute();
$result = $checkStmt->get_result();

if ($result->num_rows === 0) {
    header("Location: staff_notifications.php?error=Notification not found or you don't have permission");
    exit();
}
$checkStmt->close();

// Delete
$deleteStmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
$deleteStmt->bind_param("ii", $notif_id, $_SESSION['user_id']);

if ($deleteStmt->execute()) {
    header("Location: staff_notifications.php?success=Notification deleted successfully");
} else {
    header("Location: staff_notifications.php?error=Failed to delete notification");
}
$deleteStmt->close();
exit();
?>