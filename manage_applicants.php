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
if (!($role === 'super_admin' || $role === 'hr' || $role === 'admin' || ($role === 'user' && ($department === 'HR' || $department === 'Admin')))) {
    header('Location: login.php');
    exit;
}

// Ensure orientation_type column exists and is large enough
try {
    $pdo->query("SELECT orientation_type FROM applicants LIMIT 1");
    $pdo->exec("ALTER TABLE applicants MODIFY COLUMN orientation_type TEXT DEFAULT NULL");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN orientation_type TEXT DEFAULT NULL");
}

// Ensure reject reason columns exist
try {
    $pdo->query("SELECT screening_reject_reason FROM applicants LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN screening_reject_reason TEXT DEFAULT NULL");
}
try {
    $pdo->query("SELECT initial_reject_reason FROM applicants LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN initial_reject_reason TEXT DEFAULT NULL");
}
try {
    $pdo->query("SELECT final_reject_reason FROM applicants LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN final_reject_reason TEXT DEFAULT NULL");
}
try {
    $pdo->query("SELECT requirement_reject_reason FROM applicants LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN requirement_reject_reason TEXT DEFAULT NULL");
}
try {
    $pdo->query("SELECT orientation_reject_reason FROM applicants LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN orientation_reject_reason TEXT DEFAULT NULL");
}

$currentDateTime = date('M d, Y, h:i:s A');
$currentPage = basename($_SERVER['PHP_SELF']);

$limit = 15;
$page  = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

$totalStmt = $pdo->query("
    SELECT COUNT(*) FROM applicants 
    WHERE (status_screening   != 'Reject' OR status_screening IS NULL)
      AND (status_initial_interview != 'Reject' OR status_initial_interview IS NULL)
      AND (status_final_interview   != 'Reject' OR status_final_interview IS NULL)
      AND (status_requirement       != 'Failed' OR status_requirement IS NULL)
      AND (status_orientation       != 'Reject' OR status_orientation IS NULL)
");
$totalApplicants = $totalStmt->fetchColumn();
$totalPages = max(1, ceil($totalApplicants / $limit));

$stmt = $pdo->prepare("
    SELECT a.*, j.position as job_position, 
           a.screening_reject_reason, a.initial_reject_reason, a.final_reject_reason,
           a.requirement_reject_reason, a.orientation_reject_reason
    FROM applicants a 
    LEFT JOIN jobs j ON a.job_id = j.id 
    WHERE (a.status_screening   != 'Reject' OR a.status_screening IS NULL)
      AND (a.status_initial_interview != 'Reject' OR a.status_initial_interview IS NULL)
      AND (a.status_final_interview   != 'Reject' OR a.status_final_interview IS NULL)
      AND (a.status_requirement       != 'Failed' OR a.status_requirement IS NULL)
      AND (a.status_orientation       != 'Reject' OR a.status_orientation IS NULL)
    ORDER BY a.created_at DESC
    LIMIT :lim OFFSET :off
");
$stmt->bindValue(':lim',  $limit,  PDO::PARAM_INT);
$stmt->bindValue(':off',  $offset, PDO::PARAM_INT);
$stmt->execute();
$applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);

$requirementCategories = [
    'ORIGINAL' => [
        ['label' => 'A. NBI Clearance',                      'optional' => true],
        ['label' => 'B. 2 Pcs 1x1 Picture White Background', 'optional' => false],
        ['label' => 'C. 2 Pcs 2x2 Picture White Background', 'optional' => true],
    ],
    'PHOTOCOPY' => [
        ['label' => 'A. SSS ID E1 Form Personal Record',     'optional' => false],
        ['label' => 'B. Philhealth ID Or Form',               'optional' => false],
        ['label' => 'C. HDMF ID Or Form',                     'optional' => false],
        ['label' => 'D. TIN ID',                              'optional' => false],
        ['label' => 'E. PRC ID/Certificate',                  'optional' => true],
        ['label' => 'F. Transcript Of Record & Diploma',      'optional' => true],
        ['label' => 'G. PSA Birth Certificate',               'optional' => false],
        ['label' => 'H. Baranggay Clearance',                 'optional' => false],
        ['label' => 'I. Cedula',                              'optional' => false],
        ['label' => 'J. Certificate Of Employment',           'optional' => true],
        ['label' => 'L. Government Loan Voucher',             'optional' => true],
    ],
];

$requiredItems = [];
foreach ($requirementCategories as $items) {
    foreach ($items as $item) {
        if (!$item['optional']) $requiredItems[] = $item['label'];
    }
}

try { $pdo->query("SELECT requirements_completed FROM applicants LIMIT 1"); }
catch (Exception $e) { $pdo->exec("ALTER TABLE applicants ADD COLUMN requirements_completed TEXT DEFAULT NULL"); }

$applicantReqs = [];
foreach ($applicants as $app) {
    $completed = $app['requirements_completed'] ? json_decode($app['requirements_completed'], true) : [];
    $applicantReqs[$app['id']] = is_array($completed) ? $completed : [];
}

function st($val) { return $val ?: 'Not Started'; }
function scls($s) {
    $s = str_replace(' ', '-', $s);
    return 'status-' . strtolower($s);
}

// List of orientation types
$orientationTypes = [
    'Bypro/Stellar Orientation',
    'Company Policy Orientation',
    'Good Manufacturing Practices',
    'LMR Orientation',
    'Quality Checkpoints',
    'Process Orientation'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Applicants - CIANAN HR</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <style>
        /* All existing styles – same as before */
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

            --ns-bg: #f1f3f7;   --ns-fg: #5a6380;   --ns-border: #cdd3e0;
            --ip-bg: #fff8e1;   --ip-fg: #9a6c00;   --ip-border: #f5cc40;
            --dn-bg: #e6f9ee;   --dn-fg: #1a7f45;   --dn-border: #5cc98a;
            --fl-bg: #fdecea;   --fl-fg: #c0392b;   --fl-border: #f5a89e;
        }

        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:var(--bg); overflow-x:hidden; font-family:'Barlow',sans-serif; color:var(--text); }
        #system-container { display:flex; min-height:100vh; }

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
        header {
            background:var(--white); padding:14px 28px;
            display:flex; justify-content:space-between; align-items:center;
            box-shadow:0 1px 3px rgba(30,50,109,.08);
            border-bottom:1px solid var(--border);
        }
        .header-left { display:flex; align-items:center; gap:14px; }
        #sidebar-toggle { background:none; border:none; font-size:19px; color:var(--navy); cursor:pointer; padding:6px 10px; border-radius:8px; transition:.2s; }
        #sidebar-toggle:hover { background:#eef1f7; }
        #module-title { font-family:'Barlow Condensed',sans-serif; font-size:1.4rem; font-weight:700; color:var(--navy); letter-spacing:.3px; }
        #current-time { font-size:.88rem; color:var(--navy); font-weight:600; background:var(--bg); padding:8px 18px; border-radius:30px; border:1px solid var(--border); }
        .content-area { padding:28px; overflow-y:auto; flex:1; }

        .table-card {
            background:var(--white); border-radius:12px;
            box-shadow:0 1px 3px rgba(0,0,0,.08);
            overflow-x: auto;
            border:1px solid var(--border);
        }

        .applicants-table { width:100%; border-collapse:collapse; min-width:1000px; }
        .applicants-table thead tr { background:var(--navy); }
        .applicants-table th {
            color:rgba(255,255,255,.95); padding:16px 14px;
            font-family:'Barlow Condensed',sans-serif;
            font-size:11.5px; font-weight:700; text-align:left;
            white-space:nowrap; letter-spacing:.8px; text-transform:uppercase;
        }
        .applicants-table th:first-child { padding-left:24px; border-radius:0; }
        .applicants-table th:last-child { border-radius:0; }
        .applicants-table td { padding:14px 14px; border-bottom:1px solid #f3f4f8; vertical-align:middle; }
        .applicants-table td:first-child { padding-left:24px; }
        .applicants-table tr:last-child td { border-bottom:none; }
        .applicants-table tbody tr { transition:background .15s; }
        .applicants-table tbody tr:hover { background:#fafbfc; }

        .row-num {
            width:28px; height:28px; border-radius:6px;
            background:var(--bg); color:var(--muted);
            font-size:11.5px; font-weight:700; display:inline-flex;
            align-items:center; justify-content:center;
            border:1px solid #e8ebf2;
        }

        .applicant-name { font-weight:700; font-size:14px; color:var(--text); }
        .applicant-pos  { font-size:12px; color:var(--muted); margin-top:2px; }

        .status-cell {
            display:inline-flex; align-items:center; justify-content:center;
            padding:7px 12px;
            border-radius:6px;
            font-size:12px; font-weight:600;
            min-width:130px;
            border:1.5px solid transparent;
            transition:all .2s;
            font-family:'Barlow',sans-serif;
            cursor:pointer;
            text-align:center;
            line-height:1.4;
        }
        .status-cell.clickable:hover { transform:translateY(-1px); box-shadow:0 2px 8px rgba(0,0,0,.1); filter:brightness(.96); }
        .status-cell.locked { opacity:.5; cursor:not-allowed; }
        .status-cell .fa-lock { font-size:9px; opacity:.7; }

        .status-not-started { background:var(--ns-bg); color:var(--ns-fg); border-color:var(--ns-border); }
        .status-in-progress { background:var(--ip-bg); color:var(--ip-fg); border-color:var(--ip-border); }
        .status-done        { background:var(--dn-bg); color:var(--dn-fg); border-color:var(--dn-border); }
        .status-failed      { background:var(--fl-bg); color:var(--fl-fg); border-color:var(--fl-border); }
        .status-proceed     { background:var(--dn-bg); color:var(--dn-fg); border-color:var(--dn-border); }
        .status-reject      { background:var(--fl-bg); color:var(--fl-fg); border-color:var(--fl-border); }

        .lock-tip {
            display:inline-flex; align-items:center; gap:3px;
            font-size:10px; color:#dc2626; margin-top:4px;
            background:#fef2f2; padding:3px 8px; border-radius:4px;
            border:1px solid #fecaca;
        }

        .progress-wrap { min-width:110px; }
        .progress-pct {
            font-size:13px; font-weight:800; color:var(--navy); margin-bottom:5px;
            font-family:'Barlow Condensed',sans-serif; letter-spacing:.3px;
            white-space:nowrap;
        }
        .progress-bar-bg { width:100%; background:#e8ebf2; border-radius:6px; height:8px; overflow:hidden; }
        .progress-bar-fill { height:100%; background:linear-gradient(90deg, var(--navy), var(--gold)); border-radius:6px; transition:width .4s ease; }

        .view-cv {
            width:36px; height:36px; border-radius:6px;
            background:var(--bg); border:1px solid var(--border);
            color:var(--navy); cursor:pointer; font-size:15px;
            display:inline-flex; align-items:center; justify-content:center;
            transition:all .2s;
        }
        .view-cv:hover { background:var(--navy); color:var(--gold); border-color:var(--navy); transform:translateY(-2px); box-shadow:0 4px 12px rgba(14,22,42,.2); }

        .pagination { display:flex; justify-content:center; gap:6px; margin-top:22px; flex-wrap:wrap; }
        .pagination a, .pagination span {
            padding:8px 14px; border:1.5px solid var(--border);
            border-radius:6px; text-decoration:none; color:var(--navy);
            font-size:.82rem; font-weight:600; transition:all .2s; background:var(--white);
        }
        .pagination a:hover { background:var(--navy); color:white; border-color:var(--navy); transform:translateY(-1px); }
        .pagination .pg-active { background:var(--navy); color:white; border-color:var(--navy); box-shadow:0 2px 6px rgba(14,22,42,.2); }
        .pagination .pg-disabled { color:#c5cfe0; pointer-events:none; background:#fafbfc; }

        /* Modal styles */
        .modal-overlay {
            display:none; position:fixed; inset:0;
            background:rgba(10,20,50,.55); backdrop-filter:blur(4px);
            justify-content:center; align-items:center; z-index:1000;
        }
        .modal-box {
            background:white; border-radius:12px; width:90%; max-width:500px;
            padding:30px; box-shadow:0 20px 50px rgba(0,0,0,.2);
            max-height:90vh; overflow-y:auto;
            animation:slideUp .25s ease;
        }
        .modal-box.large { max-width:700px; }
        @keyframes slideUp { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }
        .modal-header {
            display:flex; justify-content:space-between; align-items:center;
            margin-bottom:22px; padding-bottom:16px;
            border-bottom:2px solid var(--border);
        }
        .modal-header h3 { color:var(--navy); font-family:'Barlow Condensed',sans-serif; font-size:1.2rem; letter-spacing:.3px; }
        .modal-close {
            width:32px; height:32px; border-radius:6px;
            background:var(--bg); border:none; cursor:pointer;
            color:#666; font-size:15px; display:inline-flex;
            align-items:center; justify-content:center; transition:.2s;
        }
        .modal-close:hover { background:#fee2e2; color:#dc2626; }
        .modal-footer { display:flex; justify-content:flex-end; gap:10px; margin-top:22px; padding-top:16px; border-top:1px solid var(--border); }
        .btn { padding:9px 22px; border:none; border-radius:6px; cursor:pointer; font-weight:700; font-size:.83rem; transition:all .2s; font-family:'Barlow',sans-serif; letter-spacing:.2px; }
        .btn-blue { background:var(--navy); color:white; box-shadow:0 2px 8px rgba(14,22,42,.2); }
        .btn-blue:hover { background:var(--gold); color:var(--navy); transform:translateY(-1px); }
        .btn-outline { background:transparent; border:1.5px solid var(--navy); color:var(--navy); }
        .btn-outline:hover { background:var(--navy); color:white; }

        .req-category { margin:16px 0; }
        .req-category-title {
            display:flex; align-items:center; gap:8px;
            font-family:'Barlow Condensed',sans-serif;
            font-size:13px; font-weight:700; color:var(--navy);
            letter-spacing:.6px; text-transform:uppercase;
            margin-bottom:10px;
        }
        .req-category-title::after { content:''; flex:1; height:1px; background:var(--border); }
        .req-item {
            display:flex; align-items:center; gap:12px;
            padding:8px 12px; border-radius:6px; transition:.15s;
        }
        .req-item:hover { background:var(--bg); }
        .req-item input[type="checkbox"] {
            width:18px; height:18px; flex-shrink:0;
            accent-color:var(--navy); cursor:pointer; border-radius:4px;
        }
        .req-item label { font-size:13.5px; cursor:pointer; color:#334; flex:1; }
        .req-item .opt-badge {
            font-size:10px; background:#fff3e0; color:#e65100;
            padding:2px 7px; border-radius:4px; font-weight:600;
            border:1px solid #ffcc80; white-space:nowrap;
        }
        .req-progress {
            background:linear-gradient(135deg, #f0f4ff, #e8edf8);
            border-radius:10px; padding:14px 18px; margin-bottom:18px;
            display:flex; align-items:center; gap:16px;
            border:1px solid #dce3f5;
        }
        .req-progress .rp-num { font-size:1.6rem; font-weight:800; color:var(--navy); font-family:'Barlow Condensed',sans-serif; line-height:1; }
        .req-progress .rp-label { font-size:11px; color:var(--muted); margin-top:2px; }

        .status-option {
            padding:10px 15px;
            border:1px solid var(--border);
            border-radius:8px;
            margin-bottom:8px;
            cursor:pointer;
            transition:all .15s;
        }
        .status-option:hover { background:var(--bg); border-color:var(--navy); }
        .status-option.selected { background:var(--dn-bg); border-color:var(--dn-fg); }
        .status-option input[type="radio"] { margin-right:10px; }

        .ori-option {
            display:flex; align-items:center; gap:12px;
            padding:8px 12px; border-radius:6px; transition:.15s;
            cursor:pointer;
        }
        .ori-option:hover { background:var(--bg); }
        .ori-option input[type="checkbox"] {
            width:18px; height:18px; flex-shrink:0;
            accent-color:var(--navy); cursor:pointer; border-radius:4px;
        }
        .ori-option label { font-size:13.5px; cursor:pointer; color:#334; flex:1; }

        .reason-group {
            margin-top: 12px;
            margin-bottom: 8px;
            padding: 8px;
            background: #f9fafb;
            border-radius: 8px;
        }
        .reason-group select, .reason-group textarea {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 0.85rem;
            margin-top: 8px;
        }
        .reason-group textarea {
            resize: vertical;
        }

        hr { margin:20px 0; }
    </style>
</head>
<body>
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
            <div class="username"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
        </div>
        <?php if ($role==='super_admin'): ?>
        <a class="nav-item <?php echo $currentPage=='super_admin_dashboard.php'?'active':''; ?>" href="super_admin_dashboard.php"><i class="fas fa-tachometer-alt"></i><span>Super Admin Dashboard</span></a>
        <?php endif; ?>
        <a class="nav-item <?php echo $currentPage=='hr_dashboard.php'?'active':''; ?>" href="hr_dashboard.php"><i class="fas fa-chart-pie"></i><span>HR Dashboard</span></a>
        <a class="nav-item <?php echo $currentPage=='recruitment.php'?'active':''; ?>" href="recruitment.php"><i class="fas fa-columns"></i><span>Recruitment Board</span></a>
        <a class="nav-item <?php echo $currentPage=='manage_applicants.php'?'active':''; ?>" href="manage_applicants.php"><i class="fas fa-users"></i><span>Manage Applicants</span></a>
        <a class="nav-item <?php echo $currentPage=='manage_deployment.php'?'active':''; ?>" href="manage_deployment.php"><i class="fas fa-briefcase"></i><span>Manage Deployment</span></a>
        <a class="nav-item <?php echo $currentPage=='manage_unqualified.php'?'active':''; ?>" href="manage_unqualified.php"><i class="fas fa-user-xmark"></i><span>Manage Unqualified</span></a>
        <a class="nav-item <?php echo $currentPage=='profile.php'?'active':''; ?>" href="profile.php"><i class="fas fa-user-cog"></i><span>Profile</span></a>
        <a class="nav-item <?php echo $currentPage=='activity_log.php'?'active':''; ?>" href="activity_log.php"><i class="fas fa-history"></i><span>Activity Log</span></a>
        <a class="nav-item" style="margin-top:auto;" href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>

    <div class="main-content">
        <header>
            <div class="header-left">
                <button id="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <h2 id="module-title">Manage Applicants</h2>
            </div>
            <div id="current-time"><?php echo $currentDateTime; ?></div>
        </header>

        <div class="content-area">
          <div class="table-card">
            <table class="applicants-table">
                <thead>
                        <tr>
                        <th>#</th>
                        <th>Name &amp; Position</th>
                        <th>Screening</th>
                        <th>Initial Interview</th>
                        <th>Final Interview</th>
                        <th>Requirement</th>
                        <th>Orientation</th>
                        <th>CV</th>
                        <th>Progress</th>
                        </tr>
                </thead>
                <tbody>
                <?php foreach ($applicants as $i => $app):
                    $sc  = $app['status_screening'] ?: 'Not Started';
                    $ini = $app['status_initial_interview'] ?: 'Not Started';
                    $fin = $app['status_final_interview'] ?: 'Not Started';
                    $req = $app['status_requirement'] ?: 'Not Started';
                    $ori = $app['status_orientation'] ?: 'Not Started';
                    
                    $scRejectReason = $app['screening_reject_reason'];
                    $iniRejectReason = $app['initial_reject_reason'];
                    $finRejectReason = $app['final_reject_reason'];
                    $reqRejectReason = $app['requirement_reject_reason'];
                    $oriRejectReason = $app['orientation_reject_reason'];
                    
                    $scTitle = ($sc === 'Reject' && $scRejectReason) ? "Reason: $scRejectReason" : '';
                    $iniTitle = ($ini === 'Reject' && $iniRejectReason) ? "Reason: $iniRejectReason" : '';
                    $finTitle = ($fin === 'Reject' && $finRejectReason) ? "Reason: $finRejectReason" : '';
                    $reqTitle = ($req === 'Failed' && $reqRejectReason) ? "Reason: $reqRejectReason" : '';
                    $oriTitle = ($ori === 'Reject' && $oriRejectReason) ? "Reason: $oriRejectReason" : ($ori === 'Done' ? 'Click to view/update' : 'Click to select orientation');
                    
                    // Parse orientation_type
                    $oriTypes = [];
                    if (!empty($app['orientation_type'])) {
                        $decoded = json_decode($app['orientation_type'], true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                            $oriTypes = $decoded;
                        } else {
                            $oriTypes = [$app['orientation_type']];
                        }
                    }
                    $oriDisplay = empty($oriTypes) ? 'Not Selected' : (count($oriTypes) === 1 ? $oriTypes[0] : count($oriTypes) . ' selected');
                    if ($ori === 'Reject') {
                        $oriDisplay = 'Reject';
                    } elseif ($ori === 'Done') {
                        $oriDisplay = 'Done';
                    } else {
                        $oriDisplay = 'Not Selected';
                    }

                    $scProceed = $sc === 'Proceed';
                    $iniProceed = $ini === 'Proceed';
                    $finProceed = $fin === 'Proceed';
                    $reqDone = $req === 'Done';
                    $oriDone = $ori === 'Done';
                    $allForReq = $scProceed && $iniProceed && $finProceed;
                    $allForOri = $reqDone && $ori !== 'Reject';

                    $doneCount = 0;
                    if ($sc === 'Proceed') $doneCount++;
                    if ($ini === 'Proceed') $doneCount++;
                    if ($fin === 'Proceed') $doneCount++;
                    if ($reqDone) $doneCount++;
                    if ($oriDone) $doneCount++;
                    $pct = round($doneCount / 5 * 100);
                ?>
                <tr data-id="<?php echo $app['id']; ?>" data-orientations='<?php echo htmlspecialchars(json_encode($oriTypes)); ?>'>
                      <td><span class="row-num"><?php echo $offset + $i + 1; ?></span></td>
                      <td>
                        <div class="applicant-name"><?php echo htmlspecialchars($app['name']); ?></div>
                        <div class="applicant-pos"><?php echo htmlspecialchars($app['position'] ?: $app['job_position']); ?></div>
                      </td>

                    <!-- Screening -->
                      <td>
                        <span class="status-cell <?php echo scls($sc); ?> clickable" data-stage="screening" 
                              title="<?php echo htmlspecialchars($scTitle); ?>"
                              onclick="openScreeningModal(<?php echo $app['id']; ?>, '<?php echo $sc; ?>', '<?php echo htmlspecialchars(addslashes($app['name'])); ?>')">
                            <?php echo $sc; ?>
                        </span>
                      </td>

                    <!-- Initial Interview -->
                      <td>
                        <span class="status-cell <?php echo scls($ini); ?> <?php echo $scProceed ? 'clickable' : 'locked'; ?>" 
                              data-stage="initial" title="<?php echo htmlspecialchars($iniTitle); ?>"
                              onclick="<?php echo $scProceed ? 'openInitialModal('.$app['id'].', \''.$ini.'\', \''.htmlspecialchars(addslashes($app['name'])).'\')' : 'void(0)'; ?>">
                            <?php if (!$scProceed): ?><i class="fas fa-lock" style="font-size:10px;"></i><?php endif; ?>
                            <?php echo $ini; ?>
                        </span>
                      </td>

                    <!-- Final Interview -->
                      <td>
                        <span class="status-cell <?php echo scls($fin); ?> <?php echo $iniProceed ? 'clickable' : 'locked'; ?>" 
                              data-stage="final" title="<?php echo htmlspecialchars($finTitle); ?>"
                              onclick="<?php echo $iniProceed ? 'openFinalModal('.$app['id'].', \''.$fin.'\', \''.htmlspecialchars(addslashes($app['name'])).'\')' : 'void(0)'; ?>">
                            <?php if (!$iniProceed): ?><i class="fas fa-lock" style="font-size:10px;"></i><?php endif; ?>
                            <?php echo $fin; ?>
                        </span>
                      </td>

                    <!-- Requirement -->
                      <td>
                        <span class="status-cell req-cell <?php echo scls($req); ?> <?php echo $allForReq && $req !== 'Failed' ? 'clickable' : 'locked'; ?>"
                              onclick="<?php echo $allForReq && $req !== 'Failed' ? 'openReqModal('.$app['id'].',\''.htmlspecialchars(addslashes($app['name'])).'\')' : 'void(0)'; ?>"
                              title="<?php echo htmlspecialchars($reqTitle); ?>">
                            <?php if (!$allForReq && $req !== 'Failed'): ?><i class="fas fa-lock" style="font-size:10px;"></i><?php endif; ?>
                            <?php echo $req; ?>
                        </span>
                      </td>

                    <!-- Orientation -->
                      <td>
                        <span class="status-cell ori-cell <?php echo $ori === 'Reject' ? 'status-reject' : ($ori === 'Done' ? 'status-done' : 'status-not-started'); ?> <?php echo ($allForOri && $ori !== 'Reject') ? 'clickable' : 'locked'; ?>"
                              onclick="<?php echo ($allForOri && $ori !== 'Reject') ? 'openOrientationModal('.$app['id'].',\''.htmlspecialchars(addslashes($app['name'])).'\')' : 'void(0)'; ?>"
                              title="<?php echo htmlspecialchars($oriTitle); ?>">
                            <?php if (!$allForOri && $ori !== 'Reject'): ?><i class="fas fa-lock" style="font-size:10px;"></i><?php endif; ?>
                            <?php echo htmlspecialchars($oriDisplay); ?>
                        </span>
                      </td>

                      <td>
                        <?php if ($app['resume_path']): ?>
                            <button class="view-cv" onclick="previewCV('<?php echo htmlspecialchars($app['resume_path']); ?>','<?php echo htmlspecialchars(addslashes($app['name'])); ?>')" title="Preview CV">
                                <i class="fas fa-file-pdf"></i>
                            </button>
                        <?php else: ?>
                            <span style="color:#bbb;font-size:12px;">N/A</span>
                        <?php endif; ?>
                      </td>

                      <td>
                        <div class="progress-wrap">
                            <div class="progress-pct"><?php echo $pct; ?>%</div>
                            <div class="progress-bar-bg">
                                <div class="progress-bar-fill" style="width:<?php echo $pct; ?>%;"></div>
                            </div>
                        </div>
                      </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (empty($applicants)): ?>
                  <tr><td colspan="9" style="text-align:center;padding:50px;color:#94a3b8;"><i class="fas fa-users" style="font-size:2rem;margin-bottom:10px;display:block;opacity:.3;"></i>No active applicants found.</td></tr>
                <?php endif; ?>
                </tbody>
              </table>
          </div>

            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page-1; ?>">« Prev</a>
                <?php else: ?>
                    <span class="pg-disabled">« Prev</span>
                <?php endif; ?>
                <?php for ($i=1; $i<=$totalPages; $i++): ?>
                    <?php if ($i==$page): ?>
                        <span class="pg-active"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page+1; ?>">Next »</a>
                <?php else: ?>
                    <span class="pg-disabled">Next »</span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ==================== MODALS ==================== -->
<!-- Screening Modal -->
<div class="modal-overlay" id="screeningModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Screening — <span id="screeningName" style="color:#555;"></span></h3>
            <button class="modal-close" onclick="closeModal('screeningModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="screeningApplicantId">
            <div class="status-option" onclick="selectScreeningOption(this, 'Proceed')">
                <input type="radio" name="screeningRadio" value="Proceed" id="screeningProceed">
                <label for="screeningProceed">Proceed</label>
            </div>
            <div class="status-option" onclick="selectScreeningOption(this, 'Reject')">
                <input type="radio" name="screeningRadio" value="Reject" id="screeningReject">
                <label for="screeningReject">Reject</label>
            </div>
            <div id="screeningReasonGroup" style="display:none; margin-top:12px;">
                <label>Reject Reason (optional):</label>
                <textarea id="screeningReason" rows="3" placeholder="Enter reason for rejection..." style="width:100%; padding:8px; border-radius:6px; border:1px solid #e2e8f0;"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('screeningModal')">Cancel</button>
            <button class="btn btn-blue" onclick="saveScreening()">Save</button>
        </div>
    </div>
</div>

<!-- Initial Interview Modal -->
<div class="modal-overlay" id="initialModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Initial Interview — <span id="initialName" style="color:#555;"></span></h3>
            <button class="modal-close" onclick="closeModal('initialModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="initialApplicantId">
            <div class="status-option" onclick="selectInitialOption(this, 'Proceed')">
                <input type="radio" name="initialRadio" value="Proceed" id="initialProceed">
                <label for="initialProceed">Proceed</label>
            </div>
            <div class="status-option" onclick="selectInitialOption(this, 'Reject')">
                <input type="radio" name="initialRadio" value="Reject" id="initialReject">
                <label for="initialReject">Reject</label>
            </div>
            <div id="initialReasonGroup" style="display:none; margin-top:12px;">
                <label>Reject Reason:</label>
                <select id="initialReasonSelect" style="width:100%; padding:8px; border-radius:6px; border:1px solid #e2e8f0;">
                    <option value="">Select reason</option>
                    <option value="Attitude during interview">Attitude during interview</option>
                    <option value="Lack of related experience">Lack of related experience</option>
                    <option value="Age Bracket">Age Bracket</option>
                    <option value="Expected Salary">Expected Salary</option>
                    <option value="Location of Residence">Location of Residence</option>
                    <option value="Overqualified">Overqualified</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('initialModal')">Cancel</button>
            <button class="btn btn-blue" onclick="saveInitial()">Save</button>
        </div>
    </div>
</div>

<!-- Final Interview Modal -->
<div class="modal-overlay" id="finalModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Final Interview — <span id="finalName" style="color:#555;"></span></h3>
            <button class="modal-close" onclick="closeModal('finalModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="finalApplicantId">
            <div class="status-option" onclick="selectFinalOption(this, 'Proceed')">
                <input type="radio" name="finalRadio" value="Proceed" id="finalProceed">
                <label for="finalProceed">Proceed</label>
            </div>
            <div class="status-option" onclick="selectFinalOption(this, 'Reject')">
                <input type="radio" name="finalRadio" value="Reject" id="finalReject">
                <label for="finalReject">Reject</label>
            </div>
            <div id="finalReasonGroup" style="display:none; margin-top:12px;">
                <label>Reject Reason:</label>
                <select id="finalReasonSelect" style="width:100%; padding:8px; border-radius:6px; border:1px solid #e2e8f0;">
                    <option value="">Select reason</option>
                    <option value="Attitude during interview">Attitude during interview</option>
                    <option value="Lack of related experience">Lack of related experience</option>
                    <option value="Competency">Competency</option>
                    <option value="Skills">Skills</option>
                    <option value="Others">Others</option>
                </select>
                <textarea id="finalOtherReason" rows="2" placeholder="Specify other reason..." style="width:100%; margin-top:8px; display:none; padding:8px; border-radius:6px; border:1px solid #e2e8f0;"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('finalModal')">Cancel</button>
            <button class="btn btn-blue" onclick="saveFinal()">Save</button>
        </div>
    </div>
</div>

<!-- Requirement Modal (with reject option) -->
<div class="modal-overlay" id="requirementModal">
    <div class="modal-box large">
        <div class="modal-header">
            <h3>Requirements — <span id="reqApplicantName" style="color:#555;font-weight:500;"></span></h3>
            <button class="modal-close" onclick="closeModal('requirementModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="currentApplicantId">
            <div class="req-progress">
                <div>
                    <div class="rp-num"><span id="checkedCount">0</span> / <span id="totalCount">0</span></div>
                    <div class="rp-label">Required items completed</div>
                </div>
                <div style="flex:1;">
                    <div class="progress-bar-bg" style="height:10px;">
                        <div class="progress-bar-fill" id="reqProgressFill" style="width:0%;"></div>
                    </div>
                </div>
            </div>
            <?php foreach ($requirementCategories as $category => $items): ?>
            <div class="req-category">
                <div class="req-category-title"><?php echo $category; ?></div>
                <?php foreach ($items as $item): ?>
                <div class="req-item">
                    <input type="checkbox" class="req-checkbox" value="<?php echo htmlspecialchars($item['label']); ?>" id="req_<?php echo md5($item['label']); ?>" onchange="updateReqProgress()">
                    <label for="req_<?php echo md5($item['label']); ?>"><?php echo htmlspecialchars($item['label']); ?></label>
                    <?php if ($item['optional']): ?>
                        <span class="opt-badge">optional</span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>

            <hr>
            <div id="rejectSection" style="border-top:1px solid #f0f0f0; padding-top:16px; margin-top:8px;">
                <h4 style="font-size:14px; color:#b91c1c; margin-bottom:8px;"><i class="fas fa-ban"></i> Reject Applicant</h4>
                <p style="font-size:12px; color:#666; margin-bottom:8px;">If you reject this applicant at the requirement stage, they will be marked as <strong>Failed</strong> and cannot proceed to orientation.</p>
                <div style="margin-bottom:12px;">
                    <label for="requirementRejectReason" style="font-size:12px; font-weight:600;">Reject Reason *</label>
                    <textarea id="requirementRejectReason" rows="3" placeholder="Enter the reason for rejection..." style="width:100%; padding:8px; border-radius:6px; border:1px solid #e2e8f0;"></textarea>
                </div>
                <button class="btn btn-outline" id="rejectRequirementBtn" style="background:#fee2e2; border-color:#fecaca; color:#b91c1c;" onclick="rejectRequirement()">
                    <i class="fas fa-times-circle"></i> Reject Applicant
                </button>
            </div>
        </div>
        <div class="modal-footer">
            <div style="display:flex;gap:8px;">
                <button class="btn btn-outline" onclick="checkAll(true)">Check All</button>
                <button class="btn btn-outline" onclick="checkAll(false)">Uncheck All</button>
            </div>
            <button class="btn btn-blue" onclick="saveRequirements()"><i class="fas fa-save"></i> Save</button>
        </div>
    </div>
</div>

<!-- Orientation Modal (with reject option) -->
<div class="modal-overlay" id="orientationModal">
    <div class="modal-box large">
        <div class="modal-header">
            <h3>Select Orientation — <span id="oriApplicantName" style="color:#555;font-weight:500;"></span></h3>
            <button class="modal-close" onclick="closeModal('orientationModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="currentOriApplicantId">
            <div style="margin-bottom:20px;">
                <?php foreach ($orientationTypes as $type): ?>
                <div class="ori-option" onclick="toggleOrientationCheckbox(this)">
                    <input type="checkbox" class="ori-checkbox" value="<?php echo htmlspecialchars($type); ?>" id="ori_<?php echo md5($type); ?>">
                    <label for="ori_<?php echo md5($type); ?>"><?php echo htmlspecialchars($type); ?></label>
                </div>
                <?php endforeach; ?>
            </div>

            <hr>
            <div id="oriRejectSection" style="border-top:1px solid #f0f0f0; padding-top:16px; margin-top:8px;">
                <h4 style="font-size:14px; color:#b91c1c; margin-bottom:8px;"><i class="fas fa-ban"></i> Reject Applicant</h4>
                <p style="font-size:12px; color:#666; margin-bottom:8px;">If you reject this applicant at the orientation stage, they will be marked as <strong>Reject</strong> and moved out of active applicants.</p>
                <div style="margin-bottom:12px;">
                    <label for="orientationRejectReason" style="font-size:12px; font-weight:600;">Reject Reason *</label>
                    <textarea id="orientationRejectReason" rows="3" placeholder="Enter the reason for rejection..." style="width:100%; padding:8px; border-radius:6px; border:1px solid #e2e8f0;"></textarea>
                </div>
                <button class="btn btn-outline" id="rejectOrientationBtn" style="background:#fee2e2; border-color:#fecaca; color:#b91c1c;" onclick="rejectOrientation()">
                    <i class="fas fa-times-circle"></i> Reject Applicant
                </button>
            </div>
        </div>
        <div class="modal-footer">
            <div style="display:flex;gap:8px;">
                <button class="btn btn-outline" onclick="checkAllOrientations(true)">Check All</button>
                <button class="btn btn-outline" onclick="checkAllOrientations(false)">Uncheck All</button>
            </div>
            <button class="btn btn-blue" onclick="saveOrientation()"><i class="fas fa-save"></i> Save</button>
        </div>
    </div>
</div>

<!-- CV Preview Modal -->
<div class="modal-overlay" id="cvPreviewModal">
    <div class="modal-box large">
        <div class="modal-header">
            <h3>CV — <span id="cvApplicantName"></span></h3>
            <button class="modal-close" onclick="closeModal('cvPreviewModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" style="padding:0; height:600px;">
            <iframe id="cvIframe" src="" style="width:100%;height:100%;border:none;"></iframe>
        </div>
        <div class="modal-footer" style="padding-top:14px;">
            <a id="cvDownloadLink" href="#" class="btn btn-outline" download><i class="fas fa-download"></i> Download</a>
            <button class="btn btn-blue" onclick="closeModal('cvPreviewModal')">Close</button>
        </div>
    </div>
</div>

<script>
    const applicantReqs = <?php echo json_encode($applicantReqs); ?>;
    const requiredItems = <?php echo json_encode($requiredItems); ?>;

    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('collapsed');
        localStorage.setItem('sidebarCollapsed', document.getElementById('sidebar').classList.contains('collapsed'));
    }
    (function() {
        if (localStorage.getItem('sidebarCollapsed') === 'true')
            document.getElementById('sidebar').classList.add('collapsed');
    })();

    function updateTime() {
        document.getElementById('current-time').innerText = new Date().toLocaleString('en-US', {
            timeZone:'Asia/Manila', hour12:true, month:'short', day:'numeric',
            year:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit'
        });
    }
    setInterval(updateTime, 1000); updateTime();

    function openModal(id) { document.getElementById(id).style.display = 'flex'; }
    function closeModal(id) { document.getElementById(id).style.display = 'none'; }

    function previewCV(path, name) {
        document.getElementById('cvApplicantName').innerText = name;
        document.getElementById('cvIframe').src = path;
        document.getElementById('cvDownloadLink').href = path;
        openModal('cvPreviewModal');
    }

    // ---------- SCREENING MODAL ----------
    function openScreeningModal(appId, currentStatus, appName) {
        document.getElementById('screeningApplicantId').value = appId;
        document.getElementById('screeningName').innerText = appName;
        const radios = document.querySelectorAll('input[name="screeningRadio"]');
        radios.forEach(r => { if (r.value === currentStatus) r.checked = true; });
        const reasonGroup = document.getElementById('screeningReasonGroup');
        const reasonTextarea = document.getElementById('screeningReason');
        if (currentStatus === 'Reject') {
            reasonGroup.style.display = 'block';
        } else {
            reasonGroup.style.display = 'none';
            reasonTextarea.value = '';
        }
        openModal('screeningModal');
    }

    function selectScreeningOption(div, value) {
        const radio = div.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
        const reasonGroup = document.getElementById('screeningReasonGroup');
        if (value === 'Reject') {
            reasonGroup.style.display = 'block';
        } else {
            reasonGroup.style.display = 'none';
        }
    }

    function saveScreening() {
        const appId = document.getElementById('screeningApplicantId').value;
        const selected = document.querySelector('input[name="screeningRadio"]:checked');
        if (!selected) { alert('Please select an option.'); return; }
        const newStatus = selected.value;
        let reason = null;
        if (newStatus === 'Reject') {
            reason = document.getElementById('screeningReason').value.trim();
            if (reason === '') reason = null;
        }
        fetch('api_applicants.php?action=updateStatus', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: appId, stage: 'screening', status: newStatus, reason: reason })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const row = document.querySelector(`tr[data-id="${appId}"]`);
                const cell = row.querySelector('.status-cell[data-stage="screening"]');
                if (cell) {
                    cell.classList.remove('status-proceed', 'status-reject');
                    const cls = newStatus === 'Proceed' ? 'status-proceed' : 'status-reject';
                    cell.classList.add(cls);
                    cell.innerHTML = newStatus;
                    if (newStatus === 'Reject' && reason) {
                        cell.title = `Reason: ${reason}`;
                    } else {
                        cell.title = '';
                    }
                }
                if (newStatus === 'Proceed') {
                    const nextCell = row.querySelector('.status-cell[data-stage="initial"]');
                    if (nextCell) {
                        nextCell.classList.remove('locked');
                        nextCell.classList.add('clickable');
                        const lockIcon = nextCell.querySelector('.fa-lock');
                        if (lockIcon) lockIcon.remove();
                        nextCell.onclick = () => openInitialModal(parseInt(appId), nextCell.innerText.trim(), row.cells[1].innerText);
                    }
                } else {
                    cascadeReset(row, parseInt(appId), 1);
                }
                updateProgress(row);
                closeModal('screeningModal');
            } else {
                alert('Update failed: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => { console.error(err); alert('Network error'); });
    }

    // ---------- INITIAL MODAL ----------
    function openInitialModal(appId, currentStatus, appName) {
        document.getElementById('initialApplicantId').value = appId;
        document.getElementById('initialName').innerText = appName;
        const radios = document.querySelectorAll('input[name="initialRadio"]');
        radios.forEach(r => { if (r.value === currentStatus) r.checked = true; });
        const reasonGroup = document.getElementById('initialReasonGroup');
        if (currentStatus === 'Reject') {
            reasonGroup.style.display = 'block';
            const row = document.querySelector(`tr[data-id="${appId}"]`);
            const title = row.querySelector('.status-cell[data-stage="initial"]').title;
            if (title && title.startsWith('Reason:')) {
                const reasonText = title.replace('Reason: ', '');
                const select = document.getElementById('initialReasonSelect');
                const found = [...select.options].some(opt => opt.value === reasonText);
                if (found) select.value = reasonText;
                else select.value = '';
            }
        } else {
            reasonGroup.style.display = 'none';
        }
        openModal('initialModal');
    }

    function selectInitialOption(div, value) {
        const radio = div.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
        const reasonGroup = document.getElementById('initialReasonGroup');
        if (value === 'Reject') {
            reasonGroup.style.display = 'block';
        } else {
            reasonGroup.style.display = 'none';
        }
    }

    function saveInitial() {
        const appId = document.getElementById('initialApplicantId').value;
        const selected = document.querySelector('input[name="initialRadio"]:checked');
        if (!selected) { alert('Please select an option.'); return; }
        const newStatus = selected.value;
        let reason = null;
        if (newStatus === 'Reject') {
            reason = document.getElementById('initialReasonSelect').value;
            if (!reason) { alert('Please select a reason for rejection.'); return; }
        }
        fetch('api_applicants.php?action=updateStatus', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: appId, stage: 'initial', status: newStatus, reason: reason })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const row = document.querySelector(`tr[data-id="${appId}"]`);
                const cell = row.querySelector('.status-cell[data-stage="initial"]');
                if (cell) {
                    cell.classList.remove('status-proceed', 'status-reject');
                    const cls = newStatus === 'Proceed' ? 'status-proceed' : 'status-reject';
                    cell.classList.add(cls);
                    cell.innerHTML = newStatus;
                    if (newStatus === 'Reject' && reason) {
                        cell.title = `Reason: ${reason}`;
                    } else {
                        cell.title = '';
                    }
                }
                if (newStatus === 'Proceed') {
                    const nextCell = row.querySelector('.status-cell[data-stage="final"]');
                    if (nextCell) {
                        nextCell.classList.remove('locked');
                        nextCell.classList.add('clickable');
                        const lockIcon = nextCell.querySelector('.fa-lock');
                        if (lockIcon) lockIcon.remove();
                        nextCell.onclick = () => openFinalModal(parseInt(appId), nextCell.innerText.trim(), row.cells[1].innerText);
                    }
                } else {
                    cascadeReset(row, parseInt(appId), 2);
                }
                updateProgress(row);
                closeModal('initialModal');
            } else {
                alert('Update failed: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => { console.error(err); alert('Network error'); });
    }

    // ---------- FINAL MODAL ----------
    function openFinalModal(appId, currentStatus, appName) {
        document.getElementById('finalApplicantId').value = appId;
        document.getElementById('finalName').innerText = appName;
        const radios = document.querySelectorAll('input[name="finalRadio"]');
        radios.forEach(r => { if (r.value === currentStatus) r.checked = true; });
        const reasonGroup = document.getElementById('finalReasonGroup');
        const otherTextarea = document.getElementById('finalOtherReason');
        if (currentStatus === 'Reject') {
            reasonGroup.style.display = 'block';
            const row = document.querySelector(`tr[data-id="${appId}"]`);
            const title = row.querySelector('.status-cell[data-stage="final"]').title;
            if (title && title.startsWith('Reason:')) {
                const reasonText = title.replace('Reason: ', '');
                const select = document.getElementById('finalReasonSelect');
                if (reasonText.startsWith('Others:')) {
                    select.value = 'Others';
                    otherTextarea.style.display = 'block';
                    otherTextarea.value = reasonText.replace('Others: ', '');
                } else {
                    const found = [...select.options].some(opt => opt.value === reasonText);
                    if (found) select.value = reasonText;
                    else select.value = '';
                }
            }
        } else {
            reasonGroup.style.display = 'none';
            otherTextarea.style.display = 'none';
        }
        openModal('finalModal');
    }

    function selectFinalOption(div, value) {
        const radio = div.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
        const reasonGroup = document.getElementById('finalReasonGroup');
        if (value === 'Reject') {
            reasonGroup.style.display = 'block';
        } else {
            reasonGroup.style.display = 'none';
            document.getElementById('finalOtherReason').style.display = 'none';
        }
    }

    function handleFinalReasonSelect() {
        const select = document.getElementById('finalReasonSelect');
        const otherTextarea = document.getElementById('finalOtherReason');
        if (select.value === 'Others') {
            otherTextarea.style.display = 'block';
        } else {
            otherTextarea.style.display = 'none';
        }
    }

    function saveFinal() {
        const appId = document.getElementById('finalApplicantId').value;
        const selected = document.querySelector('input[name="finalRadio"]:checked');
        if (!selected) { alert('Please select an option.'); return; }
        const newStatus = selected.value;
        let reason = null;
        if (newStatus === 'Reject') {
            const select = document.getElementById('finalReasonSelect');
            let baseReason = select.value;
            if (!baseReason) { alert('Please select a reason for rejection.'); return; }
            if (baseReason === 'Others') {
                const otherText = document.getElementById('finalOtherReason').value.trim();
                if (!otherText) { alert('Please specify the reason.'); return; }
                reason = `Others: ${otherText}`;
            } else {
                reason = baseReason;
            }
        }
        fetch('api_applicants.php?action=updateStatus', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: appId, stage: 'final', status: newStatus, reason: reason })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const row = document.querySelector(`tr[data-id="${appId}"]`);
                const cell = row.querySelector('.status-cell[data-stage="final"]');
                if (cell) {
                    cell.classList.remove('status-proceed', 'status-reject');
                    const cls = newStatus === 'Proceed' ? 'status-proceed' : 'status-reject';
                    cell.classList.add(cls);
                    cell.innerHTML = newStatus;
                    if (newStatus === 'Reject' && reason) {
                        cell.title = `Reason: ${reason}`;
                    } else {
                        cell.title = '';
                    }
                }
                if (newStatus === 'Proceed') {
                    const sc = row.querySelector('.status-cell[data-stage="screening"]')?.innerText.trim();
                    const ini = row.querySelector('.status-cell[data-stage="initial"]')?.innerText.trim();
                    const fin = row.querySelector('.status-cell[data-stage="final"]')?.innerText.trim();
                    if (sc === 'Proceed' && ini === 'Proceed' && fin === 'Proceed') {
                        const reqCell = row.querySelector('.req-cell');
                        if (reqCell && reqCell.innerText.trim() !== 'Failed') {
                            reqCell.classList.remove('locked');
                            reqCell.classList.add('clickable');
                            const lock = reqCell.querySelector('.fa-lock');
                            if (lock) lock.remove();
                            reqCell.onclick = () => openReqModal(parseInt(appId), row.cells[1].innerText);
                        }
                    }
                } else {
                    cascadeReset(row, parseInt(appId), 3);
                }
                updateProgress(row);
                closeModal('finalModal');
            } else {
                alert('Update failed: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => { console.error(err); alert('Network error'); });
    }

    // ========== REQUIREMENT FUNCTIONS ==========
    function openReqModal(appId, appName) {
        const row = document.querySelector(`tr[data-id="${appId}"]`);
        const sc  = row.querySelector('.status-cell[data-stage="screening"]')?.innerText.trim();
        const ini = row.querySelector('.status-cell[data-stage="initial"]')?.innerText.trim();
        const fin = row.querySelector('.status-cell[data-stage="final"]')?.innerText.trim();
        if (sc !== 'Proceed' || ini !== 'Proceed' || fin !== 'Proceed') {
            alert('All interviews must be Proceed first.');
            return;
        }
        document.getElementById('currentApplicantId').value = appId;
        document.getElementById('reqApplicantName').innerText = appName;
        document.querySelectorAll('.req-checkbox').forEach(cb => cb.checked = false);
        const saved = applicantReqs[appId] || [];
        saved.forEach(item => {
            const cb = document.querySelector(`.req-checkbox[value="${item.replace(/"/g,'&quot;')}"]`);
            if (cb) cb.checked = true;
        });
        document.getElementById('requirementRejectReason').value = '';
        updateReqProgress();
        openModal('requirementModal');
    }

    function updateReqProgress() {
        const checked = [...document.querySelectorAll('.req-checkbox:checked')].map(cb => cb.value);
        const requiredDone  = requiredItems.filter(r => checked.includes(r)).length;
        const totalRequired = requiredItems.length;
        document.getElementById('checkedCount').innerText = requiredDone;
        document.getElementById('totalCount').innerText   = totalRequired;
        document.getElementById('reqProgressFill').style.width = totalRequired ? (requiredDone/totalRequired*100)+'%' : '0%';
    }

    function checkAll(val) {
        document.querySelectorAll('.req-checkbox').forEach(cb => cb.checked = val);
        updateReqProgress();
    }

    function saveRequirements() {
        const appId   = document.getElementById('currentApplicantId').value;
        const checked = [...document.querySelectorAll('.req-checkbox:checked')].map(cb => cb.value);
        fetch('api_requirements.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ applicant_id: appId, items: checked })
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                alert('Error saving requirements: ' + (data.message || 'Unknown error'));
                return;
            }
            applicantReqs[appId] = checked;
            const row     = document.querySelector(`tr[data-id="${appId}"]`);
            const reqSpan = row.querySelector('.req-cell');
            const status  = data.status || 'Not Started';
            const cls     = 'status-' + status.toLowerCase().replace(/\s+/g, '-');
            reqSpan.className = `status-cell req-cell clickable ${cls}`;
            reqSpan.innerHTML = status;
            reqSpan.title = '';
            unlockOrientation(row);
            updateProgress(row);
            closeModal('requirementModal');
        })
        .catch(err => {
            console.error(err);
            alert('Network error saving requirements. Check console.');
        });
    }

    function rejectRequirement() {
        const appId = document.getElementById('currentApplicantId').value;
        const reason = document.getElementById('requirementRejectReason').value.trim();
        if (!reason) {
            alert('Please enter a reason for rejection.');
            return;
        }
        if (!confirm('Are you sure you want to reject this applicant at the requirement stage? This action cannot be undone.')) {
            return;
        }

        fetch('api_applicants.php?action=rejectRequirement', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: appId, reason: reason })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const row = document.querySelector(`tr[data-id="${appId}"]`);
                const reqCell = row.querySelector('.req-cell');
                if (reqCell) {
                    reqCell.className = 'status-cell req-cell status-failed';
                    reqCell.innerHTML = 'Failed';
                    reqCell.title = `Reason: ${reason}`;
                    reqCell.classList.remove('clickable');
                    reqCell.onclick = null;
                    const lockIcon = reqCell.querySelector('.fa-lock');
                    if (lockIcon) lockIcon.remove();
                }
                const oriCell = row.querySelector('.ori-cell');
                if (oriCell) {
                    oriCell.className = 'status-cell ori-cell locked status-not-started';
                    oriCell.innerHTML = '<i class="fas fa-lock" style="font-size:10px;"></i> Not Selected';
                    oriCell.onclick = null;
                    oriCell.title = 'Requirement failed';
                    row.dataset.orientations = '[]';
                }
                updateProgress(row);
                closeModal('requirementModal');
            } else {
                alert('Failed to reject applicant: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => {
            console.error(err);
            alert('Network error. Please try again.');
        });
    }

    // ========== ORIENTATION FUNCTIONS ==========
    function openOrientationModal(appId, appName) {
        const row = document.querySelector(`tr[data-id="${appId}"]`);
        const reqSpan = row.querySelector('.req-cell');
        if (!reqSpan || !reqSpan.classList.contains('status-done')) {
            alert('Requirement must be Done first.');
            return;
        }
        document.getElementById('currentOriApplicantId').value = appId;
        document.getElementById('oriApplicantName').innerText = appName;
        document.querySelectorAll('.ori-checkbox').forEach(cb => cb.checked = false);
        const currentTypes = row.dataset.orientations ? JSON.parse(row.dataset.orientations) : [];
        currentTypes.forEach(type => {
            const cb = document.querySelector(`.ori-checkbox[value="${type.replace(/"/g,'&quot;')}"]`);
            if (cb) cb.checked = true;
        });
        document.getElementById('orientationRejectReason').value = '';
        openModal('orientationModal');
    }

    function toggleOrientationCheckbox(div) {
        const checkbox = div.querySelector('input[type="checkbox"]');
        if (checkbox) checkbox.checked = !checkbox.checked;
    }

    function checkAllOrientations(val) {
        document.querySelectorAll('.ori-checkbox').forEach(cb => cb.checked = val);
    }

    function saveOrientation() {
        const appId = document.getElementById('currentOriApplicantId').value;
        const checked = [...document.querySelectorAll('.ori-checkbox:checked')].map(cb => cb.value);
        fetch('api_applicants.php?action=updateOrientation', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: appId, orientations: checked })
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                alert('Error saving orientation');
                return;
            }
            const row = document.querySelector(`tr[data-id="${appId}"]`);
            const oriSpan = row.querySelector('.ori-cell');
            if (checked.length > 0) {
                row.dataset.orientations = JSON.stringify(checked);
                const displayText = checked.length === 1 ? checked[0] : `${checked.length} selected`;
                oriSpan.className = 'status-cell ori-cell clickable status-done';
                oriSpan.innerHTML = displayText;
                oriSpan.title = checked.join(', ');
            } else {
                row.dataset.orientations = '[]';
                oriSpan.className = 'status-cell ori-cell clickable status-not-started';
                oriSpan.innerHTML = 'Not Selected';
                oriSpan.title = 'Click to select orientation';
            }
            updateProgress(row);
            closeModal('orientationModal');
        })
        .catch(() => alert('Network error saving orientation.'));
    }

    function rejectOrientation() {
        const appId = document.getElementById('currentOriApplicantId').value;
        const reason = document.getElementById('orientationRejectReason').value.trim();
        if (!reason) {
            alert('Please enter a reason for rejection.');
            return;
        }
        if (!confirm('Are you sure you want to reject this applicant at the orientation stage? This action cannot be undone.')) {
            return;
        }

        fetch('api_applicants.php?action=rejectOrientation', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: appId, reason: reason })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const row = document.querySelector(`tr[data-id="${appId}"]`);
                const oriCell = row.querySelector('.ori-cell');
                if (oriCell) {
                    oriCell.className = 'status-cell ori-cell status-reject';
                    oriCell.innerHTML = 'Reject';
                    oriCell.title = `Reason: ${reason}`;
                    oriCell.classList.remove('clickable');
                    oriCell.onclick = null;
                    const lockIcon = oriCell.querySelector('.fa-lock');
                    if (lockIcon) lockIcon.remove();
                }
                updateProgress(row);
                closeModal('orientationModal');
                // Optionally reload page or just remove the row? The applicant will disappear from the list because the query excludes status_orientation = 'Reject'.
                // So we can simply reload the page after a short delay to reflect the change.
                setTimeout(() => location.reload(), 500);
            } else {
                alert('Failed to reject applicant: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => {
            console.error(err);
            alert('Network error. Please try again.');
        });
    }

    // ========== HELPER FUNCTIONS ==========
    function cascadeReset(row, appId, startIdx) {
        const stages = ['screening','initial','final','requirement','orientation'];
        for (let i = startIdx; i < stages.length; i++) {
            const s = stages[i];
            if (s === 'requirement') {
                const span = row.querySelector('.req-cell');
                if (span) {
                    span.className = 'status-cell req-cell locked status-not-started';
                    span.innerHTML = '<i class="fas fa-lock" style="font-size:10px;"></i> Not Started';
                    span.onclick = null;
                    span.title = 'Complete previous stages first';
                }
                fetch('api_requirements.php', {
                    method:'POST', headers:{'Content-Type':'application/json'},
                    body: JSON.stringify({ applicant_id: appId, items: [] })
                }).catch(()=>{});
            } else if (s === 'orientation') {
                const span = row.querySelector('.ori-cell');
                if (span) {
                    span.className = 'status-cell ori-cell locked status-not-started';
                    span.innerHTML = '<i class="fas fa-lock" style="font-size:10px;"></i> Not Selected';
                    span.onclick = null;
                    span.title = 'Requirement must be Done first';
                }
                fetch('api_applicants.php?action=updateOrientation', {
                    method:'POST', headers:{'Content-Type':'application/json'},
                    body: JSON.stringify({ id: appId, orientations: [] })
                }).catch(()=>{});
            } else {
                const cell = row.querySelector(`.status-cell[data-stage="${s}"]`);
                if (cell) {
                    cell.className = `status-cell locked status-not-started`;
                    cell.innerHTML = '<i class="fas fa-lock" style="font-size:10px;"></i> Not Started';
                    cell.onclick = null;
                    cell.title = 'Complete previous stages first';
                }
                fetch('api_applicants.php?action=updateStatus', {
                    method:'POST', headers:{'Content-Type':'application/json'},
                    body: JSON.stringify({ id: appId, stage: s, status: 'Not Started', reason: null })
                }).catch(()=>{});
            }
        }
        updateProgress(row);
    }

    function unlockOrientation(row) {
        const reqSpan = row.querySelector('.req-cell');
        const reqDone = reqSpan && reqSpan.classList.contains('status-done');
        const oriSpan = row.querySelector('.ori-cell');
        if (oriSpan && !oriSpan.classList.contains('status-reject')) {
            if (reqDone) {
                oriSpan.classList.remove('locked');
                oriSpan.classList.add('clickable');
                const lockIcon = oriSpan.querySelector('.fa-lock');
                if (lockIcon) lockIcon.parentNode.removeChild(lockIcon);
                oriSpan.onclick = () => openOrientationModal(parseInt(row.dataset.id), row.cells[1].innerText);
                oriSpan.title = 'Click to select orientation';
            } else {
                oriSpan.classList.add('locked');
                oriSpan.classList.remove('clickable');
                if (!oriSpan.querySelector('.fa-lock')) {
                    oriSpan.innerHTML = '<i class="fas fa-lock" style="font-size:10px;"></i> ' + oriSpan.innerText;
                }
                oriSpan.onclick = null;
                oriSpan.title = 'Requirement must be Done first';
            }
        }
    }

    function updateProgress(row) {
        const sc  = row.querySelector('.status-cell[data-stage="screening"]')?.innerText.trim();
        const ini = row.querySelector('.status-cell[data-stage="initial"]')?.innerText.trim();
        const fin = row.querySelector('.status-cell[data-stage="final"]')?.innerText.trim();
        const req = row.querySelector('.req-cell')?.innerText.trim();
        const ori = row.querySelector('.ori-cell')?.innerText.trim();

        let done = 0;
        if (sc === 'Proceed') done++;
        if (ini === 'Proceed') done++;
        if (fin === 'Proceed') done++;
        if (req === 'Done') done++;
        if (ori === 'Done') done++;

        const pct  = Math.round(done / 5 * 100);
        const pText = row.querySelector('.progress-pct');
        const pFill = row.querySelector('.progress-bar-fill');
        if (pText) pText.innerText = pct + '%';
        if (pFill) pFill.style.width = pct + '%';
    }

    // Attach listener for final reason select
    document.getElementById('finalReasonSelect')?.addEventListener('change', function() {
        const otherTextarea = document.getElementById('finalOtherReason');
        if (this.value === 'Others') {
            otherTextarea.style.display = 'block';
        } else {
            otherTextarea.style.display = 'none';
        }
    });
</script>
</body>
</html>