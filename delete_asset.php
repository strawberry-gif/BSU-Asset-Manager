<?php
include 'config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validateCSRFToken($_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Invalid request or security token.'); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id']) || !is_numeric($_POST['id'])) {
    header("Location: admin_assets.php?error=invalid_id");
    exit();
}

$asset_id = (int)$_POST['id'];

$checkStmt = $conn->prepare("SELECT id, equipment_id, resource_name, status FROM assets WHERE id = ?");
$checkStmt->bind_param("i", $asset_id);
$checkStmt->execute();
$result = $checkStmt->get_result();

if ($result->num_rows === 0) {
    header("Location: admin_assets.php?error=not_found");
    exit();
}

$asset = $result->fetch_assoc();
$checkStmt->close();

// Disable deletion for both In-Use and Reserved
if (in_array($asset['status'], ['In-Use', 'Reserved'])) {
    header("Location: admin_assets.php?error=Cannot delete asset while it is " . $asset['status'] . "! Please wait for it to be returned or claimed.");
    exit();
}

$conn->begin_transaction();

try {
    $delBorrow = $conn->prepare("DELETE FROM borrowings WHERE asset_id = ?");
    $delBorrow->bind_param("i", $asset_id);
    $delBorrow->execute();
    $delBorrow->close();

    $delRequests = $conn->prepare("DELETE FROM requests WHERE asset_id = ?");
    $delRequests->bind_param("i", $asset_id);
    $delRequests->execute();
    $delRequests->close();

    $delTrans = $conn->prepare("DELETE FROM transactions WHERE asset_id = ?");
    $delTrans->bind_param("i", $asset_id);
    $delTrans->execute();
    $delTrans->close();

    $delAsset = $conn->prepare("DELETE FROM assets WHERE id = ?");
    $delAsset->bind_param("i", $asset_id);
    $delAsset->execute();
    $delAsset->close();

    $conn->commit();
    header("Location: admin_assets.php?success=Asset deleted successfully!");

} catch (Exception $e) {
    $conn->rollback();
    header("Location: admin_assets.php?error=delete_failed");
}
exit();
?>