<?php
require_once 'db_connect.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';

if (empty($token)) {
    die('Invalid reset link.');
}

// Verify token
$stmt = $pdo->prepare("SELECT email, expires_at FROM password_resets WHERE token = ?");
$stmt->execute([$token]);
$reset = $stmt->fetch();

if (!$reset || strtotime($reset['expires_at']) < time()) {
    die('This reset link has expired or is invalid.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all fields.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Update password
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->execute([$hashed, $reset['email']]);
        
        // Delete used token
        $stmt = $pdo->prepare("DELETE FROM password_resets WHERE token = ?");
        $stmt->execute([$token]);
        
        $success = 'Password updated successfully. <a href="login.php">Login now</a>';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif; }
        body { min-height:100vh; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding:20px; }
        .container { background:white; border-radius:20px; box-shadow:0 20px 40px rgba(0,0,0,0.1); width:100%; max-width:420px; padding:40px; }
        h2 { text-align:center; color:#444; margin-bottom:30px; }
        .form-group { margin-bottom:20px; }
        .form-label { display:block; color:#555; font-size:14px; font-weight:500; margin-bottom:8px; }
        .form-input { width:100%; padding:12px 16px; border:2px solid #e1e1e1; border-radius:10px; font-size:15px; transition:all 0.3s ease; outline:none; }
        .form-input:focus { border-color:#667eea; box-shadow:0 0 0 3px rgba(102,126,234,0.1); }
        .btn { width:100%; padding:14px; background:linear-gradient(135deg, #667eea 0%, #764ba2 100%); border:none; border-radius:10px; color:white; font-size:16px; font-weight:600; cursor:pointer; transition:transform 0.2s ease; margin-top:10px; }
        .btn:hover { transform:translateY(-2px); box-shadow:0 10px 20px rgba(102,126,234,0.3); }
        .alert { padding:12px 16px; border-radius:10px; margin-bottom:20px; font-size:14px; }
        .alert-error { background-color:#fff5f5; border:1px solid #feb2b2; color:#c53030; }
        .alert-success { background-color:#f0fff4; border:1px solid #9ae6b4; color:#276749; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Reset Password</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php else: ?>
        
        <form method="POST" action="?token=<?php echo htmlspecialchars($token); ?>">
            <div class="form-group">
                <label class="form-label" for="password">New Password</label>
                <input type="password" id="password" name="password" class="form-input" placeholder="Enter new password (min. 6 characters)" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="Confirm new password" required>
            </div>
            <button type="submit" class="btn">Reset Password</button>
        </form>
        
        <?php endif; ?>
    </div>
</body>
</html>