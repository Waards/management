<?php
session_start();
require_once 'db_connect.php';
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['logged_in'])) { header('Location: login.php'); exit; }
$role = $_SESSION['role'];
$department = $_SESSION['department'] ?? '';
$username = $_SESSION['username'] ?? 'User';
if (!($role === 'super_admin' || $role === 'admin' || ($role === 'user' && $department === 'Admin'))) {
    header('Location: login.php'); exit;
}

$currentDateTime = date('M d, Y, h:i:s A');
$currentPage = basename($_SERVER['PHP_SELF']);

// Offense Definitions (unchanged)
$offenseLevels = [
    'level1' => [
        'label' => 'Level 1 — Less Serious Offense',
        'penalty' => 'Written Warning',
        'color' => '#f59e0b', 'bg' => '#fffbeb', 'border' => '#fcd34d', 'icon' => 'fa-exclamation-triangle',
        'offenses' => [
            'L1-01' => 'Unauthorized use of company property or equipment',
            'L1-02' => 'Failure to follow standard dress code or grooming policy',
            'L1-03' => 'Reporting to work late (tardiness) without prior approval',
            'L1-04' => 'Failure to wear required personal protective equipment (PPE)',
            'L1-05' => 'Unauthorized disclosure of work-related information to fellow employees',
            'L1-06' => 'Failure to punch in/out on the biometric system',
            'L1-07' => 'Excessive personal phone calls or personal activities during work hours',
            'L1-08' => 'Failure to maintain cleanliness in work area',
            'L1-09' => 'Unauthorized absence from work post during work hours',
            'L1-10' => 'Disregard of minor safety rules and regulations',
            'L1-11' => 'Making false claims on expense reports (minor)',
            'L1-12' => 'Spreading rumors or gossip disturbing unit morale',
            'L1-13' => 'Using company internet or computer for personal use during work hours',
            'L1-14' => 'Sleeping on the job (first offense)',
            'L1-15' => 'Failure to submit required reports on time',
            'L1-16' => 'Disrespectful conduct or use of improper language to co-workers',
        ],
    ],
    'level2' => [
        'label' => 'Level 2 — Serious Offense',
        'penalty' => '7 Days Suspension w/o Pay',
        'color' => '#ef4444', 'bg' => '#fef2f2', 'border' => '#fca5a5', 'icon' => 'fa-exclamation-circle',
        'offenses' => [
            'L2-01' => 'Insubordination — willful refusal to follow lawful orders',
            'L2-02' => 'Dishonesty, fraud, or misrepresentation in any company transaction',
            'L2-03' => 'Repeated tardiness after previous written warning',
            'L2-04' => 'Absence without official leave (AWOL) — first offense',
            'L2-05' => 'Willful damage or destruction of company property',
            'L2-06' => 'Engaging in physical fight or altercation within company premises',
            'L2-07' => 'Harassment or bullying of another employee',
            'L2-08' => 'Unauthorized possession or use of company funds',
            'L2-09' => 'Gambling in the workplace',
            'L2-10' => 'Reporting to work under the influence of alcohol or drugs',
            'L2-11' => 'Unauthorized removal of company records, documents, or property',
            'L2-12' => 'Making false entries in company records or timekeeping',
            'L2-13' => 'Soliciting or accepting gifts from suppliers without authorization',
            'L2-14' => 'Threatening, intimidating, or coercing a fellow employee or supervisor',
        ],
    ],
    'level3' => [
        'label' => 'Level 3 — Grave Offense (Suspension)',
        'penalty' => '30 Days Suspension w/o Pay',
        'color' => '#7c3aed', 'bg' => '#f5f3ff', 'border' => '#c4b5fd', 'icon' => 'fa-ban',
        'offenses' => [
            'L3-01' => 'Serious misconduct or willful disobedience',
            'L3-02' => 'Gross negligence resulting in significant loss or damage',
            'L3-03' => 'Unauthorized disclosure of confidential business information',
            'L3-04' => 'Bringing or carrying dangerous weapons inside company premises',
            'L3-05' => 'Possession, use, or distribution of illegal substances in premises',
            'L3-06' => 'Sabotage of company operations or equipment',
            'L3-07' => 'Bribery or corruption in any company transaction',
            'L3-08' => 'Sexual harassment or assault of any employee',
            'L3-09' => 'Fraudulent manipulation of attendance records',
            'L3-10' => 'Issuing or encashing invalid or unauthorized checks',
            'L3-11' => 'Conducting outside business during company time using company resources',
            'L3-12' => 'Repeated AWOL after prior sanctions',
            'L3-13' => 'Making false statements during company investigation',
            'L3-14' => 'Willful arson or destruction of critical company assets',
            'L3-15' => 'Failure to report a known safety violation resulting in injury',
            'L3-16' => 'Threatening a supervisor or manager',
            'L3-17' => 'Tampering with or bypassing security systems',
            'L3-18' => 'Unauthorized use of trade secrets for personal gain',
            'L3-19' => 'Conviction of a criminal offense related to the job',
            'L3-20' => 'Repeated acts of harassment after prior sanctions',
            'L3-21' => 'Identity theft or impersonation of another employee',
            'L3-22' => 'Corruption of data or unauthorized access to company systems',
            'L3-23' => 'Gross violation of company health and safety standards',
            'L3-24' => 'Acts of disloyalty against the company',
        ],
    ],
    'level3t' => [
        'label' => 'Level 3 — Grave Offense (Termination)',
        'penalty' => 'Termination of Employment',
        'color' => '#dc2626', 'bg' => '#fff1f2', 'border' => '#fda4af', 'icon' => 'fa-user-slash',
        'offenses' => [
            'L3T-01' => 'Gross habitual neglect of duties causing irreparable damage',
            'L3T-02' => 'Fraud or willful breach of trust',
            'L3T-03' => 'Commission of a crime against the company or its personnel',
            'L3T-04' => 'Abandonment of work exceeding 3 consecutive days without notice',
            'L3T-05' => 'Disclosing trade secrets to company competitors',
            'L3T-06' => 'Deliberate sabotage leading to business disruption',
        ],
    ],
    'nct' => [
        'label' => 'NCT — Absenteeism',
        'penalty' => 'Varies (see notes)',
        'color' => '#0891b2', 'bg' => '#f0f9ff', 'border' => '#7dd3fc', 'icon' => 'fa-calendar-times',
        'offenses' => [
            'NCT-01' => 'Unauthorized absence — 1 to 2 consecutive days',
            'NCT-02' => 'Unauthorized absence — 3 to 4 consecutive days',
            'NCT-03' => 'Unauthorized absence — 5 or more consecutive days (AWOL)',
            'NCT-04' => 'Habitual absenteeism — 3 or more absences in a month without justification',
            'NCT-05' => 'Chronic absenteeism — pattern of repeated unauthorized absences over 3 months',
        ],
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Offenses — CIANAN</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="favicon.png">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        :root { --navy:#0E162A; --navy-dark:#0A0F1E; --gold:#FFD103; --bg:#f8f9fc; --white:#ffffff; --border:#e3e8f0; --text:#1a2340; --muted:#7b8aab; }
        body { background:var(--bg); font-family:'Barlow',sans-serif; color:var(--text); overflow-x:hidden; }
        #system-container { display:flex; min-height:100vh; }

        /* Sidebar */
        .sidebar { width:260px; background:var(--navy-dark); color:white; display:flex; flex-direction:column; padding:20px 0; box-shadow:3px 0 18px rgba(0,0,0,.18); transition:width .3s ease; overflow:hidden; white-space:nowrap; border-right:1px solid rgba(255,255,255,.06); flex-shrink:0; }
        .sidebar.collapsed { width:70px; }
        .logo-container { text-align:center; margin-bottom:20px; padding:0 20px; }
        .sidebar.collapsed .logo-container { padding:0; }
        .logo-full { max-width:150px; height:auto; filter:drop-shadow(0 0 6px rgba(255,255,255,.25)); border:1px solid rgba(255,255,255,.15); border-radius:6px; padding:6px; background:rgba(0,0,0,.25); display:block; margin:0 auto; }
        .logo-mini { max-width:40px; height:auto; display:none; margin:0 auto; }
        .sidebar.collapsed .logo-full { display:none; }
        .sidebar.collapsed .logo-mini { display:block; }
        .user-info { text-align:center; padding:0 20px 15px; border-bottom:1px solid rgba(255,255,255,.08); }
        .sidebar.collapsed .user-info { padding:0 5px 15px; }
        .admin-chip { background:var(--gold); color:var(--navy); padding:4px 14px; border-radius:20px; font-size:.78rem; font-weight:700; display:inline-flex; align-items:center; gap:5px; }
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
        #module-title { font-family:'Barlow Condensed',sans-serif; font-size:1.4rem; font-weight:700; color:var(--navy); }
        #current-time { font-size:.88rem; color:var(--navy); font-weight:600; background:var(--bg); padding:8px 18px; border-radius:30px; border:1px solid var(--border); }
        .content-area { padding:28px; overflow-y:auto; flex:1; }

        /* Tabs */
        .page-tabs { display:flex; gap:8px; margin-bottom:24px; flex-wrap:wrap; }
        .tab-btn { padding:10px 22px; border-radius:8px; border:1.5px solid var(--border); background:var(--white); color:var(--muted); font-weight:600; font-size:.88rem; cursor:pointer; transition:all .2s; font-family:'Barlow',sans-serif; display:flex; align-items:center; gap:8px; }
        .tab-btn:hover { border-color:var(--navy); color:var(--navy); }
        .tab-btn.active { background:var(--navy); color:var(--gold); border-color:var(--navy); }

        /* Form */
        .record-panel { background:var(--white); border-radius:14px; border:1px solid var(--border); box-shadow:0 2px 12px rgba(0,0,0,.06); padding:28px; margin-bottom:28px; }
        .panel-title { font-family:'Barlow Condensed',sans-serif; font-size:1.2rem; font-weight:700; color:var(--navy); margin-bottom:20px; display:flex; align-items:center; gap:10px; }
        .form-row { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px; }
        .form-group { display:flex; flex-direction:column; gap:6px; }
        .form-group label { font-size:.82rem; font-weight:600; color:var(--text); }
        .form-group select, .form-group input, .form-group textarea { padding:10px 14px; border:1.5px solid var(--border); border-radius:8px; font-family:'Barlow',sans-serif; font-size:.9rem; color:var(--text); outline:none; transition:.2s; background:var(--white); }
        .form-group select:focus, .form-group input:focus, .form-group textarea:focus { border-color:var(--navy); box-shadow:0 0 0 3px rgba(14,22,42,.08); }
        .form-group textarea { resize:vertical; min-height:80px; }
        .btn { padding:10px 24px; border:none; border-radius:8px; cursor:pointer; font-weight:700; font-size:.88rem; transition:all .2s; font-family:'Barlow',sans-serif; display:inline-flex; align-items:center; gap:8px; }
        .btn-navy { background:var(--navy); color:white; }
        .btn-navy:hover { background:var(--gold); color:var(--navy); transform:translateY(-1px); }
        .btn-outline { background:transparent; border:1.5px solid var(--border); color:var(--muted); }
        .btn-outline:hover { border-color:var(--navy); color:var(--navy); }
        .btn-danger { background:#fee2e2; color:#dc2626; border:1.5px solid #fca5a5; }
        .btn-danger:hover { background:#dc2626; color:white; }
        .penalty-badge { display:inline-flex; align-items:center; gap:6px; padding:5px 14px; border-radius:30px; font-size:.78rem; font-weight:700; border:1.5px solid; }

        /* Table */
        .table-card { background:var(--white); border-radius:14px; border:1px solid var(--border); box-shadow:0 2px 12px rgba(0,0,0,.06); overflow:hidden; }
        .table-header { padding:20px 24px; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--border); flex-wrap:wrap; gap:12px; }
        .offense-table { width:100%; border-collapse:collapse; min-width:700px; }
        .offense-table th { background:var(--navy); color:rgba(255,255,255,.92); padding:14px 16px; text-align:left; font-family:'Barlow Condensed',sans-serif; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.8px; white-space:nowrap; }
        .offense-table td { padding:14px 16px; border-bottom:1px solid #f1f4f8; vertical-align:middle; }
        .offense-table tr:last-child td { border-bottom:none; }
        .offense-table tbody tr:hover { background:#fafbff; }
        .emp-name { font-weight:700; font-size:.93rem; }
        .emp-pos { font-size:.78rem; color:var(--muted); margin-top:2px; }
        .count-pill { display:inline-flex; align-items:center; justify-content:center; min-width:28px; height:24px; border-radius:30px; font-size:.75rem; font-weight:700; padding:0 8px; }
        .pill-l1{background:#fff3cd;color:#856404;} .pill-l2{background:#fde8e8;color:#dc2626;} .pill-l3{background:#ede9fe;color:#7c3aed;} .pill-l3t{background:#ffe4e6;color:#be123c;} .pill-nct{background:#e0f2fe;color:#0369a1;} .pill-zero{background:#f1f5f9;color:#94a3b8;}
        .view-btn { padding:6px 14px; border-radius:6px; border:1.5px solid var(--border); background:transparent; color:var(--navy); font-weight:600; font-size:.8rem; cursor:pointer; transition:.2s; font-family:'Barlow',sans-serif; }
        .view-btn:hover { background:var(--navy); color:var(--gold); border-color:var(--navy); }

        /* Level cards */
        .level-cards { display:grid; grid-template-columns:repeat(auto-fill, minmax(260px,1fr)); gap:16px; margin-bottom:24px; }
        .level-card { border-radius:12px; border:1.5px solid; padding:20px; cursor:pointer; transition:.2s; }
        .level-card:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(0,0,0,.1); }
        .level-card-header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:10px; }
        .level-card-icon { width:44px; height:44px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.2rem; }
        .level-card-count { font-family:'Barlow Condensed',sans-serif; font-size:2rem; font-weight:700; line-height:1; }
        .level-card-label { font-size:.75rem; opacity:.7; }
        .level-card-title { font-weight:700; font-size:.9rem; margin-bottom:4px; }
        .level-card-penalty { font-size:.78rem; opacity:.8; }

        /* Reference accordion */
        .ref-panel { background:var(--white); border-radius:14px; border:1px solid var(--border); overflow:hidden; box-shadow:0 2px 12px rgba(0,0,0,.06); }
        .ref-level { border-bottom:1px solid var(--border); }
        .ref-level:last-child { border-bottom:none; }
        .ref-level-header { padding:16px 24px; display:flex; align-items:center; gap:14px; cursor:pointer; user-select:none; transition:.2s; }
        .ref-level-header:hover { background:var(--bg); }
        .ref-level-icon { width:38px; height:38px; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:1rem; flex-shrink:0; }
        .ref-level-title { font-weight:700; font-size:.95rem; flex:1; }
        .ref-level-sub { font-size:.78rem; opacity:.7; }
        .ref-level-chevron { font-size:.9rem; transition:.3s; color:var(--muted); }
        .ref-body { display:none; padding:0 24px 20px; }
        .ref-body.open { display:block; }
        .offense-list { list-style:none; display:grid; grid-template-columns:1fr 1fr; gap:8px; }
        .offense-list li { display:flex; align-items:flex-start; gap:10px; background:var(--bg); border-radius:8px; padding:10px 12px; font-size:.84rem; border:1px solid var(--border); }
        .offense-code { font-family:'Barlow Condensed',sans-serif; font-weight:700; font-size:.78rem; padding:2px 8px; border-radius:4px; white-space:nowrap; flex-shrink:0; margin-top:1px; }

        /* Offense records */
        .offense-record { border:1.5px solid var(--border); border-radius:10px; padding:16px; margin-bottom:12px; transition:.2s; }
        .offense-record:hover { border-color:#c7d2e8; background:#fafbff; }
        .offense-record-head { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; }
        .offense-record-title { font-weight:700; color:var(--text); font-size:.93rem; }
        .offense-record-meta { font-size:.78rem; color:var(--muted); margin-top:4px; display:flex; gap:12px; flex-wrap:wrap; align-items:center; }
        .offense-record-notes { font-size:.82rem; color:var(--muted); margin-top:8px; background:var(--bg); padding:8px 12px; border-radius:6px; border-left:3px solid var(--border); }
        .empty-state { text-align:center; padding:48px 20px; color:var(--muted); }
        .empty-state i { font-size:3rem; opacity:.25; display:block; margin-bottom:14px; }

        /* Modal */
        .modal-overlay { display:none; position:fixed; inset:0; background:rgba(10,20,50,.55); backdrop-filter:blur(4px); z-index:1000; justify-content:center; align-items:center; }
        .modal-overlay.active { display:flex; animation:fadeIn .15s ease; }
        @keyframes fadeIn { from{opacity:0} to{opacity:1} }
        .modal-box { background:var(--white); border-radius:16px; width:95%; max-width:780px; max-height:90vh; box-shadow:0 24px 64px rgba(0,0,0,.2); display:flex; flex-direction:column; animation:slideUp .2s ease; }
        @keyframes slideUp { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
        .modal-head { padding:22px 28px; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; flex-shrink:0; }
        .modal-head h3 { font-family:'Barlow Condensed',sans-serif; font-size:1.25rem; color:var(--navy); }
        .modal-close-btn { background:none; border:none; color:var(--muted); font-size:1.4rem; cursor:pointer; width:36px; height:36px; border-radius:8px; display:flex; align-items:center; justify-content:center; transition:.2s; }
        .modal-close-btn:hover { background:#fee2e2; color:#dc2626; }
        .modal-body { padding:24px 28px; overflow-y:auto; flex:1; }

        /* Employee search */
        .employee-search { margin-bottom:12px; }
        .employee-search input { width:100%; padding:10px 14px; border:1.5px solid var(--border); border-radius:8px; font-family:'Barlow',sans-serif; font-size:.9rem; outline:none; transition:.2s; }
        .employee-search input:focus { border-color:var(--navy); box-shadow:0 0 0 3px rgba(14,22,42,.08); }

        @media(max-width:768px) { .form-row{grid-template-columns:1fr;} .offense-list{grid-template-columns:1fr;} .level-cards{grid-template-columns:1fr 1fr;} }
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
                <i class="fas <?php echo $role==='super_admin'?'fa-crown':($role==='admin'?'fa-shield-alt':'fa-user'); ?>"></i>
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
            <a class="nav-item <?php echo $currentPage=='offenses.php'?'active':''; ?>" href="offenses.php"><i class="fas fa-gavel"></i><span>Employee Offenses</span></a>
            <a class="nav-item <?php echo $currentPage=='profile.php'?'active':''; ?>" href="profile.php"><i class="fas fa-user-cog"></i><span>Profile</span></a>
            <a class="nav-item <?php echo $currentPage=='activity_log.php'?'active':''; ?>" href="activity_log.php"><i class="fas fa-history"></i><span>Activity Log</span></a>
        <?php else: ?>
            <a class="nav-item <?php echo $currentPage=='admin_dashboard.php'?'active':''; ?>" href="admin_dashboard.php"><i class="fas fa-warehouse"></i><span>Admin Dashboard</span></a>
            <a class="nav-item <?php echo $currentPage=='attendance_monitoring.php'?'active':''; ?>" href="attendance_monitoring.php"><i class="fas fa-calendar-check"></i><span>Attendance Monitoring</span></a>
            <a class="nav-item <?php echo $currentPage=='offenses.php'?'active':''; ?>" href="offenses.php"><i class="fas fa-gavel"></i><span>Employee Offenses</span></a>
            <a class="nav-item <?php echo $currentPage=='profile.php'?'active':''; ?>" href="profile.php"><i class="fas fa-user-cog"></i><span>Profile</span></a>
            <a class="nav-item <?php echo $currentPage=='activity_log.php'?'active':''; ?>" href="activity_log.php"><i class="fas fa-history"></i><span>Activity Log</span></a>
        <?php endif; ?>
        <a class="nav-item" style="margin-top:auto;" href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>

    <div class="main-content">
        <header>
            <div class="header-left">
                <button id="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <h2 id="module-title">Employee Offenses</h2>
            </div>
            <div id="current-time"><?php echo $currentDateTime; ?></div>
        </header>

        <div class="content-area">
            <div class="page-tabs">
                <button class="tab-btn active" id="tab-record" onclick="switchTab('record')"><i class="fas fa-plus-circle"></i> Record Offense</button>
                <button class="tab-btn" id="tab-current" onclick="switchTab('current')"><i class="fas fa-exclamation-triangle"></i> Current Offenses</button>
                <button class="tab-btn" id="tab-summary" onclick="switchTab('summary')"><i class="fas fa-chart-bar"></i> Offense Summary</button>
                <button class="tab-btn" id="tab-reference" onclick="switchTab('reference')"><i class="fas fa-book-open"></i> Offense Reference</button>
            </div>

            <!-- TAB: Record -->
            <div id="pane-record">
                <div class="record-panel">
                    <div class="panel-title"><i class="fas fa-gavel"></i> Record New Offense</div>
                    
                    <!-- Employee search + dropdown -->
                    <div class="employee-search">
                        <input type="text" id="emp-search" placeholder="🔍 Search employee by name or ID..." autocomplete="off" oninput="filterEmployeeSelect(this.value)">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Employee *</label>
                            <select id="emp-select">
                                <option value="">— Select employee —</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Incident Date *</label>
                            <input type="date" id="incident-date" max="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Offense Level *</label>
                            <select id="level-select" onchange="renderOffenseDropdown()">
                                <option value="">— Select level —</option>
                                <?php foreach ($offenseLevels as $key => $lvl): ?>
                                <option value="<?php echo $key; ?>"><?php echo htmlspecialchars($lvl['label']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Specific Offense *</label>
                            <select id="offense-select">
                                <option value="">— Select offense level first —</option>
                            </select>
                        </div>
                    </div>

                    <div id="penalty-preview" style="display:none; margin-bottom:16px; padding:12px 16px; border-radius:10px; border:1.5px solid var(--border); background:var(--bg); align-items:center; gap:10px; flex-wrap:wrap;">
                        <span style="font-size:.82rem; color:var(--muted);">Applicable Penalty:</span>
                        <span id="penalty-text" class="penalty-badge"></span>
                    </div>
                    <div class="form-group" style="margin-bottom:16px;">
                        <label>Notes / Details</label>
                        <textarea id="offense-notes" placeholder="Describe the incident, context, or relevant details…"></textarea>
                    </div>
                    <div style="display:flex; gap:12px; flex-wrap:wrap;">
                        <button class="btn btn-navy" onclick="submitOffense()"><i class="fas fa-save"></i> Record Offense</button>
                        <button class="btn btn-outline" onclick="clearForm()"><i class="fas fa-times"></i> Clear</button>
                    </div>
                </div>

                <div id="employee-history-card" style="display:none;">
                    <div class="table-card">
                        <div class="table-header">
                            <h3 id="history-emp-name" style="font-family:'Barlow Condensed',sans-serif; font-size:1.1rem; color:var(--navy);"></h3>
                            <span id="history-total-badge" class="penalty-badge" style="background:#f1f5f9; color:#475569; border-color:#e2e8f0;"></span>
                        </div>
                        <div style="padding:0 24px 24px;">
                            <div id="history-list"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB: Current Offenses -->
            <div id="pane-current" style="display:none;">
                <div class="table-card">
                    <div class="table-header">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <h3 style="font-family:'Barlow Condensed',sans-serif; font-size:1.1rem; color:var(--navy);"><i class="fas fa-exclamation-triangle" style="color:#f59e0b;"></i> Employees with Offenses</h3>
                            <span id="current-count-badge" class="penalty-badge" style="background:#fff7ed; color:#c2410c; border-color:#fed7aa; font-size:.75rem;">0 employees</span>
                        </div>
                        <input type="text" id="current-search" placeholder="Search employee…" oninput="filterCurrentTable(this.value)"
                            style="padding:8px 14px; border:1.5px solid var(--border); border-radius:8px; font-family:'Barlow',sans-serif; font-size:.88rem; outline:none; width:220px;">
                    </div>
                    <div style="overflow-x:auto;">
                        <table class="offense-table" id="current-table">
                            <thead>
                                 <th>Employee</th>
                                 <th>Level 1</th>
                                 <th>Level 2</th>
                                 <th>Level 3 (Susp.)</th>
                                 <th>Level 3 (Term.)</th>
                                 <th>NCT</th>
                                 <th>Total</th>
                                 <th>Actions</th>
                            </thead>
                            <tbody id="current-tbody">
                                <td colspan="8" style="text-align:center;padding:40px;color:var(--muted);">Loading…</td>
                            </tbody>
                         </table>
                    </div>
                </div>
            </div>

            <!-- TAB: Offense Summary -->
            <div id="pane-summary" style="display:none;">
                <div class="table-card">
                    <div class="table-header">
                        <h3 style="font-family:'Barlow Condensed',sans-serif; font-size:1.1rem; color:var(--navy);">All Employee Offense Summary</h3>
                        <input type="text" id="summary-search" placeholder="Search employee…" oninput="filterSummaryTable(this.value)"
                            style="padding:8px 14px; border:1.5px solid var(--border); border-radius:8px; font-family:'Barlow',sans-serif; font-size:.88rem; outline:none; width:220px;">
                    </div>
                    <div style="overflow-x:auto;">
                        <table class="offense-table" id="summary-table">
                            <thead>
                                 <th>Employee</th>
                                 <th>Level 1</th>
                                 <th>Level 2</th>
                                 <th>Level 3 (Susp.)</th>
                                 <th>Level 3 (Term.)</th>
                                 <th>NCT</th>
                                 <th>Total</th>
                                 <th>Actions</th>
                            </thead>
                            <tbody id="summary-tbody">
                                <td colspan="8" style="text-align:center;padding:40px;color:var(--muted);">Loading…</td>
                            </tbody>
                         </table>
                    </div>
                </div>
            </div>

            <!-- TAB: Reference -->
            <div id="pane-reference" style="display:none;">
                <div class="level-cards">
                    <?php foreach ($offenseLevels as $key => $lvl): ?>
                    <div class="level-card" style="background:<?php echo $lvl['bg']; ?>; border-color:<?php echo $lvl['border']; ?>; color:<?php echo $lvl['color']; ?>;"
                         onclick="toggleRefLevel('<?php echo $key; ?>')">
                        <div class="level-card-header">
                            <div class="level-card-icon" style="background:<?php echo $lvl['color']; ?>20;">
                                <i class="fas <?php echo $lvl['icon']; ?>"></i>
                            </div>
                            <div style="text-align:right;">
                                <div class="level-card-count"><?php echo count($lvl['offenses']); ?></div>
                                <div class="level-card-label">offenses</div>
                            </div>
                        </div>
                        <div class="level-card-title"><?php echo htmlspecialchars($lvl['label']); ?></div>
                        <div class="level-card-penalty"><i class="fas fa-gavel" style="font-size:.7rem;"></i> <?php echo htmlspecialchars($lvl['penalty']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="ref-panel">
                    <?php foreach ($offenseLevels as $key => $lvl): ?>
                    <div class="ref-level">
                        <div class="ref-level-header" onclick="toggleRefLevel('<?php echo $key; ?>')">
                            <div class="ref-level-icon" style="background:<?php echo $lvl['bg']; ?>; color:<?php echo $lvl['color']; ?>;">
                                <i class="fas <?php echo $lvl['icon']; ?>"></i>
                            </div>
                            <div style="flex:1;">
                                <div class="ref-level-title" style="color:<?php echo $lvl['color']; ?>;"><?php echo htmlspecialchars($lvl['label']); ?></div>
                                <div class="ref-level-sub">Penalty: <strong><?php echo htmlspecialchars($lvl['penalty']); ?></strong> &nbsp;·&nbsp; <?php echo count($lvl['offenses']); ?> offenses listed</div>
                            </div>
                            <i class="fas fa-chevron-down ref-level-chevron" id="chev-<?php echo $key; ?>"></i>
                        </div>
                        <div class="ref-body" id="body-<?php echo $key; ?>">
                            <ul class="offense-list">
                                <?php foreach ($lvl['offenses'] as $code => $name): ?>
                                <li>
                                    <span class="offense-code" style="background:<?php echo $lvl['bg']; ?>; color:<?php echo $lvl['color']; ?>; border:1px solid <?php echo $lvl['border']; ?>;"><?php echo $code; ?></span>
                                    <span><?php echo htmlspecialchars($name); ?></span>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div class="modal-overlay" id="detail-modal">
    <div class="modal-box">
        <div class="modal-head">
            <h3 id="detail-modal-title"><i class="fas fa-list"></i> Offense History</h3>
            <button class="modal-close-btn" onclick="closeDetailModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" id="detail-modal-body"></div>
    </div>
</div>

<script>
const OFFENSE_LEVELS = <?php echo json_encode($offenseLevels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

function toggleSidebar() {
    const s = document.getElementById('sidebar');
    s.classList.toggle('collapsed');
    localStorage.setItem('sidebarCollapsed', s.classList.contains('collapsed'));
}
(function() {
    if (localStorage.getItem('sidebarCollapsed') === 'true')
        document.getElementById('sidebar').classList.add('collapsed');
})();

function updateTime() {
    document.getElementById('current-time').innerText = new Date().toLocaleString('en-US', {
        timeZone:'Asia/Manila', hour12:true, month:'short', day:'numeric', year:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit'
    });
}
setInterval(updateTime, 1000); updateTime();

function switchTab(tab) {
    ['record','current','summary','reference'].forEach(t => {
        document.getElementById('pane-'+t).style.display = t===tab ? '' : 'none';
        document.getElementById('tab-'+t).classList.toggle('active', t===tab);
    });
    if (tab === 'current') loadCurrentOffenses();
    if (tab === 'summary') loadSummary();
}

function toggleRefLevel(key) {
    const body = document.getElementById('body-'+key);
    const chev = document.getElementById('chev-'+key);
    const open = body.classList.toggle('open');
    if (chev) chev.style.transform = open ? 'rotate(180deg)' : '';
}

// ========== EMPLOYEE DROPDOWN AND FILTER ==========
function loadEmployees() {
    fetch('api_offenses.php?action=getEmployees')
        .then(r => r.json())
        .then(d => {
            const sel = document.getElementById('emp-select');
            sel.innerHTML = '<option value="">— Select employee —</option>';
            (d.employees || []).forEach(e => {
                const opt = document.createElement('option');
                opt.value = e.id;
                opt.textContent = e.name + (e.employee_id ? ' (EID: '+e.employee_id+')' : '') + ' — ' + (e.position || 'N/A');
                sel.appendChild(opt);
            });
            // Reset search input and show all options
            document.getElementById('emp-search').value = '';
            filterEmployeeSelect('');
        });
}
loadEmployees();

function filterEmployeeSelect(searchTerm) {
    const select = document.getElementById('emp-select');
    const options = select.options;
    const term = searchTerm.toLowerCase().trim();
    let hasVisible = false;
    for (let i = 0; i < options.length; i++) {
        const opt = options[i];
        if (opt.value === '') continue; // skip placeholder
        const text = opt.textContent.toLowerCase();
        const matches = term === '' || text.includes(term);
        opt.style.display = matches ? '' : 'none';
        if (matches) hasVisible = true;
    }
    // Show a temporary "no matches" option if needed
    const existingNoMatch = select.querySelector('.no-match-option');
    if (!hasVisible && term !== '') {
        if (!existingNoMatch) {
            const noMatch = document.createElement('option');
            noMatch.className = 'no-match-option';
            noMatch.disabled = true;
            noMatch.textContent = 'No employees match "' + searchTerm + '"';
            select.appendChild(noMatch);
        }
    } else if (existingNoMatch) {
        existingNoMatch.remove();
    }
}

document.getElementById('emp-select').addEventListener('change', loadEmployeeHistory);

function loadEmployeeHistory() {
    const empId = document.getElementById('emp-select').value;
    if (!empId) { document.getElementById('employee-history-card').style.display='none'; return; }
    const empName = document.getElementById('emp-select').selectedOptions[0]?.textContent.split(' — ')[0] || '';
    fetch('api_offenses.php?action=getOffenses&employee_id='+empId)
        .then(r=>r.json()).then(d => {
            const card = document.getElementById('employee-history-card');
            card.style.display = '';
            document.getElementById('history-emp-name').textContent = 'Offense History: ' + empName;
            const badge = document.getElementById('history-total-badge');
            const cnt = d.offenses?.length || 0;
            badge.textContent = cnt + ' record' + (cnt!==1?'s':'');
            const list = document.getElementById('history-list');
            if (!cnt) { list.innerHTML = '<div class="empty-state"><i class="fas fa-folder-open"></i><p>No offenses on record.</p></div>'; return; }
            list.innerHTML = d.offenses.map(o => buildOffenseCard(o, true)).join('');
        });
}

// ========== Offense dropdown ==========
function renderOffenseDropdown() {
    const lvlKey = document.getElementById('level-select').value;
    const sel = document.getElementById('offense-select');
    const pen = document.getElementById('penalty-preview');
    const penTxt = document.getElementById('penalty-text');
    sel.innerHTML = '<option value="">— Select offense —</option>';
    if (!lvlKey || !OFFENSE_LEVELS[lvlKey]) { pen.style.display = 'none'; return; }
    const lvl = OFFENSE_LEVELS[lvlKey];
    Object.entries(lvl.offenses).forEach(([code, name]) => {
        const opt = document.createElement('option');
        opt.value = code;
        opt.textContent = code + ' — ' + name;
        opt.dataset.name = name;
        sel.appendChild(opt);
    });
    pen.style.display = 'flex';
    penTxt.textContent = lvl.penalty;
    penTxt.style.background = lvl.bg;
    penTxt.style.color = lvl.color;
    penTxt.style.borderColor = lvl.border;
}

function submitOffense() {
    const empId = document.getElementById('emp-select').value;
    const date  = document.getElementById('incident-date').value;
    const level = document.getElementById('level-select').value;
    const offSel = document.getElementById('offense-select');
    const code  = offSel.value;
    const name  = offSel.selectedOptions[0]?.dataset.name || '';
    const notes = document.getElementById('offense-notes').value.trim();
    if (!empId) { alert('Please select an employee.'); return; }
    if (!date)  { alert('Please enter the incident date.'); return; }
    if (!level) { alert('Please select an offense level.'); return; }
    if (!code)  { alert('Please select a specific offense.'); return; }
    const penalty = OFFENSE_LEVELS[level]?.penalty || '';
    fetch('api_offenses.php?action=addOffense', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ employee_id:empId, offense_level:level, offense_code:code, offense_name:name, incident_date:date, notes, penalty })
    }).then(r=>r.json()).then(d => {
        if (d.success) {
            showToast('Offense recorded successfully!', 'success');
            document.getElementById('offense-notes').value = '';
            document.getElementById('incident-date').value = '';
            document.getElementById('level-select').value = '';
            document.getElementById('offense-select').innerHTML = '<option value="">— Select offense level first —</option>';
            document.getElementById('penalty-preview').style.display = 'none';
            loadEmployeeHistory(); // reload history for the selected employee
            // Refresh summary and current tabs if they are open
            if (document.getElementById('pane-summary').style.display !== 'none') loadSummary();
            if (document.getElementById('pane-current').style.display !== 'none') loadCurrentOffenses();
        } else { alert('Error: ' + (d.message || 'Unknown error')); }
    }).catch(() => alert('Network error. Please try again.'));
}

function clearForm() {
    document.getElementById('emp-select').selectedIndex = 0;
    document.getElementById('emp-search').value = '';
    filterEmployeeSelect('');
    document.getElementById('incident-date').value = '';
    document.getElementById('level-select').value = '';
    document.getElementById('offense-select').innerHTML = '<option value="">— Select offense level first —</option>';
    document.getElementById('offense-notes').value = '';
    document.getElementById('penalty-preview').style.display = 'none';
    document.getElementById('employee-history-card').style.display = 'none';
}

// ========== Offense card rendering ==========
function buildOffenseCard(o, showDelete) {
    const lvl = OFFENSE_LEVELS[o.offense_level] || {};
    return `
    <div class="offense-record">
        <div class="offense-record-head">
            <div style="flex:1;">
                <div class="offense-record-title">${escHtml(o.offense_name)}</div>
                <div class="offense-record-meta">
                    <span><i class="fas fa-tag" style="font-size:.65rem;"></i> ${escHtml(o.offense_code)}</span>
                    <span><i class="fas fa-calendar" style="font-size:.65rem;"></i> ${escHtml(o.incident_date)}</span>
                    <span><i class="fas fa-user" style="font-size:.65rem;"></i> ${escHtml(o.recorded_by)}</span>
                    <span class="penalty-badge" style="background:${lvl.bg||'#f1f5f9'};color:${lvl.color||'#475569'};border-color:${lvl.border||'#e2e8f0'};font-size:.72rem;padding:3px 10px;">
                        <i class="fas fa-gavel" style="font-size:.62rem;"></i> ${escHtml(o.penalty||'N/A')}
                    </span>
                </div>
                ${o.notes ? `<div class="offense-record-notes">${escHtml(o.notes)}</div>` : ''}
            </div>
            ${showDelete ? `<button class="btn btn-danger" style="padding:6px 12px;font-size:.78rem;flex-shrink:0;" onclick="deleteOffense(${o.id})"><i class="fas fa-trash"></i></button>` : ''}
        </div>
    </div>`;
}

function deleteOffense(id) {
    if (!confirm('Delete this offense record? This cannot be undone.')) return;
    fetch('api_offenses.php?action=deleteOffense', {
        method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id})
    }).then(r=>r.json()).then(d => {
        if (d.success) {
            showToast('Record deleted.','info');
            const empId = document.getElementById('emp-select').value;
            if (empId) {
                loadEmployeeHistory(); // reload history for the selected employee
            }
            if (document.getElementById('pane-summary').style.display!=='none') loadSummary();
            if (document.getElementById('pane-current').style.display!=='none') loadCurrentOffenses();
        } else alert('Error: '+(d.message||'Unknown error'));
    });
}

// ========== Summary and current tables ==========
function loadSummary() {
    fetch('api_offenses.php?action=getSummary').then(r=>r.json()).then(d => {
        const tbody = document.getElementById('summary-tbody');
        if (!d.summary?.length) { tbody.innerHTML='<td colspan="8" style="text-align:center;padding:40px;color:var(--muted);">No deployed employees found.</td>'; return; }
        tbody.innerHTML = d.summary.map(e => `
            <tr>
                <td><div class="emp-name">${escHtml(e.name)}</div><div class="emp-pos">${escHtml(e.position||'')}${e.employee_id?' · EID: '+escHtml(e.employee_id):''}</div></td>
                <td>${pill(e.level1_count,'pill-l1')}</td>
                <td>${pill(e.level2_count,'pill-l2')}</td>
                <td>${pill(e.level3_count,'pill-l3')}</td>
                <td>${pill(e.level3t_count,'pill-l3t')}</td>
                <td>${pill(e.nct_count,'pill-nct')}</td>
                <td><strong style="font-size:1rem;">${e.total_offenses}</strong></td>
                <td><button class="view-btn" onclick="openDetailModal(${e.id},'${escHtml(e.name).replace(/'/g,"\\'")}')"><i class="fas fa-eye"></i> View</button></td>
            </tr>
        `).join('');
    });
}

function filterSummaryTable(q) {
    q = q.toLowerCase();
    document.querySelectorAll('#summary-tbody tr').forEach(tr => { tr.style.display = tr.textContent.toLowerCase().includes(q)?'':'none'; });
}

function loadCurrentOffenses() {
    fetch('api_offenses.php?action=getSummary').then(r=>r.json()).then(d => {
        const tbody = document.getElementById('current-tbody');
        const badge = document.getElementById('current-count-badge');
        if (!d.summary?.length) { tbody.innerHTML='<td colspan="8" style="text-align:center;padding:40px;color:var(--muted);">No employees found.</td>'; badge.textContent='0 employees'; return; }
        const withOffenses = d.summary.filter(e => parseInt(e.total_offenses) > 0);
        badge.textContent = withOffenses.length + ' employee' + (withOffenses.length !== 1 ? 's' : '');
        if (!withOffenses.length) {
            tbody.innerHTML='<td colspan="8" style="text-align:center;padding:40px;color:var(--muted);"><i class="fas fa-check-circle" style="font-size:2rem;opacity:.3;display:block;margin-bottom:10px;"></i>No employees with offenses on record.</td>';
            return;
        }
        tbody.innerHTML = withOffenses.map(e => `
            <tr>
                <td><div class="emp-name">${escHtml(e.name)}</div><div class="emp-pos">${escHtml(e.position||'')}${e.employee_id?' · EID: '+escHtml(e.employee_id):''}</div></td>
                <td>${pill(e.level1_count,'pill-l1')}</td>
                <td>${pill(e.level2_count,'pill-l2')}</td>
                <td>${pill(e.level3_count,'pill-l3')}</td>
                <td>${pill(e.level3t_count,'pill-l3t')}</td>
                <td>${pill(e.nct_count,'pill-nct')}</td>
                <td><strong style="font-size:1rem;">${e.total_offenses}</strong></td>
                <td><button class="view-btn" onclick="openDetailModal(${e.id},'${escHtml(e.name).replace(/'/g,"\\'")}')"><i class="fas fa-eye"></i> View</button></td>
            </tr>
        `).join('');
    });
}

function filterCurrentTable(q) {
    q = q.toLowerCase();
    document.querySelectorAll('#current-tbody tr').forEach(tr => { tr.style.display = tr.textContent.toLowerCase().includes(q)?'':'none'; });
}

function pill(count, cls) {
    return `<span class="count-pill ${count>0?cls:'pill-zero'}">${count}</span>`;
}

function openDetailModal(empId, empName) {
    document.getElementById('detail-modal-title').innerHTML = '<i class="fas fa-list"></i> ' + empName + ' — Offense History';
    document.getElementById('detail-modal-body').innerHTML = '<div class="empty-state"><i class="fas fa-spinner fa-spin"></i><p>Loading…</p></div>';
    document.getElementById('detail-modal').classList.add('active');
    document.body.style.overflow = 'hidden';
    fetch(`api_offenses.php?action=getOffenses&employee_id=${empId}`).then(r=>r.json()).then(d => {
        const body = document.getElementById('detail-modal-body');
        if (!d.offenses?.length) { body.innerHTML='<div class="empty-state"><i class="fas fa-folder-open"></i><p>No offenses on record.</p></div>'; return; }
        body.innerHTML = d.offenses.map(o => buildOffenseCard(o, false)).join('');
    });
}

function closeDetailModal() {
    document.getElementById('detail-modal').classList.remove('active');
    document.body.style.overflow = '';
}
document.getElementById('detail-modal').addEventListener('click', e => { if(e.target===document.getElementById('detail-modal')) closeDetailModal(); });

function escHtml(s) {
    if (!s && s!==0) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

let _toast;
function showToast(msg, type='success') {
    if (_toast) clearTimeout(_toast._t);
    let t = document.getElementById('__toast');
    if (!t) { t=document.createElement('div'); t.id='__toast'; t.style.cssText='position:fixed;bottom:28px;right:28px;z-index:9999;padding:14px 22px;border-radius:10px;font-family:Barlow,sans-serif;font-weight:600;font-size:.9rem;box-shadow:0 8px 24px rgba(0,0,0,.18);transition:opacity .3s;'; document.body.appendChild(t); }
    t.textContent=msg; t.style.background=type==='success'?'#16a34a':'#0369a1'; t.style.color='white'; t.style.opacity='1';
    _toast=t; _toast._t=setTimeout(()=>{t.style.opacity='0';},3000);
}
</script>
</body>
</html>