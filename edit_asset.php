<?php
include 'config.php';
requireAdmin();

$error = "";
$success = "";
$asset_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Check if asset can be edited (only Available or Under Maintenance)
$checkStmt = $conn->prepare("SELECT status FROM assets WHERE id = ?");
$checkStmt->bind_param("i", $asset_id);
$checkStmt->execute();
$statusResult = $checkStmt->get_result()->fetch_assoc();
$checkStmt->close();

if (!$statusResult) {
    header("Location: admin_assets.php?error=Asset not found!");
    exit();
}

// NEW: Block editing for both In-Use and Reserved
if (in_array($statusResult['status'], ['In-Use', 'Reserved'])) {
    header("Location: admin_assets.php?error=Cannot edit asset while it is " . $statusResult['status'] . "! Please wait for it to be returned or claimed.");
    exit();
}

// Get asset data
$assetStmt = $conn->prepare("SELECT a.*, c.name as category_name FROM assets a LEFT JOIN categories c ON a.category_id = c.id WHERE a.id = ?");
$assetStmt->bind_param("i", $asset_id);
$assetStmt->execute();
$asset = $assetStmt->get_result()->fetch_assoc();
$assetStmt->close();

// Get categories
$catStmt = $conn->prepare("SELECT * FROM categories ORDER BY name ASC");
$catStmt->execute();
$categories = $catStmt->get_result();
$catStmt->close();

// Process update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_asset'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Invalid security token. Please refresh and try again.'); }
    $equipment_id = trim($_POST['equipment_id'] ?? '');
    $resource_name = trim($_POST['resource_name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $status = $_POST['status'] ?? 'Available';
    $allowedStatuses = ['Available', 'Under Maintenance'];
    if (!in_array($status, $allowedStatuses, true)) { $status = $asset['status']; }

    if (empty($equipment_id) || empty($resource_name) || $category_id <= 0) {
        $error = "Equipment ID, Resource Name, and Category are required!";
    } else {
        $checkStmt = $conn->prepare("SELECT id FROM assets WHERE equipment_id = ? AND id != ?");
        $checkStmt->bind_param("si", $equipment_id, $asset_id);
        $checkStmt->execute();
        if ($checkStmt->get_result()->num_rows > 0) {
            $error = "Equipment ID already exists!";
        } else {
            $updateStmt = $conn->prepare("UPDATE assets SET equipment_id = ?, resource_name = ?, category_id = ?, status = ? WHERE id = ?");
            $updateStmt->bind_param("ssisi", $equipment_id, $resource_name, $category_id, $status, $asset_id);

            if ($updateStmt->execute()) {
                $success = "Asset updated successfully!";
                // Refresh asset data
                $refreshStmt = $conn->prepare("SELECT a.*, c.name as category_name FROM assets a LEFT JOIN categories c ON a.category_id = c.id WHERE a.id = ?");
                $refreshStmt->bind_param("i", $asset_id);
                $refreshStmt->execute();
                $asset = $refreshStmt->get_result()->fetch_assoc();
                $refreshStmt->close();
            } else {
                $error = "Failed to update asset!";
            }
            $updateStmt->close();
        }
        $checkStmt->close();
    }
}

$csrfToken = generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Asset - Admin</title>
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

/* INFO NOTE CARDS - ENHANCED */
.info-notes {
    margin-bottom: 28px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.info-card {
    background: linear-gradient(135deg, #fef2f2, #fff7ed);
    border-radius: 14px;
    padding: 16px 20px;
    border-left: 4px solid;
    transition: all 0.3s ease;
    animation: slideIn 0.4s ease backwards;
}
.info-card:nth-child(1) { animation-delay: 0.1s; border-left-color: var(--info); }
.info-card:nth-child(2) { animation-delay: 0.2s; border-left-color: var(--warning); }

.info-card:hover {
    transform: translateX(4px);
    box-shadow: 0 4px 12px rgba(69, 10, 10, 0.08);
}

.info-card-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 8px;
}
.info-icon {
    width: 32px;
    height: 32px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
}
.info-card:nth-child(1) .info-icon {
    background: rgba(37, 99, 235, 0.15);
    color: var(--info);
}
.info-card:nth-child(2) .info-icon {
    background: rgba(217, 119, 6, 0.15);
    color: var(--warning);
}
.info-title {
    font-weight: 700;
    font-size: 14px;
    color: var(--primary-dark);
}
.info-message {
    font-size: 13px;
    color: var(--text-muted);
    line-height: 1.5;
    padding-left: 44px;
}
.info-message strong {
    color: var(--primary);
    font-weight: 600;
}

/* CURRENT ASSIGNEE BADGE (if any) */
.assignee-badge {
    background: linear-gradient(135deg, #f3e8ff, #e9d5ff);
    border-radius: 12px;
    padding: 12px 16px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 12px;
    border: 1px solid #e9d5ff;
}
.assignee-badge i {
    font-size: 20px;
    color: #7c3aed;
}
.assignee-badge span {
    font-size: 13px;
    color: #6d28d9;
    font-weight: 500;
}
.assignee-badge strong {
    color: #4c1d95;
    font-weight: 700;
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
@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-6px); }
}
@keyframes spinSlow {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
@keyframes slideIn {
    from { opacity: 0; transform: translateX(-20px); }
    to { opacity: 1; transform: translateX(0); }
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

/* FORM CARD */
.form-card { 
    background: var(--card-bg); 
    border-radius: 20px; 
    border: 1px solid var(--border); 
    padding: 40px; 
    max-width: 650px; 
    margin: 0 auto; 
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
.form-card:hover { 
    transform: translateY(-4px);
    box-shadow: 0 20px 40px rgba(69, 10, 10, 0.15), 0 0 0 2px rgba(220, 38, 38, 0.1);
}
.form-header { text-align: center; margin-bottom: 32px; }
.form-icon { 
    width: 70px; height: 70px; background: linear-gradient(135deg, var(--primary), var(--accent)); 
    border-radius: 20px; display: flex; align-items: center; justify-content: center; 
    margin: 0 auto 20px;
    transition: all 0.3s ease;
}
.form-card:hover .form-icon {
    transform: scale(1.05) rotate(5deg);
    box-shadow: 0 10px 25px rgba(127, 29, 29, 0.3);
}
.form-icon i { font-size: 30px; color: white; }
.form-header h2 { font-size: 24px; font-weight: 800; color: var(--primary-dark); }
.form-header p { color: var(--text-muted); font-size: 14px; }

/* ALERTS */
.alert { padding: 14px 18px; border-radius: 12px; margin-bottom: 24px; display: flex; align-items: center; gap: 12px; animation: slideDown 0.3s ease; }
.alert-success { background: rgba(22, 163, 74, 0.1); border: 1px solid rgba(22, 163, 74, 0.2); color: #15803d; }
.alert-error { background: rgba(220, 38, 38, 0.1); border: 1px solid rgba(220, 38, 38, 0.2); color: #991b1b; }
@keyframes slideDown {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}

/* FORM GROUPS */
.form-group { margin-bottom: 24px; }
.form-group label { display: block; font-size: 13px; font-weight: 700; color: var(--primary-dark); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; transition: color 0.3s ease; }
.form-group:focus-within label { color: var(--accent); }
.input-wrapper { position: relative; }
.input-wrapper i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--primary-light); transition: all 0.3s ease; }
.input-wrapper input, .input-wrapper select { 
    width: 100%; padding: 14px 16px 14px 48px; border: 2px solid #e5e7eb; 
    border-radius: 12px; outline: none; font-size: 15px; font-weight: 500; 
    transition: all 0.3s ease; background: #fafafa;
}
.input-wrapper input:focus, .input-wrapper select:focus { 
    border-color: var(--accent); background: white; 
    box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.1);
}
.input-wrapper input:focus + i, .input-wrapper select:focus + i { color: var(--accent); transform: translateY(-50%) scale(1.1); }

/* STATUS OPTIONS */
.status-options { display: flex; gap: 15px; flex-wrap: wrap; margin-top: 10px; }
.status-option { display: flex; align-items: center; gap: 8px; cursor: pointer; padding: 8px 16px; border-radius: 12px; border: 2px solid #e5e7eb; transition: all 0.3s ease; background: #fafafa; }
.status-option:hover { border-color: var(--border); transform: translateY(-2px); background: #fef2f2; }
.status-option input[type="radio"] { width: 18px; height: 18px; cursor: pointer; accent-color: var(--accent); }
.status-option:has(input:checked) { border-color: var(--accent); background: rgba(220, 38, 38, 0.05); box-shadow: 0 2px 8px rgba(220, 38, 38, 0.1); }
.status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; }
.status-available-badge { background: rgba(22, 163, 74, 0.1); color: #15803d; }
.status-maintenance-badge { background: rgba(217, 119, 6, 0.1); color: #b45309; }

/* SUBMIT BUTTON */
.submit-btn { 
    width: 100%; padding: 16px; border: none; border-radius: 12px; 
    background: linear-gradient(135deg, var(--primary), var(--accent)); 
    color: white; font-weight: 700; font-size: 16px; cursor: pointer; 
    transition: all 0.3s ease; display: flex; align-items: center; 
    justify-content: center; gap: 10px; margin-top: 20px;
    position: relative;
    overflow: hidden;
}
.submit-btn::before {
    content: ''; position: absolute; top: 0; left: -100%;
    width: 100%; height: 100%; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s ease;
}
.submit-btn:hover::before { left: 100%; }
.submit-btn:hover { transform: translateY(-3px); box-shadow: 0 12px 32px rgba(127, 29, 29, 0.4); }
.submit-btn:active { transform: translateY(-1px); }

/* BACK LINK */
.back-link { display: inline-flex; align-items: center; gap: 8px; margin-top: 24px; color: var(--primary); text-decoration: none; font-size: 14px; font-weight: 600; transition: all 0.3s ease; }
.back-link:hover { color: var(--accent); transform: translateX(-5px); }

/* DIVIDER */
.form-divider {
    margin: 24px 0 16px;
    text-align: center;
    position: relative;
}
.form-divider::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(90deg, transparent, var(--border), transparent);
}
.form-divider span {
    background: var(--card-bg);
    padding: 0 16px;
    font-size: 11px;
    color: var(--text-muted);
    position: relative;
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 600;
}

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

.main {
    animation: fadeInUp 0.5s ease;
}

@media (max-width: 1024px) { .sidebar { transform: translateX(-100%); } .main { margin-left: 0; max-width: 100%; } }
@media (max-width: 640px) { .main { padding: 20px; } .form-card { padding: 28px 20px; } .header { flex-direction: column; gap: 16px; text-align: center; } .info-message { padding-left: 0; margin-top: 8px; } .info-card-header { flex-wrap: wrap; } }
</style>
</head>
<body>

<!-- Particle Background -->
<div class="particles" id="particlesContainer"></div>

<div class="sidebar">
    <div class="sidebar-header"><h2><i class="fas fa-cube"></i> ASSET MANAGER</h2></div>
    <div class="nav-menu">
        <a href="admin_dashboard.php" class="nav-item"><i class="fas fa-chart-pie"></i><span>Dashboard</span></a>
        <a href="admin_assets.php" class="nav-item active"><i class="fas fa-boxes"></i><span>Manage Assets</span></a>
        <a href="admin_requests.php" class="nav-item"><i class="fas fa-clipboard-list"></i><span>Requests</span></a>
        <a href="admin_borrowings.php" class="nav-item"><i class="fas fa-hand-holding"></i><span>Borrowings</span></a>
        <a href="transactions.php" class="nav-item"><i class="fas fa-history"></i><span>Logs</span></a>
        <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>
    <div class="sidebar-footer">Admin Panel v2.0</div>
</div>

<div class="main">
    <div class="header">
        <div class="header-title">
            <h3>Edit Asset</h3>
            <p>Update equipment information</p>
        </div>
        <div class="user-badge">
            <div class="user-avatar"><i class="fas fa-user-shield"></i></div>
            <div class="user-info">
                <span><?= e($_SESSION['full_name'] ?? 'Admin') ?></span>
                <small>Administrator</small>
            </div>
        </div>
    </div>

    <div class="form-card">
        <div class="form-header">
            <div class="form-icon"><i class="fas fa-edit"></i></div>
            <h2>Edit Asset</h2>
            <p>Update the asset details below</p>
        </div>

        <!-- ENHANCED INFO NOTES -->
        <div class="info-notes">
            <div class="info-card">
                <div class="info-card-header">
                    <div class="info-icon"><i class="fas fa-user-check"></i></div>
                    <div class="info-title">📌 Assigned To (Auto-Managed)</div>
                </div>
                <div class="info-message">
                    <strong>"Assigned To"</strong> is automatically managed by the system when requests are approved. 
                    You <strong>cannot manually change</strong> it here. The current assignee will be cleared when the asset is returned.
                </div>
            </div>

            <div class="info-card">
                <div class="info-card-header">
                    <div class="info-icon"><i class="fas fa-shield-alt"></i></div>
                    <div class="info-title">⚠️ In-Use / Reserved Status (Auto-Managed)</div>
                </div>
                <div class="info-message">
                    <strong>"In-Use"</strong> and <strong>"Reserved"</strong> statuses cannot be set manually. They are  
                    <strong>automatically set</strong> when a request is approved, and automatically changed back to  
                    <strong>"Available"</strong> when the asset is returned.
                </div>
            </div>
        </div>

        <!-- Show current assignee if any -->
        <?php if (!empty($asset['assigned_to'])): ?>
        <div class="assignee-badge">
            <i class="fas fa-user-tie"></i>
            <span>Currently assigned to: <strong><?= e($asset['assigned_to']) ?></strong> — This will be cleared upon return.</span>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= e($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="form-group">
                <label for="equipment_id">Equipment ID <span style="color: var(--accent);">*</span></label>
                <div class="input-wrapper">
                    <i class="fas fa-hashtag"></i>
                    <input type="text" id="equipment_id" name="equipment_id" required value="<?= e($asset['equipment_id']) ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="resource_name">Resource Name <span style="color: var(--accent);">*</span></label>
                <div class="input-wrapper">
                    <i class="fas fa-box"></i>
                    <input type="text" id="resource_name" name="resource_name" required value="<?= e($asset['resource_name']) ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="category_id">Category <span style="color: var(--accent);">*</span></label>
                <div class="input-wrapper">
                    <i class="fas fa-tags"></i>
                    <select name="category_id" id="category_id" required>
                        <option value="">Select Category</option>
                        <?php while($cat = $categories->fetch_assoc()): ?>
                            <option value="<?= $cat['id'] ?>" <?= $asset['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <div class="form-divider">
                <span>System Managed Fields</span>
            </div>

            <div class="form-group">
                <label>Status <span style="color: var(--accent);">*</span></label>
                <div class="status-options">
                    <label class="status-option">
                        <input type="radio" name="status" value="Available" <?= $asset['status'] == 'Available' ? 'checked' : '' ?>>
                        <span class="status-badge status-available-badge"><i class="fas fa-check-circle"></i> Available</span>
                    </label>
                    <label class="status-option">
                        <input type="radio" name="status" value="Under Maintenance" <?= $asset['status'] == 'Under Maintenance' ? 'checked' : '' ?>>
                        <span class="status-badge status-maintenance-badge"><i class="fas fa-tools"></i> Under Maintenance</span>
                    </label>
                </div>
                <small style="color: var(--text-muted); display: block; margin-top: 8px;">
                    <i class="fas fa-info-circle"></i> "In-Use" and "Reserved" are auto‑set when requests are approved; "Available" is auto‑set when returned.
                </small>
            </div>

            <button type="submit" name="update_asset" class="submit-btn">
                Update Asset <i class="fas fa-save"></i>
            </button>
        </form>

        <div style="text-align: center; margin-top: 24px;">
            <a href="admin_assets.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Assets</a>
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