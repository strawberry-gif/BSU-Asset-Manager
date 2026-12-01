<?php
include 'config.php';
requireAdmin();

// ========== OVERDUE CHECKER ==========
$notifications_sent = 0;

$overdue_query = "
    SELECT b.id as borrowing_id, b.asset_id, b.borrower_id, b.expected_return_date,
           a.equipment_id, a.resource_name,
           u.full_name as staff_name
    FROM borrowings b
    JOIN assets a ON b.asset_id = a.id
    JOIN users u ON b.borrower_id = u.id
    WHERE b.status = 'borrowed' 
      AND b.expected_return_date < CURDATE()
      AND (b.overdue_notified = 0 OR b.overdue_notified IS NULL)
";

$overdue_result = $conn->query($overdue_query);

if ($overdue_result && $overdue_result->num_rows > 0) {
    while ($row = $overdue_result->fetch_assoc()) {
        $expected = new DateTime($row['expected_return_date']);
        $today = new DateTime();
        $diff = $today->diff($expected);
        $overdue_days = $diff->days;
        
        $message = "🔴 OVERDUE ASSET REMINDER 🔴\n\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        $message .= "📦 Asset ID:    {$row['equipment_id']}\n";
        $message .= "📝 Asset Name:  {$row['resource_name']}\n";
        $message .= "📅 Due Date:    " . date('F j, Y', strtotime($row['expected_return_date'])) . "\n";
        $message .= "⏱️  Overdue by:  {$overdue_days} day(s)\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        $message .= "⚠️  IMPORTANT: This asset is now OVERDUE.\n";
        $message .= "📌 Please return it to the property custodian immediately.\n";
        $message .= "💡 For extension requests, please contact the administrator.\n\n";
        $message .= "Thank you for your cooperation.\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━";
        
        $insert = $conn->prepare("
            INSERT INTO notifications (user_id, borrowing_id, message, type, created_at)
            VALUES (?, ?, ?, 'overdue', NOW())
        ");
        $insert->bind_param("iis", $row['borrower_id'], $row['borrowing_id'], $message);
        $insert->execute();
        $insert->close();
        
        $update = $conn->prepare("UPDATE borrowings SET overdue_notified = 1 WHERE id = ?");
        $update->bind_param("i", $row['borrowing_id']);
        $update->execute();
        $update->close();
        
        $notifications_sent++;
    }
}

if ($notifications_sent > 0) {
    $notification_text = ($notifications_sent == 1) ? "notification" : "notifications";
    $_SESSION['info_msg'] = "🔔 $notifications_sent overdue $notification_text sent to staff.";
}

// Get statistics for admin dashboard
$stats = [
    'total_assets' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM assets"))['total'] ?? 0,
    'available' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM assets WHERE status='Available'"))['total'] ?? 0,
    'in_use' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM assets WHERE status='In-Use'"))['total'] ?? 0,
    'maintenance' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM assets WHERE status='Under Maintenance'"))['total'] ?? 0,
    'reserved' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM assets WHERE status='Reserved'"))['total'] ?? 0,
    'pending_requests' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM requests WHERE status='pending'"))['total'] ?? 0,
    'approved_requests' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM requests WHERE status='approved'"))['total'] ?? 0,
    'active_borrowings' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM borrowings WHERE status='borrowed'"))['total'] ?? 0,
    'pending_returns' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM borrowings WHERE status='pending_return'"))['total'] ?? 0,
    'overdue' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM borrowings WHERE status='borrowed' AND expected_return_date < CURDATE()"))['total'] ?? 0
];

// Get pending requests
$pendingRequests = $conn->query("
    SELECT r.*, a.equipment_id, a.resource_name, u.full_name as requester_name
    FROM requests r
    JOIN assets a ON r.asset_id = a.id
    JOIN users u ON r.requester_id = u.id
    WHERE r.status = 'pending'
    ORDER BY r.request_date ASC
    LIMIT 5
");

// Get active borrowings
$activeBorrowings = $conn->query("
    SELECT b.*, a.equipment_id, a.resource_name, u.full_name as borrower_name,
           r.expected_return_date as request_return_date
    FROM borrowings b
    JOIN assets a ON b.asset_id = a.id
    JOIN users u ON b.borrower_id = u.id
    JOIN requests r ON b.request_id = r.id
    WHERE b.status = 'borrowed'
    ORDER BY b.expected_return_date ASC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - BSU Asset Manager</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }

:root {
    --primary: #7f1d1d; --primary-light: #991b1b; --primary-dark: #450a0a;
    --accent: #dc2626; --success: #16a34a; --warning: #d97706; --info: #2563eb;
    --purple: #8b5cf6;
    --sidebar-bg: #450a0a; --card-bg: #ffffff; --border: #fecaca;
    --text-dark: #1a1a1a; --text-muted: #78716c;
}

body { display: flex; min-height: 100vh; background: linear-gradient(135deg, #fef2f2 0%, #ffffff 100%); }

/* SIDEBAR */
.sidebar {
    width: 260px; background: var(--sidebar-bg); color: white; padding: 0;
    display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 100;
    box-shadow: 4px 0 24px rgba(69, 10, 10, 0.3);
}
.sidebar-header { padding: 28px 24px; background: rgba(0,0,0,0.2); border-bottom: 1px solid rgba(255,255,255,0.1); }
.sidebar-header h2 { font-size: 20px; font-weight: 700; display: flex; align-items: center; gap: 12px; letter-spacing: 0.5px; }
.sidebar-header h2 i { color: #fca5a5; font-size: 24px; }
.nav-menu { padding: 20px 0; flex: 1; }
.nav-item { display: flex; align-items: center; gap: 14px; padding: 14px 24px; color: #fca5a5; text-decoration: none; transition: all 0.3s ease; border-left: 4px solid transparent; font-weight: 500; }
.nav-item:hover { background: rgba(127, 29, 29, 0.6); color: white; border-left-color: #fca5a5; padding-left: 28px; }
.nav-item.active { background: rgba(127, 29, 29, 0.8); color: white; border-left-color: #fca5a5; }
.nav-item i { width: 24px; text-align: center; }
.sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); font-size: 11px; color: #fca5a5; text-align: center; }

.main { flex: 1; margin-left: 260px; padding: 32px; max-width: calc(100% - 260px); }

/* HEADER */
.header {
    background: var(--card-bg); padding: 24px 32px; border-radius: 16px; margin-bottom: 32px;
    box-shadow: 0 4px 20px rgba(69, 10, 10, 0.08); display: flex; justify-content: space-between;
    align-items: center; border: 1px solid var(--border); position: relative;
}
.header::before { content: ''; position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: linear-gradient(to bottom, var(--accent), var(--primary)); }
.header-title h3 { font-size: 26px; font-weight: 700; color: var(--primary-dark); margin-bottom: 6px; }
.header-title p { color: var(--text-muted); font-size: 14px; }
.user-badge { display: flex; align-items: center; gap: 14px; background: linear-gradient(135deg, #fef2f2, #ffffff); padding: 10px 20px; border-radius: 50px; border: 2px solid var(--border); }
.user-avatar { width: 40px; height: 40px; background: linear-gradient(135deg, var(--primary), var(--accent)); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
.user-info span { display: block; font-size: 14px; font-weight: 600; color: var(--primary-dark); }
.user-info small { font-size: 11px; color: var(--text-muted); }

/* ALERT STYLES */
.alert { padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; animation: slideDown 0.3s ease; }
.alert-success { background: #dcfce7; color: #15803d; border-left: 4px solid #16a34a; }
.alert-error { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }
.alert-info { background: #e0f2fe; color: #0369a1; border-left: 4px solid #0ea5e9; }
@keyframes slideDown { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }

/* STATS GRID */
.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 32px; }
.stat-card {
    background: var(--card-bg); padding: 20px; border-radius: 16px; border: 1px solid var(--border);
    transition: all 0.3s ease; position: relative; overflow: hidden;
}
.stat-card:hover { transform: translateY(-4px); box-shadow: 0 12px 32px rgba(69, 10, 10, 0.12); }
.stat-card::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 4px; }
.stat-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
.stat-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px; }
.stat-label { font-size: 12px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; }
.stat-value { font-size: 28px; font-weight: 800; color: var(--primary-dark); line-height: 1; }

.stat-card.total-assets::before { background: linear-gradient(to right, #7f1d1d, #dc2626); }
.stat-card.total-assets .stat-icon { background: rgba(127, 29, 29, 0.1); color: #7f1d1d; }
.stat-card.available::before { background: linear-gradient(to right, #16a34a, #22c55e); }
.stat-card.available .stat-icon { background: rgba(22, 163, 74, 0.1); color: #16a34a; }
.stat-card.in-use::before { background: linear-gradient(to right, #2563eb, #3b82f6); }
.stat-card.in-use .stat-icon { background: rgba(37, 99, 235, 0.1); color: #2563eb; }
.stat-card.maintenance::before { background: linear-gradient(to right, #d97706, #f59e0b); }
.stat-card.maintenance .stat-icon { background: rgba(217, 119, 6, 0.1); color: #d97706; }
.stat-card.reserved::before { background: linear-gradient(to right, #8b5cf6, #a78bfa); }
.stat-card.reserved .stat-icon { background: rgba(139, 92, 246, 0.1); color: #7c3aed; }
.stat-card.pending-requests::before { background: linear-gradient(to right, #d97706, #f59e0b); }
.stat-card.pending-requests .stat-icon { background: rgba(217, 119, 6, 0.1); color: #d97706; }
.stat-card.approved-requests::before { background: linear-gradient(to right, #16a34a, #22c55e); }
.stat-card.approved-requests .stat-icon { background: rgba(22, 163, 74, 0.1); color: #16a34a; }
.stat-card.active-borrowings::before { background: linear-gradient(to right, #2563eb, #3b82f6); }
.stat-card.active-borrowings .stat-icon { background: rgba(37, 99, 235, 0.1); color: #2563eb; }
.stat-card.pending-returns::before { background: linear-gradient(to right, #d97706, #f59e0b); }
.stat-card.pending-returns .stat-icon { background: rgba(217, 119, 6, 0.1); color: #d97706; }
.stat-card.overdue::before { background: linear-gradient(to right, #dc2626, #ef4444); }
.stat-card.overdue .stat-icon { background: rgba(220, 38, 38, 0.1); color: #dc2626; }

/* SECTIONS */
.section { background: var(--card-bg); border-radius: 16px; border: 1px solid var(--border); overflow: hidden; margin-bottom: 32px; }
.section-header { padding: 20px 24px; border-bottom: 2px solid var(--border); display: flex; justify-content: space-between; align-items: center; background: linear-gradient(to right, rgba(254, 242, 242, 0.5), transparent); }
.section-title { font-size: 16px; font-weight: 700; display: flex; align-items: center; gap: 10px; color: var(--primary-dark); }

/* TABLE */
.table-container { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th { padding: 14px 20px; text-align: left; font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--primary); border-bottom: 1px solid var(--border); background: #fef2f2; }
td { padding: 14px 20px; border-bottom: 1px solid #fee2e2; font-size: 13px; }
tbody tr:hover { background: rgba(254, 242, 242, 0.5); }

/* STATUS BADGES */
.status-badge { 
    display: inline-flex; 
    align-items: center; 
    gap: 6px; 
    padding: 4px 12px; 
    border-radius: 20px; 
    font-size: 11px; 
    font-weight: 600; 
    animation: glow 3s ease-in-out infinite;
}
.status-pending { background: rgba(217, 119, 6, 0.1); color: #b45309; }
.status-approved { background: rgba(22, 163, 74, 0.1); color: #15803d; }
.status-borrowed { background: rgba(37, 99, 235, 0.1); color: #1d4ed8; }
.status-pending-return { background: rgba(217, 119, 6, 0.1); color: #b45309; }
.status-overdue { background: rgba(220, 38, 38, 0.1); color: #991b1b; }
.status-completed { background: rgba(139, 92, 246, 0.1); color: #6d28d9; }
.status-reserved { background: rgba(139, 92, 246, 0.1); color: #7c3aed; }

/* BUTTONS */
.btn-sm { 
    padding: 5px 12px; 
    border-radius: 6px; 
    text-decoration: none; 
    font-size: 11px; 
    font-weight: 600; 
    display: inline-flex; 
    align-items: center; 
    gap: 4px; 
    transition: all 0.3s ease;
    cursor: pointer;
    border: none;
}
.btn-primary { background: linear-gradient(135deg, #7f1d1d, #dc2626); color: white; }
.btn-primary:hover { transform: translateY(-2px); filter: brightness(1.05); box-shadow: 0 4px 12px rgba(127, 29, 29, 0.3); }
.btn-success { background: linear-gradient(135deg, #16a34a, #22c55e); color: white; }
.btn-success:hover { transform: translateY(-2px); filter: brightness(1.05); }
.btn-danger { background: linear-gradient(135deg, #dc2626, #991b1b); color: white; }
.btn-danger:hover { transform: translateY(-2px); filter: brightness(1.05); }

/* EMPTY STATE */
.empty-state { text-align: center; padding: 60px; color: var(--text-muted); }
.empty-state i { font-size: 48px; margin-bottom: 16px; opacity: 0.3; }
.empty-state p { font-size: 16px; margin-bottom: 8px; }
.empty-state small { font-size: 12px; }

/* ===== ANIMATIONS & EFFECTS ===== */
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}
@keyframes glow {
    0%, 100% { box-shadow: 0 0 5px rgba(127, 29, 29, 0.3); }
    50% { box-shadow: 0 0 15px rgba(127, 29, 29, 0.5), 0 0 25px rgba(220, 38, 38, 0.2); }
}
@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-6px); }
}
@keyframes spinSlow {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
@keyframes bounceIn {
    0% { transform: scale(0.3); opacity: 0; }
    50% { transform: scale(1.05); }
    70% { transform: scale(0.9); }
    100% { transform: scale(1); opacity: 1; }
}
@keyframes countUp {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Particle background effect */
.particles {
    position: fixed; top: 0; left: 0; width: 100%; height: 100%;
    pointer-events: none; z-index: 0; overflow: hidden;
}
.particle {
    position: absolute; width: 6px; height: 6px;
    background: rgba(127, 29, 29, 0.08); border-radius: 50%;
    animation: float 6s ease-in-out infinite;
}

.nav-item {
    position: relative; overflow: hidden;
}
.nav-item::after {
    content: ''; position: absolute; bottom: 0; left: 0;
    width: 0; height: 2px; background: linear-gradient(90deg, #fca5a5, #dc2626);
    transition: width 0.3s ease;
}
.nav-item:hover::after { width: 100%; }

.stat-card, .asset-card, .section, .content-card, .form-card {
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.stat-card:hover, .asset-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(69, 10, 10, 0.15);
}

.btn-sm, .submit-btn, .request-btn {
    position: relative; overflow: hidden;
}
.btn-sm::before, .submit-btn::before {
    content: ''; position: absolute; top: 50%; left: 50%;
    width: 0; height: 0; border-radius: 50%;
    background: rgba(255,255,255,0.3);
    transform: translate(-50%, -50%);
    transition: width 0.6s, height 0.6s;
}
.btn-sm:active::before, .submit-btn:active::before {
    width: 300px; height: 300px;
}

tbody tr {
    animation: fadeInUp 0.4s ease backwards;
}
tbody tr:nth-child(1) { animation-delay: 0.05s; }
tbody tr:nth-child(2) { animation-delay: 0.1s; }
tbody tr:nth-child(3) { animation-delay: 0.15s; }
tbody tr:nth-child(4) { animation-delay: 0.2s; }
tbody tr:nth-child(5) { animation-delay: 0.25s; }
tbody tr:nth-child(6) { animation-delay: 0.3s; }

.status-badge {
    animation: glow 3s ease-in-out infinite;
}

.stat-icon i, .form-icon i {
    animation: float 3s ease-in-out infinite;
}

.sidebar-header h2 i {
    transition: transform 0.5s ease;
}
.sidebar-header:hover h2 i {
    animation: spinSlow 2s linear infinite;
}

.header-title h3 {
    background: linear-gradient(135deg, var(--primary-dark), var(--accent));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

::-webkit-scrollbar { width: 8px; height: 8px; }
::-webkit-scrollbar-track { background: #fef2f2; }
::-webkit-scrollbar-thumb { background: linear-gradient(var(--primary), var(--accent)); border-radius: 4px; }
::-webkit-scrollbar-thumb:hover { background: var(--primary-dark); }

.main {
    animation: fadeInUp 0.5s ease;
}

.alert {
    animation: bounceIn 0.5s ease;
}

/* Scroll reveal */
.reveal {
    opacity: 0;
    transform: translateY(30px);
    transition: all 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.reveal.active {
    opacity: 1;
    transform: translateY(0);
}
.reveal-left {
    opacity: 0;
    transform: translateX(-30px);
    transition: all 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.reveal-left.active {
    opacity: 1;
    transform: translateX(0);
}
.delay-1 { transition-delay: 0.1s; }
.delay-2 { transition-delay: 0.2s; }
.delay-3 { transition-delay: 0.3s; }
.delay-4 { transition-delay: 0.4s; }
.delay-5 { transition-delay: 0.5s; }

@media (max-width: 1024px) { .sidebar { transform: translateX(-100%); } .main { margin-left: 0; max-width: 100%; } }
@media (max-width: 640px) { .main { padding: 20px; } .header { flex-direction: column; gap: 16px; text-align: center; } }
</style>
</head>
<body>

<!-- Particle Background -->
<div class="particles" id="particlesContainer"></div>

<div class="sidebar">
    <div class="sidebar-header"><h2><i class="fas fa-cube"></i> ASSET MANAGER</h2></div>
    <div class="nav-menu">
        <a href="admin_dashboard.php" class="nav-item active"><i class="fas fa-chart-pie"></i><span>Dashboard</span></a>
        <a href="admin_assets.php" class="nav-item"><i class="fas fa-boxes"></i><span>Manage Assets</span></a>
        <a href="admin_requests.php" class="nav-item"><i class="fas fa-clipboard-list"></i><span>Requests</span></a>
        <a href="admin_borrowings.php" class="nav-item"><i class="fas fa-hand-holding"></i><span>Borrowings</span></a>
        <a href="transactions.php" class="nav-item"><i class="fas fa-history"></i><span>Logs</span></a>
        <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>
    <div class="sidebar-footer">Admin Panel v2.0</div>
</div>

<div class="main">
    <div class="header reveal">
        <div class="header-title">
            <h3>Admin Dashboard</h3>
            <p>Manage asset requests and approvals</p>
        </div>
        <div class="user-badge">
            <div class="user-avatar"><i class="fas fa-user-shield"></i></div>
            <div class="user-info">
                <span><?= e($_SESSION['full_name'] ?? 'Admin') ?></span>
                <small>System Administrator</small>
            </div>
        </div>
    </div>

    <?php if (isset($_SESSION['info_msg'])): ?>
        <div class="alert alert-info"><i class="fas fa-bell"></i> <?= e($_SESSION['info_msg']) ?></div>
        <?php unset($_SESSION['info_msg']); ?>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card total-assets reveal-left delay-1">
            <div class="stat-header">
                <div><div class="stat-label">Total Assets</div><div class="stat-value"><?= $stats['total_assets'] ?></div></div>
                <div class="stat-icon"><i class="fas fa-server"></i></div>
            </div>
        </div>
        <div class="stat-card available reveal-left delay-2">
            <div class="stat-header">
                <div><div class="stat-label">Available</div><div class="stat-value"><?= $stats['available'] ?></div></div>
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="stat-card in-use reveal-left delay-3">
            <div class="stat-header">
                <div><div class="stat-label">In Use</div><div class="stat-value"><?= $stats['in_use'] ?></div></div>
                <div class="stat-icon"><i class="fas fa-hand-holding"></i></div>
            </div>
        </div>
        <div class="stat-card maintenance reveal-left delay-4">
            <div class="stat-header">
                <div><div class="stat-label">Maintenance</div><div class="stat-value"><?= $stats['maintenance'] ?></div></div>
                <div class="stat-icon"><i class="fas fa-tools"></i></div>
            </div>
        </div>
        <div class="stat-card reserved reveal-left delay-5">
            <div class="stat-header">
                <div><div class="stat-label">Reserved</div><div class="stat-value"><?= $stats['reserved'] ?></div></div>
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
            </div>
        </div>
        <div class="stat-card pending-requests reveal-left delay-1">
            <div class="stat-header">
                <div><div class="stat-label">Pending Requests</div><div class="stat-value"><?= $stats['pending_requests'] ?></div></div>
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
            </div>
        </div>
        <div class="stat-card approved-requests reveal-left delay-2">
            <div class="stat-header">
                <div><div class="stat-label">Approved Requests</div><div class="stat-value"><?= $stats['approved_requests'] ?></div></div>
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="stat-card active-borrowings reveal-left delay-3">
            <div class="stat-header">
                <div><div class="stat-label">Active Borrowings</div><div class="stat-value"><?= $stats['active_borrowings'] ?></div></div>
                <div class="stat-icon"><i class="fas fa-bookmark"></i></div>
            </div>
        </div>
        <div class="stat-card pending-returns reveal-left delay-4">
            <div class="stat-header">
                <div><div class="stat-label">Pending Returns</div><div class="stat-value"><?= $stats['pending_returns'] ?></div></div>
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
            </div>
        </div>
        <div class="stat-card overdue reveal-left delay-5">
            <div class="stat-header">
                <div><div class="stat-label">Overdue</div><div class="stat-value"><?= $stats['overdue'] ?></div></div>
                <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
            </div>
        </div>
    </div>

    <!-- Pending Requests Section -->
    <div class="section reveal">
        <div class="section-header">
            <div class="section-title"><i class="fas fa-clipboard-list"></i> Pending Requests</div>
            <a href="admin_requests.php?filter=pending" class="btn-sm btn-primary">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="table-container">
            <?php if ($pendingRequests->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Requester</th>
                        <th>Request Date</th>
                        <th>Expected Return</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($req = $pendingRequests->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= e($req['equipment_id']) ?></strong><br><small><?= e($req['resource_name']) ?></small></td>
                            <td><i class="fas fa-user"></i> <?= e($req['requester_name']) ?></td>
                            <td><?= formatDate($req['request_date']) ?></td>
                            <td><?= formatDate($req['expected_return_date']) ?></td>
                            <td>
                                <form method="POST" action="process_request.php" style="display:inline;" onsubmit="return confirm('Approve this request?')"><input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>"><input type="hidden" name="id" value="<?= (int)$req['id'] ?>"><input type="hidden" name="action" value="approve"><button type="submit" class="btn-sm btn-success"><i class="fas fa-check"></i> Approve</button></form>
                                <form method="POST" action="process_request.php" style="display:inline;" onsubmit="return confirm('Reject this request?')"><input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>"><input type="hidden" name="id" value="<?= (int)$req['id'] ?>"><input type="hidden" name="action" value="reject"><button type="submit" class="btn-sm btn-danger"><i class="fas fa-times"></i> Reject</button></form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No pending requests</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Active Borrowings Section - With same design as Pending Requests -->
    <div class="section reveal">
        <div class="section-header">
            <div class="section-title"><i class="fas fa-hand-holding"></i> Active Borrowings</div>
            <a href="admin_borrowings.php" class="btn-sm btn-primary">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="table-container">
            <?php if ($activeBorrowings->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Borrower</th>
                        <th>Borrowed Date</th>
                        <th>Expected Return</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($borrow = $activeBorrowings->fetch_assoc()): 
                        $isOverdue = isOverdue($borrow['expected_return_date']);
                    ?>
                        <tr>
                            <td><strong><?= e($borrow['equipment_id']) ?></strong><br><small><?= e($borrow['resource_name']) ?></small></td>
                            <td><i class="fas fa-user"></i> <?= e($borrow['borrower_name']) ?></td>
                            <td><?= formatDate($borrow['borrowed_at']) ?></td>
                            <td style="<?= $isOverdue ? 'color:#dc2626;font-weight:700;' : '' ?>">
                                <?= formatDate($borrow['expected_return_date']) ?>
                                <?php if ($isOverdue): ?> <span class="status-badge status-overdue">OVERDUE</span><?php endif; ?>
                            </td>
                            <td><span class="status-badge status-borrowed">Borrowed</span></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No active borrowings</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Particle system
document.addEventListener('DOMContentLoaded', function() {
    const particlesContainer = document.getElementById('particlesContainer');
    for (let i = 0; i < 20; i++) {
        const particle = document.createElement('div');
        particle.className = 'particle';
        particle.style.left = Math.random() * 100 + '%';
        particle.style.top = Math.random() * 100 + '%';
        particle.style.animationDelay = Math.random() * 6 + 's';
        particle.style.animationDuration = (4 + Math.random() * 4) + 's';
        particle.style.width = (3 + Math.random() * 8) + 'px';
        particle.style.height = particle.style.width;
        particlesContainer.appendChild(particle);
    }
});

// SCROLL REVEAL ANIMATION
const revealElements = document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale');

function checkReveal() {
    const windowHeight = window.innerHeight;
    const revealThreshold = 100;
    
    revealElements.forEach(element => {
        const elementTop = element.getBoundingClientRect().top;
        if (elementTop < windowHeight - revealThreshold) {
            element.classList.add('active');
        }
    });
}

window.addEventListener('load', checkReveal);
window.addEventListener('scroll', checkReveal);
window.addEventListener('resize', checkReveal);

// Auto-hide alerts after 3 seconds
setTimeout(() => {
    document.querySelectorAll('.alert').forEach((alert) => {
        setTimeout(() => {
            alert.style.transition = 'all 0.5s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateX(30px) scale(0.95)';
            setTimeout(() => alert.remove(), 500);
        }, 3000);
    });
}, 1000);

// Number counter animation
function animateCounter(el, target, duration = 1500) {
    let start = 0;
    const increment = target / (duration / 16);
    const timer = setInterval(() => {
        start += increment;
        if (start >= target) {
            el.textContent = target;
            clearInterval(timer);
        } else {
            el.textContent = Math.floor(start);
        }
    }, 16);
}

const statCards = document.querySelectorAll('.stat-card');
const counterObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            const statValue = entry.target.querySelector('.stat-value');
            if (statValue && !statValue.hasAttribute('data-animated')) {
                const target = parseInt(statValue.textContent) || 0;
                if (target > 0) {
                    statValue.setAttribute('data-animated', 'true');
                    statValue.textContent = '0';
                    animateCounter(statValue, target);
                }
            }
            counterObserver.unobserve(entry.target);
        }
    });
}, { threshold: 0.5 });

statCards.forEach(card => counterObserver.observe(card));

// Magnetic button effect
document.querySelectorAll('.btn-sm, .submit-btn').forEach(btn => {
    btn.addEventListener('mousemove', function(e) {
        const rect = this.getBoundingClientRect();
        const x = e.clientX - rect.left - rect.width / 2;
        const y = e.clientY - rect.top - rect.height / 2;
        this.style.transform = `translate(${x * 0.1}px, ${y * 0.1}px)`;
    });
    btn.addEventListener('mouseleave', function() {
        this.style.transform = '';
    });
});

// Typing effect for header
document.addEventListener('DOMContentLoaded', function() {
    const headerTitle = document.querySelector('.header-title h3');
    if (headerTitle) {
        const text = headerTitle.textContent;
        headerTitle.textContent = '';
        headerTitle.style.overflow = 'hidden';
        headerTitle.style.whiteSpace = 'nowrap';
        let i = 0;
        const typeWriter = () => {
            if (i < text.length) {
                headerTitle.textContent += text.charAt(i);
                i++;
                setTimeout(typeWriter, 50);
            }
        };
        setTimeout(typeWriter, 300);
    }
});
</script>

</body>
</html>