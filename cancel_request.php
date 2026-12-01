<?php
include 'config.php';
requireStaff();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validateCSRFToken($_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Invalid request or security token.'); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id']) || !is_numeric($_POST['id'])) {
    header("Location: staff_requests.php?error=Invalid request");
    exit();
}

$request_id = (int)$_POST['id'];

$conn->begin_transaction();

$stmt = $conn->prepare("
    SELECT r.*, a.id as asset_id 
    FROM requests r
    JOIN assets a ON r.asset_id = a.id
    WHERE r.id = ? AND r.requester_id = ? AND r.status = 'pending'
    FOR UPDATE
");
$stmt->bind_param("ii", $request_id, $_SESSION['user_id']);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$request) {
    $conn->rollback();
    header("Location: staff_requests.php?error=Cannot cancel this request (not found or already processed)");
    exit();
}

try {
    $update = $conn->prepare("UPDATE requests SET status = 'cancelled' WHERE id = ?");
    $update->bind_param("i", $request_id);
    $update->execute();
    $update->close();

    $log = $conn->prepare("INSERT INTO transactions (asset_id, user_id, request_id, action, notes) VALUES (?, ?, ?, 'cancelled', ?)");
    $notes = "Request cancelled by staff before approval.";
    $log->bind_param("iiis", $request['asset_id'], $_SESSION['user_id'], $request_id, $notes);
    $log->execute();
    $log->close();

    $conn->commit();
    header("Location: staff_requests.php?success=Request cancelled successfully");
} catch (Exception $e) {
    $conn->rollback();
    header("Location: staff_requests.php?error=Failed to cancel request");
}
exit();
?>