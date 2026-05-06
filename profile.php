<?php
session_start();
require_once 'db_connect.php';
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['logged_in'])) {
    header('Location: login.php');
    exit;
}
$role = $_SESSION['role'];
$department = $_SESSION['department'] ?? '';
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$currentDateTime = date('M d, Y, h:i:s A');
$currentPage = basename($_SERVER['PHP_SELF']);

$displayRole = '';
$chipIcon = 'fa-user';
$dashboardLink = '';
$dashboardName = '';

if ($role === 'super_admin') {
    $displayRole = 'SUPER ADMIN';
    $chipIcon = 'fa-crown';
    $dashboardLink = 'super_admin_dashboard.php';
    $dashboardName = 'Super Admin Dashboard';
} elseif ($role === 'admin' || ($role === 'user' && $department === 'Admin')) {
    $displayRole = 'ADMIN';
    $chipIcon = 'fa-shield-alt';
    $dashboardLink = 'admin_dashboard.php';
    $dashboardName = 'Admin Dashboard';
} elseif ($role === 'hr' || ($role === 'user' && $department === 'HR')) {
    $displayRole = 'HR';
    $chipIcon = 'fa-users';
    $dashboardLink = 'hr_dashboard.php';
    $dashboardName = 'HR Dashboard';
} else {
    $displayRole = strtoupper($role);
    $dashboardLink = 'user_dashboard.php';
    $dashboardName = 'User Dashboard';
}

// Fetch current user data including username
$stmt = $pdo->prepare("SELECT full_name, email, username FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $new_username = trim($_POST['username'] ?? '');

        if (empty($full_name) || empty($email) || empty($new_username)) {
            $error = 'Name, username, and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email format.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $new_username)) {
            $error = 'Username must be 3–30 characters and contain only letters, numbers, or underscores.';
        } else {
            // Check username uniqueness
            $chk = $pdo->prepare("SELECT user_id FROM users WHERE username = ? AND user_id != ?");
            $chk->execute([$new_username, $user_id]);
            if ($chk->fetch()) {
                $error = 'That username is already taken. Please choose another.';
            } else {
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, username = ? WHERE user_id = ?");
                if ($stmt->execute([$full_name, $email, $new_username, $user_id])) {
                    $message = 'Profile updated successfully.';
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['username'] = $new_username;
                    $username = $new_username;
                    $user['full_name'] = $full_name;
                    $user['email'] = $email;
                    $user['username'] = $new_username;
                } else {
                    $error = 'Failed to update profile.';
                }
            }
        }
    } elseif (isset($_POST['change_password'])) {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (empty($current) || empty($new) || empty($confirm)) {
            $error = 'All password fields are required.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } elseif (strlen($new) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            $stmt = $pdo->prepare("SELECT password FROM users WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $storedPassword = $stmt->fetchColumn();
            if ($current === $storedPassword) {
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                if ($stmt->execute([$new, $user_id])) {
                    $message = 'Password changed successfully.';
                    $logStmt = $pdo->prepare("INSERT INTO activity_log (user, action, details, created_at) VALUES (?, ?, ?, NOW())");
                    $logStmt->execute([$username, 'password changed', 'User changed their password']);
                } else {
                    $error = 'Failed to change password.';
                }
            } else {
                $error = 'Current password is incorrect.';
            }
        }
    }
}

// Avatar initials
$initials = '';
$nameParts = explode(' ', trim($user['full_name']));
foreach (array_slice($nameParts, 0, 2) as $part) {
    $initials .= strtoupper(substr($part, 0, 1));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings - CIANAN</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="favicon.png">
    <style>
        :root {
            --navy: #1E326D;
            --navy-dark: #142050;
            --navy-light: #2a4494;
            --gold: #FFD103;
            --gold-dark: #e6bc00;
            --sidebar-bg: #111827;
            --sidebar-hover: rgba(255,209,3,0.12);
            --bg: #f0f4f9;
            --white: #ffffff;
            --text: #1a202c;
            --muted: #64748b;
            --border: #e2e8f0;
            --success-bg: #f0fdf4;
            --success-border: #86efac;
            --success-text: #166534;
            --error-bg: #fff5f5;
            --error-border: #fca5a5;
            --error-text: #991b1b;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: var(--bg);
            font-family: 'Barlow', -apple-system, sans-serif;
            overflow-x: hidden;
            color: var(--text);
        }

        /* ── LAYOUT ── */
        #system-container { display: flex; min-height: 100vh; }

        /* ── SIDEBAR ── */
        .sidebar {
            width: 260px;
            background: var(--sidebar-bg);
            color: white;
            display: flex;
            flex-direction: column;
            padding: 20px 0 10px;
            box-shadow: 3px 0 16px rgba(0,0,0,0.18);
            transition: width 0.3s ease;
            overflow: hidden;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .sidebar.collapsed { width: 68px; }

        .logo-container { text-align: center; margin-bottom: 18px; padding: 0 20px; }
        .sidebar.collapsed .logo-container { padding: 0; }
        .logo-full { max-width: 148px; height: auto; display: block; margin: 0 auto; filter: drop-shadow(0 0 4px rgba(255,255,255,0.2)); border: 1px solid rgba(255,255,255,0.15); border-radius: 6px; padding: 6px; background: rgba(0,0,0,0.25); }
        .logo-mini { max-width: 38px; height: auto; display: none; margin: 0 auto; }
        .sidebar.collapsed .logo-full { display: none; }
        .sidebar.collapsed .logo-mini { display: block; }

        .user-info { text-align: center; padding: 0 20px 16px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .sidebar.collapsed .user-info { padding: 0 5px 16px; }
        .admin-chip {
            background: var(--gold);
            color: var(--navy);
            padding: 4px 14px;
            border-radius: 30px;
            font-size: 0.78rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            letter-spacing: 0.5px;
        }
        .sidebar.collapsed .chip-text,
        .sidebar.collapsed .username { display: none; }
        .sidebar.collapsed .admin-chip { padding: 6px; justify-content: center; border-radius: 50%; width: 34px; height: 34px; }
        .username { font-size: 0.73rem; color: #94a3b8; margin-top: 6px; }

        .nav-section { flex: 1; display: flex; flex-direction: column; padding-top: 6px; }
        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 24px;
            color: #cbd5e1;
            text-decoration: none;
            transition: all 0.2s;
            font-size: 14.5px;
            font-weight: 500;
            border-left: 3px solid transparent;
            cursor: pointer;
        }
        .sidebar.collapsed .nav-item { padding: 13px 0; justify-content: center; gap: 0; }
        .sidebar.collapsed .nav-item i { font-size: 19px; margin: 0; }
        .sidebar.collapsed .nav-item span { display: none; }
        .nav-item i { width: 20px; font-size: 15px; text-align: center; flex-shrink: 0; }
        .nav-item:hover { background:rgba(255,255,255,.08); color:#fff; border-left-color:#fff; }
        .nav-item.active { background:rgba(255,255,255,.12); color:#fff; border-left-color:#fff; }
        /* HR-only: make sidebar match HR dashboard exactly */
        body.hr-sidebar .sidebar { background:#0A0F1E; box-shadow:3px 0 18px rgba(0,0,0,.18); border-right:1px solid rgba(255,255,255,.06); }
        body.hr-sidebar .user-info { border-bottom:1px solid rgba(255,255,255,.08); }
        body.hr-sidebar .admin-chip { background:#FFD103; color:#0E162A; }
        body.hr-sidebar .nav-item { color:#c8d4ec; border-left-width:3px; padding:13px 22px; font-size:14.5px; transition:all .25s; }
        body.hr-sidebar .nav-item:hover { background:rgba(255,255,255,.08); color:#fff; border-left-color:#fff; }
        body.hr-sidebar .nav-item.active { background:rgba(255,255,255,.12); color:#fff; border-left-color:#fff; }
        body.hr-sidebar .nav-divider { background: rgba(255,255,255,0.07); }

        .nav-divider { height: 1px; background: rgba(255,255,255,0.07); margin: 8px 16px; }
        .sidebar.collapsed .nav-divider { margin: 8px 4px; }

        .nav-bottom { border-top: 1px solid rgba(255,255,255,0.08); padding-top: 6px; }

        /* ── MAIN ── */
        .main-content { flex: 1; display: flex; flex-direction: column; overflow: hidden; min-width: 0; }

        header {
            background: var(--white);
            padding: 14px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            z-index: 10;
        }
        .header-left { display: flex; align-items: center; gap: 14px; }
        #sidebar-toggle {
            background: none;
            border: none;
            font-size: 20px;
            color: var(--navy);
            cursor: pointer;
            padding: 6px 10px;
            border-radius: 8px;
            transition: background 0.2s;
        }
        #sidebar-toggle:hover { background: var(--bg); }
        #module-title {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--navy);
            letter-spacing: 0.3px;
        }
        #current-time {
            font-size: 0.88rem;
            color: var(--navy);
            font-weight: 600;
            background: var(--bg);
            padding: 7px 16px;
            border-radius: 30px;
            border: 1px solid var(--border);
        }

        /* ── CONTENT ── */
        .content-area { padding: 28px 30px; overflow-y: auto; flex: 1; }

        /* ── PROFILE HERO ── */
        .profile-hero {
            background: linear-gradient(135deg, var(--navy) 0%, var(--navy-light) 100%);
            border-radius: 16px;
            padding: 28px 32px;
            max-width: 680px;
            margin: 0 auto 24px;
            display: flex;
            align-items: center;
            gap: 22px;
            box-shadow: 0 8px 24px rgba(30,50,109,0.25);
            animation: fadeUp 0.4s ease both;
        }
        .avatar {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: var(--gold);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--navy);
            flex-shrink: 0;
            border: 3px solid rgba(255,255,255,0.3);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        .hero-info { flex: 1; min-width: 0; }
        .hero-name {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
            margin-bottom: 3px;
        }
        .hero-username {
            font-size: 0.88rem;
            color: rgba(255,255,255,0.65);
            margin-bottom: 8px;
        }
        .hero-username span { color: var(--gold); font-weight: 600; }
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.2);
            color: var(--gold);
            font-size: 0.78rem;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 20px;
            letter-spacing: 0.5px;
        }

        /* ── CARDS ── */
        .form-card {
            background: var(--white);
            border-radius: 14px;
            padding: 28px 32px;
            max-width: 680px;
            margin: 0 auto 20px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.06);
            border-top: 3px solid var(--gold);
            animation: fadeUp 0.4s ease both;
        }
        .form-card:nth-child(3) { animation-delay: 0.05s; }
        .form-card:nth-child(4) { animation-delay: 0.1s; }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(18px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 22px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--border);
        }
        .card-icon {
            width: 36px;
            height: 36px;
            background: var(--navy);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gold);
            font-size: 15px;
            flex-shrink: 0;
        }
        .card-title {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--navy);
            letter-spacing: 0.3px;
        }
        .card-subtitle { font-size: 12px; color: var(--muted); margin-top: 1px; }

        /* ── FORM ── */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-grid .full { grid-column: 1 / -1; }

        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--navy);
            letter-spacing: 0.2px;
        }
        .input-wrap { position: relative; }
        .input-wrap i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 14px;
            pointer-events: none;
        }
        .form-input {
            width: 100%;
            padding: 11px 14px 11px 40px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Barlow', sans-serif;
            color: var(--text);
            background: #fafbfd;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-input:focus {
            border-color: var(--navy);
            box-shadow: 0 0 0 3px rgba(30,50,109,0.08);
            background: white;
        }
        .form-input::placeholder { color: #b0bec5; }

        .input-hint { font-size: 11.5px; color: var(--muted); margin-top: 2px; }

        /* Password strength */
        .strength-bar { height: 4px; border-radius: 4px; background: var(--border); margin-top: 6px; overflow: hidden; }
        .strength-fill { height: 100%; width: 0%; border-radius: 4px; transition: width 0.3s, background 0.3s; }

        /* Toggle password */
        .pw-toggle {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            font-size: 14px;
            padding: 0;
            z-index: 1;
        }
        .pw-toggle:hover { color: var(--navy); }

        /* Alerts */
        .alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 13px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
            animation: fadeUp 0.3s ease;
        }
        .alert i { margin-top: 1px; flex-shrink: 0; }
        .alert-success { background: var(--success-bg); border: 1px solid var(--success-border); color: var(--success-text); }
        .alert-error   { background: var(--error-bg);   border: 1px solid var(--error-border);   color: var(--error-text); }

        /* Buttons */
        .btn-row { display: flex; justify-content: flex-end; margin-top: 22px; }
        .btn {
            padding: 11px 26px;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-family: 'Barlow', sans-serif;
            font-size: 14px;
            font-weight: 700;
            transition: all 0.2s;
            letter-spacing: 0.3px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary {
            background: var(--navy);
            color: white;
            box-shadow: 0 4px 14px rgba(30,50,109,0.25);
        }
        .btn-primary:hover {
            background: var(--navy-light);
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(30,50,109,0.3);
        }
        .btn-primary:active { transform: translateY(0); }

        /* Match score pills */
        .match-pills { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            background: #f1f5f9;
            color: var(--muted);
            border: 1px solid var(--border);
        }
        .pill.pass { background: #f0fdf4; color: #166534; border-color: #86efac; }
        .pill i { font-size: 10px; }

        @media (max-width: 600px) {
            .form-grid { grid-template-columns: 1fr; }
            .content-area { padding: 16px; }
            .form-card { padding: 20px; }
            .profile-hero { flex-direction: column; text-align: center; }
        }
    </style>
</head>
<body class="<?php echo (($role === 'hr') || ($role === 'user' && $department === 'HR')) ? 'hr-sidebar' : ''; ?>">
<div id="system-container">

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="logo-container">
            <img src="image.png" class="logo-full" alt="CIANAN">
            <img src="image.png" class="logo-mini" alt="CN">
        </div>
        <div class="user-info">
            <span class="admin-chip">
                <i class="fas <?php echo $chipIcon; ?>"></i>
                <span class="chip-text"><?php echo $displayRole; ?></span>
            </span>
            <div class="username">@<?php echo htmlspecialchars($username); ?></div>
        </div>

        <div class="nav-section">
            <a class="nav-item <?php echo $currentPage==basename($dashboardLink)?'active':''; ?>" href="<?php echo $dashboardLink; ?>"><i class="fas fa-tachometer-alt"></i><span><?php echo $dashboardName; ?></span></a>

            <?php if ($role === 'super_admin'): ?>
                <a class="nav-item <?php echo $currentPage=='admin_dashboard.php'?'active':''; ?>" href="admin_dashboard.php"><i class="fas fa-warehouse"></i><span>Admin Dashboard</span></a>
                <a class="nav-item <?php echo $currentPage=='hr_dashboard.php'?'active':''; ?>" href="hr_dashboard.php"><i class="fas fa-chart-pie"></i><span>HR Dashboard</span></a>
                <a class="nav-item <?php echo $currentPage=='recruitment.php'?'active':''; ?>" href="recruitment.php"><i class="fas fa-columns"></i><span>Recruitment Board</span></a>
                <a class="nav-item <?php echo $currentPage=='manage_applicants.php'?'active':''; ?>" href="manage_applicants.php"><i class="fas fa-users"></i><span>Manage Applicants</span></a>
                <a class="nav-item <?php echo $currentPage=='manage_deployment.php'?'active':''; ?>" href="manage_deployment.php"><i class="fas fa-briefcase"></i><span>Manage Deployment</span></a>
                <a class="nav-item <?php echo $currentPage=='manage_unqualified.php'?'active':''; ?>" href="manage_unqualified.php"><i class="fas fa-user-xmark"></i><span>Manage Unqualified</span></a>

            <?php elseif ($role === 'hr' || ($role === 'user' && $department === 'HR')): ?>
                <a class="nav-item <?php echo $currentPage=='recruitment.php'?'active':''; ?>" href="recruitment.php"><i class="fas fa-columns"></i><span>Recruitment Board</span></a>
                <a class="nav-item <?php echo $currentPage=='manage_applicants.php'?'active':''; ?>" href="manage_applicants.php"><i class="fas fa-users"></i><span>Manage Applicants</span></a>
                <a class="nav-item <?php echo $currentPage=='manage_deployment.php'?'active':''; ?>" href="manage_deployment.php"><i class="fas fa-briefcase"></i><span>Manage Deployment</span></a>
                <a class="nav-item <?php echo $currentPage=='manage_unqualified.php'?'active':''; ?>" href="manage_unqualified.php"><i class="fas fa-user-xmark"></i><span>Manage Unqualified</span></a>

            <?php endif; ?>

            <!-- Attendance Monitoring & Offenses links for admin/super_admin -->
            <?php if ($role === 'super_admin' || $role === 'admin' || ($role === 'user' && $department === 'Admin')): ?>
                <a class="nav-item <?php echo $currentPage=='attendance_monitoring.php'?'active':''; ?>" href="attendance_monitoring.php"><i class="fas fa-calendar-check"></i><span>Attendance Monitoring</span></a>
                <a class="nav-item <?php echo $currentPage=='offenses.php'?'active':''; ?>" href="offenses.php"><i class="fas fa-gavel"></i><span>Employee Offenses</span></a>
            <?php endif; ?>

            <div class="nav-divider"></div>
            <a class="nav-item <?php echo $currentPage=='profile.php'?'active':''; ?>" href="profile.php"><i class="fas fa-user-cog"></i><span>Profile</span></a>
            <a class="nav-item <?php echo $currentPage=='activity_log.php'?'active':''; ?>" href="activity_log.php"><i class="fas fa-history"></i><span>Activity Log</span></a>
        </div>

        <div class="nav-bottom">
            <a class="nav-item" href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <header>
            <div class="header-left">
                <button id="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <h2 id="module-title">Profile Settings</h2>
            </div>
            <div id="current-time"><?php echo $currentDateTime; ?></div>
        </header>

        <div class="content-area">

            <?php if ($message): ?>
                <div style="max-width:680px;margin:0 auto 0;">
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?></div>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div style="max-width:680px;margin:0 auto 0;">
                    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
                </div>
            <?php endif; ?>

            <!-- Profile Hero -->
            <div class="profile-hero">
                <div class="avatar" id="hero-avatar"><?php echo $initials ?: '?'; ?></div>
                <div class="hero-info">
                    <div class="hero-name" id="hero-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                    <div class="hero-username">@<span id="hero-username"><?php echo htmlspecialchars($user['username']); ?></span></div>
                    <div class="hero-badge"><i class="fas <?php echo $chipIcon; ?>"></i> <?php echo $displayRole; ?></div>
                </div>
            </div>

            <!-- Update Profile Card -->
            <div class="form-card">
                <div class="card-header">
                    <div class="card-icon"><i class="fas fa-id-card"></i></div>
                    <div>
                        <div class="card-title">Account Information</div>
                        <div class="card-subtitle">Update your name, username, and email</div>
                    </div>
                </div>

                <form method="POST" id="profileForm">
                    <div class="form-grid">
                        <div class="form-group full">
                            <label class="form-label">Full Name</label>
                            <div class="input-wrap">
                                <i class="fas fa-user"></i>
                                <input type="text" name="full_name" class="form-input" id="input-fullname"
                                       value="<?php echo htmlspecialchars($user['full_name']); ?>" required
                                       placeholder="Your full name"
                                       oninput="liveUpdateHero(this.value, null)">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Username</label>
                            <div class="input-wrap">
                                <i class="fas fa-at"></i>
                                <input type="text" name="username" class="form-input" id="input-username"
                                       value="<?php echo htmlspecialchars($user['username']); ?>" required
                                       placeholder="your_username"
                                       oninput="liveUpdateHero(null, this.value)">
                            </div>
                            <span class="input-hint">3–30 characters · letters, numbers, underscores only</span>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <div class="input-wrap">
                                <i class="fas fa-envelope"></i>
                                <input type="email" name="email" class="form-input"
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required
                                       placeholder="you@example.com">
                            </div>
                        </div>
                    </div>
                    <div class="btn-row">
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>

            <!-- Change Password Card -->
            <div class="form-card">
                <div class="card-header">
                    <div class="card-icon"><i class="fas fa-lock"></i></div>
                    <div>
                        <div class="card-title">Change Password</div>
                        <div class="card-subtitle">Keep your account secure with a strong password</div>
                    </div>
                </div>

                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group full">
                            <label class="form-label">Current Password</label>
                            <div class="input-wrap">
                                <i class="fas fa-lock"></i>
                                <input type="password" name="current_password" id="pw-current" class="form-input" required placeholder="Enter current password">
                                <button type="button" class="pw-toggle" onclick="togglePw('pw-current', this)"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">New Password</label>
                            <div class="input-wrap">
                                <i class="fas fa-key"></i>
                                <input type="password" name="new_password" id="pw-new" class="form-input" required
                                       placeholder="Min. 6 characters" oninput="checkStrength(this.value); checkMatch();">
                                <button type="button" class="pw-toggle" onclick="togglePw('pw-new', this)"><i class="fas fa-eye"></i></button>
                            </div>
                            <div class="strength-bar"><div class="strength-fill" id="strength-fill"></div></div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirm New Password</label>
                            <div class="input-wrap">
                                <i class="fas fa-key"></i>
                                <input type="password" name="confirm_password" id="pw-confirm" class="form-input" required
                                       placeholder="Repeat new password" oninput="checkMatch()">
                                <button type="button" class="pw-toggle" onclick="togglePw('pw-confirm', this)"><i class="fas fa-eye"></i></button>
                            </div>
                            <div class="match-pills" id="match-pills"></div>
                        </div>
                    </div>
                    <div class="btn-row">
                        <button type="submit" name="change_password" class="btn btn-primary">
                            <i class="fas fa-shield-alt"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>

        </div><!-- /content-area -->
    </div><!-- /main-content -->
</div>

<script>
    /* Sidebar */
    function toggleSidebar() {
        const s = document.getElementById('sidebar');
        s.classList.toggle('collapsed');
        localStorage.setItem('sidebarCollapsed', s.classList.contains('collapsed'));
    }
    (function() {
        if (localStorage.getItem('sidebarCollapsed') === 'true') {
            document.getElementById('sidebar').classList.add('collapsed');
        }
    })();

    /* Live hero update */
    function liveUpdateHero(name, uname) {
        if (name !== null) {
            document.getElementById('hero-name').textContent = name || '—';
            // Update avatar initials
            const parts = name.trim().split(/\s+/);
            let ini = '';
            parts.slice(0,2).forEach(p => { if (p) ini += p[0].toUpperCase(); });
            document.getElementById('hero-avatar').textContent = ini || '?';
        }
        if (uname !== null) {
            document.getElementById('hero-username').textContent = uname || '—';
        }
    }

    /* Password visibility toggle */
    function togglePw(id, btn) {
        const inp = document.getElementById(id);
        const isText = inp.type === 'text';
        inp.type = isText ? 'password' : 'text';
        btn.querySelector('i').className = isText ? 'fas fa-eye' : 'fas fa-eye-slash';
    }

    /* Strength meter */
    function checkStrength(pw) {
        const fill = document.getElementById('strength-fill');
        let score = 0;
        if (pw.length >= 6) score++;
        if (pw.length >= 10) score++;
        if (/[A-Z]/.test(pw) && /[a-z]/.test(pw)) score++;
        if (/\d/.test(pw)) score++;
        if (/[^a-zA-Z0-9]/.test(pw)) score++;
        const pct = [0, 20, 40, 65, 85, 100][score];
        const colors = ['#e2e8f0','#f87171','#fb923c','#facc15','#4ade80','#22c55e'];
        fill.style.width = pct + '%';
        fill.style.background = colors[score];
    }

    /* Match check */
    function checkMatch() {
        const pw = document.getElementById('pw-new').value;
        const cf = document.getElementById('pw-confirm').value;
        const pills = document.getElementById('match-pills');
        if (!cf) { pills.innerHTML = ''; return; }
        if (pw === cf) {
            pills.innerHTML = '<span class="pill pass"><i class="fas fa-check"></i> Passwords match</span>';
        } else {
            pills.innerHTML = '<span class="pill"><i class="fas fa-times"></i> Passwords do not match</span>';
        }
    }
</script>
</body>
</html>