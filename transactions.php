<?php
session_start();
include 'config.php';

requireLogin();

// Helper function to format action display
function formatActionDisplay($action, $status_from, $status_to) {
    // Convert pending_return to returned
    if ($action === 'completed_return' || 
        ($status_from === 'pending_return' && $status_to === 'returned') ||
        $action === 'returned') {
        return 'returned';
    }
    // Map 'start_use' to 'claimed'
    if ($action === 'start_use') {
        return 'claimed';
    }
    return $action;
}

// Helper function to get action class
function getActionClass($action, $status_from, $status_to) {
    $display = formatActionDisplay($action, $status_from, $status_to);
    $classes = [
        'requested' => 'action-requested',
        'approved' => 'action-approved',
        'rejected' => 'action-rejected',
        'returned' => 'action-returned',
        'claimed' => 'action-claimed'
    ];
    return $classes[$display] ?? 'action-default';
}

// Helper function to get action icon
function getActionIcon($action, $status_from, $status_to) {
    $display = formatActionDisplay($action, $status_from, $status_to);
    $icons = [
        'requested' => 'fa-paper-plane',
        'approved' => 'fa-check-circle',
        'rejected' => 'fa-times-circle',
        'returned' => 'fa-undo-alt',
        'claimed' => 'fa-hand-peace'
    ];
    return $icons[$display] ?? 'fa-clock';
}

// Staff can only see their own transactions
if (isStaff()) {
    $stmt = $conn->prepare("
        SELECT t.*, a.resource_name, a.equipment_id 
        FROM transactions t 
        LEFT JOIN assets a ON t.asset_id = a.id 
        WHERE t.user_id = ? 
        ORDER BY t.id DESC
    ");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    // Admin sees all transactions
    $stmt = $conn->prepare("
        SELECT t.*, u.full_name, a.resource_name, a.equipment_id 
        FROM transactions t 
        LEFT JOIN users u ON t.user_id = u.id 
        LEFT JOIN assets a ON t.asset_id = a.id 
        ORDER BY t.id DESC
    ");
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Transaction Logs - BSU Asset Manager</title>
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

/* SIDEBAR */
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

/* STATS BAR - Total Logs Card */
.stats-bar { margin-bottom: 24px; }
.stat-pill { 
    background: var(--card-bg); 
    padding: 16px 24px; 
    border-radius: 12px; 
    border: 1px solid var(--border); 
    display: flex; 
    align-items: center; 
    gap: 16px; 
    box-shadow: 0 2px 8px rgba(69, 10, 10, 0.05);
    transition: all 0.3s ease;
    width: fit-content;
}
.stat-pill:hover { 
    transform: translateY(-2px); 
    box-shadow: 0 8px 24px rgba(69, 10, 10, 0.12);
    border-color: var(--accent);
}
.stat-pill-icon { 
    width: 48px; 
    height: 48px; 
    border-radius: 12px; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    font-size: 22px; 
    background: linear-gradient(135deg, rgba(127, 29, 29, 0.15), rgba(220, 38, 38, 0.08)); 
    color: var(--primary);
    transition: all 0.3s ease;
}
.stat-pill:hover .stat-pill-icon {
    background: linear-gradient(135deg, var(--primary), var(--accent));
    color: white;
    transform: scale(1.05);
}
.stat-pill-info { line-height: 1.3; }
.stat-pill-label { 
    font-size: 12px; 
    font-weight: 600; 
    color: var(--text-muted); 
    text-transform: uppercase; 
    letter-spacing: 0.5px; 
}
.stat-pill-value { 
    font-size: 28px; 
    font-weight: 800; 
    color: var(--primary-dark);
}

/* CONTENT CARD */
.content-card { background: var(--card-bg); border-radius: 16px; border: 1px solid var(--border); overflow: hidden; animation: fadeInUp 0.6s ease; }

/* TOOLBAR */
.toolbar { padding: 20px 24px; border-bottom: 2px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; }
.toolbar-title { font-size: 16px; font-weight: 700; color: var(--primary-dark); display: flex; align-items: center; gap: 10px; }
.toolbar-title i { color: var(--accent); }

/* TRANSACTION COUNT BADGE - MAY DESIGN */
.transaction-count { 
    background: linear-gradient(135deg, var(--primary), var(--primary-light)); 
    color: white; 
    padding: 8px 20px; 
    border-radius: 30px; 
    font-size: 14px; 
    font-weight: 700; 
    letter-spacing: 0.5px; 
    text-transform: uppercase; 
    box-shadow: 0 4px 12px rgba(127, 29, 29, 0.3);
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 10px;
}
.transaction-count i {
    font-size: 14px;
    animation: pulse 1.5s ease-in-out infinite;
}
.transaction-count:hover { 
    transform: translateY(-2px); 
    box-shadow: 0 8px 20px rgba(220, 38, 38, 0.4);
    background: linear-gradient(135deg, var(--accent), var(--primary));
}

/* TABLE */
.table-container { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th { padding: 14px 20px; text-align: left; font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--primary); border-bottom: 1px solid var(--border); background: #fef2f2; }
td { padding: 14px 20px; border-bottom: 1px solid #fee2e2; font-size: 13px; }
tbody tr:hover { background: rgba(254, 242, 242, 0.5); }

/* LOG ID */
.log-id { font-weight: 700; color: var(--primary-dark); font-size: 14px; display: flex; align-items: center; gap: 8px; }
.log-id::before { content: '#'; color: var(--accent); font-weight: 800; }

/* ASSET NAME */
.asset-name { font-weight: 600; color: var(--text-dark); display: flex; align-items: center; gap: 10px; }
.asset-name i { color: var(--primary-light); font-size: 14px; }

/* USER NAME */
.user-name { display: inline-flex; align-items: center; gap: 8px; background: linear-gradient(135deg, rgba(127, 29, 29, 0.1), rgba(220, 38, 38, 0.05)); color: var(--primary); padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: 700; }
.user-name i { font-size: 12px; }

/* ACTION BADGES */
.action-badge { display: inline-flex; align-items: center; gap: 8px; padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 600; animation: glow 3s ease-in-out infinite; }
.action-badge i { font-size: 11px; }
.action-requested { background: rgba(217, 119, 6, 0.1); color: #b45309; }
.action-approved { background: rgba(22, 163, 74, 0.1); color: #15803d; }
.action-rejected { background: rgba(220, 38, 38, 0.1); color: #991b1b; }
.action-returned { background: rgba(139, 92, 246, 0.1); color: #6d28d9; }
.action-claimed { background: rgba(37, 99, 235, 0.1); color: #1d4ed8; }
.action-default { background: rgba(37, 99, 235, 0.1); color: #1d4ed8; }

/* STATUS CHANGE */
.status-change { margin-top: 4px; font-size: 10px; color: var(--text-muted); display: inline-flex; align-items: center; gap: 6px; background: rgba(0,0,0,0.03); padding: 2px 8px; border-radius: 12px; }
.status-change i { font-size: 9px; color: var(--accent); }
.status-change .from { color: #d97706; }
.status-change .to { color: #16a34a; }

/* TIMESTAMP */
.timestamp { color: var(--text-muted); font-size: 12px; font-weight: 500; display: flex; align-items: center; gap: 8px; }
.timestamp i { color: var(--primary-light); font-size: 11px; }

/* EMPTY STATE */
.empty-state { text-align: center; padding: 60px; color: var(--text-muted); }
.empty-state i { font-size: 48px; margin-bottom: 16px; opacity: 0.3; }

/* ANIMATIONS */
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}
@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-6px); }
}
@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}
@keyframes glow {
    0%, 100% { box-shadow: 0 0 5px rgba(127, 29, 29, 0.3); }
    50% { box-shadow: 0 0 15px rgba(127, 29, 29, 0.5), 0 0 25px rgba(220, 38, 38, 0.2); }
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

/* Nav item hover effect */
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
.content-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 32px rgba(69, 10, 10, 0.12);
    transition: all 0.3s ease;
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

/* Icon animations */
.toolbar-title i {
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

/* Scrollbar styling */
::-webkit-scrollbar { width: 8px; height: 8px; }
::-webkit-scrollbar-track { background: #fef2f2; }
::-webkit-scrollbar-thumb { background: linear-gradient(var(--primary), var(--accent)); border-radius: 4px; }
::-webkit-scrollbar-thumb:hover { background: var(--primary-dark); }

/* Smooth page transitions */
.main {
    animation: fadeInUp 0.5s ease;
}

@media (max-width: 1024px) { .sidebar { transform: translateX(-100%); } .main { margin-left: 0; max-width: 100%; } }
@media (max-width: 640px) { .main { padding: 20px; } .header { flex-direction: column; gap: 16px; text-align: center; } th, td { padding: 12px 16px; } .toolbar { flex-direction: column; align-items: flex-start; } }
</style>
</head>
<body>

<!-- Particle Background -->
<div class="particles" id="particlesContainer"></div>

<div class="sidebar">
    <div class="sidebar-header"><h2><i class="fas fa-cube"></i> ASSET MANAGER</h2></div>
    <div class="nav-menu">
        <?php if (isAdmin()): ?>
            <a href="admin_dashboard.php" class="nav-item"><i class="fas fa-chart-pie"></i><span>Dashboard</span></a>
            <a href="admin_assets.php" class="nav-item"><i class="fas fa-boxes"></i><span>Assets</span></a>
            <a href="admin_requests.php" class="nav-item"><i class="fas fa-clipboard-list"></i><span>Requests</span></a>
            <a href="admin_borrowings.php" class="nav-item"><i class="fas fa-hand-holding"></i><span>Borrowings</span></a>
            <a href="transactions.php" class="nav-item active"><i class="fas fa-history"></i><span>Logs</span></a>
            <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
        <?php else: ?>
            <a href="staff_dashboard.php" class="nav-item"><i class="fas fa-chart-pie"></i><span>Dashboard</span></a>
            <a href="staff_requests.php" class="nav-item"><i class="fas fa-clipboard-list"></i><span>My Requests</span></a>
            <a href="staff_borrowings.php" class="nav-item"><i class="fas fa-hand-holding"></i><span>My Borrowings</span></a>
            <a href="staff_request.php" class="nav-item"><i class="fas fa-plus-circle"></i><span>New Request</span></a>
            <a href="transactions.php" class="nav-item active"><i class="fas fa-history"></i><span>Logs</span></a>
            <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
        <?php endif; ?>
    </div>
    <div class="sidebar-footer">Asset Manager System v2.0</div>
</div>

<div class="main">
    <div class="header">
        <div class="header-title">
            <h3>Transaction Logs</h3>
            <p><?= isAdmin() ? 'Track all asset status changes and activity' : 'View your asset activity history' ?></p>
        </div>
        <div class="user-badge">
            <div class="user-avatar"><i class="fas fa-user"></i></div>
            <div class="user-info">
                <span><?= e($_SESSION['full_name'] ?? 'User') ?></span>
                <small><?= isAdmin() ? 'Administrator' : 'Faculty Staff' ?></small>
            </div>
        </div>
    </div>

    <!-- Total Logs Card -->
    <div class="stats-bar">
        <div class="stat-pill">
            <div class="stat-pill-icon"><i class="fas fa-list-ol"></i></div>
            <div class="stat-pill-info">
                <div class="stat-pill-label">Total Logs</div>
                <div class="stat-pill-value" id="totalLogs"><?= $result->num_rows ?></div>
            </div>
        </div>
    </div>

    <div class="content-card">
        <div class="toolbar">
            <div class="toolbar-title"><i class="fas fa-clock-rotate-left"></i> Activity History</div>
            <span class="transaction-count">
                <i class="fas fa-database"></i>
                <?= $result->num_rows ?> Records
            </span>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Log ID</th>
                        <th>Asset</th>
                        <?php if (isAdmin()): ?><th>User</th><?php endif; ?>
                        <th>Action</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $hasData = false;
                    while($row = $result->fetch_assoc()) { 
                        $hasData = true;
                        $actionDisplay = formatActionDisplay($row['action'], $row['status_from'], $row['status_to']);
                        $actionClass = getActionClass($row['action'], $row['status_from'], $row['status_to']);
                        $actionIcon = getActionIcon($row['action'], $row['status_from'], $row['status_to']);
                    ?>
                    <tr>
                        <td><span class="log-id"><?= (int)$row['id'] ?></span></td>
                        <td>
                            <span class="asset-name">
                                <i class="fas fa-box"></i>
                                <?= e($row['resource_name'] ?? 'Asset #'.$row['asset_id']) ?>
                                <?php if ($row['equipment_id']): ?>
                                    <small style="color: var(--text-muted);">(<?= e($row['equipment_id']) ?>)</small>
                                <?php endif; ?>
                            </span>
                        </td>
                        <?php if (isAdmin()): ?>
                        <td>
                            <span class="user-name">
                                <i class="fas fa-user"></i>
                                <?= e($row['full_name'] ?? 'User #'.$row['user_id']) ?>
                            </span>
                        </td>
                        <?php endif; ?>
                        <td>
                            <span class="action-badge <?= $actionClass ?>">
                                <i class="fas <?= $actionIcon ?>"></i>
                                <?= ucfirst($actionDisplay) ?>
                            </span>
                            <?php if ($row['status_from'] && $row['status_to']): ?>
                                <div class="status-change">
                                    <i class="fas fa-exchange-alt"></i>
                                    <span class="from"><?= ucfirst(str_replace('_', ' ', e($row['status_from']))) ?></span>
                                    <i class="fas fa-arrow-right"></i>
                                    <span class="to"><?= ucfirst(str_replace('_', ' ', e($row['status_to']))) ?></span>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="timestamp">
                                <i class="far fa-clock"></i>
                                <?= date('M d, Y h:i A', strtotime($row['created_at'])) ?>
                            </span>
                        </td>
                    </tr>
                    <?php } ?>
                    
                    <?php if (!$hasData): ?>
                    <tr>
                        <td colspan="<?= isAdmin() ? 5 : 4 ?>">
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <h4>No Transactions Found</h4>
                                <p><?= isAdmin() ? 'Activity will appear here once assets are used, reserved, or returned.' : 'You have no activity yet. Start by reserving an asset!' ?></p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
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

// Counter animation for total logs
const totalLogsEl = document.getElementById('totalLogs');
if (totalLogsEl) {
    const target = parseInt(totalLogsEl.textContent) || 0;
    if (target > 0) {
        let start = 0;
        totalLogsEl.textContent = '0';
        const increment = target / 30;
        const timer = setInterval(() => {
            start += increment;
            if (start >= target) {
                totalLogsEl.textContent = target;
                clearInterval(timer);
            } else {
                totalLogsEl.textContent = Math.floor(start);
            }
        }, 30);
    }
}

// Intersection Observer for scroll animations
const observerOptions = { threshold: 0.1, rootMargin: '0px 0px -50px 0px' };
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

document.querySelectorAll('.content-card, .stat-pill').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(30px)';
    el.style.transition = 'all 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
    observer.observe(el);
});

// Magnetic button effect
document.querySelectorAll('.transaction-count, .stat-pill').forEach(btn => {
    if (btn) {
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
            }
        };
        setTimeout(typeWriter, 300);
    }
});
</script>

</body>
</html>