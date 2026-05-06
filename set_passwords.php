<?php
require_once 'db_connect.php';

// Hash the passwords
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);
$hr_password = password_hash('hr123', PASSWORD_DEFAULT);

// Update admin user
$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
$stmt->execute([$admin_password]);

// Update hrcianan user
$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'hrcianan'");
$stmt->execute([$hr_password]);

echo "Passwords updated successfully!<br>";
echo "Admin password: admin123<br>";
echo "HR password: hr123<br>";
echo "You can now <a href='login.php'>login</a>";
?>