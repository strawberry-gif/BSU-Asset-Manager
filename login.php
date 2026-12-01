<?php
ob_start();
include 'config.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password!";
    } else {
        // Get user from database first
        $stmt = $conn->prepare("SELECT id, email, full_name, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Verify password using config.php function
            if (verifyUserPassword($email, $password)) {
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = strtolower(trim($user['role']));
                $_SESSION['full_name'] = $user['full_name'];

                if ($_SESSION['role'] === 'admin') {
                    header("Location: admin_dashboard.php");
                    exit();
                } else {
                    header("Location: staff_dashboard.php");
                    exit();
                }
            } else {
                $error = "Invalid password!";
            }
        } else {
            $error = "User not found!";
        }
        $stmt->close();
    }
}
ob_end_flush();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Asset Manager Login - Batangas State University</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap');

* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }

:root {
    --primary: #7f1d1d;
    --primary-light: #991b1b;
    --primary-dark: #450a0a;
    --accent: #dc2626;
    --card-bg: rgba(255, 255, 255, 0.95);
    --body-bg: #fef2f2;
    --border: #fecaca;
    --text-dark: #1a1a1a;
    --text-muted: #78716c;
    --success: #059669;
    --warning: #d97706;
}

body {
    min-height: 100vh;
    width: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 30%, #ffffff 50%, #fee2e2 70%, #fef2f2 100%);
    position: relative;
}

/* Animated Background Particles */
.particles {
    position: fixed;
    width: 100%;
    height: 100%;
    top: 0;
    left: 0;
    pointer-events: none;
    z-index: 0;
}

.particle {
    position: absolute;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(220, 38, 38, 0.15), rgba(127, 29, 29, 0.08));
    animation: float-particle 15s infinite ease-in-out;
}

.particle:nth-child(1) { width: 80px; height: 80px; left: 10%; top: 20%; animation-delay: 0s; animation-duration: 12s; }
.particle:nth-child(2) { width: 120px; height: 120px; left: 85%; top: 15%; animation-delay: 2s; animation-duration: 18s; }
.particle:nth-child(3) { width: 60px; height: 60px; left: 70%; top: 70%; animation-delay: 4s; animation-duration: 14s; }
.particle:nth-child(4) { width: 100px; height: 100px; left: 20%; top: 80%; animation-delay: 6s; animation-duration: 16s; }
.particle:nth-child(5) { width: 50px; height: 50px; left: 50%; top: 10%; animation-delay: 8s; animation-duration: 20s; }
.particle:nth-child(6) { width: 90px; height: 90px; left: 40%; top: 60%; animation-delay: 10s; animation-duration: 13s; }

@keyframes float-particle {
    0%, 100% { transform: translate(0, 0) scale(1) rotate(0deg); opacity: 0.6; }
    25% { transform: translate(30px, -40px) scale(1.1) rotate(90deg); opacity: 0.8; }
    50% { transform: translate(-20px, -60px) scale(0.9) rotate(180deg); opacity: 0.5; }
    75% { transform: translate(40px, -20px) scale(1.05) rotate(270deg); opacity: 0.7; }
}

/* Glassmorphism Orbs */
.orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(80px);
    opacity: 0.35;
    z-index: 0;
    animation: orb-pulse 10s infinite ease-in-out;
}

.orb-1 {
    width: 500px;
    height: 500px;
    background: radial-gradient(circle, rgba(220, 38, 38, 0.4), transparent 70%);
    top: -200px;
    left: -150px;
    animation-delay: 0s;
}

.orb-2 {
    width: 600px;
    height: 600px;
    background: radial-gradient(circle, rgba(127, 29, 29, 0.35), transparent 70%);
    bottom: -250px;
    right: -200px;
    animation-delay: 3s;
}

.orb-3 {
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(185, 28, 28, 0.3), transparent 70%);
    top: 40%;
    left: 5%;
    animation-delay: 6s;
}

@keyframes orb-pulse {
    0%, 100% { transform: scale(1); opacity: 0.35; }
    50% { transform: scale(1.2); opacity: 0.5; }
}

/* Main Container */
.login-container {
    display: flex;
    width: 1000px;
    max-width: 95%;
    min-height: 600px;
    background: var(--card-bg);
    border-radius: 30px;
    box-shadow: 0 25px 80px rgba(69, 10, 10, 0.2), 0 0 0 1px rgba(254, 202, 202, 0.4);
    overflow: hidden;
    position: relative;
    z-index: 10;
    animation: containerEntry 1s ease-out;
    backdrop-filter: blur(20px);
}

@keyframes containerEntry {
    from { opacity: 0; transform: translateY(50px) scale(0.95); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

/* Left Side - Branding */
.brand-side {
    flex: 1;
    background: linear-gradient(135deg, #450a0a 0%, #7f1d1d 50%, #991b1b 100%);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    padding: 60px 40px;
    position: relative;
    overflow: hidden;
}

.brand-side::before {
    content: '';
    position: absolute;
    width: 200%;
    height: 200%;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    animation: patternMove 20s linear infinite;
    opacity: 0.5;
}

@keyframes patternMove {
    0% { transform: translate(0, 0); }
    100% { transform: translate(-50px, -50px); }
}

.brand-content {
    position: relative;
    z-index: 2;
    text-align: center;
    color: white;
}

.university-badge {
    width: 100px;
    height: 100px;
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(10px);
    border-radius: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 30px;
    border: 2px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
    animation: badgeFloat 3s ease-in-out infinite;
}

@keyframes badgeFloat {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

.university-badge i {
    font-size: 40px;
    color: white;
}

.brand-content h2 {
    font-size: 32px;
    font-weight: 800;
    margin-bottom: 12px;
    letter-spacing: 2px;
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
}

.brand-content h3 {
    font-size: 18px;
    font-weight: 500;
    opacity: 0.9;
    margin-bottom: 40px;
    letter-spacing: 1px;
}

.feature-list {
    list-style: none;
    text-align: left;
    max-width: 280px;
    margin: 0 auto;
}

.feature-list li {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 16px;
    font-size: 14px;
    font-weight: 500;
    opacity: 0.9;
    animation: featureSlide 0.8s ease-out forwards;
    opacity: 0;
}

.feature-list li:nth-child(1) { animation-delay: 0.3s; }
.feature-list li:nth-child(2) { animation-delay: 0.5s; }
.feature-list li:nth-child(3) { animation-delay: 0.7s; }
.feature-list li:nth-child(4) { animation-delay: 0.9s; }

@keyframes featureSlide {
    from { opacity: 0; transform: translateX(-20px); }
    to { opacity: 0.9; transform: translateX(0); }
}

.feature-list li i {
    width: 32px;
    height: 32px;
    background: rgba(255, 255, 255, 0.15);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    flex-shrink: 0;
}

/* Right Side - Form */
.form-side {
    flex: 1;
    padding: 60px 50px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    position: relative;
}

.form-header {
    margin-bottom: 35px;
    text-align: center;
}

.form-header h1 {
    font-size: 28px;
    font-weight: 800;
    color: var(--primary-dark);
    margin-bottom: 8px;
    letter-spacing: 1px;
}

.form-header p {
    color: var(--text-muted);
    font-size: 14px;
    font-weight: 500;
}

/* Error Message */
.error-message {
    background: linear-gradient(135deg, #fef2f2, #fee2e2);
    border: 1px solid #fecaca;
    border-radius: 16px;
    padding: 16px 20px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 12px;
    animation: shake 0.6s ease, slideDown 0.4s ease-out;
    box-shadow: 0 4px 12px rgba(220, 38, 38, 0.1);
}

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    10%, 30%, 50%, 70%, 90% { transform: translateX(-4px); }
    20%, 40%, 60%, 80% { transform: translateX(4px); }
}

.error-message i {
    color: #dc2626;
    font-size: 20px;
    flex-shrink: 0;
}

.error-message span {
    color: #991b1b;
    font-size: 14px;
    font-weight: 600;
}

/* Form Groups */
.form-group {
    margin-bottom: 22px;
    position: relative;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: var(--primary-dark);
    margin-bottom: 10px;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    transition: color 0.3s ease;
}

.form-group:focus-within label {
    color: var(--accent);
}

.input-wrapper {
    position: relative;
}

.input-wrapper i.input-icon {
    position: absolute;
    left: 18px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--primary-light);
    font-size: 18px;
    transition: all 0.3s ease;
    z-index: 2;
}

.input-wrapper input {
    width: 100%;
    padding: 16px 48px 16px 52px;
    border: 2px solid #e5e7eb;
    border-radius: 16px;
    outline: none;
    font-size: 15px;
    font-weight: 500;
    color: var(--text-dark);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    background: #fafafa;
}

.input-wrapper input:focus {
    border-color: var(--accent);
    background: white;
    box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.1), 0 4px 12px rgba(220, 38, 38, 0.08);
    transform: translateY(-1px);
}

.input-wrapper input:focus + i.input-icon,
.input-wrapper:focus-within i.input-icon {
    color: var(--accent);
    transform: translateY(-50%) scale(1.1);
}

/* Password Toggle */
.password-toggle {
    position: absolute;
    right: 16px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--text-muted);
    cursor: pointer;
    font-size: 16px;
    padding: 4px;
    transition: all 0.3s ease;
    z-index: 2;
}

.password-toggle:hover {
    color: var(--accent);
    transform: translateY(-50%) scale(1.1);
}

/* Login Button */
.login-btn {
    width: 100%;
    padding: 18px;
    border: none;
    border-radius: 16px;
    background: linear-gradient(135deg, #7f1d1d, #dc2626);
    color: white;
    font-weight: 700;
    font-size: 16px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 4px 20px rgba(127, 29, 29, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    position: relative;
    overflow: hidden;
}

.login-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s ease;
}

.login-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 30px rgba(127, 29, 29, 0.4);
}

.login-btn:hover::before {
    left: 100%;
}

.login-btn:active {
    transform: translateY(-1px);
}

.login-btn i {
    font-size: 18px;
    transition: transform 0.3s ease;
}

.login-btn:hover i {
    transform: translateX(5px);
}

/* Security Badge */
.security-badge {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-top: 24px;
    padding: 12px;
    background: linear-gradient(135deg, #f0fdf4, #dcfce7);
    border: 1px solid #bbf7d0;
    border-radius: 12px;
    animation: fadeIn 1s ease-out 0.5s both;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.security-badge i {
    color: var(--success);
    font-size: 14px;
}

.security-badge span {
    font-size: 12px;
    color: #166534;
    font-weight: 600;
}

/* Footer */
.form-footer {
    margin-top: 30px;
    text-align: center;
    padding-top: 24px;
    border-top: 1px solid #fee2e2;
    animation: fadeIn 1s ease-out 0.7s both;
}

.form-footer p {
    font-size: 13px;
    color: var(--text-muted);
    font-weight: 500;
}

.form-footer .brand {
    color: var(--primary);
    font-weight: 700;
}

.form-footer .year {
    color: var(--accent);
    font-weight: 700;
}

/* Responsive */
@media (max-width: 900px) {
    .login-container {
        flex-direction: column;
        max-width: 450px;
    }
    .brand-side {
        padding: 40px 30px;
        min-height: 250px;
    }
    .brand-content h2 {
        font-size: 24px;
    }
    .feature-list {
        display: none;
    }
    .form-side {
        padding: 40px 30px;
    }
}

@media (max-width: 480px) {
    .login-container {
        border-radius: 0;
        max-width: 100%;
        min-height: 100vh;
    }
    .form-side {
        padding: 30px 20px;
    }
    .form-header h1 {
        font-size: 24px;
    }
}

.login-btn.loading {
    pointer-events: none;
    opacity: 0.9;
}

.login-btn.loading i {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

input:-webkit-autofill,
input:-webkit-autofill:hover,
input:-webkit-autofill:focus {
    -webkit-box-shadow: 0 0 0px 1000px white inset;
    -webkit-text-fill-color: var(--text-dark);
    transition: background-color 5000s ease-in-out 0s;
}
</style>
</head>
<body>

<!-- Animated Background -->
<div class="particles">
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>
</div>

<div class="orb orb-1"></div>
<div class="orb orb-2"></div>
<div class="orb orb-3"></div>

<!-- Main Container -->
<div class="login-container">

    <!-- Left Side - Branding -->
    <div class="brand-side">
        <div class="brand-content">
            <div class="university-badge">
                <i class="fas fa-university"></i>
            </div>
            <h2>BSU ASSET MANAGER</h2>
            <h3>Batangas State University</h3>

            <ul class="feature-list">
                <li>
                    <i class="fas fa-boxes"></i>
                    <span>Comprehensive Asset Tracking</span>
                </li>
                <li>
                    <i class="fas fa-calendar-check"></i>
                    <span>Smart Reservation System</span>
                </li>
                <li>
                    <i class="fas fa-tools"></i>
                    <span>Maintenance Workflow</span>
                </li>
                <li>
                    <i class="fas fa-shield-alt"></i>
                    <span>Role-Based Access Control</span>
                </li>
            </ul>
        </div>
    </div>

    <!-- Right Side - Form -->
    <div class="form-side">

        <div class="form-header">
            <h1>Welcome Back!</h1>
            <p>Sign in to access your dashboard</p>
        </div>

        <?php if($error != "") { ?>
            <div class="error-message">
                <i class="fas fa-circle-exclamation"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php } ?>

        <form method="POST" id="loginForm" autocomplete="on">
            <div class="form-group">
                <label for="username">Email Address</label>
                <div class="input-wrapper">
                    <i class="fas fa-envelope input-icon"></i>
                    <input 
                        type="email" 
                        id="username" 
                        name="username" 
                        placeholder="Enter your email" 
                        required 
                        autocomplete="email"
                        autofocus
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock input-icon"></i>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="Enter your password" 
                        required 
                        autocomplete="current-password"
                    >
                    <button type="button" class="password-toggle" id="togglePassword" title="Show/Hide Password">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" name="login" class="login-btn" id="loginBtn">
                <span>Sign In</span>
                <i class="fas fa-arrow-right"></i>
            </button>
        </form>

        <div class="security-badge">
            
            <span>🛡️ Local Secure Authentication</span>
        </div>

        <div class="form-footer">
            <p>&copy; <span class="year">2026</span> <span class="brand">BSU Asset Manager</span>. All rights reserved.</p>
        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Password Toggle
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);

            const icon = this.querySelector('i');
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        });
    }

    // Form Submit Animation
    const loginForm = document.getElementById('loginForm');
    const loginBtn = document.getElementById('loginBtn');

    if (loginForm && loginBtn) {
        loginForm.addEventListener('submit', function(e) {
            if (loginForm.checkValidity()) {
                loginBtn.classList.add('loading');
                loginBtn.innerHTML = '<i class="fas fa-circle-notch"></i> <span>Authenticating...</span>';
                loginBtn.style.pointerEvents = 'none';
            }
        });
    }

    // Parallax effect
    document.addEventListener('mousemove', function(e) {
        const particles = document.querySelectorAll('.particle');

        particles.forEach((particle, index) => {
            const speed = (index + 1) * 10;
            const xOffset = (window.innerWidth / 2 - e.clientX) / speed;
            const yOffset = (window.innerHeight / 2 - e.clientY) / speed;
            particle.style.transform = `translate(${xOffset}px, ${yOffset}px)`;
        });
    });
});
</script>

</body>
</html>