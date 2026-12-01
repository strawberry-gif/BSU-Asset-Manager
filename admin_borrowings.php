<?php
include 'config.php';
requireAdmin();

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'active';
$validFilters = ['active', 'pending', 'reserved', 'returned', 'all'];

if (!in_array($filter, $validFilters)) {
    $filter = 'active';
}

$sql = "SELECT b.*, a.equipment_id, a.resource_name, u.full_name as borrower_name,
               r.expected_return_date as request_return_date, r.purpose
        FROM borrowings b
        JOIN assets a ON b.asset_id = a.id
        JOIN users u ON b.borrower_id = u.id
        JOIN requests r ON b.request_id = r.id";

if ($filter === 'active') {
    $sql .= " WHERE b.status = 'borrowed'";
} elseif ($filter === 'pending') {
    $sql .= " WHERE b.status = 'pending_return'";
} elseif ($filter === 'reserved') {
    $sql .= " WHERE b.status = 'reserved'";
} elseif ($filter === 'returned') {
    $sql .= " WHERE b.status = 'returned'";
}

$sql .= " ORDER BY 
          CASE b.status 
            WHEN 'reserved' THEN 0
            WHEN 'pending_return' THEN 1 
            WHEN 'borrowed' THEN 2 
            ELSE 3 
          END,
          b.expected_return_date ASC";

$borrowings = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Borrowings - Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }

:root {
    --primary: #7f1d1d; --primary-light: #991b1b; --primary-dark: #450a0a;
    --accent: #dc2626; --success: #16a34a; --warning: #d97706; --info: #2563eb;
    --purple-haze: #8b5cf6; --purple-dark: #7c3aed;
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

/* FILTER TABS */
.filter-tabs { display: flex; gap: 10px; margin-bottom: 24px; flex-wrap: wrap; animation: fadeInUp 0.5s ease 0.3s both; }
.filter-tab { padding: 8px 20px; border-radius: 20px; text-decoration: none; font-size: 13px; font-weight: 600; background: white; border: 2px solid var(--border); color: var(--text-muted); transition: all 0.3s ease; }
.filter-tab:hover { border-color: var(--primary-light); color: var(--primary); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(127, 29, 29, 0.15); }
.filter-tab.active { background: linear-gradient(135deg, var(--primary), var(--accent)); color: white; border-color: var(--primary); }

/* CONTENT CARD */
.content-card { background: var(--card-bg); border-radius: 16px; border: 1px solid var(--border); overflow: hidden; animation: fadeInUp 0.6s ease; }
.content-card:hover { box-shadow: 0 12px 40px rgba(69, 10, 10, 0.1); transition: box-shadow 0.4s ease; }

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
.status-borrowed { background: rgba(37, 99, 235, 0.1); color: #1d4ed8; }
.status-pending-return { background: rgba(217, 119, 6, 0.1); color: #b45309; }
.status-returned { background: rgba(22, 163, 74, 0.1); color: #15803d; }
.status-overdue { background: rgba(220, 38, 38, 0.1); color: #991b1b; }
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
    transition: none;
    cursor: pointer;
    border: none;
}
.btn-complete { background: linear-gradient(135deg, #16a34a, #22c55e); color: white; }
.btn-complete:hover { background: linear-gradient(135deg, #15803d, #16a34a); }

.btn-waiting { 
    background: linear-gradient(135deg, #8b5cf6, #7c3aed); 
    color: white; 
    cursor: not-allowed; 
    opacity: 0.85;
    animation: purpleGlow 3s ease-in-out infinite;
}
.btn-waiting:hover {
    background: linear-gradient(135deg, #8b5cf6, #7c3aed);
    opacity: 0.85;
}

@keyframes purpleGlow {
    0%, 100% { box-shadow: 0 0 5px rgba(139, 92, 246, 0.3); }
    50% { box-shadow: 0 0 15px rgba(139, 92, 246, 0.6), 0 0 25px rgba(139, 92, 246, 0.3); }
}

.done-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    background: rgba(22, 163, 74, 0.1);
    color: #15803d;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    animation: glow 3s ease-in-out infinite;
}
.done-badge i {
    font-size: 11px;
}

@keyframes glow {
    0%, 100% { box-shadow: 0 0 5px rgba(127, 29, 29, 0.3); }
    50% { box-shadow: 0 0 15px rgba(127, 29, 29, 0.5), 0 0 25px rgba(220, 38, 38, 0.2); }
}

/* ALERTS */
.alert { padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; animation: slideDown 0.3s ease; }
.alert-success { background: #dcfce7; color: #15803d; border-left: 4px solid #16a34a; }
.alert-error { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }

/* EMPTY STATE */
.empty-state { text-align: center; padding: 60px; color: var(--text-muted); }
.empty-state i { font-size: 48px; margin-bottom: 16px; opacity: 0.3; }

/* ANIMATIONS */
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
        <a href="admin_dashboard.php" class="nav-item"><i class="fas fa-chart-pie"></i><span>Dashboard</span></a>
        <a href="admin_assets.php" class="nav-item"><i class="fas fa-boxes"></i><span>Manage Assets</span></a>
        <a href="admin_requests.php" class="nav-item"><i class="fas fa-clipboard-list"></i><span>Requests</span></a>
        <a href="admin_borrowings.php" class="nav-item active"><i class="fas fa-hand-holding"></i><span>Borrowings</span></a>
        <a href="transactions.php" class="nav-item"><i class="fas fa-history"></i><span>Logs</span></a>
        <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>
    <div class="sidebar-footer">Admin Panel v2.0</div>
</div>

<div class="main">
    <div class="header">
        <div class="header-title">
            <h3>Asset Borrowings</h3>
            <p>Track borrowed assets and complete returns</p>
        </div>
        <div class="user-badge">
            <div class="user-avatar"><i class="fas fa-user-shield"></i></div>
            <div class="user-info">
                <span><?= e($_SESSION['full_name'] ?? 'Admin') ?></span>
                <small>Administrator</small>
            </div>
        </div>
    </div>

    <div class="filter-tabs">
        <a href="?filter=active" class="filter-tab <?= $filter === 'active' ? 'active' : '' ?>">Active (Borrowed)</a>
        <a href="?filter=reserved" class="filter-tab <?= $filter === 'reserved' ? 'active' : '' ?>">Reserved</a>
        <a href="?filter=pending" class="filter-tab <?= $filter === 'pending' ? 'active' : '' ?>">Pending Return</a>
        <a href="?filter=returned" class="filter-tab <?= $filter === 'returned' ? 'active' : '' ?>">Completed</a>
        <a href="?filter=all" class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">All</a>
    </div>

    <div class="content-card">
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Borrower</th>
                        <th>Borrowed Date</th>
                        <th>Expected Return</th>
                        <th>Staff Return Date</th>
                        <th>Actual Return Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($borrowings->num_rows > 0): ?>
                        <?php while($borrow = $borrowings->fetch_assoc()): 
                            $isOverdue = $borrow['status'] === 'borrowed' && isOverdue($borrow['expected_return_date']);
                            $isPendingReturn = $borrow['status'] === 'pending_return';
                            $isReturned = $borrow['status'] === 'returned';
                            $isReserved = $borrow['status'] === 'reserved';
                        ?>
                            <tr>
                                <td><strong><?= e($borrow['equipment_id']) ?></strong><br><small><?= e($borrow['resource_name']) ?></small></td>
                                <td><i class="fas fa-user"></i> <?= e($borrow['borrower_name']) ?></td>
                                <td><?= formatDate($borrow['borrowed_at']) ?></td>
                                <td style="<?= $isOverdue ? 'color:#dc2626;font-weight:700;' : '' ?>">
                                    <?= formatDate($borrow['expected_return_date']) ?>
                                    <?php if ($isOverdue): ?> <span class="status-badge status-overdue">OVERDUE</span><?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                    if ($isPendingReturn && !empty($borrow['staff_return_date'])) {
                                        echo formatDate($borrow['staff_return_date']);
                                    } else {
                                        echo '<span style="color:var(--text-muted);">—</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php 
                                    if ($isReturned && !empty($borrow['actual_return_date'])) {
                                        echo formatDate($borrow['actual_return_date']);
                                    } else {
                                        echo '<span style="color:var(--text-muted);">—</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php if ($isReserved): ?>
                                        <span class="status-badge status-reserved"><i class="fas fa-hourglass-half"></i> Reserved</span>
                                    <?php elseif ($borrow['status'] === 'borrowed'): ?>
                                        <span class="status-badge status-borrowed"><i class="fas fa-book"></i> Borrowed</span>
                                    <?php elseif ($borrow['status'] === 'pending_return'): ?>
                                        <span class="status-badge status-pending-return"><i class="fas fa-clock"></i> Pending Return</span>
                                    <?php else: ?>
                                        <span class="status-badge status-returned"><i class="fas fa-check-circle"></i> Completed</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($borrow['status'] === 'pending_return'): ?>
                                        <form method="POST" action="admin_complete_return.php" style="display:inline;" onsubmit="return confirm('Complete this return? This will mark the asset as available.')"><input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>"><input type="hidden" name="id" value="<?= (int)$borrow['id'] ?>"><button type="submit" class="btn-sm btn-complete"><i class="fas fa-check"></i> Complete</button></form>
                                    <?php elseif ($borrow['status'] === 'reserved'): ?>
                                        <span class="btn-sm btn-waiting">
                                            <i class="fas fa-hourglass-half"></i> Awaiting Claim
                                        </span>
                                    <?php elseif ($borrow['status'] === 'borrowed'): ?>
                                        <span class="btn-sm btn-waiting">
                                            <i class="fas fa-hourglass-half"></i> Waiting
                                        </span>
                                    <?php else: ?>
                                        <span class="done-badge">
                                            <i class="fas fa-check-circle"></i> Done
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8"><div class="empty-state"><i class="fas fa-inbox"></i><p>No borrowings found</p></div></td>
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

// Auto-hide alerts
setTimeout(() => {
    document.querySelectorAll('.alert').forEach((alert, i) => {
        setTimeout(() => {
            alert.style.transition = 'all 0.5s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateX(30px) scale(0.95)';
            setTimeout(() => alert.remove(), 500);
        }, i * 150);
    });
}, 4000);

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