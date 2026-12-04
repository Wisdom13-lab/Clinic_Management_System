<?php
// login.php - Staff Login Portal for Clinic Flow Management System
require_once __DIR__ . '/auth.php';

// If already logged in, redirect to queue board
if (is_logged_in()) {
    header("Location: index.php");
    exit;
}

$error_msg = "";
$info_msg = "";

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'required') {
        $info_msg = "Please log in with your staff account to access the system.";
    } elseif ($_GET['msg'] === 'logged_out') {
        $info_msg = "You have been successfully logged out.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $result = authenticate_user($username, $password);
    if ($result === true) {
        header("Location: index.php");
        exit;
    } else {
        $error_msg = $result;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login - Clinic Flow Management System</title>
    <!-- Bold Typography Theme Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,700;1,900&family=JetBrains+Mono:wght@600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-body">

    <div class="login-wrapper">
        <div class="login-card">
            <!-- Brand Header -->
            <div class="login-brand">
                <div class="brand-icon login-icon">+</div>
                <div>
                    <h1 class="login-title">CLINIC<span class="brand-accent">FLOW</span></h1>
                    <p class="login-subtitle">Staff Authentication Portal</p>
                </div>
            </div>

            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger" style="margin-bottom: 1.25rem;">
                    <span>⚠️ <?php echo htmlspecialchars($error_msg); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($info_msg)): ?>
                <div class="alert alert-warning" style="margin-bottom: 1.25rem;">
                    <span>ℹ️ <?php echo htmlspecialchars($info_msg); ?></span>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="login-form" id="loginForm">
                <div class="form-group">
                    <label for="username">Staff Username</label>
                    <input type="text" id="username" name="username" placeholder="e.g. admin or doctor" required autofocus value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>

                <div class="form-group" style="margin-top: 1rem;">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn btn-primary btn-full" style="margin-top: 1.5rem; padding: 0.85rem;">
                    🔐 Sign In to Clinic Flow
                </button>
            </form>

            <!-- Quick Demo Login Presets -->
            <div class="demo-login-section">
                <div class="demo-login-title">Quick Demo Login (Click to Auto-fill):</div>
                <div class="demo-pills-grid">
                    <button type="button" class="demo-pill" onclick="fillLogin('admin', 'admin123')">
                        <span class="pill-role">👑 Admin</span>
                        <span class="pill-user">admin</span>
                    </button>
                    <button type="button" class="demo-pill" onclick="fillLogin('reception', 'reception123')">
                        <span class="pill-role">📋 Reception</span>
                        <span class="pill-user">reception</span>
                    </button>
                    <button type="button" class="demo-pill" onclick="fillLogin('nurse', 'nurse123')">
                        <span class="pill-role">🩺 Nurse</span>
                        <span class="pill-user">nurse</span>
                    </button>
                    <button type="button" class="demo-pill" onclick="fillLogin('doctor', 'doctor123')">
                        <span class="pill-role">👨‍⚕️ Doctor</span>
                        <span class="pill-user">doctor</span>
                    </button>
                    <button type="button" class="demo-pill" onclick="fillLogin('pharmacist', 'pharmacist123')">
                        <span class="pill-role">💊 Pharmacy</span>
                        <span class="pill-user">pharmacist</span>
                    </button>
                </div>
            </div>

            <div class="login-footer">
                &copy; <?php echo date('Y'); ?> Clinic Flow System &bull; Secure PHP &amp; MySQL
            </div>
        </div>
    </div>

    <script>
    function fillLogin(user, pass) {
        document.getElementById('username').value = user;
        document.getElementById('password').value = pass;
        document.getElementById('loginForm').submit();
    }
    </script>
</body>
</html>
