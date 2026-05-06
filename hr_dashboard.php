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
$username = $_SESSION['username'] ?? 'HR User';

if (!($role === 'super_admin' || $role === 'hr' || ($role === 'user' && $department === 'HR'))) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare("SELECT user, action, details, created_at FROM activity_log WHERE user = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$username]);
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

$applicants = $pdo->query("SELECT * FROM applicants WHERE deleted_at IS NULL")->fetchAll(PDO::FETCH_ASSOC);

$totalApplicants = count($applicants);

// UNQUALIFIED: any stage is 'Reject' (for screening/initial/final) or 'Failed' (for requirement/orientation)
$unqualified = array_filter($applicants, fn($app) =>
    $app['status_screening'] === 'Reject' ||
    $app['status_initial_interview'] === 'Reject' ||
    $app['status_final_interview'] === 'Reject' ||
    $app['status_requirement'] === 'Failed' ||
    $app['status_orientation'] === 'Failed'
);
$unqualified = array_values($unqualified);
$unqualifiedCount = count($unqualified);

$deployment = array_filter($applicants, fn($app) => $app['status_orientation'] === 'Done');
$deployment = array_values($deployment);
$deploymentCount = count($deployment);

$shortlisted = array_filter($applicants, fn($app) =>
    $app['status_final_interview'] === 'Proceed' &&
    $app['status_orientation'] !== 'Done' &&
    !in_array($app, $unqualified)
);
$shortlisted = array_values($shortlisted);
$shortlistedCount = count($shortlisted);

$activeApplicants = $totalApplicants - $unqualifiedCount - $deploymentCount - $shortlistedCount;

$chartData = [
    'applicants' => max(0, $activeApplicants),
    'unqualified' => $unqualifiedCount,
    'shortlisted' => $shortlistedCount,
    'deployment' => $deploymentCount
];

// Prepare detailed data for popups
$totalApplicantsList = array_map(fn($a) => [
    'name' => $a['name'] ?? 'N/A',
    'position' => $a['position'] ?? 'N/A'
], $applicants);

$deploymentList = array_map(fn($a) => [
    'name' => $a['name'] ?? 'N/A',
    'position' => $a['position'] ?? 'N/A'
], $deployment);

$unqualifiedList = array_map(fn($a) => [
    'name' => $a['name'] ?? 'N/A',
    'position' => $a['position'] ?? 'N/A'
], $unqualified);

$currentDateTime = date('M d, Y, h:i:s A');
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Dashboard - CIANAN HR Portal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <style>
        /* ========== SAKURA LEAVES ANIMATION (FIXED) ========== */
        #sakura-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 9999;
            overflow: hidden;
        }
        .sakura-leaf {
            position: absolute;
            top: -50px;
            opacity: 0;
            animation: leafFall linear infinite, leafSway ease-in-out infinite alternate;
            filter: drop-shadow(0 4px 8px rgba(255, 182, 193, 0.6));
            will-change: transform, top, opacity;
            font-family: 'Segoe UI Emoji', 'Apple Color Emoji', 'Noto Color Emoji', sans-serif;
        }
        @keyframes leafFall {
            0% {
                top: -50px;
                transform: rotate3d(1, 1, 0, 0deg);
                opacity: 0;
            }
            15% {
                opacity: 0.85;
            }
            85% {
                opacity: 0.85;
            }
            100% {
                top: 105vh;
                transform: rotate3d(1, 1, 0, 720deg);
                opacity: 0;
            }
        }
        @keyframes leafSway {
            0% {
                margin-left: -60px;
            }
            100% {
                margin-left: 60px;
            }
        }

        :root {
            --navy: #0E162A;
            --navy-dark: #0A0F1E;
            --gold: #FFD103;
            --gold-hover: #e6bc00;
            --bg: #f8f9fc;
            --white: #ffffff;
            --border: #e3e8f0;
            --text: #1a2340;
            --muted: #7b8aab;
        }

        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:var(--bg); overflow-x:hidden; font-family:'Barlow',sans-serif; color:var(--text); position:relative; }
        #system-container { display:flex; min-height:100vh; position:relative; z-index:1; }

        .sidebar {
            width:260px; background:var(--navy-dark); color:white;
            display:flex; flex-direction:column; padding:20px 0;
            box-shadow:3px 0 18px rgba(0,0,0,.18);
            transition:width .3s ease; overflow:hidden; white-space:nowrap;
            border-right:1px solid rgba(255,255,255,.06);
        }
        .sidebar.collapsed { width:70px; }
        .logo-container { text-align:center; margin-bottom:20px; padding:0 20px; }
        .sidebar.collapsed .logo-container { padding:0; }
        .logo-full { max-width:150px; height:auto; filter:drop-shadow(0 0 6px rgba(255,255,255,.25)); border:1px solid rgba(255,255,255,.15); border-radius:6px; padding:6px; background:rgba(0,0,0,.25); display:block; margin:0 auto; }
        .logo-mini { max-width:40px; height:auto; display:none; margin:0 auto; }
        .sidebar.collapsed .logo-full { display:none; }
        .sidebar.collapsed .logo-mini { display:block; }
        .user-info { text-align:center; padding:0 20px 15px; border-bottom:1px solid rgba(255,255,255,.08); }
        .sidebar.collapsed .user-info { padding:0 5px 15px; }
        .admin-chip { background:var(--gold); color:var(--navy); padding:4px 14px; border-radius:20px; font-size:.78rem; font-weight:700; display:inline-flex; align-items:center; gap:5px; letter-spacing:.3px; }
        .sidebar.collapsed .admin-chip .chip-text, .sidebar.collapsed .username { display:none; }
        .sidebar.collapsed .admin-chip { padding:6px; justify-content:center; }
        .username { font-size:.73rem; color:#94a3b8; margin-top:6px; }
        .nav-item { display:flex; align-items:center; gap:12px; padding:13px 22px; color:#c8d4ec; text-decoration:none; transition:all .25s; font-size:14.5px; border-left:3px solid transparent; }
        .sidebar.collapsed .nav-item { padding:13px 0; justify-content:center; gap:0; }
        .sidebar.collapsed .nav-item i { font-size:19px; margin:0; }
        .sidebar.collapsed .nav-item span { display:none; }
        .nav-item i { width:20px; font-size:15px; text-align:center; flex-shrink:0; }
        .nav-item:hover { background:rgba(255,255,255,.08); color:#fff; border-left-color:#fff; }
        .nav-item.active { background:rgba(255,255,255,.12); color:#fff; border-left-color:#fff; }
        .nav-item:last-child { margin-top:auto; border-top:1px solid rgba(255,255,255,.07); }

        .main-content { flex:1; display:flex; flex-direction:column; overflow:hidden; }
        header { background:var(--white); padding:14px 28px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 1px 3px rgba(30,50,109,.08); border-bottom:1px solid var(--border); }
        .header-left { display:flex; align-items:center; gap:14px; }
        #sidebar-toggle { background:none; border:none; font-size:19px; color:var(--navy); cursor:pointer; padding:6px 10px; border-radius:8px; transition:.2s; }
        #sidebar-toggle:hover { background:#eef1f7; }
        #module-title { font-family:'Barlow Condensed',sans-serif; font-size:1.4rem; font-weight:700; color:var(--navy); letter-spacing:.3px; }
        #current-time { font-size:.88rem; color:var(--navy); font-weight:600; background:var(--bg); padding:8px 18px; border-radius:30px; border:1px solid var(--border); }
        .content-area { padding:28px; overflow-y:auto; flex:1; }

        .stats-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:20px; margin-bottom:30px; }
        .stat-card {
            background:white; border-radius:14px; padding:24px;
            box-shadow:0 2px 8px rgba(0,0,0,.06);
            display:flex; align-items:center; gap:18px; transition:all .3s;
            border:1px solid var(--border);
            cursor:pointer;
            position:relative;
            overflow:hidden;
        }
        .stat-card::before {
            content:'';
            position:absolute; top:0; left:0; right:0;
            height:4px; background:linear-gradient(90deg, transparent, var(--accent), transparent);
            transform:scaleX(0); transition:transform .3s;
        }
        .stat-card:hover::before { transform:scaleX(1); }
        .stat-card:hover { box-shadow:0 8px 24px rgba(0,0,0,.12); transform:translateY(-4px); border-color:var(--accent); }
        .stat-card.blue { --accent:#1e3a8a; }
        .stat-card.orange { --accent:#c2410c; }
        .stat-card.green { --accent:#166534; }
        .stat-card.red { --accent:#b91c1c; }
        
        .stat-icon { width:56px; height:56px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.6rem; color:white; box-shadow:0 4px 12px rgba(0,0,0,.15); }
        .stat-icon.blue  { background:linear-gradient(135deg, #1e3a8a, #3b82f6); }
        .stat-icon.red   { background:linear-gradient(135deg, #b91c1c, #ef4444); }
        .stat-icon.orange{ background:linear-gradient(135deg, #c2410c, #f97316); }
        .stat-icon.green { background:linear-gradient(135deg, #166534, #22c55e); }
        
        .stat-content { flex:1; }
        .stat-label { font-size:.82rem; color:#64748b; text-transform:uppercase; letter-spacing:.8px; font-weight:600; margin-bottom:6px; }
        .stat-value { font-size:2.2rem; font-weight:700; color:var(--navy); line-height:1.1; font-family:'Barlow Condensed',sans-serif; }
        .stat-card .view-details { font-size:.72rem; color:var(--accent); font-weight:600; text-transform:uppercase; letter-spacing:.5px; opacity:0; transition:opacity .3s; }
        .stat-card:hover .view-details { opacity:1; }

        .modal-overlay { display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(10,15,30,.75); backdrop-filter:blur(4px); z-index:9999; align-items:center; justify-content:center; animation:fadeIn .2s; }
        .modal-overlay.active { display:flex; }
        .modal-content { background:white; border-radius:16px; width:90%; max-width:600px; max-height:80vh; box-shadow:0 20px 60px rgba(0,0,0,.3); overflow:hidden; display:flex; flex-direction:column; animation:slideUp .3s cubic-bezier(0.34,1.56,0.64,1); }
        .modal-header { padding:24px 28px; background:var(--navy); color:white; display:flex; justify-content:space-between; align-items:center; border-bottom:3px solid var(--gold); }
        .modal-header h3 { font-family:'Barlow Condensed',sans-serif; font-size:1.5rem; font-weight:700; display:flex; align-items:center; gap:12px; }
        .modal-close { background:rgba(255,255,255,.15); border:none; color:white; font-size:1.3rem; width:36px; height:36px; border-radius:8px; cursor:pointer; transition:.2s; display:flex; align-items:center; justify-content:center; }
        .modal-close:hover { background:var(--gold); color:var(--navy); }
        .modal-body { padding:28px; overflow-y:auto; flex:1; }
        .applicant-list { display:grid; gap:12px; margin-bottom:20px; }
        .applicant-item { display:flex; align-items:center; gap:14px; padding:14px 18px; background:#f8fafc; border-radius:10px; border-left:4px solid var(--accent); transition:.2s; }
        .applicant-item:hover { background:#eff6ff; transform:translateX(4px); }
        .applicant-avatar { width:42px; height:42px; border-radius:50%; background:var(--accent); color:white; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:1.1rem; font-family:'Barlow Condensed',sans-serif; }
        .applicant-info { flex:1; }
        .applicant-name { font-weight:600; color:var(--navy); font-size:1rem; margin-bottom:2px; }
        .applicant-position { font-size:.82rem; color:#64748b; font-weight:500; }
        .empty-state { text-align:center; padding:40px 20px; color:#94a3b8; }
        .empty-state i { font-size:3rem; margin-bottom:12px; opacity:.3; }
        .pagination-controls { display:flex; justify-content:space-between; align-items:center; margin-top:20px; padding-top:12px; border-top:1px solid #e2e8f0; }
        .pagination-btn { background:var(--navy); color:white; border:none; padding:8px 18px; border-radius:8px; font-weight:600; cursor:pointer; transition:.2s; font-size:.85rem; }
        .pagination-btn:hover:not(:disabled) { background:var(--gold); color:var(--navy); transform:translateY(-1px); }
        .pagination-btn:disabled { background:#cbd5e1; cursor:not-allowed; }
        .pagination-info { font-size:.85rem; color:#475569; font-weight:500; }

        @keyframes fadeIn { from{opacity:0} to{opacity:1} }
        @keyframes slideUp { from{opacity:0;transform:translateY(40px) scale(0.95)} to{opacity:1;transform:translateY(0) scale(1)} }

        .dashboard-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(420px, 1fr)); gap:30px; margin-bottom:30px; }
        .card { background:white; border-radius:14px; padding:26px; box-shadow:0 2px 8px rgba(0,0,0,.06); border:1px solid var(--border); transition:box-shadow .3s; }
        .card:hover { box-shadow:0 4px 16px rgba(0,0,0,.1); }
        .card-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:22px; }
        .card-header h3 { font-size:1.25rem; font-weight:700; color:var(--navy); font-family:'Barlow Condensed',sans-serif; letter-spacing:.5px; }
        .btn { padding:9px 20px; border:none; border-radius:8px; font-size:.86rem; font-weight:600; cursor:pointer; transition:all .2s; font-family:'Barlow',sans-serif; }
        .btn-blue { background:var(--navy); color:white; }
        .btn-blue:hover { background:var(--gold); color:var(--navy); transform:translateY(-2px); box-shadow:0 4px 12px rgba(255,209,3,.3); }
        .btn-outline { background:transparent; border:2px solid var(--navy); color:var(--navy); }
        .btn-outline:hover { background:var(--navy); color:white; }
        .chart-container { width:280px; margin:0 auto; }

        #todo-input-container { display:none; gap:10px; margin-bottom:20px; }
        #todo-input { flex:1; padding:11px 18px; border:2px solid #e2e8f0; border-radius:8px; outline:none; font-size:.92rem; font-family:'Barlow',sans-serif; transition:.2s; }
        #todo-input:focus { border-color:var(--navy); box-shadow:0 0 0 3px rgba(14,22,42,.1); }
        #todo-list { list-style:none; }
        .todo-item { display:flex; align-items:center; gap:14px; padding:14px 0; border-bottom:1px solid #e2e8f0; transition:.2s; }
        .todo-item:hover { background:#f8fafc; margin:0 -10px; padding:14px 10px; }
        .todo-item input[type="checkbox"] { width:22px; height:22px; border-radius:6px; border:2.5px solid var(--navy); appearance:none; -webkit-appearance:none; outline:none; cursor:pointer; background:white; transition:.2s; position:relative; }
        .todo-item input[type="checkbox"]:checked { background:var(--navy); border-color:var(--navy); }
        .todo-item input[type="checkbox"]:checked::after { content:'✓'; color:white; font-size:14px; font-weight:bold; position:absolute; left:4px; top:1px; }
        .todo-text { flex:1; font-size:.96rem; color:#1e293b; }
        .todo-item.completed .todo-text { text-decoration:line-through; color:#94a3b8; }
        .todo-actions { display:flex; gap:10px; }
        .todo-actions i { cursor:pointer; color:#94a3b8; transition:.2s; font-size:1rem; padding:4px; }
        .todo-actions i:hover { color:var(--navy); transform:scale(1.15); }
        .todo-actions .delete:hover { color:#dc2626; }

        .activity-table { width:100%; border-collapse:collapse; }
        .activity-table th { text-align:left; padding:14px 12px; color:#64748b; font-size:.82rem; font-weight:700; text-transform:uppercase; letter-spacing:.8px; border-bottom:2px solid #e2e8f0; background:#f8fafc; }
        .activity-table td { padding:14px 12px; border-bottom:1px solid #edf2f7; color:#334155; font-size:.92rem; }
        .activity-table tr:hover { background:#f8fafc; }
        .badge { background:#e2e8f0; color:#1e293b; padding:5px 14px; border-radius:8px; font-size:.78rem; font-weight:600; display:inline-block; }

        .pet-card-wrapper { background:white; border-radius:14px; padding:20px 26px 0 26px; box-shadow:0 2px 8px rgba(0,0,0,.06); border:1px solid var(--border); overflow:hidden; position:relative; margin-top:0; }
        .pet-card-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; }
        .pet-card-header h3 { font-size:1.25rem; font-weight:700; color:var(--navy); font-family:'Barlow Condensed',sans-serif; }
        .pet-controls { display:flex; gap:8px; align-items:center; }
        .pet-pick-btn { background:#f1f5f9; border:2px solid #e2e8f0; border-radius:8px; padding:6px 16px; font-size:.8rem; font-weight:600; color:#475569; cursor:pointer; transition:all .2s; display:flex; align-items:center; gap:6px; font-family:'Barlow',sans-serif; }
        .pet-pick-btn:hover { border-color:var(--navy); color:var(--navy); background:#eff6ff; }
        .control-hint { font-size:.7rem; color:#94a3b8; font-family:monospace; font-weight:600; background:#f8fafc; padding:4px 10px; border-radius:6px; letter-spacing:.5px; }

        #pet-scene { position:relative; height:120px; overflow:hidden; background:linear-gradient(180deg, transparent 0%, rgba(226,232,240,.2) 100%); border-radius:8px; }
        #pet-floor { position:absolute; bottom:0; left:0; right:0; height:2px; background:linear-gradient(90deg, transparent, #cbd5e1, transparent); }
        #pet-mover { position:absolute; bottom:2px; display:flex; flex-direction:column; align-items:center; cursor:pointer; transition:left 0.06s linear, bottom 0.06s linear; }
        .pet-speech-bubble { position:absolute; bottom:calc(100% + 8px); left:50%; transform:translateX(-50%); background:var(--navy); color:#f8fafc; font-size:10px; padding:5px 10px; border-radius:10px; white-space:nowrap; pointer-events:none; font-family:monospace; font-weight:700; box-shadow:0 3px 12px rgba(0,0,0,.2); animation:speechPop 0.25s cubic-bezier(0.34,1.56,0.64,1) both; z-index:10; }
        .pet-speech-bubble::after { content:''; position:absolute; top:100%; left:50%; transform:translateX(-50%); border:5px solid transparent; border-top-color:var(--navy); }
        .pet-zzz { position:absolute; font-size:12px; color:#93c5fd; font-family:monospace; font-weight:700; pointer-events:none; animation:zzzFloat 2.2s ease-out infinite; }
        .pet-sparkle { position:absolute; pointer-events:none; animation:sparklePop 0.8s ease-in-out infinite; }
        .pet-status-label { position:absolute; bottom:8px; right:14px; font-size:10px; color:#cbd5e1; font-family:monospace; letter-spacing:1.2px; pointer-events:none; font-weight:700; }
        #pet-selector { display:none; background:#f8fafc; border-top:1px solid #e2e8f0; padding:16px 0 18px; margin:0 -26px; padding-left:26px; padding-right:26px; }
        #pet-selector.open { display:block; }
        .pet-selector-title { font-size:.72rem; color:#94a3b8; font-weight:700; text-transform:uppercase; letter-spacing:1.2px; margin-bottom:12px; }
        .pet-selector-grid { display:flex; gap:10px; flex-wrap:wrap; }
        .pet-option { display:flex; flex-direction:column; align-items:center; gap:4px; padding:10px 12px; border-radius:10px; cursor:pointer; border:2px solid #e2e8f0; background:white; transition:all .2s; min-width:62px; }
        .pet-option:hover { border-color:var(--navy); background:#eff6ff; transform:translateY(-3px); box-shadow:0 4px 12px rgba(0,0,0,.1); }
        .pet-option.selected { border-color:var(--navy); background:#eff6ff; box-shadow:0 2px 8px rgba(14,22,42,.15); }
        .pet-option-name { font-size:10px; color:#475569; font-weight:700; font-family:monospace; }
        .pet-option-canvas { image-rendering:pixelated; display:block; }

        @keyframes petWalkBounce { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-5px)} }
        @keyframes petRunBounce  { 0%,100%{transform:translateY(0)} 40%{transform:translateY(-8px)} }
        @keyframes petSitBreathe { 0%,100%{transform:scaleY(1) translateY(0)} 50%{transform:scaleY(0.96) translateY(1px)} }
        @keyframes petSleepFloat { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-4px)} }
        @keyframes petHappyJump  { 0%,100%{transform:translateY(0)} 30%{transform:translateY(-14px)} 70%{transform:translateY(-6px)} }
        @keyframes zzzFloat      { 0%{opacity:0;transform:translate(0,0) scale(0.5)} 50%{opacity:1} 100%{opacity:0;transform:translate(10px,-22px) scale(1.1)} }
        @keyframes sparklePop    { 0%,100%{opacity:0;transform:scale(0) rotate(0)} 50%{opacity:1;transform:scale(1.1) rotate(180deg)} }
        @keyframes speechPop     { from{opacity:0;transform:translateX(-50%) scale(0.7) translateY(6px)} to{opacity:1;transform:translateX(-50%) scale(1) translateY(0)} }
        @keyframes petArrive     { 0%{opacity:0;transform:scale(0.4) translateY(30px)} 70%{transform:scale(1.12) translateY(-4px)} 100%{opacity:1;transform:scale(1) translateY(0)} }

        @media (max-width:900px) { .dashboard-grid { grid-template-columns:1fr; } .stats-grid { grid-template-columns:repeat(2, 1fr); } }
        @media (max-width:600px) { .stats-grid { grid-template-columns:1fr; } .modal-content { width:95%; } }
    </style>
</head>
<body>
<div id="sakura-container"></div>

<div id="system-container">
    <div class="sidebar" id="sidebar">
        <div class="logo-container">
            <img src="image.png" class="logo-full" alt="CIANAN">
            <img src="image.png" class="logo-mini" alt="CN">
        </div>
        <div class="user-info">
            <span class="admin-chip">
                <i class="fas <?php echo $role==='super_admin'?'fa-crown':'fa-user'; ?>"></i>
                <span class="chip-text"><?php echo strtoupper($role); ?></span>
            </span>
            <div class="username"><?php echo htmlspecialchars($username); ?></div>
        </div>

        <?php if ($role === 'super_admin'): ?>
            <a class="nav-item <?php echo $currentPage=='super_admin_dashboard.php'?'active':''; ?>" href="super_admin_dashboard.php"><i class="fas fa-tachometer-alt"></i><span>Super Admin Dashboard</span></a>
            <a class="nav-item <?php echo $currentPage=='admin_dashboard.php'?'active':''; ?>" href="admin_dashboard.php"><i class="fas fa-warehouse"></i><span>Admin Dashboard</span></a>
            <a class="nav-item <?php echo $currentPage=='hr_dashboard.php'?'active':''; ?>" href="hr_dashboard.php"><i class="fas fa-chart-pie"></i><span>HR Dashboard</span></a>
            <a class="nav-item <?php echo $currentPage=='recruitment.php'?'active':''; ?>" href="recruitment.php"><i class="fas fa-columns"></i><span>Recruitment Board</span></a>
            <a class="nav-item <?php echo $currentPage=='manage_applicants.php'?'active':''; ?>" href="manage_applicants.php"><i class="fas fa-users"></i><span>Manage Applicants</span></a>
            <a class="nav-item <?php echo $currentPage=='manage_deployment.php'?'active':''; ?>" href="manage_deployment.php"><i class="fas fa-briefcase"></i><span>Manage Deployment</span></a>
            <a class="nav-item <?php echo $currentPage=='manage_unqualified.php'?'active':''; ?>" href="manage_unqualified.php"><i class="fas fa-user-xmark"></i><span>Manage Unqualified</span></a>
            <a class="nav-item <?php echo $currentPage=='attendance_monitoring.php'?'active':''; ?>" href="attendance_monitoring.php"><i class="fas fa-calendar-check"></i><span>Attendance Monitoring</span></a>
            <a class="nav-item <?php echo $currentPage=='profile.php'?'active':''; ?>" href="profile.php"><i class="fas fa-user-cog"></i><span>Profile</span></a>
            <a class="nav-item <?php echo $currentPage=='activity_log.php'?'active':''; ?>" href="activity_log.php"><i class="fas fa-history"></i><span>Activity Log</span></a>
        <?php elseif ($role === 'hr' || ($role === 'user' && $department === 'HR')): ?>
            <a class="nav-item <?php echo $currentPage=='hr_dashboard.php'?'active':''; ?>" href="hr_dashboard.php"><i class="fas fa-chart-pie"></i><span>HR Dashboard</span></a>
            <a class="nav-item <?php echo $currentPage=='recruitment.php'?'active':''; ?>" href="recruitment.php"><i class="fas fa-columns"></i><span>Recruitment Board</span></a>
            <a class="nav-item <?php echo $currentPage=='manage_applicants.php'?'active':''; ?>" href="manage_applicants.php"><i class="fas fa-users"></i><span>Manage Applicants</span></a>
            <a class="nav-item <?php echo $currentPage=='manage_deployment.php'?'active':''; ?>" href="manage_deployment.php"><i class="fas fa-briefcase"></i><span>Manage Deployment</span></a>
            <a class="nav-item <?php echo $currentPage=='manage_unqualified.php'?'active':''; ?>" href="manage_unqualified.php"><i class="fas fa-user-xmark"></i><span>Manage Unqualified</span></a>
            <a class="nav-item <?php echo $currentPage=='profile.php'?'active':''; ?>" href="profile.php"><i class="fas fa-user-cog"></i><span>Profile</span></a>
            <a class="nav-item <?php echo $currentPage=='activity_log.php'?'active':''; ?>" href="activity_log.php"><i class="fas fa-history"></i><span>Activity Log</span></a>
        <?php else: ?>
            <a class="nav-item <?php echo $currentPage=='admin_dashboard.php'?'active':''; ?>" href="admin_dashboard.php" id="nav-stock"><i class="fas fa-warehouse"></i><span>Admin Dashboard</span></a>
            <a class="nav-item <?php echo $currentPage=='attendance_monitoring.php'?'active':''; ?>" href="attendance_monitoring.php"><i class="fas fa-calendar-check"></i><span>Attendance Monitoring</span></a>
            <a class="nav-item <?php echo $currentPage=='profile.php'?'active':''; ?>" href="profile.php"><i class="fas fa-user-cog"></i><span>Profile</span></a>
            <a class="nav-item <?php echo $currentPage=='activity_log.php'?'active':''; ?>" href="activity_log.php"><i class="fas fa-history"></i><span>Activity Log</span></a>
        <?php endif; ?>
        <a class="nav-item" style="margin-top:auto;" href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>

    <div class="main-content">
        <header>
            <div class="header-left">
                <button id="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <h2 id="module-title">HR Dashboard</h2>
            </div>
            <div id="current-time"><?php echo $currentDateTime; ?></div>
        </header>

        <div class="content-area">
            <div class="stats-grid">
                <div class="stat-card blue" onclick="showModal('total')">
                    <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Current Applicants</div>
                        <div class="stat-value"><?php echo $totalApplicants; ?></div>
                        <div class="view-details">Click to view details</div>
                    </div>
                </div>
                <div class="stat-card green" onclick="showModal('deployment')">
                    <div class="stat-icon green"><i class="fas fa-briefcase"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">New Deploy Employee</div>
                        <div class="stat-value"><?php echo $deploymentCount; ?></div>
                        <div class="view-details">Click to view details</div>
                    </div>
                </div>
                <div class="stat-card red" onclick="showModal('unqualified')">
                    <div class="stat-icon red"><i class="fas fa-user-times"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Unqualified</div>
                        <div class="stat-value"><?php echo $unqualifiedCount; ?></div>
                        <div class="view-details">Click to view details</div>
                    </div>
                </div>
            </div>

            <div class="dashboard-grid">
                <div class="card">
                    <div class="card-header"><h3>Applicant Summary</h3></div>
                    <div class="chart-container"><canvas id="applicantChart"></canvas></div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h3>To‑Do List</h3>
                        <button class="btn btn-blue" onclick="toggleTodoInput()"><i class="fas fa-plus"></i> Add</button>
                    </div>
                    <div id="todo-input-container">
                        <input type="text" id="todo-input" placeholder="New task...">
                        <button class="btn btn-blue" onclick="addTodoFromInput()">Add</button>
                    </div>
                    <div id="todo-list"></div>
                </div>
            </div>

            <div class="dashboard-grid">
                <div class="pet-card-wrapper">
                    <div class="pet-card-header">
                        <h3>🎮 Desk Buddy</h3>
                        <div class="pet-controls">
                            <span class="control-hint">WASD</span>
                            <button class="pet-pick-btn" onclick="togglePetSelector()">
                                <span id="pet-btn-label">Switch Pet</span> ▾
                            </button>
                        </div>
                    </div>

                    <div id="pet-scene">
                        <div id="pet-mover" onclick="petPoked()"></div>
                        <div id="pet-floor"></div>
                        <div class="pet-status-label" id="pet-status-label">IDLE</div>
                    </div>

                    <div id="pet-selector">
                        <div class="pet-selector-title">Choose your buddy</div>
                        <div class="pet-selector-grid" id="pet-selector-grid"></div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Recent Activity</h3>
                        <a href="activity_log.php" class="btn btn-outline">View All</a>
                    </div>
                    <table class="activity-table">
                        <thead>
                             <th>User</th><th>Action</th><th>Date/Time</th>
                        </thead>
                        <tbody>
                            <?php foreach ($activities as $activity): ?>
                                  <tr>
                                     <td><span class="badge"><?php echo htmlspecialchars($activity['user']); ?></span></td>
                                     <td><?php echo htmlspecialchars($activity['action']); ?></td>
                                     <td><?php echo date('M d, Y H:i:s', strtotime($activity['created_at'])); ?></td>
                                 </tr>
                            <?php endforeach; ?>
                            <?php if (empty($activities)): ?>
                                <tr><td colspan="3" style="text-align:center;padding:20px;color:#94a3b8;">No recent activity.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Popup -->
<div class="modal-overlay" id="modal-overlay" onclick="closeModalOnOverlay(event)">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modal-title"><i class="fas fa-users"></i> Applicant Details</h3>
            <button class="modal-close" onclick="closeModal()">×</button>
        </div>
        <div class="modal-body" id="modal-body"></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
<script>
const chartData = <?php echo json_encode($chartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
const applicantsData = {
    total: <?php echo json_encode($totalApplicantsList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
    deployment: <?php echo json_encode($deploymentList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
    unqualified: <?php echo json_encode($unqualifiedList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>
};

// Pagination state
let currentModalType = '';
let currentPage = 1;
let itemsPerPage = 15;

// ========== SAKURA LEAVES (EMOJI VERSION) ==========
function createSakuraLeaf() {
    const container = document.getElementById('sakura-container');
    const leaf = document.createElement('div');
    leaf.className = 'sakura-leaf';
    const flowers = ['🌸', '🌸', '🌸', '🌺', '🌺', '🌼', '🌸', '🌸'];
    leaf.textContent = flowers[Math.floor(Math.random() * flowers.length)];
    leaf.style.left = Math.random() * 100 + '%';
    leaf.style.fontSize = (14 + Math.random() * 12) + 'px';
    leaf.style.animationDuration = (8 + Math.random() * 12) + 's';
    leaf.style.animationDelay = Math.random() * 5 + 's';
    container.appendChild(leaf);
    setTimeout(() => leaf.remove(), 20000);
}
for (let i = 0; i < 20; i++) setTimeout(() => createSakuraLeaf(), i * 300);
setInterval(createSakuraLeaf, 1500);

// Modal functions with pagination
function showModal(type) {
    currentModalType = type;
    currentPage = 1;
    renderModalPage();
}

function renderModalPage() {
    const modal = document.getElementById('modal-overlay');
    const title = document.getElementById('modal-title');
    const body = document.getElementById('modal-body');
    let data = [], titleText = '', icon = '', accentColor = '', note = '';
    if (currentModalType === 'total') {
        data = applicantsData.total;
        titleText = 'Current Applicants';
        icon = 'fa-users';
        accentColor = '#1e3a8a';
        note = '<p style="font-size:0.75rem; color:#64748b; margin-bottom:12px;"><i class="fas fa-info-circle"></i> This list reflects today\'s applicants and is reset daily.</p>';
    } else if (currentModalType === 'deployment') {
        data = applicantsData.deployment;
        titleText = 'New Deploy Employee';
        icon = 'fa-briefcase';
        accentColor = '#166534';
    } else if (currentModalType === 'unqualified') {
        data = applicantsData.unqualified;
        titleText = 'Unqualified Applicants';
        icon = 'fa-user-times';
        accentColor = '#b91c1c';
    }
    title.innerHTML = `<i class="fas ${icon}"></i> ${titleText}`;

    const totalItems = data.length;
    const totalPages = Math.ceil(totalItems / itemsPerPage);
    const start = (currentPage - 1) * itemsPerPage;
    const end = start + itemsPerPage;
    const pageItems = data.slice(start, end);

    if (totalItems === 0) {
        body.innerHTML = '<div class="empty-state"><i class="fas fa-inbox"></i><p>No applicants in this category</p></div>';
    } else {
        let html = note || '';
        html += '<div class="applicant-list">';
        pageItems.forEach(applicant => {
            const initial = applicant.name.charAt(0).toUpperCase();
            html += `
                <div class="applicant-item" style="--accent:${accentColor}">
                    <div class="applicant-avatar" style="background:${accentColor}">${escapeHtml(initial)}</div>
                    <div class="applicant-info">
                        <div class="applicant-name">${escapeHtml(applicant.name)}</div>
                        <div class="applicant-position">${escapeHtml(applicant.position)}</div>
                    </div>
                </div>
            `;
        });
        html += '</div>';

        // Pagination controls
        if (totalPages > 1) {
            html += `
                <div class="pagination-controls">
                    <button class="pagination-btn" onclick="changePage(-1)" ${currentPage === 1 ? 'disabled' : ''}>← Previous</button>
                    <span class="pagination-info">Page ${currentPage} of ${totalPages}</span>
                    <button class="pagination-btn" onclick="changePage(1)" ${currentPage === totalPages ? 'disabled' : ''}>Next →</button>
                </div>
            `;
        }
        body.innerHTML = html;
    }
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function changePage(delta) {
    let data = [];
    if (currentModalType === 'total') data = applicantsData.total;
    else if (currentModalType === 'deployment') data = applicantsData.deployment;
    else if (currentModalType === 'unqualified') data = applicantsData.unqualified;
    const totalPages = Math.ceil(data.length / itemsPerPage);
    const newPage = currentPage + delta;
    if (newPage >= 1 && newPage <= totalPages) {
        currentPage = newPage;
        renderModalPage();
    }
}

function closeModal() {
    document.getElementById('modal-overlay').classList.remove('active');
    document.body.style.overflow = '';
}
function closeModalOnOverlay(e) {
    if (e.target.id === 'modal-overlay') closeModal();
}
function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>]/g, function(m) {
        if (m === '&') return '&amp;';
        if (m === '<') return '&lt;';
        if (m === '>') return '&gt;';
        return m;
    });
}
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('collapsed');
    localStorage.setItem('sidebarCollapsed', document.getElementById('sidebar').classList.contains('collapsed'));
}
function loadSidebarState() {
    if (localStorage.getItem('sidebarCollapsed') === 'true')
        document.getElementById('sidebar').classList.add('collapsed');
}
function updateTime() {
    const opts = { timeZone:'Asia/Manila', hour12:true, month:'short', day:'numeric', year:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit' };
    const t = new Date().toLocaleString('en-US', opts);
    document.getElementById('current-time').innerText = t;
}
setInterval(updateTime, 1000);
updateTime();

function initChart() {
    const ctx = document.getElementById('applicantChart')?.getContext('2d');
    if (!ctx) return;
    if (window.mainChart) window.mainChart.destroy();
    Chart.register(ChartDataLabels);
    window.mainChart = new Chart(ctx, {
        type:'doughnut',
        data:{
            labels:['Active','Unqualified','Shortlisted','Deployment'],
            datasets:[{
                data:[chartData.applicants,chartData.unqualified,chartData.shortlisted,chartData.deployment],
                backgroundColor:['#22c55e','#ef4444','#3b82f6','#f59e0b'],
                borderWidth:0,
                hoverOffset:8
            }]
        },
        options:{
            cutout:'70%',
            plugins:{
                legend:{position:'bottom',labels:{usePointStyle:true,font:{size:11,family:'Barlow',weight:'600'},padding:16}},
                datalabels:{
                    color:'#fff',
                    font:{weight:'bold',size:12},
                    formatter:(v,ctx)=>{
                        let tot=ctx.chart.data.datasets[0].data.reduce((a,b)=>a+b,0);
                        return tot>0?((v/tot)*100).toFixed(1)+'%':'0%';
                    }
                }
            }
        }
    });
}

// To‑Do list functions (unchanged)
function loadTodos() {
    const today = new Date().toDateString();
    if (localStorage.getItem('todoDate') !== today) { 
        localStorage.setItem('todoDate',today); 
        localStorage.removeItem('todos'); 
    }
    let todos = JSON.parse(localStorage.getItem('todos')) || [];
    const list = document.getElementById('todo-list');
    list.innerHTML = '';
    if (!todos.length) { 
        todos=[
            {text:'Review new resumes',completed:false},
            {text:'Schedule interviews',completed:false},
            {text:'Update job postings',completed:false}
        ]; 
        localStorage.setItem('todos',JSON.stringify(todos)); 
    }
    todos.forEach((todo,i)=>{
        const item = document.createElement('div');
        item.className = 'todo-item'+(todo.completed?' completed':'');
        item.dataset.index = i;
        item.innerHTML = `<input type="checkbox" ${todo.completed?'checked':''} onchange="toggleTodo(this)">
            <span class="todo-text">${todo.text}</span>
            <div class="todo-actions">
                <i class="fas fa-pencil-alt" onclick="editTodo(${i})" title="Edit"></i>
                <i class="fas fa-trash-alt delete" onclick="deleteTodo(${i})" title="Delete"></i>
            </div>`;
        list.appendChild(item);
    });
}
function saveTodos() {
    const todos = Array.from(document.querySelectorAll('#todo-list .todo-item')).map(it=>({ 
        text:it.querySelector('.todo-text').textContent, 
        completed:it.querySelector('input').checked 
    }));
    localStorage.setItem('todos',JSON.stringify(todos));
}
function toggleTodo(cb) { cb.closest('.todo-item').classList.toggle('completed',cb.checked); saveTodos(); }
function addTodo(text) {
    const list=document.getElementById('todo-list'), idx=list.children.length;
    const item=document.createElement('div'); item.className='todo-item'; item.dataset.index=idx;
    item.innerHTML=`<input type="checkbox" onchange="toggleTodo(this)"><span class="todo-text">${text}</span><div class="todo-actions"><i class="fas fa-pencil-alt" onclick="editTodo(${idx})"></i><i class="fas fa-trash-alt delete" onclick="deleteTodo(${idx})"></i></div>`;
    list.appendChild(item); saveTodos();
}
function addTodoFromInput() { 
    const inp=document.getElementById('todo-input'); 
    if(inp.value.trim()){
        addTodo(inp.value.trim());
        inp.value='';
        toggleTodoInput();
    } 
}
function editTodo(i) { 
    const s=document.querySelector(`.todo-item[data-index="${i}"] .todo-text`); 
    const v=prompt('Edit:',s.textContent); 
    if(v?.trim()){s.textContent=v.trim();saveTodos();} 
}
function deleteTodo(i) {
    if(!confirm('Delete?')) return;
    document.querySelector(`.todo-item[data-index="${i}"]`).remove();
    document.querySelectorAll('#todo-list .todo-item').forEach((it,idx)=>{ 
        it.dataset.index=idx; 
        it.querySelector('.fa-pencil-alt').setAttribute('onclick',`editTodo(${idx})`); 
        it.querySelector('.fa-trash-alt').setAttribute('onclick',`deleteTodo(${idx})`); 
    });
    saveTodos();
}
function toggleTodoInput() { 
    const c=document.getElementById('todo-input-container'); 
    c.style.display=c.style.display==='flex'?'none':'flex'; 
}

// ========== PET DATA (unchanged – kept for brevity) ==========
const PET_SCALE = 3;
const PETS_DATA = {
    pikachu: {
        name: 'Pikachu', color: '#f59e0b', type: 'Electric',
        speech: { sit: ['pika~'], sleep: ['zzz'], happy: ['PIKA!!'], walk: ['pika...'] },
        palette: { Y:'#FFD700', y:'#C8A800', K:'#222', R:'#FF9999', W:'#fff', b:'#8B5E15' },
        frames: {
            idle: ['................','....KK...KK.....','....KY...YK.....','....YY...YY.....','..YYYYYYYYYY....','.YYYYYYYYYYYYK..','.YRYYYYYYYRYYYY.','.YWYYYBYYWYYYY..','.YYYYYBYYYYYYY..','.YYYYYYYYYYYY..','..YYYyyyYYYYYY..','..YYyyyyyYYYYY..','...YybbbbbYYY...','....bYYYYYb.....','....bYYYYYb.....','................'],
            walk1: ['................','....KK...KK.....','....KY...YK.....','....YY...YY.....','..YYYYYYYYYY....','.YYYYYYYYYYYYK..','.YRYYYYYYYRYYYY.','.YWYYYBYYWYYYY..','.YYYYYBYYYYYYY..','.YYYYYYYYYYYY..','..YYYyyyYYYYYY..','..YYyyyyyYYYYY..','...YybbbbbYYY...','..bbYYYYYYbb....','.bYYYYYYYYYb....','................'],
            walk2: ['................','....KK...KK.....','....KY...YK.....','....YY...YY.....','..YYYYYYYYYY....','.YYYYYYYYYYYYK..','.YRYYYYYYYRYYYY.','.YWYYYBYYWYYYY..','.YYYYYBYYYYYYY..','.YYYYYYYYYYYY..','..YYYyyyYYYYYY..','..YYyyyyyYYYYY..','...YybbbbbYYY...','....YbbYYYYYbb..','....YbYYYYYYYbb.','................'],
            sit: ['................','....KK...KK.....','....KY...YK.....','....YY...YY.....','..YYYYYYYYYY....','.YYYYYYYYYYYYK..','.YRYYYYYYYRYYYY.','.YWYYYBYYWYYYY..','.YYYYYBYYYYYYY..','.YYYYYYYYYYYY..','.YYYYyyyYYYYYYK.','.YYyyyyyYYYYYbb.','.YybbbbbYYYYbb..','.bbbbbbbbbbb....','................','................'],
            sleep: ['................','................','....KK...KK.....','....KY...YK.....','....YY...YY.....','.YYYYYYYYYYYYK..','.YYYYYYYYYYYY...','.YYYYYYYYYYYYY..','.YYYYYYYYRRyY..','.YYYYYYYYYYYy..','.YYYYyyyYYYYyy..','.YYyyyyyYYYYyy..','.bbbbbbbbbbb....','................','................','................'],
            happy: ['....KK...KK.....','...KKY...YKK....','...KYYY.YYYK....','..YYYYYYYYYY....','.YYYYYYYYYYYYK..','.YRYYYYYYYRYYYY.','.YWYYYRRRWYYYY..','.YYYYYBYYYYYYY..','.YYYYYYYYYYYY..','.YYYYyyyYYYYYYK.','.YYyyyyyYYYYYbb.','.YybbbbbYYYYbb..','.bbbbbbbbbbb....','................','................','................'],
        }
    },
 engar: {
        name: 'Gengar', color: '#7c3aed', type: 'Ghost',
        speech: { sit: ['heh~'], sleep: ['zzz'], happy: ['GENGAR!!'], walk: ['heh...'] },
        palette: { P:'#7038F8', p:'#5020C8', K:'#222', R:'#FF3333', W:'#fff', Y:'#FFD700' },
        frames: {
            idle: ['................','...PPPPPPPPPP...','..PPPPPPPPPPPP..','..PRPPPPPPPPRP..','..PWPPPPPPPPWP..','..PPPPPRR PPPPP..','..PPPPPPPPPPPP..','..PPPPPPPPPPPP..','..PPPPPPPPPPPP..','..PPPPPPPPPPPp..','..PPPpppPPPPPp..','..PPpppppPPppp..','...ppppppppppp..','..p.p.p.p.p.....','................','................'],
            walk1: ['................','...PPPPPPPPPP...','..PPPPPPPPPPPP..','..PRPPPPPPPPRP..','..PWPPPPPPPPWP..','..PPPPPRRPPPPP..','..PPPPPPPPPPPP..','..PPPPPPPPPPPP..','..PPPPPPPPPPPP..','.PPPPPPPPPPPPpp.','..PPPpppPPPPPp..','..PPpppppPPppp..','...ppppppppppp..','..p..p..p.......','................','................'],
            walk2: ['................','...PPPPPPPPPP...','..PPPPPPPPPPPP..','..PRPPPPPPPPRP..','..PWPPPPPPPPWP..','..PPPPPRRPPPPP..','..PPPPPPPPPPPP..','..PPPPPPPPPPPP..','..PPPPPPPPPPPP..','.PPPPPPPPPPPPpp.','..PPPpppPPPPPp..','..PPpppppPPppp..','...ppppppppppp..','....p..p..p.....','................','................'],
            sit: ['................','...PPPPPPPPPP...','..PPPPPPPPPPPP..','..PRPPPPPPPPRP..','..PWPPPPPPPPWP..','..PPPPPRRPPPPP..','..PPPPPPPPPPPP..','..PPPPPPPPPPPP..','.PPPPPPPPPPPPPp.','.PPPpppPPPPPPpp.','.PPpppppPPppppp.','.ppppppppppppp..','..p.p.p.p.......','................','................','................'],
            sleep: ['................','...PPPPPPPPPP...','..PPPPPPPPPPPP..','..PPPPPPPPPPPP..','..PPPPPPPPRRpp..','..PPPKKKPPPppp..','..PPPPPPPPPppp..','.PPPpppPPPPPPp..','.PPpppppPPpppp..','.ppppppppppppp..','..p.p.p.p.......','................','................','................','................','................'],
            happy: ['.P..............','...PPPPPPPPPP...','..PPPPPPPPPPPP..','..PRPPPPPPPPRP..','..PWPPPPPPPPWP..','..PPPPPRRRPPPPP.','..PPPPPPPPPPPP..','.PPPPPPPPPPPPPp.','.PPPpppPPPPPPpp.','.PPpppppPPppppp.','.ppppppppppppp..','..p.p.p.p.......','................','................','................','................'],
        }
    },
    // New anime pets (girl‑friendly) – each with a minimal set of frames (for brevity)
    sailormoon: {
        name: 'Sailor Moon', color: '#f472b6', type: 'Magical',
        speech: { sit: ['moon~'], sleep: ['zzz'], happy: ['MOON PRISM!'], walk: ['usagi...'] },
        palette: { P:'#F9A8D4', p:'#F472B6', K:'#222', R:'#FF9999', W:'#FFF9C4', b:'#A78BFA', Y:'#FDE047' },
        frames: { idle:['................','....PP...PP.....','....PP...PP.....','....PP...PP.....','..PPPPPPPPPP....','.PPPPPPPPPPPP..','.PRPPPPPPPPRP..','.PWPPPYPPWPPP..','.PPPPPPYPPPP...','.PPPPPPPPPP....','..PPYYYPPPPPP...','..PPYYYPPPPP...','...PYYYYYPPP....','....PYYYYP......','................','................'],
            walk1:['................','....PP...PP.....','....PP...PP.....','....PP...PP.....','..PPPPPPPPPP....','.PPPPPPPPPPPP..','.PRPPPPPPPPRP..','.PWPPPYPPWPPP..','.PPPPPPYPPPP...','.PPPPPPPPPP....','..PPYYYPPPPPP...','..PPYYYPPPPP...','...PYYYYYPPP....','...PYYYYYPP.....','................','................'],
            walk2:['................','....PP...PP.....','....PP...PP.....','....PP...PP.....','..PPPPPPPPPP....','.PPPPPPPPPPPP..','.PRPPPPPPPPRP..','.PWPPPYPPWPPP..','.PPPPPPYPPPP...','.PPPPPPPPPP....','..PPYYYPPPPPP...','..PPYYYPPPPP...','...PYYYYYPPP....','....PYYYYYPP....','................','................'],
            sit:['................','....PP...PP.....','....PP...PP.....','....PP...PP.....','..PPPPPPPPPP....','.PPPPPPPPPPPP..','.PRPPPPPPPPRP..','.PWPPPYPPWPPP..','.PPPPPPYPPPP...','.PPPPPPPPPP....','.PPYYYPPPPPPP..','.PYYYYYPPPPP...','.YYYYYYYYYYY....','................','................','................'],
            sleep:['................','................','....PP...PP.....','....PP...PP.....','..PPPPPPPPPP....','.PPPPPPPPPPPP..','.PPPPP PPPPPPP..','.PPPPP YY PPP...','.PPPPPPPPPPP...','.PPYYYPPPPP.....','.PYYYYYPPP......','................','................','................','................','................'],
            happy:['....PP...PP.....','...PPY...YPP....','...PPY...YPP....','..PPPPPPPPPP....','.PPPPPPPPPPPP..','.PRPPPPPPPPRP..','.PWPPYYYYWPPP..','.PPPPPPYPPPP...','.PPPPPPPPPP....','.PPYYYPPPPPPP..','.PYYYYYPPPPP...','.YYYYYYYYYYY....','................','................','................','................'] }
    },
    chibimoon: {
        name: 'Chibi Moon', color: '#f9a8d4', type: 'Magical',
        speech: { sit: ['chibi~'], sleep: ['zzz'], happy: ['CHIBI!!'], walk: ['chibi...'] },
        palette: { C:'#F9A8D4', c:'#F472B6', K:'#222', R:'#FF9999', W:'#FFF9C4', b:'#A78BFA', Y:'#FDE047' },
        frames: { idle:['................','....CC...CC.....','....CC...CC.....','....CC...CC.....','..CCCCCCCCCC....','.CCCCCCCCCCCC..','.CRCCCCCCCRC..','.CWCCCCCCWCCC..','.CCCCCCCCCCCC..','.CCCCCCCCCCC...','..CCCCC CCCCC...','..CCCCC CCCCC...','...CCCCCCCCC....','....CCCCCCC.....','................','................'],
            walk1:['................','....CC...CC.....','....CC...CC.....','....CC...CC.....','..CCCCCCCCCC....','.CCCCCCCCCCCC..','.CRCCCCCCCRC..','.CWCCCCCCWCCC..','.CCCCCCCCCCCC..','.CCCCCCCCCCC...','..CCCCCCCCCC...','..CCCCCCCCCC...','...CCCCCCCCC....','...CCCCCCCCC....','................','................'],
            walk2:['................','....CC...CC.....','....CC...CC.....','....CC...CC.....','..CCCCCCCCCC....','.CCCCCCCCCCCC..','.CRCCCCCCCRC..','.CWCCCCCCWCCC..','.CCCCCCCCCCCC..','.CCCCCCCCCCC...','..CCCCCCCCCC...','...CCCCCCCCC....','....CCCCCCCC....','....CCCCCCC.....','................','................'],
            sit:['................','....CC...CC.....','....CC...CC.....','....CC...CC.....','..CCCCCCCCCC....','.CCCCCCCCCCCC..','.CRCCCCCCCRC..','.CWCCCCCCWCCC..','.CCCCCCCCCCCC..','.CCCCCCCCCCC...','.CCCCCCCCCCCCC.','.CCCCCCCCCCCC..','.CCCCCCCCCCC...','................','................','................'],
            sleep:['................','................','....CC...CC.....','....CC...CC.....','..CCCCCCCCCC....','.CCCCCCCCCCCC..','.CCCCCCCCCCCC..','.CCCCCCCCCCCC..','.CCCCCCCCCCC...','.CCCCCCCCCC....','.CCCCCCCCCC....','.CCCCCCCCC.....','................','................','................','................'],
            happy:['....CC...CC.....','...CCY...YCC....','...CCY...YCC....','..CCCCCCCCCC....','.CCCCCCCCCCCC..','.CRCCCCCCCRC..','.CWCCYYYWWCCC..','.CCCCCCCCCCCC..','.CCCCCCCCCCC...','.CCCCCCCCCCCC..','.CCCCCCCCCCCC..','.CCCCCCCCCCC...','................','................','................','................'] }
    },
    miku: {
        name: 'Hatsune Miku', color: '#2dd4bf', type: 'Vocaloid',
        speech: { sit: ['miku~'], sleep: ['zzz'], happy: ['MIKU!!'], walk: ['miku...'] },
        palette: { M:'#5EEAD4', m:'#2DD4BF', K:'#222', R:'#FF9999', W:'#E0F2FE', b:'#A78BFA', Y:'#FCD34D' },
        frames: { idle:['................','....MM...MM.....','....MM...MM.....','....MM...MM.....','..MMMMMMMMMM....','.MMMMMMMMMMMM..','.MRMMMMMMMMRM..','.MWMMMMMMMWMM..','.MMMMMMMMMMMM..','.MMMMMMMMMMM...','..MMMM MMMMMM...','..MMMM MMMMMM...','...MMMMMMMMM....','....MMMMMMM.....','................','................'],
            walk1:['................','....MM...MM.....','....MM...MM.....','....MM...MM.....','..MMMMMMMMMM....','.MMMMMMMMMMMM..','.MRMMMMMMMMRM..','.MWMMMMMMMWMM..','.MMMMMMMMMMMM..','.MMMMMMMMMMM...','..MMMMMMMMMMM...','..MMMMMMMMMMM...','...MMMMMMMMM....','...MMMMMMMMM....','................','................'],
            walk2:['................','....MM...MM.....','....MM...MM.....','....MM...MM.....','..MMMMMMMMMM....','.MMMMMMMMMMMM..','.MRMMMMMMMMRM..','.MWMMMMMMMWMM..','.MMMMMMMMMMMM..','.MMMMMMMMMMM...','..MMMMMMMMMMM...','...MMMMMMMMM....','....MMMMMMM.....','....MMMMMM......','................','................'],
            sit:['................','....MM...MM.....','....MM...MM.....','....MM...MM.....','..MMMMMMMMMM....','.MMMMMMMMMMMM..','.MRMMMMMMMMRM..','.MWMMMMMMMWMM..','.MMMMMMMMMMMM..','.MMMMMMMMMMM...','.MMMMMMMMMMMMMM.','.MMMMMMMMMMMMM..','.MMMMMMMMMMMM...','................','................','................'],
            sleep:['................','................','....MM...MM.....','....MM...MM.....','..MMMMMMMMMM....','.MMMMMMMMMMMM..','.MMMMMMMMMMMM..','.MMMMMMMMMMMM..','.MMMMMMMMMMM...','.MMMMMMMMMMM...','.MMMMMMMMMMM...','.MMMMMMMMMM....','................','................','................','................'],
            happy:['....MM...MM.....','...MMY...YMM....','...MMY...YMM....','..MMMMMMMMMM....','.MMMMMMMMMMMM..','.MRMMMMMMMMRM..','.MWMMYYYWWMMM..','.MMMMMMMMMMMM..','.MMMMMMMMMMM...','.MMMMMMMMMMMMM..','.MMMMMMMMMMMMM..','.MMMMMMMMMMMM...','................','................','................','................'] }
    },
    totoro: {
        name: 'Totoro', color: '#78716c', type: 'Forest Spirit',
        speech: { sit: ['totoro~'], sleep: ['zzz'], happy: ['TOTORO!!'], walk: ['totoro...'] },
        palette: { T:'#78716C', t:'#57534E', K:'#222', R:'#FF9999', W:'#F5F5F4', b:'#A8A29E', Y:'#FDE047' },
        frames: { idle:['................','....TT...TT.....','....TT...TT.....','....TT...TT.....','..TTTTTTTTTT....','.TTTTTTTTTTTT..','.TRTTTTTTTRT..','.TWTTTTTTWTT..','.TTTTTTTTTTTT..','.TTTTTTTTTTT...','..TTTTTTTTTT...','..TTTTTTTTTT...','...TTTTTTTT....','....TTTTTT.....','................','................'],
            walk1:['................','....TT...TT.....','....TT...TT.....','....TT...TT.....','..TTTTTTTTTT....','.TTTTTTTTTTTT..','.TRTTTTTTTRT..','.TWTTTTTTWTT..','.TTTTTTTTTTTT..','.TTTTTTTTTTT...','..TTTTTTTTTT...','..TTTTTTTTTT...','...TTTTTTTT....','...TTTTTTTT....','................','................'],
            walk2:['................','....TT...TT.....','....TT...TT.....','....TT...TT.....','..TTTTTTTTTT....','.TTTTTTTTTTTT..','.TRTTTTTTTRT..','.TWTTTTTTWTT..','.TTTTTTTTTTTT..','.TTTTTTTTTTT...','..TTTTTTTTTT...','...TTTTTTTT....','....TTTTTTT.....','....TTTTTT......','................','................'],
            sit:['................','....TT...TT.....','....TT...TT.....','....TT...TT.....','..TTTTTTTTTT....','.TTTTTTTTTTTT..','.TRTTTTTTTRT..','.TWTTTTTTWTT..','.TTTTTTTTTTTT..','.TTTTTTTTTTT...','.TTTTTTTTTTTTT.','.TTTTTTTTTTTT..','.TTTTTTTTTTT...','................','................','................'],
            sleep:['................','................','....TT...TT.....','....TT...TT.....','..TTTTTTTTTT....','.TTTTTTTTTTTT..','.TTTTTTTTTTTT..','.TTTTTTTTTTTT..','.TTTTTTTTTTT...','.TTTTTTTTTT....','.TTTTTTTTTT....','.TTTTTTTTT.....','................','................','................','................'],
            happy:['....TT...TT.....','...TTY...YTT....','...TTY...YTT....','..TTTTTTTTTT....','.TTTTTTTTTTTT..','.TRTTTTTTTRT..','.TWTYYYWWWTT..','.TTTTTTTTTTTT..','.TTTTTTTTTTT...','.TTTTTTTTTTTT..','.TTTTTTTTTTTT..','.TTTTTTTTTTT...','................','................','................','................'] }
    },
    hellokitty: {
        name: 'Hello Kitty', color: '#f9a8d4', type: 'Cute',
        speech: { sit: ['kitty~'], sleep: ['zzz'], happy: ['KITTY!!'], walk: ['kitty...'] },
        palette: { H:'#F9A8D4', h:'#F472B6', K:'#222', R:'#FF9999', W:'#FFF9C4', b:'#A78BFA', Y:'#FDE047' },
        frames: { idle:['................','....HH...HH.....','....HH...HH.....','....HH...HH.....','..HHHHHHHHHH....','.HHHHHHHHHHHH..','.HRHHHHHHHRH..','.HWHHHHHHWHH..','.HHHHHHHHHHHH..','.HHHHHHHHHHH...','..HHHHHHHHHH...','..HHHHHHHHHH...','...HHHHHHHH....','....HHHHHH.....','................','................'],
            walk1:['................','....HH...HH.....','....HH...HH.....','....HH...HH.....','..HHHHHHHHHH....','.HHHHHHHHHHHH..','.HRHHHHHHHRH..','.HWHHHHHHWHH..','.HHHHHHHHHHHH..','.HHHHHHHHHHH...','..HHHHHHHHHH...','..HHHHHHHHHH...','...HHHHHHHH....','...HHHHHHHH....','................','................'],
            walk2:['................','....HH...HH.....','....HH...HH.....','....HH...HH.....','..HHHHHHHHHH....','.HHHHHHHHHHHH..','.HRHHHHHHHRH..','.HWHHHHHHWHH..','.HHHHHHHHHHHH..','.HHHHHHHHHHH...','..HHHHHHHHHH...','...HHHHHHHH....','....HHHHHHH.....','....HHHHHH......','................','................'],
            sit:['................','....HH...HH.....','....HH...HH.....','....HH...HH.....','..HHHHHHHHHH....','.HHHHHHHHHHHH..','.HRHHHHHHHRH..','.HWHHHHHHWHH..','.HHHHHHHHHHHH..','.HHHHHHHHHHH...','.HHHHHHHHHHHHH.','.HHHHHHHHHHHH..','.HHHHHHHHHHH...','................','................','................'],
            sleep:['................','................','....HH...HH.....','....HH...HH.....','..HHHHHHHHHH....','.HHHHHHHHHHHH..','.HHHHHHHHHHHH..','.HHHHHHHHHHHH..','.HHHHHHHHHHH...','.HHHHHHHHHH....','.HHHHHHHHHH....','.HHHHHHHHH.....','................','................','................','................'],
            happy:['....HH...HH.....','...HHY...YHH....','...HHY...YHH....','..HHHHHHHHHH....','.HHHHHHHHHHHH..','.HRHHHHHHHRH..','.HWHYYYWWWHH..','.HHHHHHHHHHHH..','.HHHHHHHHHHH...','.HHHHHHHHHHHH..','.HHHHHHHHHHHH..','.HHHHHHHHHHH...','................','................','................','................'] }
    },
    kirby: {
        name: 'Kirby', color: '#f472b6', type: 'Puffball',
        speech: { sit: ['poyo~'], sleep: ['zzz'], happy: ['POYO!!'], walk: ['poyo...'] },
        palette: { K:'#F9A8D4', k:'#F472B6', R:'#FF9999', W:'#FFF9C4', b:'#A78BFA', Y:'#FDE047', E:'#000' },
        frames: { idle:['................','....KK...KK.....','....KK...KK.....','....KK...KK.....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KRKKKKKKKRK..','.KWKKKKKKWKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','..KKKKKKKKKK...','..KKKKKKKKKK...','...KKKKKKKK....','....KKKKKK.....','................','................'],
            walk1:['................','....KK...KK.....','....KK...KK.....','....KK...KK.....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KRKKKKKKKRK..','.KWKKKKKKWKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','..KKKKKKKKKK...','..KKKKKKKKKK...','...KKKKKKKK....','...KKKKKKKK....','................','................'],
            walk2:['................','....KK...KK.....','....KK...KK.....','....KK...KK.....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KRKKKKKKKRK..','.KWKKKKKKWKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','..KKKKKKKKKK...','...KKKKKKKK....','....KKKKKKK.....','....KKKKKK......','................','................'],
            sit:['................','....KK...KK.....','....KK...KK.....','....KK...KK.....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KRKKKKKKKRK..','.KWKKKKKKWKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','.KKKKKKKKKKKKK.','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','................','................','................'],
            sleep:['................','................','....KK...KK.....','....KK...KK.....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','.KKKKKKKKKK....','.KKKKKKKKKK....','.KKKKKKKKK.....','................','................','................','................'],
            happy:['....KK...KK.....','...KKY...YKK....','...KKY...YKK....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KRKKKKKKKRK..','.KWKKYYYWWKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','.KKKKKKKKKKKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','................','................','................','................'] }
    },
    melody: {
        name: 'My Melody', color: '#f9a8d4', type: 'Cute',
        speech: { sit: ['melody~'], sleep: ['zzz'], happy: ['MELODY!!'], walk: ['melody...'] },
        palette: { M:'#F9A8D4', m:'#F472B6', K:'#222', R:'#FF9999', W:'#FFF9C4', b:'#A78BFA', Y:'#FDE047' },
        frames: { idle:['................','....MM...MM.....','....MM...MM.....','....MM...MM.....','..MMMMMMMMMM....','.MMMMMMMMMMMM..','.MRMMMMMMMMRM..','.MWMMMMMMMWMM..','.MMMMMMMMMMMM..','.MMMMMMMMMMM...','..MMMMMMMMMMM...','..MMMMMMMMMMM...','...MMMMMMMMM....','....MMMMMMM.....','................','................'],
            walk1:['................','....MM...MM.....','....MM...MM.....','....MM...MM.....','..MMMMMMMMMM....','.MMMMMMMMMMMM..','.MRMMMMMMMMRM..','.MWMMMMMMMWMM..','.MMMMMMMMMMMM..','.MMMMMMMMMMM...','..MMMMMMMMMMM...','..MMMMMMMMMMM...','...MMMMMMMMM....','...MMMMMMMMM....','................','................'],
            walk2:['................','....MM...MM.....','....MM...MM.....','....MM...MM.....','..MMMMMMMMMM....','.MMMMMMMMMMMM..','.MRMMMMMMMMRM..','.MWMMMMMMMWMM..','.MMMMMMMMMMMM..','.MMMMMMMMMMM...','..MMMMMMMMMMM...','...MMMMMMMMM....','....MMMMMMM.....','....MMMMMM......','................','................'],
            sit:['................','....MM...MM.....','....MM...MM.....','....MM...MM.....','..MMMMMMMMMM....','.MMMMMMMMMMMM..','.MRMMMMMMMMRM..','.MWMMMMMMMWMM..','.MMMMMMMMMMMM..','.MMMMMMMMMMM...','.MMMMMMMMMMMMMM.','.MMMMMMMMMMMMM..','.MMMMMMMMMMMM...','................','................','................'],
            sleep:['................','................','....MM...MM.....','....MM...MM.....','..MMMMMMMMMM....','.MMMMMMMMMMMM..','.MMMMMMMMMMMM..','.MMMMMMMMMMMM..','.MMMMMMMMMMM...','.MMMMMMMMMMM...','.MMMMMMMMMMM...','.MMMMMMMMMM....','................','................','................','................'],
            happy:['....MM...MM.....','...MMY...YMM....','...MMY...YMM....','..MMMMMMMMMM....','.MMMMMMMMMMMM..','.MRMMMMMMMMRM..','.MWMMYYYWWMMM..','.MMMMMMMMMMMM..','.MMMMMMMMMMM...','.MMMMMMMMMMMMM..','.MMMMMMMMMMMMM..','.MMMMMMMMMMMM...','................','................','................','................'] }
    },
    kuromi: {
        name: 'Kuromi', color: '#c084fc', type: 'Mischievous',
        speech: { sit: ['kuromi~'], sleep: ['zzz'], happy: ['KUROMI!!'], walk: ['kuromi...'] },
        palette: { K:'#C084FC', k:'#A855F7', R:'#FF9999', W:'#F5F5F5', b:'#A78BFA', Y:'#FDE047', S:'#000000' },
        frames: { idle:['................','....KK...KK.....','....KK...KK.....','....KK...KK.....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KRKKKKKKKRK..','.KWKKKKKKWKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','..KKKKKKKKKK...','..KKKKKKKKKK...','...KKKKKKKK....','....KKKKKK.....','................','................'],
            walk1:['................','....KK...KK.....','....KK...KK.....','....KK...KK.....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KRKKKKKKKRK..','.KWKKKKKKWKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','..KKKKKKKKKK...','..KKKKKKKKKK...','...KKKKKKKK....','...KKKKKKKK....','................','................'],
            walk2:['................','....KK...KK.....','....KK...KK.....','....KK...KK.....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KRKKKKKKKRK..','.KWKKKKKKWKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','..KKKKKKKKKK...','...KKKKKKKK....','....KKKKKKK.....','....KKKKKK......','................','................'],
            sit:['................','....KK...KK.....','....KK...KK.....','....KK...KK.....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KRKKKKKKKRK..','.KWKKKKKKWKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','.KKKKKKKKKKKKK.','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','................','................','................'],
            sleep:['................','................','....KK...KK.....','....KK...KK.....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','.KKKKKKKKKK....','.KKKKKKKKKK....','.KKKKKKKKK.....','................','................','................','................'],
            happy:['....KK...KK.....','...KKY...YKK....','...KKY...YKK....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KRKKKKKKKRK..','.KWKKYYYWWKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','.KKKKKKKKKKKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','................','................','................','................'] }
    }
};

// Pet animation functions (unchanged)
let petKey = localStorage.getItem('hrPetKey') || 'pikachu';
let posX = 20, posY = 0, dir = 1, walkFrame = 0, behavior = 'idle';
let behaviorTimer = null, walkInterval = null, speechTimeout = null, selectorOpen = false;
const BEHAVIORS = ['walk','walk','walk','sit','sit','sleep','happy'];
const keysPressed = {};

function getPetSceneWidth() { return document.getElementById('pet-scene')?.offsetWidth || 400; }
function getPetSceneHeight() { return document.getElementById('pet-scene')?.offsetHeight || 120; }

function renderSprite(petData, frameKey, scale) {
    scale = scale || PET_SCALE;
    const frame = petData.frames[frameKey] || petData.frames['idle'];
    const W = 16, H = 16;
    const canvas = document.createElement('canvas');
    canvas.width = W * scale; canvas.height = H * scale;
    canvas.style.imageRendering = 'pixelated'; canvas.style.display = 'block';
    const ctx = canvas.getContext('2d');
    frame.forEach((row, y) => {
        for (let x = 0; x < W; x++) {
            const code = row[x];
            if (!code || code === '.' || code === ' ') continue;
            const fill = petData.palette[code];
            if (!fill) continue;
            ctx.fillStyle = fill;
            ctx.fillRect(x * scale, y * scale, scale, scale);
        }
    });
    return canvas;
}
function getFrameKey() {
    if (behavior === 'walk') return walkFrame === 0 ? 'walk1' : 'walk2';
    if (behavior === 'sit') return 'sit';
    if (behavior === 'sleep') return 'sleep';
    if (behavior === 'happy') return 'happy';
    return 'idle';
}
function updatePetSprite() {
    const mover = document.getElementById('pet-mover');
    if (!mover) return;
    const petData = PETS_DATA[petKey];
    const fk = getFrameKey();
    mover.querySelectorAll('canvas').forEach(c => c.remove());
    const canvas = renderSprite(petData, fk, PET_SCALE);
    canvas.style.transform = dir === -1 ? 'scaleX(-1)' : 'scaleX(1)';
    canvas.style.filter = `drop-shadow(0 3px 8px ${petData.color}66)`;
    const anims = { 
        walk: 'petWalkBounce 0.35s ease-in-out infinite', 
        sit: 'petSitBreathe 2.5s ease-in-out infinite', 
        sleep: 'petSleepFloat 3s ease-in-out infinite', 
        happy: 'petHappyJump 0.55s ease-in-out infinite',
        idle: 'petSitBreathe 3s ease-in-out infinite'
    };
    canvas.style.animation = anims[behavior] || anims.idle;
    mover.appendChild(canvas);
}
function updatePetPosition() {
    const moverEl = document.getElementById('pet-mover');
    if (!moverEl) return;
    moverEl.style.left = posX + '%';
    moverEl.style.bottom = posY + 'px';
}
function showSpeech(text) {
    const mover = document.getElementById('pet-mover');
    if (!mover) return;
    mover.querySelectorAll('.pet-speech-bubble').forEach(b => b.remove());
    if (speechTimeout) clearTimeout(speechTimeout);
    const bubble = document.createElement('div');
    bubble.className = 'pet-speech-bubble'; bubble.textContent = text;
    mover.appendChild(bubble);
    speechTimeout = setTimeout(() => bubble.remove(), 2600);
}
function showZzz() {
    const mover = document.getElementById('pet-mover');
    if (!mover) return;
    mover.querySelectorAll('.pet-zzz, .pet-sparkle').forEach(e => e.remove());
    [0, 1, 2].forEach(i => {
        const z = document.createElement('span');
        z.className = 'pet-zzz'; z.textContent = 'z';
        z.style.cssText = `left:${20 + i * 7}px; top:${-14 - i * 9}px; font-size:${11 + i * 2}px; animation-delay:${i * 0.6}s;`;
        mover.appendChild(z);
    });
}
function showSparkles(color) {
    const mover = document.getElementById('pet-mover');
    if (!mover) return;
    mover.querySelectorAll('.pet-zzz, .pet-sparkle').forEach(e => e.remove());
    ['★', '✦', '·', '✧'].forEach((s, i) => {
        const sp = document.createElement('span');
        sp.className = 'pet-sparkle'; sp.textContent = s;
        sp.style.cssText = `color:${color}; font-size:${10 + i * 2}px; left:${(i % 2 === 0 ? -7 : 20) + i * 5}px; top:${-10 - i * 6}px; animation-delay:${i * 0.2}s;`;
        mover.appendChild(sp);
    });
}
function clearEffects() {
    const mover = document.getElementById('pet-mover');
    if (!mover) return;
    mover.querySelectorAll('.pet-zzz, .pet-sparkle').forEach(e => e.remove());
}
function setBehavior(b) {
    behavior = b; clearEffects();
    const label = document.getElementById('pet-status-label');
    if (label) label.textContent = b.toUpperCase();
    if (b === 'sleep') showZzz();
    if (b === 'happy') showSparkles(PETS_DATA[petKey].color);
    if (Math.random() < 0.5) {
        const lines = PETS_DATA[petKey].speech[b] || PETS_DATA[petKey].speech.sit;
        showSpeech(lines[Math.floor(Math.random() * lines.length)]);
    }
    updatePetSprite(); scheduleBehavior();
}
function scheduleBehavior() {
    if (behaviorTimer) clearTimeout(behaviorTimer);
    const dur = behavior === 'walk' ? 3800 + Math.random() * 5000 : 
                 behavior === 'sleep' ? 5500 + Math.random() * 5500 : 
                 behavior === 'happy' ? 2000 + Math.random() * 2000 : 
                 2800 + Math.random() * 4000;
    behaviorTimer = setTimeout(() => { 
        setBehavior(BEHAVIORS[Math.floor(Math.random() * BEHAVIORS.length)]); 
    }, dur);
}
function petPoked() {
    setBehavior('happy'); showSparkles(PETS_DATA[petKey].color);
    const happy = PETS_DATA[petKey].speech.happy;
    showSpeech(happy[Math.floor(Math.random() * happy.length)]);
}
function togglePetSelector() {
    selectorOpen = !selectorOpen;
    const sel = document.getElementById('pet-selector');
    const btn = document.getElementById('pet-btn-label');
    sel.classList.toggle('open', selectorOpen);
    if (btn) btn.textContent = selectorOpen ? 'Close' : 'Switch Pet';
}
function buildSelector() {
    const grid = document.getElementById('pet-selector-grid');
    if (!grid) return;
    grid.innerHTML = '';
    Object.entries(PETS_DATA).forEach(([key, data]) => {
        const card = document.createElement('div');
        card.className = 'pet-option' + (key === petKey ? ' selected' : '');
        card.onclick = () => selectPet(key);
        const cv = renderSprite(data, 'idle', 2);
        cv.className = 'pet-option-canvas';
        const name = document.createElement('div');
        name.className = 'pet-option-name'; name.textContent = data.name;
        card.appendChild(cv); card.appendChild(name);
        grid.appendChild(card);
    });
}
function selectPet(key) {
    petKey = key;
    localStorage.setItem('hrPetKey', key);
    document.querySelectorAll('.pet-option').forEach(c => c.classList.remove('selected'));
    const cards = document.querySelectorAll('.pet-option');
    cards.forEach(c => { 
        if (c.querySelector('.pet-option-name')?.textContent === PETS_DATA[key].name) 
            c.classList.add('selected'); 
    });
    const mover = document.getElementById('pet-mover');
    if (mover) { 
        mover.style.animation = 'petArrive 0.45s cubic-bezier(0.34,1.56,0.64,1) both'; 
        setTimeout(() => mover.style.animation = '', 550); 
    }
    setBehavior('happy'); togglePetSelector();
}
function handleMovement() {
    if (!keysPressed['w'] && !keysPressed['a'] && !keysPressed['s'] && !keysPressed['d']) return;
    const sceneW = getPetSceneWidth();
    const sceneH = getPetSceneHeight();
    const petW = 16 * PET_SCALE;
    const petH = 16 * PET_SCALE;
    const maxPctX = ((sceneW - petW - 10) / sceneW) * 100;
    const maxPosY = sceneH - petH - 10;
    if (keysPressed['a']) { posX -= 0.8; if (posX < 2) posX = 2; dir = -1; }
    if (keysPressed['d']) { posX += 0.8; if (posX > maxPctX) posX = maxPctX; dir = 1; }
    if (keysPressed['w']) { posY += 1.2; if (posY > maxPosY) posY = maxPosY; }
    if (keysPressed['s']) { posY -= 1.2; if (posY < 0) posY = 0; }
    walkFrame = (walkFrame + 1) % 2;
    if (behavior !== 'walk') setBehavior('walk');
    updatePetPosition(); 
    updatePetSprite();
}
document.addEventListener('keydown', (e) => {
    const key = e.key.toLowerCase();
    if (['w','a','s','d'].includes(key)) {
        e.preventDefault();
        if (!keysPressed[key]) {
            keysPressed[key] = true;
            if (!walkInterval) walkInterval = setInterval(handleMovement, 40);
        }
    }
});
document.addEventListener('keyup', (e) => {
    const key = e.key.toLowerCase();
    if (['w','a','s','d'].includes(key)) {
        keysPressed[key] = false;
        if (!keysPressed['w'] && !keysPressed['a'] && !keysPressed['s'] && !keysPressed['d']) {
            if (walkInterval) { clearInterval(walkInterval); walkInterval = null; }
            setBehavior('idle');
        }
    }
});

window.addEventListener('DOMContentLoaded', function() {
    loadSidebarState(); 
    initChart(); 
    loadTodos();
    buildSelector(); 
    updatePetSprite(); 
    updatePetPosition(); 
    setBehavior('idle');
});
</script>
</body>
</html>