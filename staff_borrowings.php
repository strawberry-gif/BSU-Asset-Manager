<?php
include 'config.php';
requireStaff();

// Process return request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_asset'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Invalid security token. Please refresh and try again.'); }
    $borrowing_id = (int)$_POST['borrowing_id'];
    
    $updateStmt = $conn->prepare("UPDATE borrowings SET status = 'pending_return', staff_return_date = NOW() WHERE id = ? AND borrower_id = ? AND status = 'borrowed'");
    $updateStmt->bind_param("ii", $borrowing_id, $_SESSION['user_id']);
    $updateStmt->execute();
    
    if ($updateStmt->affected_rows > 0) {
        $success_msg = "Asset marked as returned! Waiting for admin confirmation.";
    } else {
        $error_msg = "Failed to return asset. Please try again.";
    }
    $updateStmt->close();
}

$success_msg = isset($_GET['success']) ? $_GET['success'] : (isset($success_msg) ? $success_msg : '');
$error_msg = isset($_GET['error']) ? $_GET['error'] : (isset($error_msg) ? $error_msg : '');

// Get staff's reserved assets (awaiting claim)
$reservedBorrowings = $conn->query("
    SELECT b.*, a.equipment_id, a.resource_name, r.expected_return_date as request_return_date,
           r.purpose, r.admin_notes
    FROM borrowings b
    JOIN assets a ON b.asset_id = a.id
    JOIN requests r ON b.request_id = r.id
    WHERE b.borrower_id = " . $_SESSION['user_id'] . " AND b.status = 'reserved'
    ORDER BY b.id ASC
");

// Get staff's active borrowings (borrowed only)
$activeBorrowings = $conn->query("
    SELECT b.*, a.equipment_id, a.resource_name, r.expected_return_date as request_return_date,
           r.purpose, r.admin_notes
    FROM borrowings b
    JOIN assets a ON b.asset_id = a.id
    JOIN requests r ON b.request_id = r.id
    WHERE b.borrower_id = " . $_SESSION['user_id'] . " AND b.status = 'borrowed'
    ORDER BY b.expected_return_date ASC
");

// Get staff's pending returns
$pendingReturns = $conn->query("
    SELECT b.*, a.equipment_id, a.resource_name, r.expected_return_date as request_return_date
    FROM borrowings b
    JOIN assets a ON b.asset_id = a.id
    JOIN requests r ON b.request_id = r.id
    WHERE b.borrower_id = " . $_SESSION['user_id'] . " AND b.status = 'pending_return'
    ORDER BY b.staff_return_date DESC
");

// Get staff's returned history
$returnedBorrowings = $conn->query("
    SELECT b.*, a.equipment_id, a.resource_name, r.expected_return_date as request_return_date
    FROM borrowings b
    JOIN assets a ON b.asset_id = a.id
    JOIN requests r ON b.request_id = r.id
    WHERE b.borrower_id = " . $_SESSION['user_id'] . " AND b.status = 'returned'
    ORDER BY b.actual_return_date DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Borrowings - Staff</title>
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
.sidebar { width: 260px; background: var(--sidebar-bg); color: white; padding: 0; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 100; box-shadow: 4px 0 24px rgba(69, 10, 10, 0.3); }
.sidebar-header { padding: 28px 24px; background: rgba(0,0,0,0.2); border-bottom: 1px solid rgba(255,255,255,0.1); }
.sidebar-header h2 { font-size: 20px; font-weight: 700; display: flex; align-items: center; gap: 12px; }
.sidebar-header h2 i { color: #fca5a5; font-size: 24px; }
.nav-menu { padding: 20px 0; flex: 1; }
.nav-item { display: flex; align-items: center; gap: 14px; padding: 14px 24px; color: #fca5a5; text-decoration: none; transition: all 0.3s ease; border-left: 4px solid transparent; font-weight: 500; }
.nav-item:hover { background: rgba(127, 29, 29, 0.6); color: white; border-left-color: #fca5a5; }
.nav-item.active { background: rgba(127, 29, 29, 0.8); color: white; border-left-color: #fca5a5; }
.nav-item i { width: 24px; text-align: center; }
.sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); font-size: 11px; color: #fca5a5; text-align: center; }
.main { flex: 1; margin-left: 260px; padding: 32px; max-width: calc(100% - 260px); }
.header { background: var(--card-bg); padding: 24px 32px; border-radius: 16px; margin-bottom: 32px; display: flex; justify-content: space-between; align-items: center; border: 1px solid var(--border); position: relative; }
.header::before { content: ''; position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: linear-gradient(to bottom, var(--accent), var(--primary)); }
.header-title h3 { font-size: 26px; font-weight: 700; color: var(--primary-dark); }
.user-badge { display: flex; align-items: center; gap: 14px; background: linear-gradient(135deg, #fef2f2, #ffffff); padding: 10px 20px; border-radius: 50px; border: 2px solid var(--border); }
.user-avatar { width: 40px; height: 40px; background: linear-gradient(135deg, var(--primary), var(--accent)); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
.section { background: var(--card-bg); border-radius: 16px; border: 1px solid var(--border); overflow: hidden; margin-bottom: 32px; }
.section-header { padding: 20px 24px; border-bottom: 2px solid var(--border); background: linear-gradient(to right, rgba(254, 242, 242, 0.5), transparent); }
.section-title { font-size: 16px; font-weight: 700; display: flex; align-items: center; gap: 10px; color: var(--primary-dark); }
.table-container { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th { padding: 14px 20px; text-align: left; font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--primary); border-bottom: 1px solid var(--border); background: #fef2f2; }
td { padding: 14px 20px; border-bottom: 1px solid #fee2e2; font-size: 13px; }
.status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; }
.status-borrowed { background: rgba(37, 99, 235, 0.1); color: #1d4ed8; }
.status-pending-return { background: rgba(217, 119, 6, 0.1); color: #b45309; }
.status-returned { background: rgba(22, 163, 74, 0.1); color: #15803d; }
.status-overdue { background: rgba(220, 38, 38, 0.1); color: #991b1b; }
.status-reserved { background: rgba(139, 92, 246, 0.1); color: #7c3aed; }
.btn-sm { padding: 8px 16px; border-radius: 8px; text-decoration: none; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; transition: all 0.3s ease; cursor: pointer; border: none; }
.btn-return { background: linear-gradient(135deg, #16a34a, #22c55e); color: white; }
.btn-return:hover { transform: translateY(-2px); filter: brightness(1.05); }
.btn-claim { background: linear-gradient(135deg, #8b5cf6, #7c3aed); color: white; }
.btn-claim:hover { transform: translateY(-2px); filter: brightness(1.05); }
.empty-state { text-align: center; padding: 60px; color: var(--text-muted); }
.empty-state i { font-size: 48px; margin-bottom: 16px; opacity: 0.3; }
.alert { padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; animation: slideDown 0.3s ease; }
.alert-success { background: #dcfce7; color: #15803d; border-left: 4px solid #16a34a; }
.alert-error { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }
@keyframes slideDown { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }

/* ===== ANIMATIONS ===== */
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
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
@keyframes glow {
    0%, 100% { box-shadow: 0 0 5px rgba(127, 29, 29, 0.3); }
    50% { box-shadow: 0 0 20px rgba(127, 29, 29, 0.6), 0 0 40px rgba(220, 38, 38, 0.2); }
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

/* Status badge glow */
.status-badge {
    animation: glow 3s ease-in-out infinite;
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

@media (max-width: 1024px) { .sidebar { transform: translateX(-100%); } .main { margin-left: 0; } }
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
        <a href="staff_borrowings.php" class="nav-item active"><i class="fas fa-hand-holding"></i><span>My Borrowings</span></a>
        <a href="staff_request.php" class="nav-item"><i class="fas fa-plus-circle"></i><span>New Request</span></a>
        <a href="transactions.php" class="nav-item"><i class="fas fa-history"></i><span>Logs</span></a>
        <a href="staff_notifications.php" class="nav-item"><i class="fas fa-bell"></i><span>Notifications</span></a>
        <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>
    <div class="sidebar-footer">Staff Panel v2.0</div>
</div>

<div class="main">
    <div class="header">
        <div class="header-title">
            <h3>My Borrowings</h3>
            <p>Track your borrowed assets and return dates</p>
        </div>
        <div class="user-badge">
            <div class="user-avatar"><i class="fas fa-user"></i></div>
            <div class="user-info">
                <span><?= e($_SESSION['full_name'] ?? 'Staff') ?></span>
                <small>Faculty Staff</small>
            </div>
        </div>
    </div>

    <?php if ($success_msg): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= e($success_msg) ?></div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= e($error_msg) ?></div>
    <?php endif; ?>

    <!-- Reserved Assets Section -->
    <div class="section">
        <div class="section-header">
            <div class="section-title"><i class="fas fa-clock"></i> Reserved Assets (Awaiting Claim)</div>
        </div>
        <div class="table-container">
            <?php if ($reservedBorrowings && $reservedBorrowings->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Asset ID</th>
                            <th>Asset Name</th>
                            <th>Reserved Date</th>
                            <th>Expected Return</th>
                            <th>Purpose</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($borrow = $reservedBorrowings->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?= e($borrow['equipment_id']) ?></strong></td>
                                <td><?= e($borrow['resource_name']) ?></td>
                                <td><?= formatDate($borrow['borrowed_at']) ?></td>
                                <td><?= formatDate($borrow['expected_return_date']) ?></td>
                                <td><small><?= e(substr($borrow['purpose'], 0, 60)) ?>...</small></td>
                                <td>
                                    <form method="POST" action="claim_asset.php" style="display:inline;" onsubmit="return confirm('Claim this asset? Status will change to In-Use.')"><input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>"><input type="hidden" name="id" value="<?= (int)$borrow['id'] ?>"><button type="submit" class="btn-sm btn-claim"><i class="fas fa-play"></i> Start Using</button></form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No reserved assets waiting for claim</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Currently Borrowed Section -->
    <div class="section">
        <div class="section-header">
            <div class="section-title"><i class="fas fa-hand-holding"></i> Currently Borrowed</div>
        </div>
        <div class="table-container">
            <?php if ($activeBorrowings && $activeBorrowings->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Asset ID</th>
                            <th>Asset Name</th>
                            <th>Borrowed Date</th>
                            <th>Expected Return</th>
                            <th>Purpose</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($borrow = $activeBorrowings->fetch_assoc()): 
                            $overdue = isOverdue($borrow['expected_return_date']);
                        ?>
                            <tr>
                                    <td><strong><?= e($borrow['equipment_id']) ?></strong></td>
                                    <td><?= e($borrow['resource_name']) ?></td>
                                    <td><?= formatDate($borrow['borrowed_at']) ?></td>
                                    <td style="<?= $overdue ? 'color:#dc2626;font-weight:700;' : '' ?>">
                                        <?= formatDate($borrow['expected_return_date']) ?>
                                        <?php if ($overdue): ?><span class="status-badge status-overdue">OVERDUE</span><?php endif; ?>
                                    </td>
                                    <td><small><?= e(substr($borrow['purpose'], 0, 60)) ?>...</small></td>
                                    <td><span class="status-badge status-borrowed">Borrowed</span></td>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
                                            <input type="hidden" name="borrowing_id" value="<?= (int)$borrow['id'] ?>">
                                            <button type="submit" name="return_asset" class="btn-sm btn-return" onclick="return confirm('Return this asset? This will notify the admin.')">
                                                <i class="fas fa-undo"></i> Return
                                            </button>
                                        </form>
                                    </td>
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

    <!-- Pending Returns Section -->
    <div class="section">
        <div class="section-header">
            <div class="section-title"><i class="fas fa-clock"></i> Pending Admin Confirmation</div>
        </div>
        <div class="table-container">
            <?php if ($pendingReturns && $pendingReturns->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Asset ID</th>
                            <th>Asset Name</th>
                            <th>Borrowed Date</th>
                            <th>Return Date (Staff)</th>
                            <th>Expected Return</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($borrow = $pendingReturns->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?= e($borrow['equipment_id']) ?></strong></td>
                                <td><?= e($borrow['resource_name']) ?></td>
                                <td><?= formatDate($borrow['borrowed_at']) ?></td>
                                <td><?= formatDate($borrow['staff_return_date']) ?></td>
                                <td><?= formatDate($borrow['expected_return_date']) ?></td>
                                <td><span class="status-badge status-pending-return">Pending Admin</span></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No pending confirmations</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Return History Section -->
    <div class="section">
        <div class="section-header">
            <div class="section-title"><i class="fas fa-history"></i> Return History</div>
        </div>
        <div class="table-container">
            <?php if ($returnedBorrowings && $returnedBorrowings->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Asset ID</th>
                            <th>Asset Name</th>
                            <th>Borrowed Date</th>
                            <th>Returned Date</th>
                            <th>Expected Return</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($borrow = $returnedBorrowings->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?= e($borrow['equipment_id']) ?></strong></td>
                                <td><?= e($borrow['resource_name']) ?></td>
                                <td><?= formatDate($borrow['borrowed_at']) ?></td>
                                <td><?= formatDate($borrow['actual_return_date']) ?></td>
                                <td><?= formatDate($borrow['expected_return_date']) ?></td>
                                <td><span class="status-badge status-returned"><i class="fas fa-check"></i> Returned</span></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No return history</p>
                </div>
            <?php endif; ?>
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

// Scroll reveal animation
const observerOptions = { threshold: 0.1, rootMargin: '0px 0px -50px 0px' };
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

document.querySelectorAll('.section').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(30px)';
    el.style.transition = 'all 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
    observer.observe(el);
});

// Magnetic button effect
document.querySelectorAll('.btn-sm').forEach(btn => {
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
            } else {
                headerTitle.style.whiteSpace = 'normal';
            }
        };
        setTimeout(typeWriter, 300);
    }
});

// Auto-hide alerts
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(alert => {
        alert.style.transition = 'all 0.3s ease';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 300);
    });
}, 3000);
</script>

</body>
</html>