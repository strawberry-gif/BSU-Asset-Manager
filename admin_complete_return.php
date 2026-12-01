<?php
include 'config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validateCSRFToken($_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Invalid request or security token.'); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id']) || !is_numeric($_POST['id'])) {
    header("Location: admin_borrowings.php?error=invalid_borrowing");
    exit();
}

$borrowing_id = (int)$_POST['id'];

$conn->begin_transaction();

try {
    // Get borrowing details - ONLY for pending_return status
    $borrowStmt = $conn->prepare("
        SELECT b.*, a.id as asset_id, a.equipment_id, a.resource_name 
        FROM borrowings b 
        JOIN assets a ON b.asset_id = a.id 
        WHERE b.id = ? AND b.status = 'pending_return'
        FOR UPDATE
    ");
    $borrowStmt->bind_param("i", $borrowing_id);
    $borrowStmt->execute();
    $borrowing = $borrowStmt->get_result()->fetch_assoc();
    $borrowStmt->close();

    if (!$borrowing) {
        throw new Exception("Borrowing record not found or already completed! Only assets marked as 'pending_return' can be completed.");
    }

    // Update borrowing record to returned
    $updateBorrow = $conn->prepare("UPDATE borrowings SET status = 'returned', actual_return_date = NOW(), returned_to_admin = NOW() WHERE id = ?");
    $updateBorrow->bind_param("i", $borrowing_id);
    $updateBorrow->execute();
    $updateBorrow->close();

    // Update request status to completed
    $updateRequest = $conn->prepare("UPDATE requests SET status = 'completed' WHERE id = ?");
    $updateRequest->bind_param("i", $borrowing['request_id']);
    $updateRequest->execute();
    $updateRequest->close();

    // Update asset status back to Available and clear assigned_to
    $updateAsset = $conn->prepare("UPDATE assets SET status = 'Available', assigned_to = NULL WHERE id = ?");
    $updateAsset->bind_param("i", $borrowing['asset_id']);
    $updateAsset->execute();
    $updateAsset->close();

    // Log transaction - FIXED: 4 parameters (iiis) lang dapat
    $logStmt = $conn->prepare("INSERT INTO transactions (asset_id, user_id, request_id, action, status_from, status_to, notes) VALUES (?, ?, ?, 'completed_return', 'pending_return', 'returned', ?)");
    // Parameters: asset_id, user_id, request_id, notes = 4 parameters
    $notes = "Return completed by admin. Asset is now available.";
    $logStmt->bind_param("iiis", $borrowing['asset_id'], $_SESSION['user_id'], $borrowing['request_id'], $notes);
    $logStmt->execute();
    $logStmt->close();

    $conn->commit();
    header("Location: admin_borrowings.php?success=Return completed! Asset is now available.");
    
} catch (Exception $e) {
    $conn->rollback();
    header("Location: admin_borrowings.php?error=" . urlencode($e->getMessage()));
}
exit();
?>