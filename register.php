<?php
session_start();
require_once 'db_connect.php';
date_default_timezone_set('Asia/Manila');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($email === '') $email = null;
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $department = trim($_POST['department'] ?? '');

    if (empty($full_name) || empty($username) || empty($password)) {
        $error = 'Full Name, Username, and Password are required.';
    } elseif ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (empty($department)) {
        $error = 'Please select a department.';
    } else {
        // Check if username/email already exists
        $sql = "SELECT user_id FROM users WHERE username = ?";
        $params = [$username];
        if ($email !== null) {
            $sql = "SELECT user_id FROM users WHERE username = ? OR email = ?";
            $params = [$username, $email];
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if ($stmt->fetch()) {
            $error = 'Username or email already taken.';
        } else {
            // Role is always 'user'
            $role = 'user';
            $stmt = $pdo->prepare("INSERT INTO users (full_name, username, email, password, role, department, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())");
            if ($stmt->execute([$full_name, $username, $email, $password, $role, $department])) {
                $logStmt = $pdo->prepare("INSERT INTO activity_log (user, action, details, created_at) VALUES (?, ?, ?, NOW())");
                $logStmt->execute([$username, 'registered', "New $role account created (dept: $department)"]);
                $success = 'Registration successful! You can now <a href="login.php">login</a>.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CIANAN HR Portal - Register</title>
    <link rel="icon" type="image/x-icon" href="favicon.png">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif; }
        body { min-height:100vh; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg, #1E326D 0%, #152a5a 100%); padding:20px; }
        .register-container { background:white; border-radius:20px; box-shadow:0 20px 40px rgba(0,0,0,0.2); width:100%; max-width:480px; padding:40px; }
        .header { text-align:center; margin-bottom:30px; }
        .logo img { max-width:180px; height:auto; }
        .register-title { text-align:center; color:#1E326D; font-size:24px; font-weight:600; margin-bottom:30px; }
        .form-group { margin-bottom:20px; }
        .form-label { display:block; color:#555; font-size:14px; font-weight:500; margin-bottom:8px; }
        .form-input { width:100%; padding:12px 16px; border:2px solid #e1e1e1; border-radius:10px; font-size:15px; transition:all 0.3s ease; outline:none; }
        .form-input:focus { border-color:#1E326D; box-shadow:0 0 0 3px rgba(30,50,109,0.1); }
        .form-select { width:100%; padding:12px 16px; border:2px solid #e1e1e1; border-radius:10px; font-size:15px; background:white; cursor:pointer; }
        .register-btn { width:100%; padding:14px; background:#1E326D; border:none; border-radius:10px; color:white; font-size:16px; font-weight:600; cursor:pointer; transition:all 0.3s ease; margin-top:10px; }
        .register-btn:hover { background:#FFD103; color:#1E326D; transform:translateY(-2px); box-shadow:0 10px 20px rgba(255,209,3,0.3); }
        .login-link { text-align:center; margin-top:20px; color:#666; font-size:14px; }
        .login-link a { color:#1E326D; text-decoration:none; font-weight:600; margin-left:5px; }
        .login-link a:hover { color:#FFD103; text-decoration:underline; }
        .alert { padding:12px 16px; border-radius:10px; margin-bottom:20px; font-size:14px; }
        .alert-error { background-color:#fff5f5; border:1px solid #feb2b2; color:#c53030; }
        .alert-success { background-color:#f0fff4; border:1px solid #9ae6b4; color:#276749; }
        .footer-text { text-align:center; margin-top:25px; font-size:11px; color:#999; }
        @media (max-width:480px) { .register-container { padding:30px 20px; } .register-title { font-size:20px; } }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="header">
            <div class="logo">
                <img src="image.png" alt="CIANAN">
            </div>
        </div>
        <div class="register-title">Create Account</div>
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php else: ?>
        <form method="POST" action="" id="registerForm">
            <div class="form-group">
                <label class="form-label" for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" class="form-input" placeholder="Enter your full name" value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input type="text" id="username" name="username" class="form-input" placeholder="Choose a username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="email">Email (optional)</label>
                <input type="email" id="email" name="email" class="form-input" placeholder="Enter your email (optional)" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="department">Department</label>
                <select id="department" name="department" class="form-select" required>
                    <option value="">-- Select Department --</option>
                    <option value="HR" <?php echo (isset($_POST['department']) && $_POST['department'] == 'HR') ? 'selected' : ''; ?>>Human Resources</option>
                    <option value="Admin" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Admin') ? 'selected' : ''; ?>>Administration</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-input" placeholder="Create a password (min. 6 characters)" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="Confirm your password" required>
            </div>
            <button type="submit" class="register-btn">Register</button>
        </form>
        <div class="login-link">Already have an account? <a href="login.php">Sign in</a></div>
        <?php endif; ?>
        <div class="footer-text">&copy; <?php echo date('Y'); ?> CIANAN CORPORATION. All rights reserved.</div>
    </div>
    <script>
        document.getElementById('registerForm')?.addEventListener('submit', function(e) {
            const password = document.getElementById('password');
            const confirm = document.getElementById('confirm_password');
            if (password.value !== confirm.value) {
                e.preventDefault();
                alert('Passwords do not match!');
            }
        });
    </script>
</body>
</html>