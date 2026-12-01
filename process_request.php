<?php
include 'config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'], $_POST['action'])) {
    header("Location: admin_requests.php?error=invalid_request");
    exit();
}

if (!validateCSRFToken($_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Invalid security token.'); }
$request_id = (int)$_POST['id'];
$action = $_POST['action'];

if (!in_array($action, ['approve', 'reject'])) {
    header("Location: admin_requests.php?error=invalid_action");
    exit();
}

$conn->begin_transaction();

try {
    // Get request details with requester name
    $reqStmt = $conn->prepare("
        SELECT r.*, a.status as asset_status, a.equipment_id, a.resource_name, u.full_name as requester_name 
        FROM requests r 
        JOIN assets a ON r.asset_id = a.id 
        JOIN users u ON r.requester_id = u.id
        WHERE r.id = ?
        FOR UPDATE
    ");
    $reqStmt->bind_param("i", $request_id);
    $reqStmt->execute();
    $request = $reqStmt->get_result()->fetch_assoc();
    $reqStmt->close();

    if (!$request) {
        throw new Exception("Request not found!");
    }

    if ($request['status'] !== 'pending') {
        throw new Exception("This request has already been processed!");
    }

    if ($action === 'approve') {
        // Check if asset is still available
        if ($request['asset_status'] !== 'Available') {
            throw new Exception("Asset is no longer available! Current status: " . $request['asset_status']);
        }

        // Update request status to approved
        $updateReq = $conn->prepare("UPDATE requests SET status = 'approved', approved_by = ?, approved_at = NOW() WHERE id = ?");
        $updateReq->bind_param("ii", $_SESSION['user_id'], $request_id);
        $updateReq->execute();
        $updateReq->close();

        // Update asset status to Reserved (not In-Use)
        $updateAsset = $conn->prepare("UPDATE assets SET status = 'Reserved', assigned_to = ? WHERE id = ?");
        $assigned_to = $request['requester_name'];
        $updateAsset->bind_param("si", $assigned_to, $request['asset_id']);
        $updateAsset->execute();
        
        if ($updateAsset->affected_rows === 0) {
            throw new Exception("Failed to update asset status.");
        }
        $updateAsset->close();

        // Create borrowing record with status 'reserved'
        $borrowStmt = $conn->prepare("INSERT INTO borrowings (request_id, asset_id, borrower_id, expected_return_date, status) VALUES (?, ?, ?, ?, 'reserved')");
        $borrowStmt->bind_param("iiis", $request_id, $request['asset_id'], $request['requester_id'], $request['expected_return_date']);
        $borrowStmt->execute();
        $borrowStmt->close();

        // Log transaction
        $logStmt = $conn->prepare("INSERT INTO transactions (asset_id, user_id, request_id, action, status_from, status_to, notes) VALUES (?, ?, ?, 'approved', 'Available', 'Reserved', ?)");
        $notes = "Request approved. Asset reserved for " . $assigned_to;
        $logStmt->bind_param("iiis", $request['asset_id'], $_SESSION['user_id'], $request_id, $notes);
        $logStmt->execute();
        $logStmt->close();

        $conn->commit();
        header("Location: admin_requests.php?success=" . urlencode("Request approved! Asset reserved for " . $assigned_to));
        
    } elseif ($action === 'reject') {
        // Update request status to rejected
        $updateReq = $conn->prepare("UPDATE requests SET status = 'rejected', approved_by = ?, approved_at = NOW() WHERE id = ?");
        $updateReq->bind_param("ii", $_SESSION['user_id'], $request_id);
        $updateReq->execute();
        $updateReq->close();

        // Log transaction
        $logStmt = $conn->prepare("INSERT INTO transactions (asset_id, user_id, request_id, action, notes) VALUES (?, ?, ?, 'rejected', ?)");
        $notes = "Request rejected by admin.";
        $logStmt->bind_param("iiis", $request['asset_id'], $_SESSION['user_id'], $request_id, $notes);
        $logStmt->execute();
        $logStmt->close();

        $conn->commit();
        header("Location: admin_requests.php?success=Request rejected!");
    }
    
} catch (Exception $e) {
    $conn->rollback();
    header("Location: admin_requests.php?error=" . urlencode($e->getMessage()));
}
exit();
?>