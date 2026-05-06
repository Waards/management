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
$username = $_SESSION['username'];
$currentDateTime = date('M d, Y, h:i:s A');
$currentPage = basename($_SERVER['PHP_SELF']);

// Determine effective role and dashboard link for sidebar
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

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Determine query based on role
if ($role === 'super_admin') {
    // Super admin sees all logs
    $totalStmt = $pdo->query("SELECT COUNT(*) FROM activity_log");
    $totalLogs = $totalStmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT * FROM activity_log ORDER BY created_at DESC LIMIT :offset, :limit");
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // All other users see only their own logs
    $totalStmt = $pdo->prepare("SELECT COUNT(*) FROM activity_log WHERE user = :user");
    $totalStmt->bindValue(':user', $username, PDO::PARAM_STR);
    $totalStmt->execute();
    $totalLogs = $totalStmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT * FROM activity_log WHERE user = :user ORDER BY created_at DESC LIMIT :offset, :limit");
    $stmt->bindValue(':user', $username, PDO::PARAM_STR);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$totalPages = ceil($totalLogs / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Log - CIANAN HR</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:#f5f7fa; overflow-x:hidden; font-family:'Barlow', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        #system-container { display:flex; min-height:100vh; }

        /* ── SIDEBAR (standard HR style) ── */
        .sidebar {
            width:260px;
            background:#0A0F1E;
            color:white;
            display:flex;
            flex-direction:column;
            padding:20px 0;
            box-shadow:3px 0 18px rgba(0,0,0,.18);
            transition:width .3s ease;
            overflow:hidden;
            white-space:nowrap;
            border-right:1px solid rgba(255,255,255,.06);
        }
        .sidebar.collapsed { width:70px; }
        .logo-container { text-align:center; margin-bottom:20px; padding:0 20px; }
        .sidebar.collapsed .logo-container { padding:0; }
        .logo-full { max-width:150px; height:auto; filter:drop-shadow(0 0 4px rgba(255,255,255,.3)); border:1px solid rgba(255,255,255,.2); border-radius:4px; padding:5px; background:rgba(0,0,0,.2); display:block; margin:0 auto; }
        .logo-mini { max-width:40px; height:auto; display:none; margin:0 auto; }
        .sidebar.collapsed .logo-full { display:none; }
        .sidebar.collapsed .logo-mini { display:block; }

        .user-info { text-align:center; padding:0 20px 15px; border-bottom:1px solid rgba(255,255,255,.08); }
        .sidebar.collapsed .user-info { padding:0 5px 15px; }
        .admin-chip { background:#FFD103; color:#0E162A; padding:4px 14px; border-radius:20px; font-size:.78rem; font-weight:700; display:inline-flex; align-items:center; gap:5px; letter-spacing:.3px; }
        .sidebar.collapsed .admin-chip .chip-text,
        .sidebar.collapsed .username { display:none; }
        .sidebar.collapsed .admin-chip { padding:5px; justify-content:center; }
        .username { font-size:.75rem; color:#94a3b8; margin-top:5px; }

        .nav-item { display:flex; align-items:center; gap:12px; padding:13px 22px; color:#c8d4ec; text-decoration:none; transition:all .25s; font-size:14.5px; border-left:3px solid transparent; }
        .sidebar.collapsed .nav-item {
            padding:14px 0;
            justify-content:center;
            gap:0;
        }
        .sidebar.collapsed .nav-item i { font-size:20px; margin:0; }
        .sidebar.collapsed .nav-item span { display:none; }
        .nav-item i { width:20px; font-size:15px; text-align:center; flex-shrink:0; }
        .nav-item:hover { background:rgba(255,255,255,.08); color:#fff; border-left-color:#fff; }
        .nav-item.active { background:rgba(255,255,255,.12); color:#fff; border-left-color:#fff; }
        .nav-item:last-child { margin-top:auto; border-top:1px solid rgba(255,255,255,.07); }

        .main-content { flex:1; display:flex; flex-direction:column; overflow:hidden; }
        header { background:white; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 10px rgba(0,0,0,.05); }
        .header-left { display:flex; align-items:center; gap:15px; }
        #sidebar-toggle { background:none; border:none; font-size:20px; color:#1E326D; cursor:pointer; padding:5px 10px; border-radius:5px; }
        #sidebar-toggle:hover { background:#f0f2f5; }
        #module-title { font-family:'Barlow Condensed',sans-serif; font-size:1.3rem; font-weight:700; color:#1E326D; letter-spacing:.3px; }
        #current-time { font-size:1rem; color:#1E326D; font-weight:500; background:#f0f2f5; padding:8px 16px; border-radius:30px; }

        .content-area { padding:30px; overflow-y:auto; flex:1; }

        .log-table { width:100%; border-collapse:collapse; background:white; border-radius:16px; overflow:hidden; box-shadow:0 5px 15px rgba(0,0,0,.05); }
        .log-table th { background:#f8f9fa; color:#1E326D; padding:12px 10px; font-size:.9rem; font-weight:600; text-align:left; }
        .log-table td { padding:10px; border-bottom:1px solid #eee; font-size:.85rem; }
        .pagination { display:flex; justify-content:center; gap:5px; margin-top:20px; }
        .pagination a, .pagination span { padding:8px 12px; border:1px solid #e2e8f0; border-radius:6px; text-decoration:none; color:#1E326D; }
        .pagination a:hover { background:#1E326D; color:white; }
        .pagination .active { background:#1E326D; color:white; border-color:#1E326D; }
    </style>
</head>
<body>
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
                <div class="username"><?php echo htmlspecialchars($username); ?></div>
            </div>

            <!-- Primary dashboard link -->
            <a class="nav-item <?php echo $currentPage==basename($dashboardLink)?'active':''; ?>" href="<?php echo $dashboardLink; ?>"><i class="fas fa-tachometer-alt"></i> <span><?php echo $dashboardName; ?></span></a>

            <?php if ($role === 'super_admin'): ?>
                <!-- Super admin gets full access links -->
                <a class="nav-item <?php echo $currentPage=='admin_dashboard.php'?'active':''; ?>" href="admin_dashboard.php"><i class="fas fa-warehouse"></i> <span>Admin Dashboard</span></a>
                <a class="nav-item <?php echo $currentPage=='hr_dashboard.php'?'active':''; ?>" href="hr_dashboard.php"><i class="fas fa-chart-pie"></i> <span>HR Dashboard</span></a>
                <a class="nav-item <?php echo $currentPage=='recruitment.php'?'active':''; ?>" href="recruitment.php"><i class="fas fa-columns"></i> <span>Recruitment Board</span></a>
                <a class="nav-item <?php echo $currentPage=='manage_applicants.php'?'active':''; ?>" href="manage_applicants.php"><i class="fas fa-users"></i> <span>Manage Applicants</span></a>
                <a class="nav-item <?php echo $currentPage=='manage_deployment.php'?'active':''; ?>" href="manage_deployment.php"><i class="fas fa-briefcase"></i> <span>Manage Deployment</span></a>
                <a class="nav-item <?php echo $currentPage=='manage_unqualified.php'?'active':''; ?>" href="manage_unqualified.php"><i class="fas fa-user-xmark"></i> <span>Manage Unqualified</span></a>

            <?php elseif ($role === 'hr' || ($role === 'user' && $department === 'HR')): ?>
                <!-- HR gets their full module links -->
                <a class="nav-item <?php echo $currentPage=='recruitment.php'?'active':''; ?>" href="recruitment.php"><i class="fas fa-columns"></i> <span>Recruitment Board</span></a>
                <a class="nav-item <?php echo $currentPage=='manage_applicants.php'?'active':''; ?>" href="manage_applicants.php"><i class="fas fa-users"></i> <span>Manage Applicants</span></a>
                <a class="nav-item <?php echo $currentPage=='manage_deployment.php'?'active':''; ?>" href="manage_deployment.php"><i class="fas fa-briefcase"></i> <span>Manage Deployment</span></a>
                <a class="nav-item <?php echo $currentPage=='manage_unqualified.php'?'active':''; ?>" href="manage_unqualified.php"><i class="fas fa-user-xmark"></i> <span>Manage Unqualified</span></a>

            <?php endif; ?>

            <!-- Attendance Monitoring & Offenses links for admin/super_admin -->
            <?php if ($role === 'super_admin' || $role === 'admin' || ($role === 'user' && $department === 'Admin')): ?>
                <a class="nav-item <?php echo $currentPage=='attendance_monitoring.php'?'active':''; ?>" href="attendance_monitoring.php"><i class="fas fa-calendar-check"></i> <span>Attendance Monitoring</span></a>
                <a class="nav-item <?php echo $currentPage=='offenses.php'?'active':''; ?>" href="offenses.php"><i class="fas fa-gavel"></i> <span>Employee Offenses</span></a>
            <?php endif; ?>

            <!-- Common links: Profile, then Activity Log (active), then Logout -->
            <a class="nav-item <?php echo $currentPage=='profile.php'?'active':''; ?>" href="profile.php"><i class="fas fa-user-cog"></i> <span>Profile</span></a>
            <a class="nav-item <?php echo $currentPage=='activity_log.php'?'active':''; ?>" href="activity_log.php"><i class="fas fa-history"></i> <span>Activity Log</span></a>
            <a class="nav-item" style="margin-top: auto;" href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <header>
                <div class="header-left">
                    <button id="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                    <h2 id="module-title">Activity Log</h2>
                </div>
                <div id="current-time"><?php echo $currentDateTime; ?></div>
            </header>

            <div class="content-area">
                <table class="log-table">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Details</th>
                        </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                         <tr>
                            <td style="white-space:nowrap;"><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($log['user']); ?></td>
                            <td><?php echo htmlspecialchars($log['action']); ?></td>
                            <td><?php echo htmlspecialchars($log['details']); ?></td>
                         </tr>
                        <?php endforeach; ?>
                        <?php if (empty($logs)): ?>
                         <tr><td colspan="4" style="text-align:center; padding:20px;">No activity logs found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page-1; ?>">« Previous</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page+1; ?>">Next »</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('collapsed');
            localStorage.setItem('sidebarCollapsed', document.getElementById('sidebar').classList.contains('collapsed'));
        }
        function loadSidebarState() {
            if (localStorage.getItem('sidebarCollapsed') === 'true') {
                document.getElementById('sidebar').classList.add('collapsed');
            }
        }
        window.onload = loadSidebarState;
    </script>
</body>
</html>