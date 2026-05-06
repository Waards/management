<?php
session_start();
require_once 'db_connect.php';
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'super_admin') {
    header('Location: login.php');
    exit;
}

$username = $_SESSION['username'] ?? 'Super Admin';
$currentDateTime = date('M d, Y, h:i:s A');

$role = $_SESSION['role'] ?? 'super_admin';
$department = $_SESSION['department'] ?? '';
$displayRole = '';
$chipIcon = 'fa-shield-alt';
if ($role === 'super_admin') {
    $displayRole = 'SUPER ADMIN';
    $chipIcon = 'fa-crown';
} elseif ($role === 'admin' || ($role === 'user' && $department === 'Admin')) {
    $displayRole = 'ADMIN';
} else {
    $displayRole = strtoupper($role);
}

$stmt = $pdo->query("
    SELECT
        COUNT(*) AS total_items,
        SUM(qty_on_hand) AS total_qty,
        SUM(CASE WHEN qty_on_hand = 0 THEN 1 ELSE 0 END) AS out_of_stock,
        SUM(CASE WHEN qty_on_hand > 0 AND qty_on_hand <= reorder_level THEN 1 ELSE 0 END) AS low_stock,
        SUM(CASE WHEN type='Supply' THEN 1 ELSE 0 END) AS total_supplies,
        SUM(CASE WHEN type='Equipment' THEN 1 ELSE 0 END) AS total_equipment
    FROM stock_items
    WHERE deleted_at IS NULL
");
$summary = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->query("
    SELECT
        SUM(CASE WHEN type='IN' THEN qty ELSE 0 END) AS month_in,
        SUM(CASE WHEN type='OUT' THEN qty ELSE 0 END) AS month_out
    FROM stock_transactions
    WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())
      AND deleted_at IS NULL
");
$monthTx = $stmt->fetch(PDO::FETCH_ASSOC);

$today = date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT SUM(qty) AS daily_out
    FROM stock_transactions
    WHERE type = 'OUT' AND DATE(created_at) = ?
      AND deleted_at IS NULL
");
$stmt->execute([$today]);
$dailyOut = $stmt->fetchColumn() ?: 0;

$items = $pdo->query("SELECT * FROM stock_items WHERE deleted_at IS NULL ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard - CIANAN</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <style>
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

        .nav-label {
            padding:10px 20px;
            color:#94a3b8;
            font-size:.65rem;
            font-weight:600;
            text-transform:uppercase;
            letter-spacing:.5px;
        }
        .sidebar.collapsed .nav-label { display:none; }
        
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

        .content-area { padding:30px; overflow-y:auto; flex:1; }
        .adm-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:20px; margin-bottom:25px; }
        .adm-card { background:white; border-radius:12px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,.08); border:1px solid var(--border); border-top:4px solid var(--gold); display:flex; align-items:center; gap:15px; }
        .adm-icon { width:50px; height:50px; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:1.3rem; flex-shrink:0; }
        .adm-body { display:flex; flex-direction:column; }
        .adm-label { font-size:.75rem; color:#666; text-transform:uppercase; letter-spacing:.5px; }
        .adm-value { font-size:1.8rem; font-weight:700; color:var(--navy); line-height:1.2; }
        .adm-sub { font-size:.7rem; color:#94a3b8; }
        .adm-card.daily-out { border-top-color:#f97316; }

        .adm-tabs { display:flex; gap:5px; background:#f1f5f9; padding:5px; border-radius:10px; width:fit-content; margin-bottom:20px; }
        .adm-tab { padding:8px 18px; border:none; background:transparent; border-radius:6px; cursor:pointer; font-size:.85rem; font-weight:500; color:#64748b; transition:.2s; display:flex; align-items:center; gap:6px; font-family:'Barlow',sans-serif; }
        .adm-tab.active { background:white; color:var(--navy); box-shadow:0 2px 5px rgba(0,0,0,.05); font-weight:600; }

        .adm-panel { display:none; }
        .adm-panel.active { display:block; }

        .adm-panel-hdr { display:flex; justify-content:space-between; align-items:center; padding:15px 20px; border-bottom:1px solid #e2e8f0; flex-wrap:wrap; gap:10px; }

        .type-pills { display:flex; gap:5px; flex-wrap:wrap; }
        .type-pill { padding:4px 12px; border-radius:6px; border:1px solid #e2e8f0; background:white; font-size:.75rem; font-weight:500; cursor:pointer; color:#64748b; transition:.2s; font-family:'Barlow',sans-serif; }
        .type-pill.active { background:var(--navy); color:white; border-color:var(--navy); }

        .adm-search { padding:8px 15px; border:1px solid #e2e8f0; border-radius:6px; font-size:.85rem; width:200px; font-family:'Barlow',sans-serif; }

        .badge-supply { background:#f0fdf4; color:#166534; padding:2px 10px; border-radius:6px; font-size:.7rem; font-weight:600; }
        .badge-equip { background:#eff6ff; color:#1d4ed8; padding:2px 10px; border-radius:6px; font-size:.7rem; font-weight:600; }
        .badge-ok { background:#dcfce7; color:#166534; padding:2px 8px; border-radius:6px; font-size:.7rem; font-weight:600; }
        .badge-low { background:#fff7ed; color:#9a3412; padding:2px 8px; border-radius:6px; font-size:.7rem; font-weight:600; }
        .badge-oos { background:#fee2e2; color:#991b1b; padding:2px 8px; border-radius:6px; font-size:.7rem; font-weight:600; }
        .badge-in { background:#dcfce7; color:#166534; padding:2px 8px; border-radius:6px; font-size:.7rem; font-weight:700; }
        .badge-out { background:#fee2e2; color:#991b1b; padding:2px 8px; border-radius:6px; font-size:.7rem; font-weight:700; }

        .act-btn { border:none; background:transparent; cursor:pointer; padding:5px 8px; border-radius:6px; font-size:.85rem; transition:.2s; }
        .act-btn:hover { background:#f1f5f9; }
        .act-in { color:#16a34a; } .act-out { color:#ea580c; } .act-ed { color:#3b82f6; } .act-del { color:#dc2626; } .act-info { color:#2563eb; }

        .standard-table { width:100%; border-collapse:collapse; }
        .standard-table th { background:#f8fafc; color:var(--navy); padding:12px 10px; font-size:.8rem; font-weight:600; text-align:left; }
        .standard-table td { padding:12px 10px; border-bottom:1px solid #e2e8f0; font-size:.85rem; }
        .standard-table tr:last-child td { border-bottom:none; }

        .modal-overlay { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,.5); justify-content:center; align-items:center; z-index:1000; }
        .modal-box { background:white; border-radius:12px; width:90%; max-width:600px; padding:30px; box-shadow:0 20px 40px rgba(0,0,0,.2); max-height:90vh; overflow-y:auto; }
        .modal-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
        .modal-header h3 { color:var(--navy); font-family:'Barlow Condensed',sans-serif; }
        .modal-header i { cursor:pointer; color:#666; }
        .form-group { margin-bottom:15px; }
        .form-group label { display:block; margin-bottom:5px; color:#555; font-weight:500; font-size:.85rem; }
        .form-group input, .form-group select, .form-group textarea { width:100%; padding:10px 15px; border:2px solid #e1e1e1; border-radius:6px; outline:none; font-size:.85rem; font-family:'Barlow',sans-serif; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color:var(--navy); }
        .btn { padding:10px 20px; border:none; border-radius:6px; cursor:pointer; font-weight:600; font-size:.85rem; transition:.2s; font-family:'Barlow',sans-serif; }
        .btn-blue { background:var(--navy); color:white; }
        .btn-blue:hover { background:var(--gold); color:var(--navy); transform:translateY(-1px); }
        .btn-outline { background:transparent; border:1.5px solid var(--navy); color:var(--navy); }
        .btn-outline:hover { background:var(--navy); color:white; }
        .btn-green { background:#10b981; color:white; }
        .btn-green:hover { background:#059669; }
        .btn-orange { background:#f97316; color:white; }
        .btn-orange:hover { background:#ea580c; }
        .modal-footer { display:flex; justify-content:flex-end; gap:10px; margin-top:20px; }
        .type-toggle { display:flex; gap:10px; }
        .toggle-opt { flex:1; }
        .toggle-opt input { display:none; }
        .toggle-opt span { display:flex; align-items:center; justify-content:center; gap:7px; padding:10px; border:2px solid #e1e1e1; border-radius:6px; cursor:pointer; font-size:.85rem; font-weight:500; color:#64748b; transition:.2s; }
        .toggle-opt.sup input:checked + span { border-color:#16a34a; background:#f0fdf4; color:#166534; }
        .toggle-opt.eqp input:checked + span { border-color:#2563eb; background:#eff6ff; color:#1d4ed8; }

        .date-filter { padding:6px 10px; border:1px solid #e2e8f0; border-radius:6px; font-size:.8rem; font-family:'Barlow',sans-serif; }

        .export-buttons { display:flex; gap:5px; }
        .export-btn { padding:5px 12px; border-radius:6px; border:none; font-size:.75rem; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:5px; font-family:'Barlow',sans-serif; }
        .export-excel { background:#10b981; color:white; }
        .export-pdf { background:#ef4444; color:white; }
        .export-btn:hover { opacity:.8; transform:translateY(-1px); }

        .card { background:white; border-radius:12px; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,.08); border:1px solid var(--border); }

        /* Doraemon styles */
        #doraemon-section {
            margin-top:20px;
            background:linear-gradient(180deg,#e8f7ff 0%,#f0fbff 60%,#fff 100%);
            border-radius:12px;
            box-shadow:0 1px 3px rgba(0,0,0,.08);
            border:1px solid var(--border);
            border-top:4px solid #00A8E8;
            overflow:visible;
            position:relative;
        }
        #doraemon-header {
            display:flex;
            align-items:center;
            justify-content:space-between;
            padding:12px 20px 8px 20px;
            border-bottom:1px solid #e0f4ff;
        }
        #doraemon-header h3 {
            font-size:.95rem;
            font-weight:700;
            color:var(--navy);
            display:flex;
            align-items:center;
            gap:8px;
            margin:0;
            font-family:'Barlow Condensed',sans-serif;
        }
        #dora-status-badge {
            font-size:.7rem;
            padding:2px 10px;
            border-radius:6px;
            background:#dcfce7;
            color:#166534;
            font-weight:700;
            transition:all .3s;
        }
        #dora-status-badge.sleeping { background:#e0f2fe; color:#0369a1; }
        #dora-status-badge.mad      { background:#fee2e2; color:#991b1b; }
        #dora-status-badge.pulling  { background:#fef9c3; color:#854d0e; }
        #doraemon-header h3 span.dot {
            width:9px; height:9px;
            background:#00A8E8;
            border-radius:50%;
            display:inline-block;
            animation:doraPulse 1.5s ease-in-out infinite;
        }
        #doraemon-pull-btn {
            background:#00A8E8;
            color:white;
            border:none;
            border-radius:6px;
            padding:6px 14px;
            font-size:.78rem;
            font-weight:700;
            cursor:pointer;
            font-family:'Barlow',sans-serif;
            transition:all .2s;
            display:flex;
            align-items:center;
            gap:5px;
        }
        #doraemon-pull-btn:hover { background:#0086bb; transform:scale(1.05); }
        #doraemon-pull-btn:disabled { background:#94a3b8; cursor:not-allowed; transform:none; }
        #doraemon-scene {
            position:relative;
            height:220px;
            overflow:visible;
            cursor:pointer;
            margin:0 10px;
        }
        #doraemon-floor {
            position:absolute;
            bottom:0; left:-10px; right:-10px;
            height:3px;
            background:linear-gradient(90deg, transparent, #bae6fd 20%, #00A8E8 50%, #bae6fd 80%, transparent);
            border-radius:2px;
        }
        #dora-night-overlay {
            position:absolute;
            inset:0;
            background:rgba(15,30,60,.45);
            border-radius:12px;
            pointer-events:none;
            opacity:0;
            transition:opacity .8s ease;
            z-index:5;
        }
        #dora-night-overlay.active { opacity:1; }
        .dora-star {
            position:absolute;
            color:#fff;
            font-size:10px;
            opacity:0;
            animation:doraStarTwinkle 2s ease-in-out infinite;
        }
        #dora-mover {
            position:absolute;
            bottom:4px;
            display:flex;
            flex-direction:column;
            align-items:center;
            z-index:10;
        }
        #dora-gadget-display {
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:center;
            gap:8px;
            padding:12px 0 4px;
            pointer-events:none;
            min-height:90px;
            opacity:0;
            transition:opacity .25s;
        }
        #dora-gadget-display.visible { opacity:1; }
        #dora-gadget-emoji {
            font-size:56px;
            filter:drop-shadow(0 6px 14px rgba(0,0,0,.22));
            display:block;
            line-height:1;
        }
        #dora-gadget-name {
            background:var(--navy);
            color:var(--gold);
            font-size:.78rem;
            font-weight:800;
            padding:4px 14px;
            border-radius:6px;
            white-space:nowrap;
            letter-spacing:.3px;
        }
        .dora-bubble {
            position:absolute;
            bottom:calc(100% + 10px);
            left:50%;
            transform:translateX(-50%);
            background:#fff;
            border:2.5px solid #00A8E8;
            color:var(--navy);
            font-size:10px;
            font-weight:700;
            padding:6px 12px;
            border-radius:8px;
            white-space:nowrap;
            pointer-events:none;
            box-shadow:0 4px 12px rgba(0,168,232,.25);
            animation:doraSpeechPop .25s cubic-bezier(.34,1.56,.64,1) both;
            z-index:30;
            max-width:220px;
            white-space:normal;
            text-align:center;
            min-width:90px;
        }
        .dora-bubble.mad { border-color:#ef4444; background:#fff1f2; color:#991b1b; }
        .dora-bubble.mad::after { border-top-color:#ef4444 !important; }
        .dora-bubble::after {
            content:'';
            position:absolute;
            top:100%; left:50%;
            transform:translateX(-50%);
            border:6px solid transparent;
            border-top-color:#00A8E8;
        }
        .dora-zzz {
            position:absolute;
            color:#60a5fa;
            font-weight:900;
            font-family:monospace;
            pointer-events:none;
            animation:zzzDoraFloat 2s ease-out infinite;
            z-index:15;
        }
        .dora-spark {
            position:absolute;
            pointer-events:none;
            font-size:13px;
            animation:doraSparkle .65s ease-out forwards;
            z-index:20;
        }
        .dora-rage {
            position:absolute;
            pointer-events:none;
            font-size:14px;
            animation:doraRage .5s ease-out forwards;
            z-index:20;
        }
        #doraemon-gadget-label {
            padding:10px 20px 14px;
            font-size:.78rem;
            color:#475569;
            min-height:32px;
            text-align:center;
            background:rgba(0,168,232,.05);
            border-top:1px solid #e0f4ff;
            transition:all .3s;
        }
        #doraemon-gadget-label.mad-label {
            background:rgba(239,68,68,.06);
            border-top-color:#fecaca;
            color:#991b1b;
        }
        #dora-hint {
            position:absolute;
            right:14px;
            bottom:14px;
            font-size:.68rem;
            color:#94a3b8;
            pointer-events:none;
        }

        @keyframes doraPulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(1.35)} }
        @keyframes doraWalkBounce { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-6px)} }
        @keyframes doraSitBreathe { 0%,100%{transform:scaleY(1) translateY(0)} 50%{transform:scaleY(.94) translateY(2px)} }
        @keyframes doraSleepFloat { 0%,100%{transform:translateY(0) rotate(-2deg)} 50%{transform:translateY(-4px) rotate(2deg)} }
        @keyframes doraHappyJump { 0%,100%{transform:translateY(0) rotate(0deg)} 25%{transform:translateY(-16px) rotate(-6deg)} 75%{transform:translateY(-7px) rotate(4deg)} }
        @keyframes doraMadShake { 0%,100%{transform:translateX(0) rotate(0deg)} 20%{transform:translateX(-5px) rotate(-8deg)} 40%{transform:translateX(5px) rotate(8deg)} 60%{transform:translateX(-4px) rotate(-5deg)} 80%{transform:translateX(4px) rotate(5deg)} }
        @keyframes doraPulling { 0%,100%{transform:rotate(0deg) translateY(0)} 30%{transform:rotate(-18deg) translateY(-4px)} 70%{transform:rotate(12deg) translateY(-4px)} }
        @keyframes doraSpeechPop { from{opacity:0;transform:translateX(-50%) scale(.5) translateY(6px)} to{opacity:1;transform:translateX(-50%) scale(1) translateY(0)} }
        @keyframes doraGadgetPop { 0%{opacity:0;transform:scale(0) translateY(15px)} 60%{transform:scale(1.25) translateY(-4px)} 100%{opacity:1;transform:scale(1) translateY(0)} }
        @keyframes doraGadgetFloat{ 0%,100%{transform:translateY(0) rotate(-3deg)} 50%{transform:translateY(-8px) rotate(3deg)} }
        @keyframes doraSparkle { 0%{opacity:1;transform:scale(0) rotate(0deg)} 50%{opacity:1;transform:scale(1.2) rotate(180deg)} 100%{opacity:0;transform:scale(.4) rotate(360deg) translateY(-22px)} }
        @keyframes doraRage { 0%{opacity:1;transform:scale(0)} 40%{transform:scale(1.4)} 100%{opacity:0;transform:scale(1) translateY(-18px) translateX(var(--rx,0px))} }
        @keyframes zzzDoraFloat { 0%{opacity:0;transform:translate(0,0) scale(.3)} 40%{opacity:1} 100%{opacity:0;transform:translate(12px,-28px) scale(1.1)} }
        @keyframes doraStarTwinkle{ 0%,100%{opacity:0} 50%{opacity:.8} }
        @keyframes doraArrive { 0%{opacity:0;transform:scale(.2) translateY(40px)} 70%{transform:scale(1.12) translateY(-5px)} 100%{opacity:1;transform:scale(1) translateY(0)} }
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
                    <i class="fas <?php echo $chipIcon; ?>"></i>
                    <span class="chip-text"><?php echo $displayRole; ?></span>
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
                    <h2 id="module-title">Super Admin Dashboard</h2>
                </div>
                <div id="current-time"><?php echo $currentDateTime; ?></div>
            </header>

            <div class="content-area">
                <div class="adm-grid" style="grid-template-columns:repeat(5,1fr);">
                    <div class="adm-card">
                        <div class="adm-icon" style="background:#e0f2fe; color:#0369a1;"><i class="fas fa-layer-group"></i></div>
                        <div class="adm-body">
                            <span class="adm-label">Total Items</span>
                            <span class="adm-value"><?php echo $summary['total_items'] ?? 0; ?></span>
                            <span class="adm-sub"><?php echo $summary['total_supplies'] ?? 0; ?> supplies · <?php echo $summary['total_equipment'] ?? 0; ?> equipment</span>
                        </div>
                    </div>
                    <div class="adm-card">
                        <div class="adm-icon" style="background:#dcfce7; color:#15803d;"><i class="fas fa-sign-in-alt"></i></div>
                        <div class="adm-body">
                            <span class="adm-label">Month Stock IN</span>
                            <span class="adm-value"><?php echo $monthTx['month_in'] ?? 0; ?></span>
                            <span class="adm-sub">units received</span>
                        </div>
                    </div>
                    <div class="adm-card">
                        <div class="adm-icon" style="background:#fff7ed; color:#c2410c;"><i class="fas fa-sign-out-alt"></i></div>
                        <div class="adm-body">
                            <span class="adm-label">Month Stock OUT</span>
                            <span class="adm-value"><?php echo $monthTx['month_out'] ?? 0; ?></span>
                            <span class="adm-sub">units released</span>
                        </div>
                    </div>
                    <div class="adm-card daily-out">
                        <div class="adm-icon" style="background:#fff7ed; color:#f97316;"><i class="fas fa-calendar-day"></i></div>
                        <div class="adm-body">
                            <span class="adm-label">Today's OUT</span>
                            <span class="adm-value"><?php echo $dailyOut; ?></span>
                            <span class="adm-sub">units released today</span>
                        </div>
                    </div>
                    <div class="adm-card">
                        <div class="adm-icon" style="background:#fee2e2; color:#b91c1c;"><i class="fas fa-exclamation-triangle"></i></div>
                        <div class="adm-body">
                            <span class="adm-label">Needs Attention</span>
                            <span class="adm-value"><?php echo ($summary['low_stock'] ?? 0) + ($summary['out_of_stock'] ?? 0); ?></span>
                            <span class="adm-sub"><?php echo $summary['out_of_stock'] ?? 0; ?> out · <?php echo $summary['low_stock'] ?? 0; ?> low</span>
                        </div>
                    </div>
                </div>

                <div class="adm-tabs">
                    <button class="adm-tab active" data-tab="items" onclick="admTab(this)"><i class="fas fa-boxes"></i> Stock Items</button>
                    <button class="adm-tab" data-tab="in" onclick="admTab(this)"><i class="fas fa-sign-in-alt"></i> Stock IN</button>
                    <button class="adm-tab" data-tab="out" onclick="admTab(this)"><i class="fas fa-sign-out-alt"></i> Stock OUT</button>
                    <button class="adm-tab" data-tab="history" onclick="admTab(this)"><i class="fas fa-history"></i> All Transactions</button>
                </div>

                <div class="adm-panel active" id="adm-panel-items">
                    <div class="card" style="padding:0; overflow:hidden;">
                        <div class="adm-panel-hdr">
                            <div style="display:flex; align-items:center; gap:15px; flex-wrap:wrap;">
                                <h3 style="margin:0; font-family:'Barlow Condensed',sans-serif; color:var(--navy);">Stock Items</h3>
                                <div class="type-pills">
                                    <button class="type-pill active" onclick="admFilterType('all',this)">All</button>
                                    <button class="type-pill" onclick="admFilterType('Supply',this)"><i class="fas fa-box-open"></i> Supplies</button>
                                    <button class="type-pill" onclick="admFilterType('Equipment',this)"><i class="fas fa-tools"></i> Equipment</button>
                                </div>
                                <div class="type-pills" style="margin-left:5px;">
                                    <button class="type-pill active" onclick="admFilterStatus('all',this)">All</button>
                                    <button class="type-pill" onclick="admFilterStatus('low',this)"><i class="fas fa-exclamation-triangle"></i> Low Stock</button>
                                    <button class="type-pill" onclick="admFilterStatus('out',this)"><i class="fas fa-times-circle"></i> Out of Stock</button>
                                    <button class="type-pill" onclick="admFilterStatus('high',this)"><i class="fas fa-check-circle"></i> High Stock</button>
                                </div>
                            </div>
                            <div style="display:flex; gap:8px; align-items:center;">
                                <input type="text" id="adm-search" class="adm-search" placeholder="Search..." onkeyup="admRender()">
                                <button class="btn btn-blue" onclick="admOpenItem()"><i class="fas fa-plus"></i> Add Item</button>
                                <div class="export-buttons">
                                    <button class="export-btn export-excel" onclick="exportTableToExcel('items')"><i class="fas fa-file-excel"></i> Excel</button>
                                    <button class="export-btn export-pdf" onclick="exportTableToPDF('items')"><i class="fas fa-file-pdf"></i> PDF</button>
                                </div>
                            </div>
                        </div>
                        <div style="overflow-x:auto;">
                            <table class="standard-table" id="items-table">
                                <thead>
                                    <tr>
                                        <th>Code</th><th>Item Name</th><th>Type</th><th>Category</th>
                                        <th>Price</th><th>Unit</th><th>Beginning Balance</th><th>On Hand</th>
                                        <th>Status</th><th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="adm-items-tbody"><?php echo '<tr><td colspan="10" style="text-align:center; padding:30px;">Loading...</td></tr>'; ?></tbody>
                            </table>
                        </div>
                    </div>

                    <div id="doraemon-section">
                        <div id="doraemon-header">
                            <h3>
                                <span class="dot"></span>
                                Doraemon's Pocket
                                <span id="dora-status-badge">● Awake</span>
                            </h3>
                            <div style="display:flex;gap:8px;align-items:center;">
                                <button id="dora-wake-btn" onclick="doraForceWake()" style="display:none;background:#f97316;color:white;border:none;border-radius:6px;padding:6px 14px;font-size:.78rem;font-weight:700;cursor:pointer;font-family:'Barlow',sans-serif;transition:all .2s;">⏰ Wake Up!</button>
                                <button id="doraemon-pull-btn" onclick="doraPullGadget()">🤲 Pull from Pocket!</button>
                            </div>
                        </div>
                        <div id="dora-gadget-display">
                            <div id="dora-gadget-emoji"></div>
                            <div id="dora-gadget-name"></div>
                        </div>
                        <div id="doraemon-scene" onclick="doraSceneClick(event)">
                            <div id="dora-night-overlay"></div>
                            <div id="dora-mover"></div>
                            <div id="doraemon-floor"></div>
                            <div id="dora-hint">Click Doraemon to interact!</div>
                        </div>
                        <div id="doraemon-gadget-label">
                            💬 Click Doraemon or press <strong>Pull from Pocket!</strong> to see a gadget!
                        </div>
                    </div>
                </div>

                <div class="adm-panel" id="adm-panel-in">
                    <div class="card" style="padding:0;">
                        <div class="adm-panel-hdr">
                            <h3 style="margin:0; color:#16a34a; font-family:'Barlow Condensed',sans-serif;"><i class="fas fa-sign-in-alt"></i> Stock IN Records</h3>
                            <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                <input type="date" id="in-start" class="date-filter">
                                <input type="date" id="in-end" class="date-filter">
                                <button class="btn btn-blue" onclick="admLoadTx('IN')"><i class="fas fa-filter"></i> Filter</button>
                                <button class="btn btn-outline" onclick="clearDateFilters('IN')">Clear</button>
                                <button class="btn btn-blue" style="background:#16a34a;" onclick="admOpenTx('IN')"><i class="fas fa-plus"></i> New IN</button>
                                <div class="export-buttons">
                                    <button class="export-btn export-excel" onclick="exportTransactionToExcel('IN')"><i class="fas fa-file-excel"></i> Excel</button>
                                    <button class="export-btn export-pdf" onclick="exportTransactionToPDF('IN')"><i class="fas fa-file-pdf"></i> PDF</button>
                                </div>
                            </div>
                        </div>
                        <div style="overflow-x:auto;">
                            <table class="standard-table" id="in-table">
                                <thead><tr><th>Date</th><th>Code</th><th>Item</th><th>Type</th><th>Qty IN</th><th>Price</th><th>Prev Stock</th><th>Actual Inv</th><th>Reference</th><th>Handled By</th><th>Notes</th><th>Remarks</th><th>Actions</th></tr></thead>
                                <tbody id="adm-in-tbody"><?php echo '<tr><td colspan="13" style="text-align:center; padding:30px;">Loading...</td></tr>'; ?></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="adm-panel" id="adm-panel-out">
                    <div class="card" style="padding:0;">
                        <div class="adm-panel-hdr">
                            <h3 style="margin:0; color:#dc2626; font-family:'Barlow Condensed',sans-serif;"><i class="fas fa-sign-out-alt"></i> Stock OUT Records</h3>
                            <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                <input type="date" id="out-start" class="date-filter">
                                <input type="date" id="out-end" class="date-filter">
                                <button class="btn btn-blue" onclick="admLoadTx('OUT')"><i class="fas fa-filter"></i> Filter</button>
                                <button class="btn btn-outline" onclick="clearDateFilters('OUT')">Clear</button>
                                <button class="btn btn-blue" style="background:#dc2626;" onclick="admOpenTx('OUT')"><i class="fas fa-minus"></i> New OUT</button>
                                <div class="export-buttons">
                                    <button class="export-btn export-excel" onclick="exportTransactionToExcel('OUT')"><i class="fas fa-file-excel"></i> Excel</button>
                                    <button class="export-btn export-pdf" onclick="exportTransactionToPDF('OUT')"><i class="fas fa-file-pdf"></i> PDF</button>
                                </div>
                            </div>
                        </div>
                        <div style="overflow-x:auto;">
                            <table class="standard-table" id="out-table">
                                <thead><tr><th>Date</th><th>Code</th><th>Item</th><th>Type</th><th>Qty OUT</th><th>Price</th><th>Prev Stock</th><th>Actual Inv</th><th>Reference</th><th>Handled By</th><th>Notes</th><th>Remarks</th><th>Actions</th></tr></thead>
                                <tbody id="adm-out-tbody"><?php echo '<tr><td colspan="13" style="text-align:center; padding:30px;">Loading...</td></tr>'; ?></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="adm-panel" id="adm-panel-history">
                    <div class="card" style="padding:0;">
                        <div class="adm-panel-hdr">
                            <h3 style="margin:0; font-family:'Barlow Condensed',sans-serif; color:var(--navy);">All Transactions</h3>
                            <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                <input type="date" id="all-start" class="date-filter">
                                <input type="date" id="all-end" class="date-filter">
                                <button class="btn btn-blue" onclick="admLoadTx('ALL')"><i class="fas fa-filter"></i> Filter</button>
                                <button class="btn btn-outline" onclick="clearDateFilters('ALL')">Clear</button>
                                <select id="adm-hist-filter" onchange="admLoadTx('ALL')" style="padding:6px 10px; border:1px solid #e2e8f0; border-radius:6px; font-size:.85rem; font-family:'Barlow',sans-serif;">
                                    <option value="">All Types</option>
                                    <option value="IN">Stock IN only</option>
                                    <option value="OUT">Stock OUT only</option>
                                </select>
                                <div class="export-buttons">
                                    <button class="export-btn export-excel" onclick="exportTransactionToExcel('ALL')"><i class="fas fa-file-excel"></i> Excel</button>
                                    <button class="export-btn export-pdf" onclick="exportTransactionToPDF('ALL')"><i class="fas fa-file-pdf"></i> PDF</button>
                                </div>
                            </div>
                        </div>
                        <div style="overflow-x:auto;">
                            <table class="standard-table" id="history-table">
                                <thead><tr><th>Date</th><th>Type</th><th>Code</th><th>Item</th><th>Item Type</th><th>Qty</th><th>Price</th><th>Prev Stock</th><th>Actual Inv</th><th>Reference</th><th>Handled By</th><th>Notes</th><th>Remarks</th><th>Actions</th></tr></thead>
                                <tbody id="adm-hist-tbody"><?php echo '<tr><td colspan="14" style="text-align:center; padding:30px;">Loading...</td></tr>'; ?></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Add/Edit Item -->
    <div class="modal-overlay" id="admItemModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="admItemTitle">Add Stock Item</h3>
                <i class="fas fa-times" onclick="closeModal('admItemModal')"></i>
            </div>
            <div class="modal-body">
                <input type="hidden" id="adm-item-id">
                <div class="form-group">
                    <label>Item Type *</label>
                    <div class="type-toggle">
                        <label class="toggle-opt sup"><input type="radio" name="adm-type-radio" value="Supply" checked><span><i class="fas fa-box-open"></i> Supply</span></label>
                        <label class="toggle-opt eqp"><input type="radio" name="adm-type-radio" value="Equipment"><span><i class="fas fa-tools"></i> Equipment</span></label>
                    </div>
                </div>
                <div class="form-group"><label>Item Code *</label><input type="text" id="adm-item-code" placeholder="e.g., SUP-001"></div>
                <div class="form-group"><label>Item Name *</label><input type="text" id="adm-item-name" placeholder="Full item name"></div>
                <div class="form-group">
                    <label>Category *</label>
                    <input type="text" id="adm-item-cat" list="adm-cat-list" placeholder="e.g., Office Supplies">
                    <datalist id="adm-cat-list">
                        <option value="Office Supplies"><option value="Consumables"><option value="IT Equipment">
                        <option value="IT Accessories"><option value="Furniture"><option value="Office Equipment">
                        <option value="Cleaning Supplies"><option value="Safety Equipment">
                    </datalist>
                </div>
                <div class="form-group"><label>Price (₱) *</label><input type="number" id="adm-item-price" step="0.01" min="0" value="0.00"></div>
                <div class="form-group">
                    <label>Unit *</label>
                    <select id="adm-item-unit" style="width:100%;">
                        <option value="pcs">pcs</option><option value="unit">unit</option><option value="box">box</option>
                        <option value="ream">ream</option><option value="set">set</option><option value="pack">pack</option>
                        <option value="bottle">bottle</option><option value="roll">roll</option><option value="kg">kg</option><option value="liter">liter</option>
                    </select>
                </div>
                <div class="form-group"><label>Reorder Level</label><input type="number" id="adm-item-reorder" min="0" value="5"></div>
                <div class="form-group"><label>Beginning Balance</label><input type="number" id="adm-item-beginning" min="0" value="0"></div>
                <div class="form-group" id="adm-qty-row"><label>Opening Quantity (new items only)</label><input type="number" id="adm-item-qty" min="0" value="0"></div>
                <div class="form-group"><label>Description / Specs</label><textarea id="adm-item-desc" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('admItemModal')">Cancel</button>
                <button class="btn btn-blue" onclick="admSaveItem()">Save Item</button>
            </div>
        </div>
    </div>

    <!-- Modal: Transaction -->
    <div class="modal-overlay" id="admTxModal">
        <div class="modal-box">
            <div class="modal-header" id="admTxHdr">
                <h3 id="admTxTitle">New Stock IN</h3>
                <i class="fas fa-times" onclick="closeModal('admTxModal')"></i>
            </div>
            <div class="modal-body">
                <input type="hidden" id="adm-tx-type">
                <div class="form-group">
                    <label>Item *</label>
                    <select id="adm-tx-item" style="width:100%;" onchange="admTxItemChange()"><option value="">— Select Item —</option></select>
                </div>
                <div id="adm-tx-info" style="display:none; padding:10px; border-radius:8px; margin-bottom:15px; font-size:.85rem;"></div>
                <div class="form-group"><label>Quantity *</label><input type="number" id="adm-tx-qty" min="1" value="1"></div>
                <div class="form-group"><label>Reference / PO No.</label><input type="text" id="adm-tx-ref" placeholder="e.g., PO-2026-001"></div>
                <div class="form-group"><label>Handled By</label><input type="text" id="adm-tx-by" readonly style="background-color:#f1f5f9; cursor:not-allowed;" placeholder="Auto-filled"></div>
                <div class="form-group"><label>Notes</label><textarea id="adm-tx-notes" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('admTxModal')">Cancel</button>
                <button class="btn btn-blue" id="admTxSaveBtn" onclick="admSaveTx()">Confirm</button>
            </div>
        </div>
    </div>

    <script>
        let ADM_ITEMS = <?php echo json_encode($items); ?>;
        let ADM_TYPE = 'all';
        let ADM_STATUS = 'all';
        const currentUser = <?php echo json_encode($username); ?>;

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('collapsed');
            localStorage.setItem('sidebarCollapsed', document.getElementById('sidebar').classList.contains('collapsed'));
        }
        function loadSidebarState() {
            if (localStorage.getItem('sidebarCollapsed') === 'true')
                document.getElementById('sidebar').classList.add('collapsed');
        }
        loadSidebarState();

        function updateTime() {
            const options = { timeZone:'Asia/Manila', hour12:true, month:'short', day:'numeric', year:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit' };
            document.getElementById('current-time').innerText = new Date().toLocaleString('en-US', options);
        }
        setInterval(updateTime, 1000);
        updateTime();

        function closeModal(id) { document.getElementById(id).style.display = 'none'; }
        function openModal(id)  { document.getElementById(id).style.display = 'flex'; }

        function admTab(btn) {
            document.querySelectorAll('.adm-tab').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.adm-panel').forEach(p => p.classList.remove('active'));
            btn.classList.add('active');
            const tab = btn.dataset.tab;
            document.getElementById('adm-panel-' + tab).classList.add('active');
            if (tab === 'in')      admLoadTx('IN');
            if (tab === 'out')     admLoadTx('OUT');
            if (tab === 'history') admLoadTx('ALL');
        }

        function admFilterType(type, btn) {
            ADM_TYPE = type;
            document.querySelectorAll('.type-pills .type-pill').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            admRender();
        }
        function admFilterStatus(status, btn) {
            ADM_STATUS = status;
            document.querySelectorAll('.type-pills .type-pill').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            admRender();
        }

        function admRender() {
            const search = document.getElementById('adm-search').value.toLowerCase();
            const filtered = ADM_ITEMS.filter(i => {
                const matchType = ADM_TYPE === 'all' || i.type === ADM_TYPE;
                let matchStatus = true;
                if      (ADM_STATUS === 'low')  matchStatus = (i.qty_on_hand > 0 && i.qty_on_hand <= i.reorder_level);
                else if (ADM_STATUS === 'out')  matchStatus = (i.qty_on_hand == 0);
                else if (ADM_STATUS === 'high') matchStatus = (i.qty_on_hand > i.reorder_level);
                const matchSearch = !search || i.name.toLowerCase().includes(search) || i.item_code.toLowerCase().includes(search) || i.category.toLowerCase().includes(search);
                return matchType && matchStatus && matchSearch;
            });

            const tbody = document.getElementById('adm-items-tbody');
            if (!filtered.length) { tbody.innerHTML = '<tr><td colspan="10" style="text-align:center; padding:30px;">No items found.</td></tr>'; return; }

            tbody.innerHTML = filtered.map(i => {
                const typeBadge = i.type === 'Supply' ? '<span class="badge-supply"><i class="fas fa-box-open"></i> Supply</span>' : '<span class="badge-equip"><i class="fas fa-tools"></i> Equipment</span>';
                let statusBadge = '';
                if (i.qty_on_hand == 0) statusBadge = '<span class="badge-oos">Out</span>';
                else if (i.qty_on_hand <= i.reorder_level) statusBadge = '<span class="badge-low">Low</span>';
                else statusBadge = '<span class="badge-ok">OK</span>';
                const price = parseFloat(i.price || 0).toFixed(2);
                const beginBal = parseInt(i.beginning_balance || 0);
                return `<tr>
                    <td><code style="background:#f1f5f9; padding:2px 6px; border-radius:4px;">${i.item_code}</code></td>
                    <td><strong>${i.name}</strong>${i.description ? `<br><small style="color:#94a3b8;">${i.description}</small>` : ''}</td>
                    <td>${typeBadge}</td>
                    <td>${i.category}</td>
                    <td>₱ ${price}</td>
                    <td>${i.unit}</td>
                    <td style="text-align:center; font-weight:500; color:#64748b;">${beginBal}</td>
                    <td style="text-align:center; font-weight:600; color:${i.qty_on_hand==0?'#dc2626':(i.qty_on_hand<=i.reorder_level?'#ea580c':'var(--navy)')};">${i.qty_on_hand}</td>
                    <td style="text-align:center;">${statusBadge}</td>
                    <td style="white-space:nowrap;">
                        <button class="act-btn act-in" title="Stock IN" onclick="admOpenTx('IN',${i.id})"><i class="fas fa-sign-in-alt"></i></button>
                        <button class="act-btn act-out" title="Stock OUT" onclick="admOpenTx('OUT',${i.id})"><i class="fas fa-sign-out-alt"></i></button>
                        <button class="act-btn act-ed" title="Edit" onclick="admOpenItem(${i.id})"><i class="fas fa-pencil-alt"></i></button>
                        <button class="act-btn act-del" title="Delete" onclick="admDeleteItem(${i.id},'${i.name.replace(/'/g,"\\'")}')"><i class="fas fa-trash-alt"></i></button>
                    </td>
                </tr>`;
            }).join('');
        }

        function admLoadTx(which) {
            const filter = which === 'ALL' ? document.getElementById('adm-hist-filter').value : which;
            let url = 'api_stock_transactions.php?action=list';
            const params = new URLSearchParams();
            if (filter) params.append('type', filter);
            if (which === 'IN')  { const s=document.getElementById('in-start').value; const e=document.getElementById('in-end').value; if(s) params.append('start',s); if(e) params.append('end',e); }
            if (which === 'OUT') { const s=document.getElementById('out-start').value; const e=document.getElementById('out-end').value; if(s) params.append('start',s); if(e) params.append('end',e); }
            if (which === 'ALL') { const s=document.getElementById('all-start').value; const e=document.getElementById('all-end').value; if(s) params.append('start',s); if(e) params.append('end',e); }
            url += '&' + params.toString();
            const tbodyId = which==='IN'?'adm-in-tbody':(which==='OUT'?'adm-out-tbody':'adm-hist-tbody');
            const isAll = which === 'ALL';
            fetch(url).then(r=>r.json()).then(data => {
                const list = data.data || [];
                const tbody = document.getElementById(tbodyId);
                const colCount = isAll ? 14 : 13;
                if (!list.length) { tbody.innerHTML = `<tr><td colspan="${colCount}" style="text-align:center; padding:30px;">No records.</td></tr>`; return; }
                tbody.innerHTML = list.map(t => {
                    const date = new Date(t.created_at).toLocaleString('en-PH',{month:'short',day:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'});
                    const typeBadge = t.type==='IN'?'<span class="badge-in">IN</span>':'<span class="badge-out">OUT</span>';
                    const qtyDisplay = t.type==='IN'?`<span style="color:#16a34a;font-weight:700;">+${t.qty}</span>`:`<span style="color:#dc2626;font-weight:700;">-${t.qty}</span>`;
                    const itemTypeBadge = t.item_type==='Supply'?'<span class="badge-supply">Supply</span>':'<span class="badge-equip">Equipment</span>';
                    const typeCol = isAll ? `<td>${typeBadge}</td>` : '';
                    const price = parseFloat(t.price || 0).toFixed(2);
                    const prevStock = parseInt(t.previous_stock || 0);
                    const actualInv = parseInt(t.actual_inventory || 0);
                    
                    let refDisplay = t.reference || '—';
                    if (refDisplay !== '—') {
                        const parts = refDisplay.split('-');
                        if (parts.length >= 4) {
                            refDisplay = parts[parts.length - 2] + '-' + parts[parts.length - 1];
                        }
                    }
                    
                    const remarks = t.type === 'IN' ? `<span style="color:#16a34a;font-weight:600;">+${t.qty}</span>` : `<span style="color:#dc2626;font-weight:600;">-${t.qty}</span>`;
                    
                    return `<tr>
                        <td style="white-space:nowrap;">${date}</td>
                        ${typeCol}
                        <td><code style="background:#f1f5f9;padding:2px 6px;border-radius:4px;">${t.item_code}</code></td>
                        <td>${t.item_name}</td>
                        <td>${itemTypeBadge}</td>
                        <td style="text-align:center;">${qtyDisplay}</td>
                        <td style="text-align:right;">₱ ${price}</td>
                        <td style="text-align:center; color:#64748b;">${prevStock}</td>
                        <td style="text-align:center; font-weight:600; color:var(--navy);">${actualInv}</td>
                        <td>${refDisplay}</td>
                        <td>${t.handled_by||'—'}</td>
                        <td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${t.notes||'—'}</td>
                        <td style="text-align:center;">${remarks}</td>
                        <td style="text-align:center; white-space:nowrap;">
                            <button class="act-btn act-info" title="Print Receipt" onclick="printTransaction(${t.id})"><i class="fas fa-print"></i></button>
                            <button class="act-btn act-del" title="Delete" onclick="admDeleteTx(${t.id})"><i class="fas fa-trash-alt"></i></button>
                        </td>
                    </tr>`;
                }).join('');
            }).catch(() => { document.getElementById(tbodyId).innerHTML = `<tr><td colspan="${colCount}" style="text-align:center;color:#dc2626;">Error loading data.</td></tr>`; });
        }

        function clearDateFilters(which) {
            if (which==='IN')  { document.getElementById('in-start').value=''; document.getElementById('in-end').value=''; }
            if (which==='OUT') { document.getElementById('out-start').value=''; document.getElementById('out-end').value=''; }
            if (which==='ALL') { document.getElementById('all-start').value=''; document.getElementById('all-end').value=''; }
            admLoadTx(which);
        }

        function admPopulateSelect(selectedId=null) {
            const sel = document.getElementById('adm-tx-item');
            sel.innerHTML = '<option value="">— Select Item —</option>' + ADM_ITEMS.map(i=>`<option value="${i.id}" data-qty="${i.qty_on_hand}" data-unit="${i.unit}">[${i.item_code}] ${i.name}</option>`).join('');
            if (selectedId) sel.value = String(selectedId);
        }

        function admTxItemChange() {
            const sel = document.getElementById('adm-tx-item');
            const opt = sel.options[sel.selectedIndex];
            const type = document.getElementById('adm-tx-type').value;
            const info = document.getElementById('adm-tx-info');
            if (!opt||!opt.value) { info.style.display='none'; document.getElementById('adm-tx-ref').value=''; return; }
            const qty=opt.getAttribute('data-qty'); const unit=opt.getAttribute('data-unit');
            const isIN = type==='IN';
            info.style.display='block';
            info.style.background = isIN?'#f0fdf4':(qty<=0?'#fef2f2':'#fff7ed');
            info.style.color = isIN?'#166534':(qty<=0?'#991b1b':'#9a3412');
            info.innerHTML = isIN ? `Current on hand: <strong>${qty} ${unit}</strong>` : `Available: <strong>${qty} ${unit}</strong> ${qty<=0?'— Cannot release!':''}`;
            const itemId = parseInt(opt.value);
            if (itemId) fetchNextReference(type, itemId);
        }

        function fetchNextCode(type) {
            fetch('api_stock_items.php?action=getNextCode&type='+type).then(r=>r.json()).then(data=>{ if(data.success) document.getElementById('adm-item-code').value=data.code; });
        }

        function fetchNextReference(type,itemId) {
            if (!itemId) { document.getElementById('adm-tx-ref').value=''; return; }
            fetch('api_stock_transactions.php?action=getNextReference&type='+type+'&item_id='+itemId).then(r=>r.json()).then(data=>{ if(data.success) document.getElementById('adm-tx-ref').value=data.reference; });
        }

        function admOpenItem(id=null) {
            document.getElementById('adm-item-id').value='';
            document.getElementById('adm-item-code').value='';
            document.getElementById('adm-item-name').value='';
            document.getElementById('adm-item-cat').value='';
            document.getElementById('adm-item-price').value='0.00';
            document.getElementById('adm-item-unit').value='pcs';
            document.getElementById('adm-item-reorder').value=5;
            document.getElementById('adm-item-beginning').value=0;
            document.getElementById('adm-item-qty').value=0;
            document.getElementById('adm-item-desc').value='';
            document.querySelector('input[name="adm-type-radio"][value="Supply"]').checked=true;
            document.getElementById('adm-qty-row').style.display='block';
            document.getElementById('admItemTitle').textContent = id?'Edit Stock Item':'Add Stock Item';
            if (id) {
                const item = ADM_ITEMS.find(i=>i.id==id);
                if (item) {
                    document.getElementById('adm-item-id').value=item.id;
                    document.getElementById('adm-item-code').value=item.item_code;
                    document.getElementById('adm-item-name').value=item.name;
                    document.getElementById('adm-item-cat').value=item.category;
                    document.getElementById('adm-item-price').value=item.price||'0.00';
                    document.getElementById('adm-item-unit').value=item.unit;
                    document.getElementById('adm-item-reorder').value=item.reorder_level;
                    document.getElementById('adm-item-beginning').value=item.beginning_balance||0;
                    document.getElementById('adm-item-desc').value=item.description||'';
                    document.querySelector(`input[name="adm-type-radio"][value="${item.type}"]`).checked=true;
                    document.getElementById('adm-qty-row').style.display='none';
                }
            } else {
                const type = document.querySelector('input[name="adm-type-radio"]:checked').value;
                fetchNextCode(type);
            }
            openModal('admItemModal');
        }

        document.querySelectorAll('input[name="adm-type-radio"]').forEach(radio => {
            radio.addEventListener('change', function() {
                if (!document.getElementById('adm-item-id').value) fetchNextCode(this.value);
            });
        });

        function admSaveItem() {
            const id = document.getElementById('adm-item-id').value;
            const payload = { id:id?parseInt(id):null, item_code:document.getElementById('adm-item-code').value.trim(), name:document.getElementById('adm-item-name').value.trim(), type:document.querySelector('input[name="adm-type-radio"]:checked').value, category:document.getElementById('adm-item-cat').value.trim(), price:parseFloat(document.getElementById('adm-item-price').value)||0, unit:document.getElementById('adm-item-unit').value, reorder_level:parseInt(document.getElementById('adm-item-reorder').value)||0, beginning_balance:parseInt(document.getElementById('adm-item-beginning').value)||0, qty_on_hand:parseInt(document.getElementById('adm-item-qty').value)||0, description:document.getElementById('adm-item-desc').value.trim() };
            if (!payload.item_code||!payload.name||!payload.category) { alert('Code, Name, and Category are required.'); return; }
            const action=id?'update':'add'; const method=id?'PUT':'POST';
            fetch(`api_stock_items.php?action=${action}`,{method,headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)}).then(r=>r.json()).then(data=>{ if(data.success){closeModal('admItemModal');location.reload();}else{alert(data.message||'Error saving item.');} });
        }

        function admDeleteItem(id, name) {
            if (!confirm(`Delete "${name}" and all its transactions? This cannot be undone.`)) return;
            fetch('api_stock_items.php?action=delete', { method:'DELETE', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id}) }).then(r=>{ if(!r.ok) throw new Error(`HTTP error! status: ${r.status}`); return r.json(); }).then(data=>{ if(data.success){location.reload();}else{alert('Error: '+(data.message||'Unknown error'));} }).catch(error=>{ alert('Delete failed: '+error.message); console.error('Delete error:',error); });
        }

        function printTransaction(id) { window.open('api_stock_transactions.php?action=print&id='+id, '_blank', 'width=800,height=600'); }

        function admDeleteTx(id) {
            if (!confirm('Delete this transaction? Stock quantity will be reversed.')) return;
            fetch('api_stock_transactions.php?action=delete', { method:'DELETE', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id}) }).then(r=>{ if(!r.ok) throw new Error(`HTTP error! status: ${r.status}`); return r.json(); }).then(data=>{ if(data.success){location.reload();}else{alert('Error: '+(data.message||'Unknown error'));} }).catch(error=>{ alert('Delete failed: '+error.message); console.error('Delete error:',error); });
        }

        function admOpenTx(type,itemId=null) {
            document.getElementById('adm-tx-type').value=type;
            document.getElementById('adm-tx-qty').value=1;
            document.getElementById('adm-tx-ref').value='';
            document.getElementById('adm-tx-by').value=currentUser;
            document.getElementById('adm-tx-notes').value='';
            document.getElementById('adm-tx-info').style.display='none';
            document.getElementById('admTxTitle').textContent=type==='IN'?'📥 New Stock IN':'📤 New Stock OUT';
            document.getElementById('admTxHdr').style.background=type==='IN'?'#f0fdf4':'#fef2f2';
            const btn=document.getElementById('admTxSaveBtn'); btn.style.background=type==='IN'?'#16a34a':'#dc2626'; btn.style.color='white';
            admPopulateSelect(itemId);
            if (itemId) { admTxItemChange(); fetchNextReference(type,itemId); }
            openModal('admTxModal');
        }

        function admSaveTx() {
            const itemId=parseInt(document.getElementById('adm-tx-item').value); const type=document.getElementById('adm-tx-type').value; const qty=parseInt(document.getElementById('adm-tx-qty').value); const ref=document.getElementById('adm-tx-ref').value.trim(); const by=document.getElementById('adm-tx-by').value.trim(); const notes=document.getElementById('adm-tx-notes').value.trim();
            if (!itemId||qty<=0) { alert('Select an item and enter a valid quantity.'); return; }
            fetch('api_stock_transactions.php?action=add',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({item_id:itemId,type,qty,reference:ref,handled_by:by,notes})}).then(r=>r.json()).then(data=>{ if(data.success){closeModal('admTxModal');location.reload();}else{alert(data.message||'Error recording transaction.');} });
        }

        function exportTableToExcel(type) {
            let rows = [];
            if (type==='items') {
                const table=document.getElementById('items-table');
                const headers=Array.from(table.querySelectorAll('thead th')).map(th=>th.innerText.trim());
                const dataRows=Array.from(document.querySelectorAll('#adm-items-tbody tr')).map(tr=>Array.from(tr.querySelectorAll('td')).map(td=>td.innerText.trim().replace(/,/g,';')).join(',')).filter(r=>r);
                rows=[headers.join(','),...dataRows];
            } else { alert('Export for this panel coming soon.'); return; }
            const csv=rows.join('\n'); const blob=new Blob([csv],{type:'text/csv'}); const url=URL.createObjectURL(blob); const a=document.createElement('a'); a.href=url; a.download=type+'_export.csv'; a.click();
        }

        function exportTransactionToExcel(panel) {
            let tableId=panel==='IN'?'in-table':(panel==='OUT'?'out-table':'history-table');
            const table=document.getElementById(tableId); if(!table) return;
            const headers=Array.from(table.querySelectorAll('thead th')).map(th=>th.innerText.trim());
            let tbodyId=panel==='IN'?'adm-in-tbody':(panel==='OUT'?'adm-out-tbody':'adm-hist-tbody');
            const dataRows=Array.from(document.querySelectorAll(`#${tbodyId} tr`)).map(tr=>Array.from(tr.querySelectorAll('td')).map(td=>td.innerText.trim().replace(/,/g,';')).join(',')).filter(r=>r);
            const rows=[headers.join(','),...dataRows]; const csv=rows.join('\n'); const blob=new Blob([csv],{type:'text/csv'}); const url=URL.createObjectURL(blob); const a=document.createElement('a'); a.href=url; a.download=panel+'_export.csv'; a.click();
        }

        function printTable(tableId,title) {
            const table=document.getElementById(tableId); if(!table) return;
            const clone=table.cloneNode(true);
            const pw=window.open('','_blank');
            pw.document.write(`<html><head><title>${title}</title><style>body{font-family:'Barlow',sans-serif;margin:20px;}h2{color:var(--navy);}table{border-collapse:collapse;width:100%;}th{background:#f2f2f2;padding:8px;text-align:left;}td{padding:6px;border-bottom:1px solid #ddd;}</style></head><body><h2>${title}</h2>${clone.outerHTML}<p><em>Generated on ${new Date().toLocaleString()}</em></p></body></html>`);
            pw.document.close(); pw.focus(); pw.print();
        }

        function exportTableToPDF(type) { if(type==='items') printTable('items-table','Stock Items List'); else alert('PDF export for this panel coming soon.'); }
        function exportTransactionToPDF(panel) { let tid=panel==='IN'?'in-table':(panel==='OUT'?'out-table':'history-table'); let title=panel==='IN'?'Stock IN Records':(panel==='OUT'?'Stock OUT Records':'All Stock Transactions'); printTable(tid,title); }

        // Doraemon engine (unchanged)
        const DORA_SCALE = 4;
        const DP = { B:'#00A8E8', b:'#0070AA', W:'#FFFFFF', w:'#E0E0E0', K:'#1A1A1A', R:'#E8192C', r:'#FF5566', Y:'#FFD700', y:'#C8A000', G:'#FF6B35', '.':null };
        const DORA_FRAMES = { idle:['...BBBBBBBBBBBBBB...','..BBBBBBBBBBBBBBBB..','.BBBBBBBBBBBBBBBBBB.','.BBBWWWWWWWWWWWWBBB.','.BBWWWWWWWWWWWWWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWWWWWRRWWWWWWBB.','.BBWWWWWWRWWWWWWWBB.','.BBWWWWWRRRRWWWWWBB.','.BBBWWWWWWWWWWWWBBB.','..RRRRRRRRRRRRRRRR..','..BYYYYYYYYYYYYYBBB.','..BBBBBBBBBBBBBBBB..','.BBBBBBwwwwwBBBBBBB.','.BBBBBBBBBBBBBBBBB..','..BBBBBBBBBBBBBBb...','...BBBBbBBBBBBBB....','....bBBb....bBBb....'], walk1:['...BBBBBBBBBBBBBB...','..BBBBBBBBBBBBBBBB..','.BBBBBBBBBBBBBBBBBB.','.BBBWWWWWWWWWWWWBBB.','.BBWWWWWWWWWWWWWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWWWWWRRWWWWWWBB.','.BBWWWWWWRWWWWWWWBB.','.BBWWWWWRRRRWWWWWBB.','.BBBWWWWWWWWWWWWBBB.','..RRRRRRRRRRRRRRRR..','..BYYYYYYYYYYYYYBBB.','..BBBBBBBBBBBBBBBB..','.BBBBBBwwwwwBBBBBBB.','..BBBBBBBBBBBBBBBBB.','..BBBBBBBBBBBBBBb...','....BBBBbBBBBBb.....'], walk2:['...BBBBBBBBBBBBBB...','..BBBBBBBBBBBBBBBB..','.BBBBBBBBBBBBBBBBBB.','.BBBWWWWWWWWWWWWBBB.','.BBWWWWWWWWWWWWWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWWWWWRRWWWWWWBB.','.BBWWWWWWRWWWWWWWBB.','.BBWWWWWRRRRWWWWWBB.','.BBBWWWWWWWWWWWWBBB.','..RRRRRRRRRRRRRRRR..','..BYYYYYYYYYYYYYBBB.','..BBBBBBBBBBBBBBBB..','.BBBBBBwwwwwBBBBBBB.','..BBBBBBBBBBBBBBBBB.','...BBBBBBBBBBBBBb...','...bBBBb....BBBb....'], sit:['...BBBBBBBBBBBBBB...','..BBBBBBBBBBBBBBBB..','.BBBBBBBBBBBBBBBBBB.','.BBBWWWWWWWWWWWWBBB.','.BBWWWWWWWWWWWWWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWWWWWRRWWWWWWBB.','.BBWWWWWWRWWWWWWWBB.','.BBWWWWWRRRRWWWWWBB.','.BBBWWWWWWWWWWWWBBB.','..RRRRRRRRRRRRRRRR..','..BYYYYYYYYYYYYYBBB.','.BBBBBBBBBBBBBBBBBB.','.BBBBBBwwwwwBBBBBBB.','.BBBBBBwwwwwBBBBBBB.','.BBBBBBBBBBBBBBBbb..','..bbbbbbbbbbbbbbb...'], sleep:['...BBBBBBBBBBBBBB...','..BBBBBBBBBBBBBBBB..','.BBBBBBBBBBBBBBBBBB.','.BBBWWWWWWWWWWWWBBB.','.BBWWWWWWWWWWWWWWBB.','.BBWWwwWWWWWWwwWWBB.','.BBWWwwWWWWWWwwWWBB.','.BBWWWWWWRRWWWWWWBB.','.BBWWWWWWRWWWWWWWBB.','.BBWWWWWrrrrwwwwwBB.','.BBBWWWWWWWWWWWWBBB.','..RRRRRRRRRRRRRRRR..','..BYYYYYYYYYYYYYBBB.','.BBBBBBBBBBBBBBBBBB.','.BBBBBBwwwwwBBBBBBB.','.BBBBBBBBBBBBBBBbb..','..bbbbbbbbbbbbbbb...'], happy:['...BBBBBBBBBBBBBB...','..BBBBBBBBBBBBBBBB..','.BBBBBBBBBBBBBBBBBB.','.BBBWWWWWWWWWWWWBBB.','.BBWWWWWWWWWWWWWWBB.','.BBWWwwWWWWWWwwWWBB.','.BBWWwwWWWWWWwwWWBB.','.BBWWWWWWRRWWWWWWBB.','.BBWWWWWWRWWWWWWWBB.','.BBWWWWWRRRRwwwwwBB.','.BBBWWWWwwwwwwwwBBB.','..RRRRRRRRRRRRRRRR..','..BYYYYYYYYYYYYYBBB.','..BBBBBBBBBBBBBBBB..','.BBBBBBwwwwwBBBBBBB.','..BBBBBBBBBBBBBBBBB.','..BBBBBBBBBBBBBBb...','...BBBBbBBBBBBBB....','....bBBb....bBBb....'], mad:['...BBBBBBBBBBBBBB...','..BBBBBBBBBBBBBBBB..','.BBBBBBBBBBBBBBBBBB.','.BBBGGGWWWWWWGGGbbb.','.BBWWGWWWWWWWWGWWBB.','.BBWWKKwwwwwwKKwwBB.','.BBWWKKwwwwwwKKwwBB.','.BBWWwwwwRRwwwwwwBB.','.BBWWwwwwRwwwwwwwBB.','.BBWWWWrrrrrwwwwwBB.','.BBBWWWWWWWWWWWwBBB.','..RRRRRRRRRRRRRRRR..','..BYYYYYYYYYYYYYBBB.','..BBBBBBBBBBBBBBBB..','.BBBBBBwwwwwBBBBBBB.','..BBBBBBBBBBBBBBBBB.','..BBBBBBBBBBBBBBb...','...GGGGGGGbBBBGGG...','....GGGb....bGGb....'], pull:['...BBBBBBBBBBBBBB...','..BBBBBBBBBBBBBBBB..','.BBBBBBBBBBBBBBBBBB.','.BBBWWWWWWWWWWWWBBB.','.BBWWWWWWWWWWWWWWBB.','.BBWWwwWWWWWWwwWWBB.','.BBWWWWWWWWWWWWWWBB.','.BBWWWWWWRRWWWWWWBB.','.BBWWWWWWRWWWWWWWBB.','.BBWWWWWRRRRrwwwwBB.','.BBBWWWWwwwwwwwwBBB.','..RRRRRRRRRRRRRRRR..','..BYYYYYYYYYYYYYBBB.','..BBBBBBBBBBBBBBBB..','bBBBBBBwwwwwBBBBBBb.','..BBBBBBBBBBBBBBBBB.','..BBBBBBBBBBBBBBb...','...BBBBbBBBBBBBB....','....bBBb....bBBb....'] };
        const DORA_GADGETS = [ {emoji:'🚁',name:'Take-copter',say:'Take-copter! Now you can fly anywhere! WOOOSH!'}, {emoji:'🚪',name:'Anywhere Door',say:'Anywhere Door! Where do you want to go today?'}, {emoji:'🔦',name:'Small Light',say:'Small Light! Shrink anything to pocket size!'}, {emoji:'🔮',name:'What-if Phone Booth',say:'What if... you were a genius? Let\'s find out!'}, {emoji:'🌀',name:'Passing Ring',say:'Passing Ring! Walk right through any wall!'}, {emoji:'🌐',name:'Translation Konjac',say:'Translation Konjac! Speak every language!'}, {emoji:'🍞',name:'Gourmet Tablecloth',say:'Gourmet Tablecloth! Any food you can imagine!'}, {emoji:'📺',name:'Weather Box',say:'Weather Box! I control the weather now! ⛅'}, {emoji:'🪄',name:'Magic Hand',say:'Magic Hand! I can grab anything from far away!'}, {emoji:'🎈',name:'Hopter',say:'Hopter! Bounce to incredible heights!'}, {emoji:'🗺️',name:'Treasure Radar',say:'Treasure Radar! Hidden treasure detected nearby!'}, {emoji:'⏰',name:'Time Cloth',say:'Time Cloth! Restores anything back to brand new!'}, {emoji:'🪞',name:'Copy Mirror',say:'Copy Mirror! Make a perfect clone of yourself!'}, {emoji:'🎵',name:'Dictation Biscuit',say:'Dictation Biscuit! Memorize it all instantly!'}, {emoji:'🛸',name:'Flat Copter',say:'Flat Copter! Fly lying down — so relaxing!'}, {emoji:'🔑',name:'Pass Partout',say:'Pass Partout! Opens absolutely any lock!'}, {emoji:'🍩',name:'Dorayaki',say:'DORAYAKI!! This is MY gadget! Don\'t touch! 😤🍩'}, {emoji:'📦',name:'Small Storage',say:'Small Storage! Fits an entire room inside!'}, {emoji:'🎒',name:'4D Pocket',say:'A pocket inside my pocket... this is getting meta!'}, {emoji:'🌸',name:'Flower Cards',say:'Flower Playing Cards! Let\'s play a game! 🌸'} ];
        let doraX=15,doraDir=1,doraFrame=0,doraBehavior='walk';
        let doraWalkInterval=null,doraBehaviorTimer=null,doraSpeechTimeout=null;
        let doraIsPulling=false,doraIsSleeping=false,doraIsMad=false;
        let doraPokeCount=0,doraCurrentGadget=null,doraAutoSleepTimer=null;
        const DORA_WALK_BEHAVIORS=['walk','walk','walk','sit','sit','happy'];
        function doraRenderCanvas(frameKey){const frame=DORA_FRAMES[frameKey]||DORA_FRAMES.idle;const GW=20,GH=20;const cvs=document.createElement('canvas');cvs.width=GW*DORA_SCALE;cvs.height=GH*DORA_SCALE;cvs.style.imageRendering='pixelated';cvs.style.display='block';cvs.style.cursor='pointer';const ctx=cvs.getContext('2d');frame.forEach((row,y)=>{for(let x=0;x<GW;x++){const c=(row[x]||'.');if(c==='.')continue;const fill=DP[c];if(!fill)continue;ctx.fillStyle=fill;ctx.fillRect(x*DORA_SCALE,y*DORA_SCALE,DORA_SCALE,DORA_SCALE);}});return cvs;}
        function doraGetFrameKey(){if(doraIsMad)return'mad';if(doraIsSleeping)return'sleep';if(doraBehavior==='pull')return'pull';if(doraBehavior==='happy')return'happy';if(doraBehavior==='sit')return'sit';if(doraBehavior==='sleep')return'sleep';return doraFrame%2===0?'walk1':'walk2';}
        function doraUpdateSprite(){const mover=document.getElementById('dora-mover');if(!mover)return;mover.querySelectorAll('canvas').forEach(c=>c.remove());const frameKey=doraGetFrameKey();const cvs=doraRenderCanvas(frameKey);cvs.style.transform=doraDir===-1?'scaleX(-1)':'scaleX(1)';const shadow=doraIsMad?'drop-shadow(0 3px 10px rgba(239,68,68,0.5))':doraIsSleeping?'drop-shadow(0 3px 10px rgba(96,165,250,0.4))':'drop-shadow(0 3px 10px rgba(0,168,232,0.4))';cvs.style.filter=shadow;const animMap={walk:'doraWalkBounce 0.4s ease-in-out infinite',sit:'doraSitBreathe 2.5s ease-in-out infinite',sleep:'doraSleepFloat 3s ease-in-out infinite',happy:'doraHappyJump 0.5s ease-in-out infinite',pull:'doraPulling 0.35s ease-in-out 4',mad:'doraMadShake 0.3s ease-in-out 5'};const animKey=doraIsMad?'mad':doraIsSleeping?'sleep':doraBehavior;cvs.style.animation=animMap[animKey]||animMap.walk;mover.appendChild(cvs);}
        function doraSetBadge(text,cls){const b=document.getElementById('dora-status-badge');if(!b)return;b.textContent='● '+text;b.className=cls||'';}
        function doraSetNight(on){const ov=document.getElementById('dora-night-overlay');if(!ov)return;if(on){ov.classList.add('active');ov.innerHTML='';const sp=[[15,15],[45,8],[70,20],[85,10],[30,30],[60,5],[10,35],[90,25]];sp.forEach(([x,y],i)=>{const s=document.createElement('span');s.className='dora-star';s.textContent=['★','✦','·','✧','⭐'][i%5];s.style.left=x+'%';s.style.top=y+'%';s.style.animationDelay=(i*0.4)+'s';s.style.fontSize=(8+(i%3)*3)+'px';ov.appendChild(s);});}else{ov.classList.remove('active');setTimeout(()=>{ov.innerHTML='';},900);}}
        function doraShowGadget(gadget){const disp=document.getElementById('dora-gadget-display');const emojiEl=document.getElementById('dora-gadget-emoji');const nameEl=document.getElementById('dora-gadget-name');if(!disp||!emojiEl||!nameEl)return;emojiEl.textContent=gadget.emoji;nameEl.textContent=gadget.name;emojiEl.style.animation='none';nameEl.style.animation='none';disp.classList.remove('visible');void disp.offsetWidth;emojiEl.style.animation='doraGadgetPop 0.45s cubic-bezier(0.34,1.56,0.64,1) both, doraGadgetFloat 2.2s 0.5s ease-in-out infinite';nameEl.style.animation='doraSpeechPop 0.3s 0.2s cubic-bezier(0.34,1.56,0.64,1) both';disp.classList.add('visible');}
        function doraHideGadget(){const disp=document.getElementById('dora-gadget-display');if(disp)disp.classList.remove('visible');}
        function doraShowSpeech(text,isMad){const mover=document.getElementById('dora-mover');if(!mover)return;mover.querySelectorAll('.dora-bubble').forEach(b=>b.remove());if(doraSpeechTimeout)clearTimeout(doraSpeechTimeout);const b=document.createElement('div');b.className='dora-bubble'+(isMad?' mad':'');b.textContent=text;mover.appendChild(b);doraSpeechTimeout=setTimeout(()=>b.remove(),4000);}
        function doraShowZzz(){const mover=document.getElementById('dora-mover');if(!mover)return;mover.querySelectorAll('.dora-zzz').forEach(e=>e.remove());[0,1,2].forEach(i=>{const z=document.createElement('span');z.className='dora-zzz';z.textContent=['z','z','Z'][i];z.style.fontSize=(10+i*4)+'px';z.style.left=(18+i*6)+'px';z.style.top=(-8-i*10)+'px';z.style.animationDelay=(i*0.7)+'s';z.style.animationDuration='2.1s';mover.appendChild(z);});}
        function doraShowSparkles(){const mover=document.getElementById('dora-mover');if(!mover)return;['✦','★','✧','⭐','·'].forEach((s,i)=>{const sp=document.createElement('span');sp.className='dora-spark';sp.textContent=s;sp.style.color=['#FFD700','#00A8E8','#FF6B7A','#FFD103','#a8e6cf'][i];sp.style.left=((-10+i*14))+'px';sp.style.top=((-5-i*8))+'px';sp.style.fontSize=(10+i*2)+'px';mover.appendChild(sp);setTimeout(()=>sp.remove(),700);});}
        function doraShowRage(){const mover=document.getElementById('dora-mover');if(!mover)return;['💢','💥','😡','⚡','💢'].forEach((s,i)=>{const sp=document.createElement('span');sp.className='dora-rage';sp.textContent=s;sp.style.setProperty('--rx',(i%2===0?-12:12)+'px');sp.style.left=((-8+i*14))+'px';sp.style.top=((-10-i*6))+'px';sp.style.fontSize=(12+(i%3)*4)+'px';mover.appendChild(sp);setTimeout(()=>sp.remove(),600);});}
        function doraClearEffects(){const mover=document.getElementById('dora-mover');if(!mover)return;mover.querySelectorAll('.dora-zzz,.dora-spark,.dora-rage,.dora-bubble').forEach(e=>e.remove());}
        function doraStartWalking(){if(doraWalkInterval)clearInterval(doraWalkInterval);doraWalkInterval=setInterval(()=>{if(doraBehavior!=='walk'||doraIsPulling||doraIsSleeping)return;const sceneW=document.getElementById('doraemon-scene')?.offsetWidth||600;const petW=20*DORA_SCALE;const maxPct=((sceneW-petW-16)/sceneW)*100;doraX+=doraDir*0.35;if(doraX>maxPct){doraDir=-1;doraX=maxPct;}if(doraX<2){doraDir=1;doraX=2;}document.getElementById('dora-mover').style.left=doraX+'%';doraFrame++;doraUpdateSprite();},150);}
        function doraScheduleBehavior(){if(doraBehaviorTimer)clearTimeout(doraBehaviorTimer);if(doraIsSleeping||doraIsMad||doraIsPulling)return;const next=DORA_WALK_BEHAVIORS[Math.floor(Math.random()*DORA_WALK_BEHAVIORS.length)];doraBehavior=next;doraClearEffects();if(next==='happy')doraShowSparkles();doraUpdateSprite();if(Math.random()<0.28){const chat={sit:["Hmm, what should I pull next?","Just taking a short break~","So many gadgets, so little time!"],happy:["Yay!! 🎉","Best day ever!","I love the 21st century!"],walk:["Patrol mode activated 🔵","Hm hm hm~","Everything looks fine here!"]};const list=chat[next]||chat.walk;setTimeout(()=>doraShowSpeech(list[Math.floor(Math.random()*list.length)]),400);}const dur=next==='happy'?1800+Math.random()*1200:next==='sit'?3000+Math.random()*3000:4000+Math.random()*4000;doraBehaviorTimer=setTimeout(doraScheduleBehavior,dur);if(doraAutoSleepTimer)clearTimeout(doraAutoSleepTimer);doraAutoSleepTimer=setTimeout(()=>{if(!doraIsPulling&&!doraIsMad)doraGoSleep();},18000+Math.random()*12000);}
        function doraGoSleep(){if(doraIsSleeping||doraIsMad)return;doraIsSleeping=true;doraIsPulling=false;if(doraBehaviorTimer)clearTimeout(doraBehaviorTimer);doraBehavior='sleep';doraClearEffects();doraHideGadget();doraSetNight(true);doraSetBadge('Sleeping 😴','sleeping');const wb=document.getElementById('dora-wake-btn');if(wb)wb.style.display='flex';const pb=document.getElementById('doraemon-pull-btn');if(pb)pb.disabled=true;doraShowSpeech('Zzz... dorayaki... Zzz... 😴');doraShowZzz();doraUpdateSprite();document.getElementById('doraemon-gadget-label').textContent='😴 Doraemon is sleeping… Click him or press Wake Up!';document.getElementById('doraemon-gadget-label').className='';}
        function doraForceWake(){if(!doraIsSleeping)return;doraIsSleeping=false;doraClearEffects();doraSetNight(false);doraSetBadge('Awake!','');const wb=document.getElementById('dora-wake-btn');if(wb)wb.style.display='none';const pb=document.getElementById('doraemon-pull-btn');if(pb)pb.disabled=false;doraIsMad=true;doraPokeCount=0;doraSetBadge('Mad! 😡','mad');doraUpdateSprite();doraShowRage();doraShowSpeech('How dare you wake me up!! I was dreaming of dorayaki! 😤',true);document.getElementById('doraemon-gadget-label').textContent='😤 Doraemon is mad at being woken! Give him a second...';document.getElementById('doraemon-gadget-label').classList.add('mad-label');setTimeout(()=>{doraIsMad=false;doraClearEffects();doraSetBadge('Awake','');doraBehavior='happy';doraUpdateSprite();doraShowSparkles();doraShowSpeech('...OK fine, I\'m up! 😅 What do you need?');document.getElementById('doraemon-gadget-label').textContent='😊 Doraemon is awake and ready!';document.getElementById('doraemon-gadget-label').classList.remove('mad-label');setTimeout(()=>doraScheduleBehavior(),1800);},3000);}
        function doraGoMad(){doraIsMad=true;doraIsPulling=false;if(doraBehaviorTimer)clearTimeout(doraBehaviorTimer);if(doraAutoSleepTimer)clearTimeout(doraAutoSleepTimer);doraClearEffects();doraSetBadge('MAD 😡','mad');doraUpdateSprite();doraShowRage();const madLines=['Stop poking me!! I\'m not a punching bag!! 😠','That\'s it!! I\'m going back to the future!! 🚀','NOBIIIII!!! STOP BOTHERING ME!!! 💢','I QUIT!! No more gadgets for you!! 😤'];doraShowSpeech(madLines[Math.floor(Math.random()*madLines.length)],true);const lbl=document.getElementById('doraemon-gadget-label');lbl.innerHTML='😡 Doraemon is MAD! Stop clicking him for a bit...';lbl.classList.add('mad-label');setTimeout(()=>{doraIsMad=false;doraPokeCount=0;doraClearEffects();doraSetBadge('Calmed down 😤','');doraBehavior='sit';doraUpdateSprite();doraShowSpeech('...Fine. I\'m calmer now. But stop that! 😒');lbl.innerHTML='😒 Doraemon calmed down. Be nice to him next time!';lbl.classList.remove('mad-label');setTimeout(()=>doraScheduleBehavior(),2500);},4000);}
        function doraPullGadget(){if(doraIsPulling||doraIsSleeping||doraIsMad){if(doraIsSleeping)doraShowSpeech('Zzz... not now... Zzz... 😴');if(doraIsMad)doraShowSpeech('I\'m still mad! Wait a moment!! 😡',true);return;}doraIsPulling=true;doraPokeCount=0;if(doraBehaviorTimer)clearTimeout(doraBehaviorTimer);if(doraAutoSleepTimer)clearTimeout(doraAutoSleepTimer);let gadget;do{gadget=DORA_GADGETS[Math.floor(Math.random()*DORA_GADGETS.length)];}while(doraCurrentGadget&&gadget.name===doraCurrentGadget.name);doraCurrentGadget=gadget;doraClearEffects();doraHideGadget();doraBehavior='pull';doraSetBadge('Pulling! 🤲','pulling');doraUpdateSprite();setTimeout(doraShowSparkles,150);setTimeout(doraShowSparkles,350);setTimeout(()=>doraShowGadget(gadget),400);setTimeout(()=>doraShowSpeech(gadget.say),550);const lbl=document.getElementById('doraemon-gadget-label');setTimeout(()=>{lbl.innerHTML=`<strong>${gadget.emoji} ${gadget.name}</strong> — ${gadget.say}`;lbl.classList.remove('mad-label');},550);setTimeout(()=>{doraBehavior='happy';doraSetBadge('Happy! ✨','');doraUpdateSprite();doraShowSparkles();},1800);setTimeout(()=>{doraBehavior='walk';doraIsPulling=false;doraSetBadge('Awake','');doraUpdateSprite();doraScheduleBehavior();},3400);}
        function doraSceneClick(e){const mover=document.getElementById('dora-mover');if(!mover)return;const rect=mover.getBoundingClientRect();const hitSprite=e.clientX>=rect.left&&e.clientX<=rect.right&&e.clientY>=rect.top&&e.clientY<=rect.bottom;if(!hitSprite)return;if(doraIsSleeping){doraForceWake();return;}if(doraIsMad||doraIsPulling)return;doraPokeCount++;if(doraPokeCount>=4){doraGoMad();return;}if(Math.random()<0.35){doraPullGadget();}else{const pokeLines=[['Hey! That tickles! 😄',false],['I\'m watching the inventory! 👀',false],['My 4D pocket has 1,293 gadgets!',false],['Dorayaki time? 🍩',false],['I came from the 22nd century!',false],['Stop that! 😒',false],['One more poke and I\'ll be mad! 😠',false]];const warn=doraPokeCount>=3?[['Last warning!! 😡',false]]:pokeLines;const pick=warn[Math.floor(Math.random()*warn.length)];doraShowSpeech(pick[0],pick[1]);doraBehavior='happy';doraUpdateSprite();doraShowSparkles();setTimeout(()=>{doraBehavior='walk';doraUpdateSprite();},1800);clearTimeout(window._doraPokeReset);window._doraPokeReset=setTimeout(()=>{doraPokeCount=Math.max(0,doraPokeCount-1);},3000);}}
        function doraInit(){const mover=document.getElementById('dora-mover');if(!mover)return;mover.style.cssText='position:absolute; bottom:4px; display:flex; flex-direction:column; align-items:center; z-index:10;';mover.style.left=doraX+'%';doraUpdateSprite();doraStartWalking();doraScheduleBehavior();}
        window.addEventListener('load',doraInit);

        admRender();
        admLoadTx('IN');
        admLoadTx('OUT');
        // Sidebar state loading removed (sidebar always expanded)
    </script>
</body>
</html>