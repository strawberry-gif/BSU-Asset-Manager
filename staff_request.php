<?php
include 'config.php';
requireStaff();

$error = "";
$success = "";
$asset_id = isset($_GET['asset_id']) ? (int)$_GET['asset_id'] : 0;

// Get available assets for card display
$assets = $conn->query("SELECT id, equipment_id, resource_name FROM assets WHERE status = 'Available' ORDER BY equipment_id ASC");

// Get selected asset if provided
$selectedAsset = null;
if ($asset_id > 0) {
    $assetQuery = $conn->prepare("SELECT id, equipment_id, resource_name FROM assets WHERE id = ? AND status = 'Available'");
    $assetQuery->bind_param("i", $asset_id);
    $assetQuery->execute();
    $selectedAsset = $assetQuery->get_result()->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Invalid security token. Please refresh and try again.'); }
    $asset_id = (int)$_POST['asset_id'];
    $expected_return_date = $_POST['expected_return_date'];
    $purpose = trim($_POST['purpose']);
    
    if ($asset_id <= 0) {
        $error = "Please select an asset!";
    } elseif (empty($expected_return_date)) {
        $error = "Please select expected return date!";
    } elseif (strtotime($expected_return_date) < strtotime(date('Y-m-d'))) {
        $error = "Expected return date cannot be in the past!";
    } elseif (empty($purpose)) {
        $error = "Please provide a purpose for borrowing!";
    } else {
        // Check if asset is still available
        $checkAsset = $conn->prepare("SELECT status FROM assets WHERE id = ?");
        $checkAsset->bind_param("i", $asset_id);
        $checkAsset->execute();
        $assetStatus = $checkAsset->get_result()->fetch_assoc();
        
        if ($assetStatus['status'] !== 'Available') {
            $error = "This asset is no longer available!";
        } else {
            $conn->begin_transaction();
            try {
                // Insert request
                $stmt = $conn->prepare("INSERT INTO requests (asset_id, requester_id, expected_return_date, purpose, status) VALUES (?, ?, ?, ?, 'pending')");
                $stmt->bind_param("iiss", $asset_id, $_SESSION['user_id'], $expected_return_date, $purpose);
                $stmt->execute();
                $request_id = $stmt->insert_id;
                $stmt->close();
                
                // Log transaction
                $logStmt = $conn->prepare("INSERT INTO transactions (asset_id, user_id, request_id, action, notes) VALUES (?, ?, ?, 'requested', ?)");
                $notes = "Requested for borrowing with expected return on " . date('M d, Y', strtotime($expected_return_date));
                $logStmt->bind_param("iiis", $asset_id, $_SESSION['user_id'], $request_id, $notes);
                $logStmt->execute();
                $logStmt->close();
                
                $conn->commit();
                $success = "Request submitted successfully! Waiting for admin approval.";
                
                // Clear form
                $asset_id = 0;
                $expected_return_date = "";
                $purpose = "";
                
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Failed to submit request: " . $e->getMessage();
            }
        }
        $checkAsset->close();
    }
}

$csrfToken = generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Request Asset - BSU Asset Manager</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }

:root {
    --primary: #7f1d1d; --primary-light: #991b1b; --primary-dark: #450a0a;
    --accent: #dc2626; --success: #16a34a; --info: #2563eb;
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
    max-width: 800px; 
    margin: 0 auto; 
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
.form-card:hover { 
    transform: translateY(-4px);
    box-shadow: 0 20px 40px rgba(69, 10, 10, 0.15), 0 0 0 2px rgba(220, 38, 38, 0.2);
}
.form-header { text-align: center; margin-bottom: 32px; }
.form-icon { 
    width: 64px; height: 64px; 
    background: linear-gradient(135deg, var(--primary), var(--accent)); 
    border-radius: 16px; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    margin: 0 auto 20px;
    transition: all 0.3s ease;
}
.form-card:hover .form-icon {
    transform: scale(1.05);
    box-shadow: 0 8px 20px rgba(127, 29, 29, 0.3);
}
.form-icon i { font-size: 28px; color: white; animation: float 3s ease-in-out infinite; }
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

/* ASSET SELECTOR - CARD BASED */
.asset-selector-label {
    font-size: 13px;
    font-weight: 700;
    color: var(--primary-dark);
    margin-bottom: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.asset-selector-label i {
    color: var(--accent);
}
.asset-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 28px;
}
.asset-card-option {
    background: #fafafa;
    border: 2px solid #e5e7eb;
    border-radius: 16px;
    padding: 16px;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
}
.asset-card-option:hover {
    border-color: var(--border);
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(69, 10, 10, 0.1);
    background: white;
}
.asset-card-option.selected {
    border-color: var(--accent);
    background: linear-gradient(135deg, #fff, #fef2f2);
    box-shadow: 0 4px 15px rgba(220, 38, 38, 0.15);
}
.asset-card-option.selected::before {
    content: '\f00c';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    position: absolute;
    top: -8px;
    right: -8px;
    background: linear-gradient(135deg, var(--success), #059669);
    color: white;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}
.asset-card-icon {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, rgba(127, 29, 29, 0.1), rgba(220, 38, 38, 0.05));
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 12px;
}
.asset-card-icon i {
    font-size: 22px;
    color: var(--primary);
}
.asset-card-id {
    font-weight: 800;
    font-size: 14px;
    color: var(--primary-dark);
    margin-bottom: 4px;
}
.asset-card-name {
    font-size: 12px;
    color: var(--text-muted);
    line-height: 1.3;
}
.asset-card-badge {
    display: inline-block;
    background: rgba(22, 163, 74, 0.1);
    color: #15803d;
    font-size: 10px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 20px;
    margin-top: 10px;
}
.asset-card-option input[type="radio"] {
    display: none;
}
.no-assets-message {
    text-align: center;
    padding: 40px;
    background: #fafafa;
    border-radius: 16px;
    border: 2px dashed var(--border);
    color: var(--text-muted);
}
.no-assets-message i {
    font-size: 40px;
    margin-bottom: 12px;
    opacity: 0.5;
}

/* FORM GROUPS - REST */
.form-group { margin-bottom: 24px; }
.form-group label { display: block; font-size: 13px; font-weight: 700; color: var(--primary-dark); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; transition: color 0.3s ease; }
.form-group:focus-within label { color: var(--accent); }
.input-wrapper { position: relative; }
.input-wrapper i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--primary-light); transition: all 0.3s ease; z-index: 2; }
.input-wrapper input, .input-wrapper select, .input-wrapper textarea {
    width: 100%; padding: 14px 16px 14px 48px; border: 2px solid #e5e7eb;
    border-radius: 12px; outline: none; font-size: 15px; font-weight: 500;
    transition: all 0.3s ease; background: #fafafa;
}
.input-wrapper textarea { padding: 14px 16px 14px 48px; min-height: 100px; resize: vertical; }
.input-wrapper input:focus, .input-wrapper select:focus, .input-wrapper textarea:focus {
    border-color: var(--accent); background: white; 
    box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.1);
}
.input-wrapper input:focus + i, .input-wrapper select:focus + i, .input-wrapper textarea:focus + i { 
    color: var(--accent); 
}

/* Flatpickr customization */
.flatpickr-calendar {
    border-radius: 16px !important;
    box-shadow: 0 20px 40px rgba(69, 10, 10, 0.15) !important;
    border: 1px solid var(--border) !important;
}
.flatpickr-day.selected {
    background: linear-gradient(135deg, var(--primary), var(--accent)) !important;
    border-color: var(--primary) !important;
}
.flatpickr-day:hover {
    background: rgba(127, 29, 29, 0.1) !important;
}

/* SUBMIT BUTTON */
.submit-btn {
    width: 100%; padding: 16px; border: none; border-radius: 12px;
    background: linear-gradient(135deg, var(--primary), var(--accent)); 
    color: white;
    font-weight: 700; font-size: 16px; cursor: pointer; 
    transition: all 0.3s ease;
    display: flex; align-items: center; justify-content: center; gap: 10px;
    position: relative;
    overflow: hidden;
}
.submit-btn::before {
    content: ''; position: absolute; top: 0; left: -100%;
    width: 100%; height: 100%; 
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s ease;
}
.submit-btn:hover::before { left: 100%; }
.submit-btn:hover { transform: translateY(-3px); box-shadow: 0 12px 32px rgba(127, 29, 29, 0.4); }
.submit-btn:active { transform: translateY(-1px); }

/* BACK LINK */
.back-link { display: inline-flex; align-items: center; gap: 8px; margin-top: 24px; color: var(--primary); text-decoration: none; font-size: 14px; font-weight: 600; transition: all 0.3s ease; }
.back-link:hover { color: var(--accent); transform: translateX(-5px); }

/* EFFECTS */
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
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

.main {
    animation: fadeInUp 0.5s ease;
}
.alert {
    animation: bounceIn 0.5s ease;
}

@media (max-width: 1024px) { .sidebar { transform: translateX(-100%); } .main { margin-left: 0; max-width: 100%; } }
@media (max-width: 768px) { .asset-grid { grid-template-columns: 1fr; } }
@media (max-width: 640px) { .main { padding: 20px; } .form-card { padding: 28px 20px; } .header { flex-direction: column; gap: 16px; text-align: center; } }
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
        <a href="staff_request.php" class="nav-item active"><i class="fas fa-plus-circle"></i><span>New Request</span></a>
        <a href="transactions.php" class="nav-item"><i class="fas fa-history"></i><span>Logs</span></a>
        <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>
    <div class="sidebar-footer">Staff Panel v2.0</div>
</div>

<div class="main">
    <div class="header">
        <div class="header-title">
            <h3>Request Asset</h3>
            <p>Submit a new equipment request for approval</p>
        </div>
        <div class="user-badge">
            <div class="user-avatar"><i class="fas fa-user"></i></div>
            <div class="user-info">
                <span><?= e($_SESSION['full_name'] ?? 'Staff') ?></span>
                <small>Faculty Staff</small>
            </div>
        </div>
    </div>

    <div class="form-card">
        <div class="form-header">
            <div class="form-icon"><i class="fas fa-paper-plane"></i></div>
            <h2>New Asset Request</h2>
            <p>Fill in the details to request an asset</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= e($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" id="requestForm">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="asset_id" id="selected_asset_id" value="<?= $asset_id ?>">

            <!-- ASSET SELECTOR - CARD BASED -->
            <div class="asset-selector-label">
                <i class="fas fa-boxes"></i> Select Equipment <span style="color: var(--accent);">*</span>
            </div>
            
            <div class="asset-grid" id="assetGrid">
                <?php 
                $assets->data_seek(0);
                $hasAssets = false;
                while($asset = $assets->fetch_assoc()): 
                    $hasAssets = true;
                    $isSelected = ($selectedAsset && $selectedAsset['id'] == $asset['id']);
                ?>
                    <div class="asset-card-option <?= $isSelected ? 'selected' : '' ?>" data-asset-id="<?= $asset['id'] ?>" data-asset-name="<?= e($asset['resource_name']) ?>">
                        <input type="radio" name="asset_radio" value="<?= $asset['id'] ?>" <?= $isSelected ? 'checked' : '' ?>>
                        <div class="asset-card-icon">
                            <i class="fas fa-laptop"></i>
                        </div>
                        <div class="asset-card-id"><?= e($asset['equipment_id']) ?></div>
                        <div class="asset-card-name"><?= e($asset['resource_name']) ?></div>
                        <div class="asset-card-badge">
                            <i class="fas fa-check-circle"></i> Available
                        </div>
                    </div>
                <?php endwhile; ?>
                
                <?php if (!$hasAssets): ?>
                    <div class="no-assets-message">
                        <i class="fas fa-inbox"></i>
                        <p>No available assets at the moment.</p>
                        <small>Please check back later.</small>
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="expected_return_date">Expected Return Date <span style="color: var(--accent);">*</span></label>
                <div class="input-wrapper">
                    <i class="fas fa-calendar-alt"></i>
                    <input type="text" name="expected_return_date" id="expected_return_date" 
                           placeholder="Select return date" required>
                </div>
                <small style="color: var(--text-muted);">Select the date when you will return the asset</small>
            </div>

            <div class="form-group">
                <label for="purpose">Purpose / Reason <span style="color: var(--accent);">*</span></label>
                <div class="input-wrapper">
                    <i class="fas fa-pen"></i>
                    <textarea name="purpose" id="purpose" placeholder="Explain why you need this asset..." required></textarea>
                </div>
            </div>

            <button type="submit" name="submit_request" class="submit-btn" id="submitBtn" <?= !$hasAssets ? 'disabled style="opacity:0.6; cursor:not-allowed;"' : '' ?>>
                Submit Request <i class="fas fa-arrow-right"></i>
            </button>
        </form>

        <div style="text-align: center; margin-top: 24px;">
            <a href="staff_dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Particle system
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

    // ASSET CARD SELECTION LOGIC
    const assetCards = document.querySelectorAll('.asset-card-option');
    const assetIdInput = document.getElementById('selected_asset_id');
    const submitBtn = document.getElementById('submitBtn');
    
    function selectAsset(card) {
        // Remove selected class from all cards
        assetCards.forEach(c => c.classList.remove('selected'));
        // Add selected class to clicked card
        card.classList.add('selected');
        // Update hidden input
        const assetId = card.getAttribute('data-asset-id');
        assetIdInput.value = assetId;
        // Update radio button
        const radio = card.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
    }
    
    assetCards.forEach(card => {
        card.addEventListener('click', function(e) {
            // Don't trigger if clicking on radio directly (para iwas double)
            if (e.target.type !== 'radio') {
                selectAsset(this);
            }
        });
        
        // Also handle radio button click
        const radio = card.querySelector('input[type="radio"]');
        if (radio) {
            radio.addEventListener('change', function() {
                if (this.checked) {
                    selectAsset(card);
                }
            });
        }
    });
    
    // Check if there's a pre-selected asset from URL
    const preselectedId = "<?= $asset_id ?>";
    if (preselectedId && preselectedId !== '0') {
        assetCards.forEach(card => {
            if (card.getAttribute('data-asset-id') === preselectedId) {
                selectAsset(card);
            }
        });
    }
    
    // Form validation before submit
    const form = document.getElementById('requestForm');
    form.addEventListener('submit', function(e) {
        if (!assetIdInput.value || assetIdInput.value === '0') {
            e.preventDefault();
            alert('Please select an asset to request.');
            return false;
        }
    });

    // Initialize Flatpickr
    const today = new Date();
    const tomorrow = new Date(today);
    tomorrow.setDate(tomorrow.getDate() + 1);
    
    flatpickr("#expected_return_date", {
        dateFormat: "Y-m-d",
        minDate: tomorrow,
        maxDate: new Date(today.getFullYear(), today.getMonth() + 6, today.getDate()),
        disableMobile: true,
        altInput: true,
        altFormat: "F j, Y"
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

    // Magnetic button effect
    document.querySelectorAll('.submit-btn, .back-link').forEach(btn => {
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
});
</script>

</body>
</html>