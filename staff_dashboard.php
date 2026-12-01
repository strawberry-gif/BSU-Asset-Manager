<?php
include 'config.php';
requireStaff();

// Kunin ang unread notification count para sa staff
$unread_count = 0;
$count_query = $conn->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND is_read = 0");
$count_query->bind_param("i", $_SESSION['user_id']);
$count_query->execute();
$unread_count = $count_query->get_result()->fetch_assoc()['total'] ?? 0;
$count_query->close();

// Get statistics for staff
$stats = [
    'my_pending_requests' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM requests WHERE requester_id = " . $_SESSION['user_id'] . " AND status = 'pending'"))['total'] ?? 0,
    'my_approved_requests' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM requests WHERE requester_id = " . $_SESSION['user_id'] . " AND status = 'approved'"))['total'] ?? 0,
    'my_active_borrowings' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM borrowings WHERE borrower_id = " . $_SESSION['user_id'] . " AND status = 'borrowed'"))['total'] ?? 0,
    'available_assets' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM assets WHERE status = 'Available'"))['total'] ?? 0
];

// Get available assets
$availableAssets = $conn->query("
    SELECT a.*, c.name as category_name 
    FROM assets a 
    LEFT JOIN categories c ON a.category_id = c.id 
    WHERE a.status = 'Available'
    ORDER BY a.equipment_id ASC
");

// Get staff's recent requests
$recentRequests = $conn->query("
    SELECT r.*, a.equipment_id, a.resource_name 
    FROM requests r
    JOIN assets a ON r.asset_id = a.id
    WHERE r.requester_id = " . $_SESSION['user_id'] . "
    ORDER BY r.request_date DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Dashboard - BSU Asset Manager</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }

:root {
    --primary: #7f1d1d; --primary-light: #991b1b; --primary-dark: #450a0a;
    --accent: #dc2626; --success: #16a34a; --warning: #d97706; --info: #2563eb;
    --sidebar-bg: #450a0a; --card-bg: #ffffff; --border: #fecaca;
    --text-dark: #1a1a1a; --text-muted: #78716c;
}

body { display: flex; min-height: 100vh; background: linear-gradient(135deg, #fef2f2 0%, #ffffff 100%); }

.sidebar {
    width: 260px; background: var(--sidebar-bg); color: white; padding: 0;
    display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 100;
    box-shadow: 4px 0 24px rgba(69, 10, 10, 0.3);
}
.sidebar-header { padding: 28px 24px; background: rgba(0,0,0,0.2); border-bottom: 1px solid rgba(255,255,255,0.1); }
.sidebar-header h2 { font-size: 20px; font-weight: 700; display: flex; align-items: center; gap: 12px; }
.sidebar-header h2 i { color: #fca5a5; font-size: 24px; }
.nav-menu { padding: 20px 0; flex: 1; }
.nav-item { display: flex; align-items: center; gap: 14px; padding: 14px 24px; color: #fca5a5; text-decoration: none; transition: all 0.3s ease; border-left: 4px solid transparent; font-weight: 500; }
.nav-item:hover { background: rgba(127, 29, 29, 0.6); color: white; border-left-color: #fca5a5; padding-left: 28px; }
.nav-item.active { background: rgba(127, 29, 29, 0.8); color: white; border-left-color: #fca5a5; }
.nav-item i { width: 24px; text-align: center; }
.sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); font-size: 11px; color: #fca5a5; text-align: center; }

.main { flex: 1; margin-left: 260px; padding: 32px; max-width: calc(100% - 260px); }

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

.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 32px; }
.stat-card {
    background: var(--card-bg); padding: 20px; border-radius: 16px; border: 1px solid var(--border);
    transition: all 0.3s ease; position: relative; overflow: hidden;
}
.stat-card:hover { transform: translateY(-4px); box-shadow: 0 12px 32px rgba(69, 10, 10, 0.12); }
.stat-card::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 4px; background: linear-gradient(to right, var(--primary), var(--accent)); }
.stat-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
.stat-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px; background: rgba(127, 29, 29, 0.1); color: var(--primary); }
.stat-label { font-size: 12px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; }
.stat-value { font-size: 28px; font-weight: 800; color: var(--primary-dark); line-height: 1; }

.section { background: var(--card-bg); border-radius: 16px; border: 1px solid var(--border); overflow: hidden; margin-bottom: 32px; }
.section-header { padding: 20px 24px; border-bottom: 2px solid var(--border); display: flex; justify-content: space-between; align-items: center; background: linear-gradient(to right, rgba(254, 242, 242, 0.5), transparent); }
.section-title { font-size: 16px; font-weight: 700; display: flex; align-items: center; gap: 10px; color: var(--primary-dark); }

.table-container { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th { padding: 14px 20px; text-align: left; font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--primary); border-bottom: 1px solid var(--border); background: #fef2f2; }
td { padding: 14px 20px; border-bottom: 1px solid #fee2e2; font-size: 14px; }
tbody tr:hover { background: rgba(254, 242, 242, 0.5); }

.status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.status-pending { background: rgba(217, 119, 6, 0.1); color: #b45309; }
.status-approved { background: rgba(22, 163, 74, 0.1); color: #15803d; }
.status-rejected { background: rgba(220, 38, 38, 0.1); color: #991b1b; }
.status-borrowed { background: rgba(37, 99, 235, 0.1); color: #1d4ed8; }

.btn-sm { padding: 8px 16px; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; transition: all 0.3s ease; }
.btn-primary { background: linear-gradient(135deg, #7f1d1d, #dc2626); color: white; }
.btn-primary:hover { transform: translateY(-2px); filter: brightness(1.05); }

.empty-state { text-align: center; padding: 60px; color: var(--text-muted); }
.empty-state i { font-size: 48px; margin-bottom: 16px; opacity: 0.3; }

.asset-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; padding: 20px; }
.asset-card {
    background: linear-gradient(135deg, #ffffff, #fef2f2);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 20px;
    transition: all 0.3s ease;
}
.asset-card:hover { transform: translateY(-4px); box-shadow: 0 12px 32px rgba(69, 10, 10, 0.12); }
.asset-card-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
.asset-id { font-weight: 700; color: var(--primary-dark); font-size: 16px; }
.asset-name { font-size: 14px; color: var(--text-dark); margin-bottom: 8px; }
.asset-category { font-size: 12px; color: var(--text-muted); margin-bottom: 16px; }
.request-btn { width: 100%; text-align: center; justify-content: center; }

@media (max-width: 1024px) { .sidebar { transform: translateX(-100%); } .main { margin-left: 0; max-width: 100%; } }
@media (max-width: 640px) { .main { padding: 20px; } .header { flex-direction: column; gap: 16px; text-align: center; } }

/* ===== SCROLL REVEAL ANIMATIONS ===== */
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
.reveal-right {
    opacity: 0;
    transform: translateX(30px);
    transition: all 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.reveal-right.active {
    opacity: 1;
    transform: translateX(0);
}
.reveal-scale {
    opacity: 0;
    transform: scale(0.9);
    transition: all 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.reveal-scale.active {
    opacity: 1;
    transform: scale(1);
}

/* Delay classes */
.delay-1 { transition-delay: 0.1s; }
.delay-2 { transition-delay: 0.2s; }
.delay-3 { transition-delay: 0.3s; }
.delay-4 { transition-delay: 0.4s; }
.delay-5 { transition-delay: 0.5s; }

/* ===== ANIMATIONS & EFFECTS ===== */
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}
@keyframes fadeInDown {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}
@keyframes fadeInLeft {
    from { opacity: 0; transform: translateX(-30px); }
    to { opacity: 1; transform: translateX(0); }
}
@keyframes fadeInRight {
    from { opacity: 0; transform: translateX(30px); }
    to { opacity: 1; transform: translateX(0); }
}
@keyframes scaleIn {
    from { opacity: 0; transform: scale(0.9); }
    to { opacity: 1; transform: scale(1); }
}
@keyframes slideDown {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}
@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}
@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-6px); }
}
@keyframes shimmer {
    0% { background-position: -200% 0; }
    100% { background-position: 200% 0; }
}
@keyframes rotateIn {
    from { transform: rotate(-180deg) scale(0); opacity: 0; }
    to { transform: rotate(0) scale(1); opacity: 1; }
}
@keyframes bounceIn {
    0% { transform: scale(0.3); opacity: 0; }
    50% { transform: scale(1.05); }
    70% { transform: scale(0.9); }
    100% { transform: scale(1); opacity: 1; }
}
@keyframes glow {
    0%, 100% { box-shadow: 0 0 5px rgba(127, 29, 29, 0.3); }
    50% { box-shadow: 0 0 20px rgba(127, 29, 29, 0.6), 0 0 40px rgba(220, 38, 38, 0.2); }
}
@keyframes typing {
    from { width: 0; }
    to { width: 100%; }
}
@keyframes blink {
    50% { border-color: transparent; }
}
@keyframes ripple {
    0% { transform: scale(0); opacity: 1; }
    100% { transform: scale(4); opacity: 0; }
}
@keyframes countUp {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
@keyframes gradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}
@keyframes spinSlow {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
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

/* Enhanced hover effects */
.nav-item {
    position: relative; overflow: hidden;
}
.nav-item::after {
    content: ''; position: absolute; bottom: 0; left: 0;
    width: 0; height: 2px; background: linear-gradient(90deg, #fca5a5, #dc2626);
    transition: width 0.3s ease;
}
.nav-item:hover::after { width: 100%; }

/* Card hover effect */
.stat-card, .asset-card, .section, .content-card, .form-card {
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.stat-card:hover, .asset-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(69, 10, 10, 0.15);
}

/* Button ripple effect */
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

/* Table row animation */
tbody tr {
    animation: fadeInUp 0.4s ease backwards;
}
tbody tr:nth-child(1) { animation-delay: 0.05s; }
tbody tr:nth-child(2) { animation-delay: 0.1s; }
tbody tr:nth-child(3) { animation-delay: 0.15s; }
tbody tr:nth-child(4) { animation-delay: 0.2s; }
tbody tr:nth-child(5) { animation-delay: 0.25s; }
tbody tr:nth-child(6) { animation-delay: 0.3s; }
tbody tr:nth-child(7) { animation-delay: 0.35s; }
tbody tr:nth-child(8) { animation-delay: 0.4s; }

/* Status badge glow */
.status-badge {
    animation: glow 3s ease-in-out infinite;
}

/* Icon animations */
.stat-icon i, .form-icon i {
    animation: float 3s ease-in-out infinite;
}

/* Sidebar logo spin on hover */
.sidebar-header h2 i {
    transition: transform 0.5s ease;
}
.sidebar-header:hover h2 i {
    animation: spinSlow 2s linear infinite;
}

/* Gradient text effect for headers */
.header-title h3 {
    background: linear-gradient(135deg, var(--primary-dark), var(--accent));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

/* Loading skeleton shimmer */
.skeleton {
    background: linear-gradient(90deg, #fee2e2 25%, #fecaca 50%, #fee2e2 75%);
    background-size: 200% 100%;
    animation: shimmer 1.5s infinite;
}

/* Scrollbar styling */
::-webkit-scrollbar { width: 8px; height: 8px; }
::-webkit-scrollbar-track { background: #fef2f2; }
::-webkit-scrollbar-thumb { background: linear-gradient(var(--primary), var(--accent)); border-radius: 4px; }
::-webkit-scrollbar-thumb:hover { background: var(--primary-dark); }

/* Smooth page transitions */
.main {
    animation: fadeInUp 0.5s ease;
}

/* Alert bounce */
.alert {
    animation: bounceIn 0.5s ease;
}

/* Filter tab slide */
.filter-tab {
    transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
}
.filter-tab:hover {
    transform: translateY(-3px) scale(1.05);
}

/* Form input focus glow */
.input-wrapper input:focus, .input-wrapper select:focus, .input-wrapper textarea:focus {
    animation: glow 2s ease-in-out infinite;
}

/* Counter animation class */
.count-up {
    animation: countUp 0.6s ease forwards;
}

/* Tooltip effect */
[data-tooltip] {
    position: relative;
}
[data-tooltip]::before {
    content: attr(data-tooltip);
    position: absolute; bottom: 100%; left: 50%;
    transform: translateX(-50%) translateY(-8px);
    background: var(--primary-dark); color: white;
    padding: 6px 12px; border-radius: 6px;
    font-size: 12px; white-space: nowrap;
    opacity: 0; pointer-events: none;
    transition: all 0.3s ease;
}
[data-tooltip]:hover::before {
    opacity: 1; transform: translateX(-50%) translateY(0);
}

/* NOTIFICATION BELL STYLES */
.notification-bell {
    position: relative;
    margin-right: 20px;
}
.bell-icon {
    font-size: 22px;
    color: var(--primary-dark);
    transition: all 0.3s ease;
}
.bell-icon:hover {
    color: var(--accent);
    transform: scale(1.1);
}
.bell-badge {
    position: absolute;
    top: -8px;
    right: -8px;
    background: #dc2626;
    color: white;
    border-radius: 50%;
    padding: 2px 6px;
    font-size: 10px;
    font-weight: bold;
    min-width: 18px;
    text-align: center;
    animation: pulse 1.5s ease-in-out infinite;
}
</style>
</head>
<body>

<!-- Particle Background -->
<div class="particles" id="particlesContainer"></div>

<div class="sidebar">
    <div class="sidebar-header"><h2><i class="fas fa-cube"></i> ASSET MANAGER</h2></div>
    <div class="nav-menu">
        <a href="staff_dashboard.php" class="nav-item active"><i class="fas fa-chart-pie"></i><span>Dashboard</span></a>
        <a href="staff_requests.php" class="nav-item"><i class="fas fa-clipboard-list"></i><span>My Requests</span></a>
        <a href="staff_borrowings.php" class="nav-item"><i class="fas fa-hand-holding"></i><span>My Borrowings</span></a>
        <a href="staff_request.php" class="nav-item"><i class="fas fa-plus-circle"></i><span>New Request</span></a>
        <a href="transactions.php" class="nav-item"><i class="fas fa-history"></i><span>Logs</span></a>
        <a href="staff_notifications.php" class="nav-item"><i class="fas fa-bell"></i><span>Notifications</span></a>
        <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>
    <div class="sidebar-footer">Staff Panel v2.0</div>
</div>

<div class="main">
    <div class="header reveal">
        <div class="header-title">
            <h3>Staff Dashboard</h3>
            <p>Welcome back, <?= e($_SESSION['full_name'] ?? 'Staff') ?>!</p>
        </div>
        <div style="display: flex; align-items: center;">
            <!-- NOTIFICATION BELL -->
            <div class="notification-bell">
                <a href="staff_notifications.php">
                    <i class="fas fa-bell bell-icon"></i>
                    <?php if ($unread_count > 0): ?>
                        <span class="bell-badge"><?= $unread_count ?></span>
                    <?php endif; ?>
                </a>
            </div>
            <div class="user-badge">
                <div class="user-avatar"><i class="fas fa-user"></i></div>
                <div class="user-info">
                    <span><?= e($_SESSION['full_name'] ?? 'Staff') ?></span>
                    <small>Faculty Staff</small>
                </div>
            </div>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card reveal-left delay-1">
            <div class="stat-header">
                <div><div class="stat-label">Pending Requests</div><div class="stat-value"><?= $stats['my_pending_requests'] ?></div></div>
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
            </div>
        </div>
        <div class="stat-card reveal-left delay-2">
            <div class="stat-header">
                <div><div class="stat-label">Approved Requests</div><div class="stat-value"><?= $stats['my_approved_requests'] ?></div></div>
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="stat-card reveal-left delay-3">
            <div class="stat-header">
                <div><div class="stat-label">Active Borrowings</div><div class="stat-value"><?= $stats['my_active_borrowings'] ?></div></div>
                <div class="stat-icon"><i class="fas fa-hand-holding"></i></div>
            </div>
        </div>
        <div class="stat-card reveal-left delay-4">
            <div class="stat-header">
                <div><div class="stat-label">Available Assets</div><div class="stat-value"><?= $stats['available_assets'] ?></div></div>
                <div class="stat-icon"><i class="fas fa-box"></i></div>
            </div>
        </div>
    </div>

    <!-- Available Assets Section -->
    <div class="section reveal">
        <div class="section-header">
            <div class="section-title"><i class="fas fa-boxes"></i> Available Assets</div>
            <a href="staff_request.php" class="btn-sm btn-primary"><i class="fas fa-plus"></i> New Request</a>
        </div>
        <div class="asset-grid">
            <?php if ($availableAssets->num_rows > 0): ?>
                <?php $count = 0; while($asset = $availableAssets->fetch_assoc()): $count++; ?>
                    <div class="asset-card reveal-scale delay-<?= min($count, 5) ?>" style="transition-delay: <?= $count * 0.05 ?>s">
                        <div class="asset-card-header">
                            <span class="asset-id"><?= e($asset['equipment_id']) ?></span>
                            <span class="status-badge status-approved">Available</span>
                        </div>
                        <div class="asset-name"><strong><?= e($asset['resource_name']) ?></strong></div>
                        <div class="asset-category"><i class="fas fa-tag"></i> <?= e($asset['category_name'] ?? 'Uncategorized') ?></div>
                        <a href="staff_request.php?asset_id=<?= $asset['id'] ?>" class="btn-sm btn-primary request-btn" style="margin-top: 12px; justify-content: center;">
                            <i class="fas fa-paper-plane"></i> Request
                        </a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1;"><div class="empty-state"><i class="fas fa-inbox"></i><p>No available assets at the moment</p></div></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Requests -->
    <div class="section reveal">
        <div class="section-header">
            <div class="section-title"><i class="fas fa-history"></i> Recent Requests</div>
            <a href="staff_requests.php" class="btn-sm btn-primary">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Request Date</th>
                        <th>Expected Return</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recentRequests->num_rows > 0): ?>
                        <?php while($req = $recentRequests->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?= e($req['equipment_id']) ?></strong><br><small><?= e($req['resource_name']) ?></small></td>
                                <td><?= formatDate($req['request_date']) ?></td>
                                <td><?= formatDate($req['expected_return_date']) ?></td>
                                <td><span class="status-badge status-<?= $req['status'] ?>"><?= ucfirst($req['status']) ?></span></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4"><div class="empty-state"><i class="fas fa-inbox"></i><p>No requests yet</p></div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Animation Scripts -->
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

// Initial check on load
window.addEventListener('load', checkReveal);
window.addEventListener('scroll', checkReveal);
window.addEventListener('resize', checkReveal);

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

// Trigger counter when stat cards become visible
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