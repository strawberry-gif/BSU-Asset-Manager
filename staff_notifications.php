<?php
include 'config.php';
requireStaff();

// Mark notification(s) as read using CSRF-protected POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read']) && is_numeric($_POST['mark_read'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Invalid security token.'); }
    $notif_id = (int)$_POST['mark_read'];
    $update = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $update->bind_param("ii", $notif_id, $_SESSION['user_id']);
    $update->execute();
    $update->close();
    header("Location: staff_notifications.php");
    exit();
}

// Mark all as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Invalid security token.'); }
    $update = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $update->bind_param("i", $_SESSION['user_id']);
    $update->execute();
    $update->close();
    header("Location: staff_notifications.php");
    exit();
}

// Get all notifications for this staff
$notif_query = $conn->prepare("
    SELECT n.*, b.asset_id, a.equipment_id, a.resource_name, b.expected_return_date
    FROM notifications n
    LEFT JOIN borrowings b ON n.borrowing_id = b.id
    LEFT JOIN assets a ON b.asset_id = a.id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
");
$notif_query->bind_param("i", $_SESSION['user_id']);
$notif_query->execute();
$notifications = $notif_query->get_result();
$notif_query->close();

// Get unread count for bell
$unread_count = 0;
$count_query = $conn->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND is_read = 0");
$count_query->bind_param("i", $_SESSION['user_id']);
$count_query->execute();
$unread_count = $count_query->get_result()->fetch_assoc()['total'] ?? 0;
$count_query->close();

// Message handling for delete operations
$success_msg = $_GET['success'] ?? '';
$error_msg = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Notifications - Staff</title>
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

/* Alert Messages */
.alert { padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; animation: slideDown 0.3s ease; }
.alert-success { background: #dcfce7; color: #15803d; border-left: 4px solid #16a34a; }
.alert-error { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }

.content-card {
    background: var(--card-bg);
    border-radius: 16px;
    border: 1px solid var(--border);
    overflow: hidden;
    transition: all 0.3s ease;
}
.content-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 32px rgba(69, 10, 10, 0.12);
}

.section-header {
    padding: 20px 24px;
    border-bottom: 2px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: linear-gradient(to right, rgba(254, 242, 242, 0.5), transparent);
}
.section-title {
    font-size: 16px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 10px;
    color: var(--primary-dark);
}

/* === REALISTIC NOTIFICATION ITEM === */
.notification-item {
    padding: 20px 24px;
    border-bottom: 1px solid #fee2e2;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    transition: all 0.3s ease;
    animation: fadeInUp 0.4s ease backwards;
    gap: 16px;
}
.notification-item:hover {
    background: rgba(254, 242, 242, 0.5);
}
.notification-item.unread {
    background: linear-gradient(135deg, #fef2f2, #fff);
    border-left: 4px solid var(--accent);
}

/* Notification Content */
.notification-content {
    flex: 1;
    min-width: 0;
}

/* Notification Header */
.notification-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
}
.notification-icon {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}
.notification-icon.overdue {
    background: rgba(220, 38, 38, 0.1);
    color: #dc2626;
}
.notification-icon.approved {
    background: rgba(22, 163, 74, 0.1);
    color: #16a34a;
}
.notification-icon.rejected {
    background: rgba(220, 38, 38, 0.1);
    color: #991b1b;
}
.notification-icon.returned {
    background: rgba(139, 92, 246, 0.1);
    color: #7c3aed;
}
.notification-icon.reminder {
    background: rgba(37, 99, 235, 0.1);
    color: #2563eb;
}
.notification-icon.system {
    background: rgba(120, 113, 108, 0.1);
    color: #78716c;
}

.notification-title {
    font-size: 15px;
    font-weight: 700;
    color: var(--text-dark);
    line-height: 1.3;
}
.notification-time {
    font-size: 12px;
    color: var(--text-muted);
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 2px;
}

/* Notification Body */
.notification-body {
    margin-left: 46px;
    padding: 12px 16px;
    background: linear-gradient(135deg, #fafafa, #f5f5f5);
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    font-size: 13px;
    color: var(--text-dark);
    line-height: 1.6;
    white-space: pre-line;
}
.notification-item.unread .notification-body {
    background: linear-gradient(135deg, #fff, #fef2f2);
    border-color: var(--border);
}

/* Notification Meta */
.notification-meta {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 10px;
    margin-left: 46px;
    flex-wrap: wrap;
}
.notification-meta-item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    color: var(--text-muted);
    font-weight: 500;
}
.notification-meta-item i {
    font-size: 11px;
    color: var(--primary-light);
}
.notification-meta-item .asset-id {
    font-weight: 700;
    color: var(--primary-dark);
    background: rgba(127, 29, 29, 0.08);
    padding: 2px 8px;
    border-radius: 6px;
}

/* Status badge in notification */
.notif-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}
.notif-status-overdue {
    background: rgba(220, 38, 38, 0.1);
    color: #991b1b;
}
.notif-status-approved {
    background: rgba(22, 163, 74, 0.1);
    color: #15803d;
}
.notif-status-rejected {
    background: rgba(220, 38, 38, 0.1);
    color: #991b1b;
}
.notif-status-returned {
    background: rgba(139, 92, 246, 0.1);
    color: #6d28d9;
}

/* Action Buttons */
.notification-actions {
    display: flex;
    gap: 8px;
    flex-shrink: 0;
    flex-direction: column;
    align-items: flex-end;
}
.btn-mark-read {
    padding: 8px 16px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    color: white;
    border-radius: 8px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: none;
    cursor: pointer;
    white-space: nowrap;
}
.btn-mark-read:hover {
    transform: translateY(-2px);
    filter: brightness(1.05);
    box-shadow: 0 4px 12px rgba(127, 29, 29, 0.3);
}
.btn-mark-all {
    background: linear-gradient(135deg, #6b7280, #4b5563);
}
.btn-mark-all:hover {
    background: linear-gradient(135deg, #4b5563, #374151);
}
.btn-delete-notif {
    background: linear-gradient(135deg, #dc2626, #991b1b);
}
.btn-delete-notif:hover {
    background: linear-gradient(135deg, #991b1b, #7f1d1d);
}

/* Read indicator */
.read-indicator {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--accent);
    flex-shrink: 0;
    margin-top: 6px;
    animation: pulse-dot 2s ease-in-out infinite;
}
@keyframes pulse-dot {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.5; transform: scale(1.2); }
}

.empty-state {
    text-align: center;
    padding: 60px;
    color: var(--text-muted);
}
.empty-state i {
    font-size: 48px;
    margin-bottom: 16px;
    opacity: 0.3;
}
.empty-state h4 {
    font-size: 18px;
    margin-bottom: 8px;
    color: var(--primary-dark);
}
.empty-state p {
    margin-bottom: 8px;
}
.empty-state small {
    font-size: 12px;
}

/* ===== ANIMATIONS ===== */
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}
@keyframes slideDown {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}
@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-6px); }
}
@keyframes spinSlow {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

/* Particle background */
.particles {
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    pointer-events: none; z-index: 0; overflow: hidden;
}
.particle {
    position: absolute; width: 6px; height: 6px;
    background: rgba(127, 29, 29, 0.08); border-radius: 50%;
    animation: float 6s ease-in-out infinite;
}

/* Nav hover */
.nav-item {
    position: relative; overflow: hidden;
}
.nav-item::after {
    content: ''; position: absolute; bottom: 0; left: 0;
    width: 0; height: 2px; background: linear-gradient(90deg, #fca5a5, #dc2626);
    transition: width 0.3s ease;
}
.nav-item:hover::after { width: 100%; }

/* Sidebar logo spin */
.sidebar-header h2 i {
    transition: transform 0.5s ease;
}
.sidebar-header:hover h2 i {
    animation: spinSlow 2s linear infinite;
}

/* Gradient text */
.header-title h3 {
    background: linear-gradient(135deg, var(--primary-dark), var(--accent));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

/* Scrollbar */
::-webkit-scrollbar { width: 8px; height: 8px; }
::-webkit-scrollbar-track { background: #fef2f2; }
::-webkit-scrollbar-thumb { background: linear-gradient(var(--primary), var(--accent)); border-radius: 4px; }
::-webkit-scrollbar-thumb:hover { background: var(--primary-dark); }

/* Main animation */
.main {
    animation: fadeInUp 0.5s ease;
}

/* Row delays */
.notification-item:nth-child(1) { animation-delay: 0.05s; }
.notification-item:nth-child(2) { animation-delay: 0.1s; }
.notification-item:nth-child(3) { animation-delay: 0.15s; }
.notification-item:nth-child(4) { animation-delay: 0.2s; }
.notification-item:nth-child(5) { animation-delay: 0.25s; }
.notification-item:nth-child(6) { animation-delay: 0.3s; }
.notification-item:nth-child(7) { animation-delay: 0.35s; }
.notification-item:nth-child(8) { animation-delay: 0.4s; }
.notification-item:nth-child(9) { animation-delay: 0.45s; }
.notification-item:nth-child(10) { animation-delay: 0.5s; }

/* Notification bell */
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
@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

@media (max-width: 1024px) {
    .sidebar { transform: translateX(-100%); }
    .main { margin-left: 0; max-width: 100%; }
}
@media (max-width: 640px) {
    .main { padding: 20px; }
    .header { flex-direction: column; gap: 16px; text-align: center; }
    .notification-item { flex-direction: column; gap: 12px; }
    .notification-actions { align-self: flex-start; flex-direction: row; }
    .section-header { flex-direction: column; gap: 12px; }
    .notification-body, .notification-meta { margin-left: 0; }
}
</style>
</head>
<body>

<!-- Particle Background -->
<div class="particles" id="particlesContainer"></div>

<div class="sidebar">
    <div class="sidebar-header"><h2><i class="fas fa-cube"></i> ASSET MANAGER</h2></div>
    <div class="nav-menu">
        <a href="staff_dashboard.php" class="nav-item"><i class="fas fa-chart-pie"></i><span>Dashboard</span></a>
        <a href="staff_requests.php" class="nav-item"><i class="fas fa-clipboard-list"></i><span>My Requests</span></a>
        <a href="staff_borrowings.php" class="nav-item"><i class="fas fa-hand-holding"></i><span>My Borrowings</span></a>
        <a href="staff_request.php" class="nav-item"><i class="fas fa-plus-circle"></i><span>New Request</span></a>
        <a href="transactions.php" class="nav-item"><i class="fas fa-history"></i><span>Logs</span></a>
        <a href="staff_notifications.php" class="nav-item active"><i class="fas fa-bell"></i><span>Notifications</span></a>
        <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>
    <div class="sidebar-footer">Staff Panel v2.0</div>
</div>

<div class="main">
    <div class="header reveal">
        <div class="header-title">
            <h3>My Notifications</h3>
            <p>View all your alerts and reminders</p>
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

    <!-- Alert Messages -->
    <?php if ($success_msg): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= e($success_msg) ?></div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= e($error_msg) ?></div>
    <?php endif; ?>

    <div class="content-card reveal">
        <div class="section-header">
            <div class="section-title">
                <i class="fas fa-bell" style="color: var(--accent);"></i> 
                <strong>Notification History</strong>
            </div>
            <?php if ($notifications->num_rows > 0): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
                    <button type="submit" name="mark_all_read" value="1" class="btn-mark-read btn-mark-all" onclick="return confirm('Mark all notifications as read?')"><i class="fas fa-check-double"></i> Mark all as read</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if ($notifications->num_rows > 0): ?>
            <?php $count = 0; while($notif = $notifications->fetch_assoc()): $count++; 
                // Determine notification type and style
                $notif_type = $notif['type'] ?? 'system';
                $icon_class = 'system';
                $title = 'System Notification';
                $status_class = '';

                if ($notif_type === 'overdue') {
                    $icon_class = 'overdue';
                    $title = 'Overdue Asset Reminder';
                    $status_class = 'notif-status-overdue';
                } elseif ($notif_type === 'approved') {
                    $icon_class = 'approved';
                    $title = 'Request Approved';
                    $status_class = 'notif-status-approved';
                } elseif ($notif_type === 'rejected') {
                    $icon_class = 'rejected';
                    $title = 'Request Rejected';
                    $status_class = 'notif-status-rejected';
                } elseif ($notif_type === 'returned') {
                    $icon_class = 'returned';
                    $title = 'Return Confirmed';
                    $status_class = 'notif-status-returned';
                } elseif ($notif_type === 'reminder') {
                    $icon_class = 'reminder';
                    $title = 'Return Reminder';
                }

                // Calculate days
                $days_text = '';
                if (!empty($notif['expected_return_date'])) {
                    $expected = new DateTime($notif['expected_return_date']);
                    $today = new DateTime();
                    $diff = $today->diff($expected);
                    if ($today > $expected) {
                        $days_text = $diff->days . ' days overdue';
                    } else {
                        $days_text = $diff->days . ' days remaining';
                    }
                }
            ?>
                <div class="notification-item <?= $notif['is_read'] ? '' : 'unread' ?> reveal-left delay-<?= min($count, 5) ?>">
                    <!-- Read indicator dot -->
                    <?php if (!$notif['is_read']): ?>
                        <div class="read-indicator"></div>
                    <?php endif; ?>

                    <div class="notification-content">
                        <div class="notification-header">
                            <div class="notification-icon <?= $icon_class ?>">
                                <?php if ($notif_type === 'overdue'): ?>
                                    <i class="fas fa-exclamation-triangle"></i>
                                <?php elseif ($notif_type === 'approved'): ?>
                                    <i class="fas fa-check-circle"></i>
                                <?php elseif ($notif_type === 'rejected'): ?>
                                    <i class="fas fa-times-circle"></i>
                                <?php elseif ($notif_type === 'returned'): ?>
                                    <i class="fas fa-undo-alt"></i>
                                <?php elseif ($notif_type === 'reminder'): ?>
                                    <i class="fas fa-clock"></i>
                                <?php else: ?>
                                    <i class="fas fa-bell"></i>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="notification-title"><?= e($title) ?></div>
                                <div class="notification-time">
                                    <i class="far fa-clock"></i>
                                    <?= date('M d, Y 	 h:i A', strtotime($notif['created_at'])) ?>
                                    <?php if (!$notif['is_read']): ?>
                                        <span style="color: var(--accent); font-weight: 600;">• New</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Realistic Message Body -->
                        <div class="notification-body">
<?php
// Format the message realistically based on type
$message = $notif['message'] ?? '';

if ($notif_type === 'overdue') {
    // Parse the overdue message and reformat it realistically
    $asset_id = e($notif['equipment_id'] ?? 'N/A');
    $asset_name = e($notif['resource_name'] ?? 'Unknown Asset');
    $due_date = !empty($notif['expected_return_date']) ? date('F j, Y', strtotime($notif['expected_return_date'])) : 'Unknown';

    echo "Hi " . e($_SESSION['full_name'] ?? 'there') . ",

";
    echo "This is a friendly reminder that the equipment you borrowed is now overdue.

";
    echo "📦 Asset: {$asset_name} ({$asset_id})
";
    echo "📅 Due Date: {$due_date}
";
    echo "⏰ Status: Overdue by {$days_text}

";
    echo "Please return the item to the Property Custodian's office as soon as possible. If you need an extension, kindly contact the administrator before the end of the day.

";
    echo "Thank you for your cooperation.
";
    echo "— BSU Asset Management Team";
} elseif ($notif_type === 'approved') {
    $asset_id = e($notif['equipment_id'] ?? 'N/A');
    $asset_name = e($notif['resource_name'] ?? 'Unknown Asset');
    echo "Good news! Your equipment request has been approved.

";
    echo "📦 Asset: {$asset_name} ({$asset_id})
";
    echo "✅ Status: Approved
";
    echo "📝 You may now claim the item at the Property Custodian's office.

";
    echo "Please bring your ID and sign the borrowing form upon pickup.
";
    echo "— BSU Asset Management Team";
} elseif ($notif_type === 'rejected') {
    echo "We regret to inform you that your equipment request has been declined.

";
    echo "❌ Status: Rejected
";
    echo "📝 Reason: The item may be currently unavailable or reserved for another department.

";
    echo "You may submit a new request for a different item or contact the administrator for assistance.
";
    echo "— BSU Asset Management Team";
} elseif ($notif_type === 'returned') {
    $asset_id = e($notif['equipment_id'] ?? 'N/A');
    $asset_name = e($notif['resource_name'] ?? 'Unknown Asset');
    echo "Your equipment return has been successfully processed.

";
    echo "📦 Asset: {$asset_name} ({$asset_id})
";
    echo "✅ Status: Returned
";
    echo "📝 The item has been checked and is now available in the inventory.

";
    echo "Thank you for returning the equipment on time.
";
    echo "— BSU Asset Management Team";
} elseif ($notif_type === 'reminder') {
    $asset_id = e($notif['equipment_id'] ?? 'N/A');
    $asset_name = e($notif['resource_name'] ?? 'Unknown Asset');
    $due_date = !empty($notif['expected_return_date']) ? date('F j, Y', strtotime($notif['expected_return_date'])) : 'Unknown';
    echo "Reminder: Your borrowed equipment is due soon.

";
    echo "📦 Asset: {$asset_name} ({$asset_id})
";
    echo "📅 Due Date: {$due_date}
";
    echo "⏰ Time Left: {$days_text}

";
    echo "Please prepare to return the item before the due date to avoid penalties.
";
    echo "— BSU Asset Management Team";
} else {
    // Default: display the raw message but formatted nicely
    echo nl2br(e($message));
}
?>
                        </div>

                        <!-- Meta info -->
                        <div class="notification-meta">
                            <?php if ($notif['equipment_id']): ?>
                                <div class="notification-meta-item">
                                    <i class="fas fa-barcode"></i>
                                    <span>Asset ID: <span class="asset-id"><?= e($notif['equipment_id']) ?></span></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($status_class)): ?>
                                <div class="notification-meta-item">
                                    <span class="notif-status-badge <?= $status_class ?>">
                                        <?php if ($notif_type === 'overdue'): ?>
                                            <i class="fas fa-exclamation-triangle"></i> Overdue
                                        <?php elseif ($notif_type === 'approved'): ?>
                                            <i class="fas fa-check"></i> Approved
                                        <?php elseif ($notif_type === 'rejected'): ?>
                                            <i class="fas fa-times"></i> Rejected
                                        <?php elseif ($notif_type === 'returned'): ?>
                                            <i class="fas fa-check-circle"></i> Returned
                                        <?php endif; ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="notification-actions">
                        <?php if (!$notif['is_read']): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
                                <button type="submit" name="mark_read" value="<?= (int)$notif['id'] ?>" class="btn-mark-read"><i class="fas fa-check"></i> Mark as read</button>
                            </form>
                        <?php else: ?>
                            <span class="btn-mark-read" style="background: #9ca3af; cursor: default; opacity: 0.6;">
                                <i class="fas fa-check-circle"></i> Read
                            </span>
                        <?php endif; ?>

                        <!-- DELETE BUTTON -->
                        <form method="POST" action="delete_notification.php" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
                            <input type="hidden" name="id" value="<?= (int)$notif['id'] ?>">
                            <button type="submit" class="btn-mark-read btn-delete-notif" onclick="return confirm('Are you sure you want to delete this notification?')"><i class="fas fa-trash-alt"></i> Delete</button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h4>No Notifications</h4>
                <p>You have no notifications at this time.</p>
                <small>When you have updates on your requests or borrowed assets, they will appear here.</small>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Particle system
document.addEventListener('DOMContentLoaded', function() {
    const particlesContainer = document.getElementById('particlesContainer');
    if (particlesContainer) {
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
    }
});

// Auto-hide alerts after 3 seconds
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'all 0.5s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateX(30px) scale(0.95)';
            setTimeout(() => alert.remove(), 500);
        }, 3000);
    });
}, 1000);

// SCROLL REVEAL
const revealElements = document.querySelectorAll('.reveal, .reveal-left');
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

// Magnetic button effect
document.querySelectorAll('.btn-mark-read').forEach(btn => {
    if (btn.style.cursor !== 'default') {
        btn.addEventListener('mousemove', function(e) {
            const rect = this.getBoundingClientRect();
            const x = e.clientX - rect.left - rect.width / 2;
            const y = e.clientY - rect.top - rect.height / 2;
            this.style.transform = `translate(${x * 0.1}px, ${y * 0.1}px)`;
        });
        btn.addEventListener('mouseleave', function() {
            this.style.transform = '';
        });
    }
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
            } else {
                headerTitle.style.whiteSpace = 'normal';
            }
        };
        setTimeout(typeWriter, 300);
    }
});
</script>

</body>
</html>