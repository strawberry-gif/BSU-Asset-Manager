<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unauthorized Access</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family: 'Inter', sans-serif; }
        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, #fef2f2 0%, #ffffff 100%);
        }
        .error-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            border: 1px solid #fecaca;
            box-shadow: 0 20px 40px rgba(69,10,10,0.1);
            max-width: 500px;
        }
        .error-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #7f1d1d, #dc2626);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .error-icon i { font-size: 40px; color: white; }
        h1 { color: #450a0a; margin-bottom: 10px; }
        p { color: #78716c; margin-bottom: 20px; }
        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #7f1d1d, #dc2626);
            color: white;
            padding: 12px 24px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
        }
        .btn:hover { transform: translateY(-2px); filter: brightness(1.05); }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="error-icon"><i class="fas fa-ban"></i></div>
        <h1>Access Denied</h1>
        <p>You do not have permission to view this page.</p>
        <a href="login.php" class="btn"><i class="fas fa-sign-in-alt"></i> Back to Login</a>
    </div>
</body>
</html>