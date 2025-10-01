<?php
session_start();
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: dashboard.php");
    exit;
}  

$login_error = isset($_SESSION['admin_login_error']) ? $_SESSION['admin_login_error'] : '';
unset($_SESSION['admin_login_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Ping2Retrieve</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: linear-gradient(120deg, #1e3c72, #2a5298);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
            width: 400px;
            max-width: 90%;
            padding: 40px;
            text-align: center;
        }

        .logo {
            margin-bottom: 30px;
        }

        .logo i {
            font-size: 40px;
            color: #1e3c72;
        }

        .logo h1 {
            font-size: 24px;
            color: #333;
            margin-top: 10px;
        }

        h2 {
            color: #1e3c72;
            margin-bottom: 30px;
        }

        .input-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .input-group label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }

        .input-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            transition: border 0.3s;
        }

        .input-group input:focus {
            border-color: #1e3c72;
            outline: none;
        }

        .btn {
            width: 100%;
            padding: 12px;
            background: #1e3c72;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .btn:hover {
            background: #2a5298;
        }

        .error-message {
            color: #e74c3c;
            margin-bottom: 15px;
            font-size: 14px;
        }
    </style>
    <style>
        /* Professional Enhancements */
        body::before,
        body::after {
            content: '';
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.35;
            pointer-events: none;
            z-index: -1;
        }
        body::before {
            width: 420px; height: 420px;
            left: -120px; top: -120px;
            background: radial-gradient(closest-side, rgba(37,99,235,.45), transparent 70%);
        }
        body::after {
            width: 520px; height: 520px;
            right: -180px; bottom: -180px;
            background: radial-gradient(closest-side, rgba(16,185,129,.35), transparent 70%);
        }

        .login-container {
            margin-top: -20px;
        }

        .brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 8px;
        }
        .brand .badge {
            font-size: 11px;
            letter-spacing: .08em;
            padding: 4px 8px;
            border-radius: 999px;
            border: 1px solid var(--border);
            color: var(--muted);
            background: rgba(255,255,255,0.06);
        }

        .subtitle {
            color: var(--muted);
            font-size: 14px;
            margin: -6px 0 22px 0;
        }

        .input-group {
            margin-bottom: 18px;
        }

        .btn i { margin-right: 8px; }

        .footer-muted {
            margin-top: 18px;
            font-size: 12px;
            color: var(--muted);
            text-align: center;
        }
        .footer-muted a { color: #93c5fd; text-decoration: none; }
        .footer-muted a:hover { text-decoration: underline; }

        /* Password toggle inside input */
        .password-input-group { position: relative; }
        .password-input-group input { padding-right: 42px; }
        .password-toggle {
            position: absolute;
            top: 50%;
            right: 10px;
            transform: translateY(-50%);
            width: 28px; height: 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: transparent;
            border: none;
            color: #666;
            cursor: pointer;
            padding: 0;
        }
        .password-toggle:hover { color: #333; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="brand">
            <div class="badge">ADMIN PORTAL</div>
        </div>
        <div class="logo">
            <i class="fas fa-search-location"></i>
            <h1>Ping2Retrieve Admin</h1>
        </div>
        
        <h2>Administrator Login</h2>
        
        <?php if ($login_error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($login_error); ?>
            </div>
        <?php endif; ?>
        
        <form action="authentication/admin_authenticate.php" method="POST">
            <div class="input-group">
                <label for="username"><i class="fas fa-user"></i> Username</label>
                <input type="text" id="username" name="username" placeholder="Enter your username" required>
            </div>
            
            <div class="input-group">
                <label for="password"><i class="fas fa-lock"></i> Password</label>
                <div class="password-input-group">
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword('password')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            
            <button type="submit" class="btn"><i class="fas fa-sign-in-alt"></i>Login</button>
        </form>
        <div class="footer-muted">© <?php echo date('Y'); ?> Ping2Retrieve • Student Affairs and Services</div>
    </div>
<script>
    function togglePassword(inputId) {
        var input = document.getElementById(inputId);
        var icon = input.parentElement.querySelector('.password-toggle i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'fas fa-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'fas fa-eye';
        }
    }
</script>
</body>
</html>