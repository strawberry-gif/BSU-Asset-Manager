<?php
include 'config.php';
requireStaff();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validateCSRFToken($_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Invalid request or security token.'); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id']) || !is_numeric($_POST['id'])) {
    header("Location: staff_borrowings.php?error=Invalid request");
    exit();
}

$borrowing_id = (int)$_POST['id'];

$conn->begin_transaction();

// Verify that this borrowing belongs to the staff and is still 'reserved'
$checkStmt = $conn->prepare("
    SELECT b.*, a.id as asset_id, a.equipment_id, a.resource_name
    FROM borrowings b
    JOIN assets a ON b.asset_id = a.id
    WHERE b.id = ? AND b.borrower_id = ? AND b.status = 'reserved'
    FOR UPDATE
");
$checkStmt->bind_param("ii", $borrowing_id, $_SESSION['user_id']);
$checkStmt->execute();
$borrowing = $checkStmt->get_result()->fetch_assoc();
$checkStmt->close();

if (!$borrowing) {
    $conn->rollback();
    header("Location: staff_borrowings.php?error=Reservation not found or already claimed");
    exit();
}

try {
    // Update borrowing status to 'borrowed'
    $updateBorrow = $conn->prepare("UPDATE borrowings SET status = 'borrowed', borrowed_at = NOW() WHERE id = ?");
    $updateBorrow->bind_param("i", $borrowing_id);
    $updateBorrow->execute();
    $updateBorrow->close();

    // Update asset status to 'In-Use'
    $updateAsset = $conn->prepare("UPDATE assets SET status = 'In-Use' WHERE id = ?");
    $updateAsset->bind_param("i", $borrowing['asset_id']);
    $updateAsset->execute();
    $updateAsset->close();

    // Log transaction
    $logStmt = $conn->prepare("INSERT INTO transactions (asset_id, user_id, request_id, action, status_from, status_to, notes) VALUES (?, ?, ?, 'start_use', 'Reserved', 'In-Use', ?)");
    $notes = "Staff claimed the reserved asset and started using it.";
    $logStmt->bind_param("iiis", $borrowing['asset_id'], $_SESSION['user_id'], $borrowing['request_id'], $notes);
    $logStmt->execute();
    $logStmt->close();

    $conn->commit();

    header("Location: staff_borrowings.php?success=Asset claimed successfully! Status is now In-Use.");
    
} catch (Exception $e) {
    $conn->rollback();
    header("Location: staff_borrowings.php?error=Failed to claim asset: " . urlencode($e->getMessage()));
}
exit();
?>