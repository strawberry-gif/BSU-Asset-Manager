<?php
// Securely terminate the current session.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$_SESSION = [];
$cookieParams = session_get_cookie_params();
if (ini_get('session.use_cookies')) {
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $cookieParams['path'] ?: '/',
        'domain' => $cookieParams['domain'],
        'secure' => (bool)$cookieParams['secure'],
        'httponly' => (bool)$cookieParams['httponly'],
        'samesite' => $cookieParams['samesite'] ?? 'Lax'
    ]);
}
session_destroy();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="refresh" content="3;url=login.php">
<title>Logged Out - BSU Asset Manager</title>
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
}

body {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 30%, #ffffff 50%, #fee2e2 70%, #fef2f2 100%);
    overflow: hidden;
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
    background: linear-gradient(135deg, rgba(220, 38, 38, 0.1), rgba(127, 29, 29, 0.05));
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
.logout-container {
    display: flex;
    width: 900px;
    max-width: 95%;
    min-height: 500px;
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

.logout-badge {
    width: 100px;
    height: 100px;
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(10px);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 30px;
    border: 3px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
    animation: badgePop 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275) 0.3s both;
}

@keyframes badgePop {
    0% { opacity: 0; transform: scale(0.5); }
    100% { opacity: 1; transform: scale(1); }
}

.logout-badge i {
    font-size: 40px;
    color: white;
    animation: checkmark 0.5s ease 0.8s both;
}

@keyframes checkmark {
    0% { transform: scale(0) rotate(-45deg); }
    50% { transform: scale(1.2) rotate(0deg); }
    100% { transform: scale(1) rotate(0deg); }
}

.brand-content h2 {
    font-size: 28px;
    font-weight: 800;
    margin-bottom: 12px;
    letter-spacing: 2px;
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
    animation: fadeInUp 0.6s ease 0.4s both;
}

.brand-content p {
    font-size: 14px;
    font-weight: 500;
    opacity: 0.9;
    animation: fadeInUp 0.6s ease 0.5s both;
}

.logout-features {
    list-style: none;
    text-align: left;
    max-width: 260px;
    margin: 30px auto 0;
}

.logout-features li {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 14px;
    font-size: 13px;
    font-weight: 500;
    opacity: 0;
    animation: featureSlide 0.6s ease-out forwards;
}

.logout-features li:nth-child(1) { animation-delay: 0.6s; }
.logout-features li:nth-child(2) { animation-delay: 0.7s; }
.logout-features li:nth-child(3) { animation-delay: 0.8s; }

@keyframes featureSlide {
    from { opacity: 0; transform: translateX(-20px); }
    to { opacity: 0.9; transform: translateX(0); }
}

.logout-features li i {
    width: 28px;
    height: 28px;
    background: rgba(255, 255, 255, 0.15);
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    flex-shrink: 0;
}

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Right Side - Content */
.content-side {
    flex: 1;
    padding: 50px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.content-header {
    margin-bottom: 30px;
    text-align: center;
}

.content-header h1 {
    font-size: 26px;
    font-weight: 800;
    color: var(--primary-dark);
    margin-bottom: 8px;
    letter-spacing: 1px;
}

.content-header p {
    color: var(--text-muted);
    font-size: 14px;
    font-weight: 500;
}

/* Session Info Card */
.session-card {
    background: linear-gradient(135deg, #fef2f2, #ffffff);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 15px;
    animation: slideIn 0.6s ease 0.6s both;
    box-shadow: 0 4px 12px rgba(127, 29, 29, 0.05);
}

@keyframes slideIn {
    from { opacity: 0; transform: translateX(20px); }
    to { opacity: 1; transform: translateX(0); }
}

.session-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 20px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(127, 29, 29, 0.2);
}

.session-text h3 {
    font-size: 14px;
    font-weight: 700;
    color: var(--text-dark);
    margin-bottom: 4px;
}

.session-text p {
    font-size: 13px;
    color: var(--text-muted);
    font-weight: 500;
    line-height: 1.4;
}

/* Countdown */
.countdown-wrapper {
    text-align: center;
    margin-bottom: 25px;
}

.countdown-label {
    font-size: 12px;
    font-weight: 700;
    color: var(--primary);
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 10px;
}

.countdown-timer {
    display: flex;
    justify-content: center;
    gap: 8px;
}

.countdown-unit {
    background: white;
    border-radius: 12px;
    padding: 12px 10px;
    min-width: 60px;
    box-shadow: 0 4px 12px rgba(127, 29, 29, 0.1);
    border: 1px solid var(--border);
}

.countdown-value {
    font-size: 28px;
    font-weight: 800;
    color: var(--primary-dark);
    display: block;
    line-height: 1;
}

.countdown-text {
    font-size: 10px;
    color: var(--text-muted);
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-top: 4px;
}

/* Footer */
.content-footer {
    text-align: center;
    padding-top: 20px;
    border-top: 1px solid var(--border);
}

.content-footer p {
    font-size: 12px;
    color: var(--text-muted);
    font-weight: 500;
}

.content-footer .brand {
    color: var(--primary);
    font-weight: 700;
}

.content-footer .year {
    color: var(--accent);
    font-weight: 700;
}

/* Responsive */
@media (max-width: 900px) {
    .logout-container {
        flex-direction: column;
        max-width: 450px;
    }

    .brand-side {
        padding: 40px 30px;
        min-height: 280px;
    }

    .brand-content h2 {
        font-size: 24px;
    }

    .logout-features {
        display: none;
    }

    .content-side {
        padding: 40px 30px;
    }
}

@media (max-width: 480px) {
    .logout-container {
        border-radius: 0;
        max-width: 100%;
        min-height: 100vh;
    }

    .content-side {
        padding: 30px 20px;
    }

    .session-card {
        flex-direction: column;
        text-align: center;
    }
}

/* Exit Animation */
.exiting {
    animation: exitAnimation 0.5s ease forwards !important;
}

@keyframes exitAnimation {
    to { opacity: 0; transform: scale(0.9) translateY(-20px); }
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
<div class="logout-container" id="logoutCard">

    <!-- Left Side - Branding -->
    <div class="brand-side">
        <div class="brand-content">
            <div class="logout-badge">
                <i class="fas fa-check"></i>
            </div>
            <h2>LOGGED OUT</h2>
            <p>BSU Asset Manager</p>

            <ul class="logout-features">
                <li>
                    <i class="fas fa-shield-alt"></i>
                    <span>Session Securely Closed</span>
                </li>
                <li>
                    <i class="fas fa-user-lock"></i>
                    <span>Data Privacy Protected</span>
                </li>
                <li>
                    <i class="fas fa-clock"></i>
                    <span>Auto-redirect Enabled</span>
                </li>
            </ul>
        </div>
    </div>

    <!-- Right Side - Content -->
    <div class="content-side">

        <div class="content-header">
            <h1>See You Soon!</h1>
            <p>You have been successfully logged out</p>
        </div>

        <div class="session-card">
            <div class="session-icon">
                <i class="fas fa-shield-check"></i>
            </div>
            <div class="session-text">
                <h3>Security Notice</h3>
                <p>Your session has been securely terminated. Please close your browser if using a shared device.</p>
            </div>
        </div>

        <div class="countdown-wrapper">
            <div class="countdown-label">Redirecting In</div>
            <div class="countdown-timer" id="countdownTimer">
                <div class="countdown-unit">
                    <span class="countdown-value" id="countdownValue">3</span>
                    <div class="countdown-text">Seconds</div>
                </div>
            </div>
        </div>

        <div class="content-footer">
            <p>&copy; <span class="year">2026</span> <span class="brand">BSU Asset Manager</span>. All rights reserved.</p>
        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const logoutCard = document.getElementById('logoutCard');
    const countdownValue = document.getElementById('countdownValue');
    let seconds = 3;

    // Countdown timer
    const timer = setInterval(() => {
        seconds--;
        if (seconds > 0) {
            countdownValue.textContent = seconds;
        } else {
            clearInterval(timer);
            countdownValue.textContent = '0';
        }
    }, 1000);

    // Auto-redirect after 3 seconds with exit animation
    setTimeout(() => {
        logoutCard.classList.add('exiting');
        setTimeout(() => {
            window.location.replace('login.php');
        }, 500);
    }, 3000);

    // Parallax effect on mouse move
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