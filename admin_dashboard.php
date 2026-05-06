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
if (!($role === 'super_admin' || $role === 'admin' || ($role === 'user' && $department === 'Admin'))) {
    header('Location: login.php');
    exit;
}

$username = $_SESSION['username'] ?? 'Admin';
$currentDateTime = date('M d, Y, h:i:s A');
$currentPage = basename($_SERVER['PHP_SELF']);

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

// Summary – only non‑deleted items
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

// Monthly transactions – only non‑deleted transactions
$stmt = $pdo->query("
    SELECT
        SUM(CASE WHEN type='IN' THEN qty ELSE 0 END) AS month_in,
        SUM(CASE WHEN type='OUT' THEN qty ELSE 0 END) AS month_out
    FROM stock_transactions
    WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())
      AND deleted_at IS NULL
");
$monthTx = $stmt->fetch(PDO::FETCH_ASSOC);

// Today's out – only non‑deleted
$today = date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT SUM(qty) AS daily_out
    FROM stock_transactions
    WHERE type = 'OUT' AND DATE(created_at) = ?
      AND deleted_at IS NULL
");
$stmt->execute([$today]);
$dailyOut = $stmt->fetchColumn() ?: 0;

// No longer fetch all items here – will be loaded via AJAX.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CIANAN</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <style>
        /* ========== EXISTING ADMIN STYLES (unchanged) ========== */
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background-color: #f5f7fa; overflow-x: hidden; position: relative; font-family:'Barlow', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif; }
        #system-container { display: flex; min-height: 100vh; position: relative; z-index: 1; }
        
        /* SAKURA LEAVES ANIMATION */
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
            top: -20px;
            font-size: 20px;
            opacity: 0.7;
            animation: sakuraFall linear infinite;
            filter: drop-shadow(0 2px 4px rgba(255, 182, 193, 0.3));
        }
        @keyframes sakuraFall {
            0% {
                transform: translateY(0) rotate(0deg) translateX(0);
                opacity: 0.7;
            }
            25% {
                transform: translateY(25vh) rotate(90deg) translateX(50px);
            }
            50% {
                transform: translateY(50vh) rotate(180deg) translateX(-30px);
            }
            75% {
                transform: translateY(75vh) rotate(270deg) translateX(40px);
            }
            100% {
                transform: translateY(100vh) rotate(360deg) translateX(0);
                opacity: 0;
            }
        }
        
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
        .sidebar.collapsed { width: 70px; }
        .logo-container { text-align: center; margin-bottom: 20px; padding: 0 20px; }
        .sidebar.collapsed .logo-container { padding: 0; }
        .logo-full { max-width:150px; height:auto; filter:drop-shadow(0 0 6px rgba(255,255,255,.25)); border:1px solid rgba(255,255,255,.15); border-radius:6px; padding:6px; background:rgba(0,0,0,.25); display:block; margin:0 auto; }
        .logo-mini { max-width: 40px; height: auto; display: none; margin: 0 auto; }
        .sidebar.collapsed .logo-full { display: none; }
        .sidebar.collapsed .logo-mini { display: block; }

        .user-info { text-align:center; padding:0 20px 15px; border-bottom:1px solid rgba(255,255,255,.08); }
        .sidebar.collapsed .user-info { padding: 0 5px 15px; }
        .admin-chip { background:#FFD103; color:#0E162A; padding:4px 14px; border-radius:20px; font-size:.78rem; font-weight:700; display:inline-flex; align-items:center; gap:5px; letter-spacing:.3px; }
        .sidebar.collapsed .admin-chip .chip-text, .sidebar.collapsed .username { display: none; }
        .sidebar.collapsed .admin-chip { padding: 5px; justify-content: center; }
        .username { font-size: 0.75rem; color: #94a3b8; margin-top: 5px; }

        .nav-item { display:flex; align-items:center; gap:12px; padding:13px 22px; color:#c8d4ec; text-decoration:none; transition:all .25s; font-size:14.5px; border-left:3px solid transparent; cursor:pointer; }
        .sidebar.collapsed .nav-item { padding:13px 0; justify-content:center; gap:0; }
        .sidebar.collapsed .nav-item i { font-size: 20px; margin: 0; }
        .sidebar.collapsed .nav-item span { display: none; }
        .nav-item i { width:20px; font-size:15px; text-align:center; flex-shrink:0; }
        .nav-item:hover { background:rgba(255,255,255,.08); color:#fff; border-left-color:#fff; }
        .nav-item.active { background:rgba(255,255,255,.12); color:#fff; border-left-color:#fff; }
        .nav-item:last-child { margin-top:auto; border-top:1px solid rgba(255,255,255,.07); }

        .nav-label {
            padding:10px 20px;
            color:#94a3b8;
            font-size:.65rem;
            font-weight:600;
            text-transform:uppercase;
            letter-spacing:.5px;
        }
        .sidebar.collapsed .nav-label { display:none; }

        .main-content { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
        header { background: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .header-left { display: flex; align-items: center; gap: 15px; }
        #sidebar-toggle { background: none; border: none; font-size: 20px; color: #1E326D; cursor: pointer; padding: 5px 10px; border-radius: 5px; }
        #sidebar-toggle:hover { background: #f0f2f5; }
        #module-title { font-family:'Barlow Condensed',sans-serif; font-size: 1.4rem; font-weight: 700; color: #1E326D; letter-spacing:.3px; }
        #current-time { font-size: 1rem; color: #1E326D; font-weight: 500; background: #f0f2f5; padding: 8px 16px; border-radius: 30px; }

        .content-area { padding: 30px; overflow-y: auto; flex: 1; }
        .adm-grid { display: grid; grid-template-columns: repeat(5,1fr); gap: 20px; margin-bottom: 25px; }
        .adm-card { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); border-top: 4px solid #FFD103; display: flex; align-items: center; gap: 15px; }
        .adm-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; flex-shrink: 0; }
        .adm-body { display: flex; flex-direction: column; }
        .adm-label { font-size: 0.75rem; color: #666; text-transform: uppercase; letter-spacing: 0.5px; }
        .adm-value { font-size: 1.8rem; font-weight: 700; color: #1E326D; line-height: 1.2; }
        .adm-sub { font-size: 0.7rem; color: #94a3b8; }
        .adm-card.daily-out { border-top-color: #f97316; }

        .adm-tabs { display: flex; gap: 5px; background: #f1f5f9; padding: 5px; border-radius: 10px; width: fit-content; margin-bottom: 20px; }
        .adm-tab { padding: 8px 18px; border: none; background: transparent; border-radius: 8px; cursor: pointer; font-size: 0.85rem; font-weight: 500; color: #64748b; transition: 0.2s; display: flex; align-items: center; gap: 6px; }
        .adm-tab.active { background: white; color: #1E326D; box-shadow: 0 2px 5px rgba(0,0,0,0.05); font-weight: 600; }

        .adm-panel { display: none; }
        .adm-panel.active { display: block; }

        .adm-panel-hdr { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; border-bottom: 1px solid #e2e8f0; flex-wrap: wrap; gap: 10px; }

        .type-pills { display: flex; gap: 5px; flex-wrap: wrap; }
        .type-pill { padding: 4px 12px; border-radius: 30px; border: 1px solid #e2e8f0; background: white; font-size: 0.75rem; font-weight: 500; cursor: pointer; color: #64748b; transition: 0.2s; }
        .type-pill.active { background: #1E326D; color: white; border-color: #1E326D; }

        .adm-search { padding: 8px 15px; border: 1px solid #e2e8f0; border-radius: 30px; font-size: 0.85rem; width: 200px; }

        .badge-supply { background: #f0fdf4; color: #166534; padding: 2px 10px; border-radius: 30px; font-size: 0.7rem; font-weight: 600; }
        .badge-equip { background: #eff6ff; color: #1d4ed8; padding: 2px 10px; border-radius: 30px; font-size: 0.7rem; font-weight: 600; }
        .badge-ok { background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 30px; font-size: 0.7rem; font-weight: 600; }
        .badge-low { background: #fff7ed; color: #9a3412; padding: 2px 8px; border-radius: 30px; font-size: 0.7rem; font-weight: 600; }
        .badge-oos { background: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 30px; font-size: 0.7rem; font-weight: 600; }
        .badge-in { background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 30px; font-size: 0.7rem; font-weight: 700; }
        .badge-out { background: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 30px; font-size: 0.7rem; font-weight: 700; }

        .act-btn { border: none; background: transparent; cursor: pointer; padding: 5px 8px; border-radius: 6px; font-size: 0.85rem; transition: 0.2s; }
        .act-btn:hover { background: #f1f5f9; }
        .act-in { color: #16a34a; } .act-out { color: #ea580c; } .act-ed { color: #3b82f6; } .act-del { color: #dc2626; } .act-info { color: #2563eb; }

        .standard-table { width: 100%; border-collapse: collapse; }
        .standard-table th { background: #f8fafc; color: #1E326D; padding: 12px 10px; font-size: 0.8rem; font-weight: 600; text-align: left; }
        .standard-table td { padding: 12px 10px; border-bottom: 1px solid #e2e8f0; font-size: 0.85rem; }
        .standard-table tr:last-child td { border-bottom: none; }

        .modal-overlay { display: none; position: fixed; inset:0; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 1000; }
        .modal-box { background: white; border-radius: 20px; width: 90%; max-width: 600px; padding: 30px; box-shadow: 0 20px 40px rgba(0,0,0,0.2); max-height: 90vh; overflow-y: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .modal-header h3 { color: #1E326D; }
        .modal-header i { cursor: pointer; color: #666; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; color: #555; font-weight: 500; font-size: 0.85rem; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 15px; border: 2px solid #e1e1e1; border-radius: 10px; outline: none; font-size: 0.85rem; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: #1E326D; }
        .btn { padding: 10px 20px; border: none; border-radius: 30px; cursor: pointer; font-weight: 600; font-size: 0.85rem; transition: 0.2s; }
        .btn-blue { background: #1E326D; color: white; }
        .btn-blue:hover { background: #FFD103; color: #1E326D; }
        .btn-outline { background: transparent; border: 1px solid #1E326D; color: #1E326D; }
        .btn-outline:hover { background: #1E326D; color: white; }
        .btn-green { background: #10b981; color: white; }
        .btn-green:hover { background: #059669; }
        .btn-orange { background: #f97316; color: white; }
        .btn-orange:hover { background: #ea580c; }
        .modal-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
        .type-toggle { display: flex; gap: 10px; }
        .toggle-opt { flex: 1; }
        .toggle-opt input { display: none; }
        .toggle-opt span { display: flex; align-items: center; justify-content: center; gap: 7px; padding: 10px; border: 2px solid #e1e1e1; border-radius: 10px; cursor: pointer; font-size: 0.85rem; font-weight: 500; color: #64748b; transition: 0.2s; }
        .toggle-opt.sup input:checked + span { border-color: #16a34a; background: #f0fdf4; color: #166534; }
        .toggle-opt.eqp input:checked + span { border-color: #2563eb; background: #eff6ff; color: #1d4ed8; }

        .date-filter { padding: 6px 10px; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 0.8rem; }

        .export-buttons { display: flex; gap: 5px; }
        .export-btn { padding: 5px 12px; border-radius: 20px; border: none; font-size: 0.75rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; }
        .export-excel { background: #10b981; color: white; }
        .export-pdf { background: #ef4444; color: white; }
        .export-btn:hover { opacity: 0.8; }

        .card { background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }

        /* ========== DESK BUDDY (WASD + pet selector) ========== */
        .pet-card-wrapper {
            background: white;
            border-radius: 14px;
            padding: 20px 26px 0 26px;
            box-shadow: 0 2px 8px rgba(0,0,0,.06);
            border: 1px solid #e3e8f0;
            overflow: hidden;
            position: relative;
            margin-top: 20px;
        }
        .pet-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        .pet-card-header h3 {
            font-size: 1.25rem;
            font-weight: 700;
            color: #0E162A;
            font-family: 'Barlow Condensed', sans-serif;
        }
        .pet-controls {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        .pet-pick-btn {
            background: #f1f5f9;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 6px 16px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #475569;
            cursor: pointer;
            transition: all .2s;
            display: flex;
            align-items: center;
            gap: 6px;
            font-family: 'Barlow', sans-serif;
        }
        .pet-pick-btn:hover {
            border-color: #0E162A;
            color: #0E162A;
            background: #eff6ff;
        }
        .control-hint {
            font-size: 0.7rem;
            color: #94a3b8;
            font-family: monospace;
            font-weight: 600;
            background: #f8fafc;
            padding: 4px 10px;
            border-radius: 6px;
            letter-spacing: 0.5px;
        }

        #pet-scene {
            position: relative;
            height: 80px;
            overflow: hidden;
            background: linear-gradient(180deg, transparent 0%, rgba(226, 232, 240, 0.2) 100%);
            border-radius: 8px;
        }
        #pet-floor {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, #cbd5e1, transparent);
        }
        #pet-mover {
            position: absolute;
            bottom: 2px;
            display: flex;
            flex-direction: column;
            align-items: center;
            cursor: pointer;
            transition: left 0.06s linear, bottom 0.06s linear;
        }
        .pet-speech-bubble {
            position: absolute;
            bottom: calc(100% + 8px);
            left: 50%;
            transform: translateX(-50%);
            background: #0E162A;
            color: #f8fafc;
            font-size: 10px;
            padding: 5px 10px;
            border-radius: 10px;
            white-space: nowrap;
            pointer-events: none;
            font-family: monospace;
            font-weight: 700;
            box-shadow: 0 3px 12px rgba(0,0,0,.2);
            animation: speechPop 0.25s cubic-bezier(0.34, 1.56, 0.64, 1) both;
            z-index: 10;
        }
        .pet-speech-bubble::after {
            content: '';
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            border: 5px solid transparent;
            border-top-color: #0E162A;
        }
        .pet-zzz {
            position: absolute;
            font-size: 12px;
            color: #93c5fd;
            font-family: monospace;
            font-weight: 700;
            pointer-events: none;
            animation: zzzFloat 2.2s ease-out infinite;
        }
        .pet-sparkle {
            position: absolute;
            pointer-events: none;
            animation: sparklePop 0.8s ease-in-out infinite;
        }
        .pet-status-label {
            position: absolute;
            bottom: 8px;
            right: 14px;
            font-size: 10px;
            color: #cbd5e1;
            font-family: monospace;
            letter-spacing: 1.2px;
            pointer-events: none;
            font-weight: 700;
        }
        #pet-selector {
            display: none;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 16px 0 18px;
            margin: 0 -26px;
            padding-left: 26px;
            padding-right: 26px;
        }
        #pet-selector.open {
            display: block;
        }
        .pet-selector-title {
            font-size: 0.72rem;
            color: #94a3b8;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            margin-bottom: 12px;
        }
        .pet-selector-grid {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .pet-option {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            padding: 10px 12px;
            border-radius: 10px;
            cursor: pointer;
            border: 2px solid #e2e8f0;
            background: white;
            transition: all .2s;
            min-width: 62px;
        }
        .pet-option:hover {
            border-color: #0E162A;
            background: #eff6ff;
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .pet-option.selected {
            border-color: #0E162A;
            background: #eff6ff;
            box-shadow: 0 2px 8px rgba(14, 22, 42, 0.15);
        }
        .pet-option-name {
            font-size: 10px;
            color: #475569;
            font-weight: 700;
            font-family: monospace;
        }
        .pet-option-canvas {
            image-rendering: pixelated;
            display: block;
        }

        @keyframes petWalkBounce { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-5px)} }
        @keyframes petRunBounce  { 0%,100%{transform:translateY(0)} 40%{transform:translateY(-8px)} }
        @keyframes petSitBreathe { 0%,100%{transform:scaleY(1) translateY(0)} 50%{transform:scaleY(0.96) translateY(1px)} }
        @keyframes petSleepFloat { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-4px)} }
        @keyframes petHappyJump  { 0%,100%{transform:translateY(0)} 30%{transform:translateY(-14px)} 70%{transform:translateY(-6px)} }
        @keyframes zzzFloat      { 0%{opacity:0;transform:translate(0,0) scale(0.5)} 50%{opacity:1} 100%{opacity:0;transform:translate(10px,-22px) scale(1.1)} }
        @keyframes sparklePop    { 0%,100%{opacity:0;transform:scale(0) rotate(0)} 50%{opacity:1;transform:scale(1.1) rotate(180deg)} }
        @keyframes speechPop     { from{opacity:0;transform:translateX(-50%) scale(0.7) translateY(6px)} to{opacity:1;transform:translateX(-50%) scale(1) translateY(0)} }
        @keyframes petArrive     { 0%{opacity:0;transform:scale(0.4) translateY(30px)} 70%{transform:scale(1.12) translateY(-4px)} 100%{opacity:1;transform:scale(1) translateY(0)} }

        /* Loading indicator */
        .loading-spinner {
            display: inline-block;
            width: 30px;
            height: 30px;
            border: 3px solid #e2e8f0;
            border-radius: 50%;
            border-top-color: #1E326D;
            animation: spin 0.6s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .loading-row {
            text-align: center;
            padding: 30px;
        }
    </style>
</head>
<body>
    <!-- SAKURA LEAVES CONTAINER -->
    <div id="sakura-container"></div>

    <div id="system-container">
        <!-- Sidebar (unchanged) -->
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

            <a class="nav-item" style="margin-top:auto;" href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <header>
                <div class="header-left">
                    <button id="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                    <h2 id="module-title">Admin Dashboard</h2>
                </div>
                <div id="current-time"><?php echo $currentDateTime; ?></div>
            </header>

            <div class="content-area">
                <!-- Summary Cards (unchanged) -->
                <div class="adm-grid" style="grid-template-columns: repeat(5,1fr);">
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

                <!-- Tabs -->
                <div class="adm-tabs">
                    <button class="adm-tab active" data-tab="items" onclick="admTab(this)"><i class="fas fa-boxes"></i> Stock Items</button>
                    <button class="adm-tab" data-tab="in" onclick="admTab(this)"><i class="fas fa-sign-in-alt"></i> Stock IN</button>
                    <button class="adm-tab" data-tab="out" onclick="admTab(this)"><i class="fas fa-sign-out-alt"></i> Stock OUT</button>
                    <button class="adm-tab" data-tab="history" onclick="admTab(this)"><i class="fas fa-history"></i> All Transactions</button>
                </div>

                <!-- Panel: Stock Items -->
                <div class="adm-panel active" id="adm-panel-items">
                    <div class="card" style="padding:0; overflow:hidden;">
                        <div class="adm-panel-hdr">
                            <div style="display:flex; align-items:center; gap:15px; flex-wrap:wrap;">
                                <h3 style="margin:0;">Stock Items</h3>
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
                                     </thead>
                                <tbody id="adm-items-tbody">
                                     <tr><td colspan="10" class="loading-row"><div class="loading-spinner"></div> Loading...</td></tr>
                                </tbody>
                               </table>
                        </div>
                    </div>

                    <!-- DESK BUDDY (WASD + pet selector) -->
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
                </div>

                <!-- Panels: Stock IN, OUT, History (unchanged) -->
                <div class="adm-panel" id="adm-panel-in">
                    <div class="card" style="padding:0;">
                        <div class="adm-panel-hdr">
                            <h3 style="margin:0; color:#16a34a;"><i class="fas fa-sign-in-alt"></i> Stock IN Records</h3>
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
                                <thead>
                                     <tr><th>Date</th><th>Code</th><th>Item</th><th>Type</th><th>Qty IN</th><th>Price</th><th>Prev Stock</th><th>Actual Inv</th><th>Reference</th><th>Handled By</th><th>Notes</th><th>Remarks</th><th>Actions</th></tr>
                                </thead>
                                <tbody id="adm-in-tbody">
                                     <tr><td colspan="13" class="loading-row"><div class="loading-spinner"></div> Loading...</td></tr>
                                </tbody>
                               </table>
                        </div>
                    </div>
                </div>

                <div class="adm-panel" id="adm-panel-out">
                    <div class="card" style="padding:0;">
                        <div class="adm-panel-hdr">
                            <h3 style="margin:0; color:#dc2626;"><i class="fas fa-sign-out-alt"></i> Stock OUT Records</h3>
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
                                <thead>
                                     <tr><th>Date</th><th>Code</th><th>Item</th><th>Type</th><th>Qty OUT</th><th>Price</th><th>Prev Stock</th><th>Actual Inv</th><th>Reference</th><th>Handled By</th><th>Notes</th><th>Remarks</th><th>Actions</th></tr>
                                </thead>
                                <tbody id="adm-out-tbody">
                                     <tr><td colspan="13" class="loading-row"><div class="loading-spinner"></div> Loading...</td></tr>
                                </tbody>
                               </table>
                        </div>
                    </div>
                </div>

                <div class="adm-panel" id="adm-panel-history">
                    <div class="card" style="padding:0;">
                        <div class="adm-panel-hdr">
                            <h3 style="margin:0;">All Transactions</h3>
                            <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                <input type="date" id="all-start" class="date-filter">
                                <input type="date" id="all-end" class="date-filter">
                                <button class="btn btn-blue" onclick="admLoadTx('ALL')"><i class="fas fa-filter"></i> Filter</button>
                                <button class="btn btn-outline" onclick="clearDateFilters('ALL')">Clear</button>
                                <select id="adm-hist-filter" onchange="admLoadTx('ALL')" style="padding:6px 10px; border:1px solid #e2e8f0; border-radius:6px; font-size:0.85rem;">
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
                                <thead>
                                     <tr><th>Date</th><th>Type</th><th>Code</th><th>Item</th><th>Item Type</th><th>Qty</th><th>Price</th><th>Prev Stock</th><th>Actual Inv</th><th>Reference</th><th>Handled By</th><th>Notes</th><th>Remarks</th><th>Actions</th></tr>
                                </thead>
                                <tbody id="adm-hist-tbody">
                                     <tr><td colspan="14" class="loading-row"><div class="loading-spinner"></div> Loading...</td></tr>
                                </tbody>
                               </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals (unchanged) -->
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
                <div id="adm-tx-info" style="display:none; padding:10px; border-radius:8px; margin-bottom:15px; font-size:0.85rem;"></div>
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
        // ========== SAKURA LEAVES ==========
        function createSakuraLeaves() {
            const container = document.getElementById('sakura-container');
            const leafEmojis = ['🌸', '🌸', '🌸', '🌺', '🌺'];
            const leafCount = 20;
            for (let i = 0; i < leafCount; i++) {
                const leaf = document.createElement('div');
                leaf.className = 'sakura-leaf';
                leaf.textContent = leafEmojis[Math.floor(Math.random() * leafEmojis.length)];
                leaf.style.left = Math.random() * 100 + '%';
                leaf.style.fontSize = (15 + Math.random() * 10) + 'px';
                leaf.style.animationDuration = (10 + Math.random() * 15) + 's';
                leaf.style.animationDelay = Math.random() * 5 + 's';
                container.appendChild(leaf);
            }
        }

        // ========== DESK BUDDY (WASD + pet selector) ==========
        const PET_SCALE = 2;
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
            kirby: {
                name: 'Kirby', color: '#f472b6', type: 'Puffball',
                speech: { sit: ['poyo~'], sleep: ['zzz'], happy: ['POYO!!'], walk: ['poyo...'] },
                palette: { K:'#F9A8D4', k:'#F472B6', R:'#FF9999', W:'#FFF9C4', b:'#A78BFA', Y:'#FDE047', E:'#000' },
                frames: {
                    idle: ['................','....KK...KK.....','....KK...KK.....','....KK...KK.....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KRKKKKKKKRK..','.KWKKKKKKWKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','..KKKKKKKKKK...','..KKKKKKKKKK...','...KKKKKKKK....','....KKKKKK.....','................','................'],
                    walk1: ['................','....KK...KK.....','....KK...KK.....','....KK...KK.....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KRKKKKKKKRK..','.KWKKKKKKWKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','..KKKKKKKKKK...','..KKKKKKKKKK...','...KKKKKKKK....','...KKKKKKKK....','................','................'],
                    walk2: ['................','....KK...KK.....','....KK...KK.....','....KK...KK.....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KRKKKKKKKRK..','.KWKKKKKKWKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','..KKKKKKKKKK...','...KKKKKKKK....','....KKKKKKK.....','....KKKKKK......','................','................'],
                    sit: ['................','....KK...KK.....','....KK...KK.....','....KK...KK.....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KRKKKKKKKRK..','.KWKKKKKKWKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','.KKKKKKKKKKKKK.','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','................','................','................'],
                    sleep: ['................','................','....KK...KK.....','....KK...KK.....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','.KKKKKKKKKK....','.KKKKKKKKKK....','.KKKKKKKKK.....','................','................','................','................'],
                    happy: ['....KK...KK.....','...KKY...YKK....','...KKY...YKK....','..KKKKKKKKKK....','.KKKKKKKKKKKK..','.KRKKKKKKKRK..','.KWKKYYYWWKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','.KKKKKKKKKKKK..','.KKKKKKKKKKKK..','.KKKKKKKKKKK...','................','................','................','................']
                }
            },
            doraemon: {
                name: 'Doraemon', color: '#00A8E8', type: 'Robot Cat',
                speech: { sit: ['Hmm~'], sleep: ['zzz'], happy: ['Doraemon!'], walk: ['Let\'s go!'] },
                palette: { B:'#00A8E8', b:'#0070AA', W:'#FFFFFF', w:'#E0E0E0', K:'#1A1A1A', R:'#E8192C', r:'#FF5566', Y:'#FFD700', y:'#C8A000', G:'#FF6B35' },
                frames: {
                    idle: ['...BBBBBBBBBBBBBB...','..BBBBBBBBBBBBBBBB..','.BBBBBBBBBBBBBBBBBB.','.BBBWWWWWWWWWWWWBBB.','.BBWWWWWWWWWWWWWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWWWWWRRWWWWWWBB.','.BBWWWWWWRWWWWWWWBB.','.BBWWWWWRRRRWWWWWBB.','.BBBWWWWWWWWWWWWBBB.','..RRRRRRRRRRRRRRRR..','..BYYYYYYYYYYYYYBBB.','..BBBBBBBBBBBBBBBB..','.BBBBBBwwwwwBBBBBBB.','.BBBBBBBBBBBBBBBBB..','..BBBBBBBBBBBBBBb...','...BBBBbBBBBBBBB....','....bBBb....bBBb....'],
                    walk1: ['...BBBBBBBBBBBBBB...','..BBBBBBBBBBBBBBBB..','.BBBBBBBBBBBBBBBBBB.','.BBBWWWWWWWWWWWWBBB.','.BBWWWWWWWWWWWWWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWWWWWRRWWWWWWBB.','.BBWWWWWWRWWWWWWWBB.','.BBWWWWWRRRRWWWWWBB.','.BBBWWWWWWWWWWWWBBB.','..RRRRRRRRRRRRRRRR..','..BYYYYYYYYYYYYYBBB.','..BBBBBBBBBBBBBBBB..','.BBBBBBwwwwwBBBBBBB.','..BBBBBBBBBBBBBBBBB.','..BBBBBBBBBBBBBBb...','....BBBBbBBBBBb.....'],
                    walk2: ['...BBBBBBBBBBBBBB...','..BBBBBBBBBBBBBBBB..','.BBBBBBBBBBBBBBBBBB.','.BBBWWWWWWWWWWWWBBB.','.BBWWWWWWWWWWWWWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWWWWWRRWWWWWWBB.','.BBWWWWWWRWWWWWWWBB.','.BBWWWWWRRRRWWWWWBB.','.BBBWWWWWWWWWWWWBBB.','..RRRRRRRRRRRRRRRR..','..BYYYYYYYYYYYYYBBB.','..BBBBBBBBBBBBBBBB..','.BBBBBBwwwwwBBBBBBB.','..BBBBBBBBBBBBBBBBB.','...BBBBBBBBBBBBBb...','...bBBBb....BBBb....'],
                    sit: ['...BBBBBBBBBBBBBB...','..BBBBBBBBBBBBBBBB..','.BBBBBBBBBBBBBBBBBB.','.BBBWWWWWWWWWWWWBBB.','.BBWWWWWWWWWWWWWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWKKWWWWWWKKWWBB.','.BBWWWWWWRRWWWWWWBB.','.BBWWWWWWRWWWWWWWBB.','.BBWWWWWRRRRWWWWWBB.','.BBBWWWWWWWWWWWWBBB.','..RRRRRRRRRRRRRRRR..','..BYYYYYYYYYYYYYBBB.','.BBBBBBBBBBBBBBBBBB.','.BBBBBBwwwwwBBBBBBB.','.BBBBBBwwwwwBBBBBBB.','.BBBBBBBBBBBBBBBbb..','..bbbbbbbbbbbbbbb...'],
                    sleep: ['...BBBBBBBBBBBBBB...','..BBBBBBBBBBBBBBBB..','.BBBBBBBBBBBBBBBBBB.','.BBBWWWWWWWWWWWWBBB.','.BBWWWWWWWWWWWWWWBB.','.BBWWwwWWWWWWwwWWBB.','.BBWWwwWWWWWWwwWWBB.','.BBWWWWWWRRWWWWWWBB.','.BBWWWWWWRWWWWWWWBB.','.BBWWWWWrrrrwwwwwBB.','.BBBWWWWWWWWWWWWBBB.','..RRRRRRRRRRRRRRRR..','..BYYYYYYYYYYYYYBBB.','.BBBBBBBBBBBBBBBBBB.','.BBBBBBwwwwwBBBBBBB.','.BBBBBBBBBBBBBBBbb..','..bbbbbbbbbbbbbbb...'],
                    happy: ['...BBBBBBBBBBBBBB...','..BBBBBBBBBBBBBBBB..','.BBBBBBBBBBBBBBBBBB.','.BBBWWWWWWWWWWWWBBB.','.BBWWWWWWWWWWWWWWBB.','.BBWWwwWWWWWWwwWWBB.','.BBWWwwWWWWWWwwWWBB.','.BBWWWWWWRRWWWWWWBB.','.BBWWWWWWRWWWWWWWBB.','.BBWWWWWRRRRwwwwwBB.','.BBBWWWWwwwwwwwwBBB.','..RRRRRRRRRRRRRRRR..','..BYYYYYYYYYYYYYBBB.','..BBBBBBBBBBBBBBBB..','.BBBBBBwwwwwBBBBBBB.','..BBBBBBBBBBBBBBBBB.','..BBBBBBBBBBBBBBb...','...BBBBbBBBBBBBB....','....bBBb....bBBb....'],
                }
            },
            // You can add more pets here if desired
        };

        // Pet animation functions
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

        // ========== STOCK MANAGEMENT JS ==========
        let ADM_ITEMS = []; // Will be loaded from API
        let ADM_TYPE = 'all';
        let ADM_STATUS = 'all';
        const currentUser = <?php echo json_encode($username); ?>;

        // Cache key for sessionStorage
        const ITEMS_CACHE_KEY = 'admin_stock_items';
        const CACHE_TIMESTAMP_KEY = 'admin_stock_items_timestamp';
        const CACHE_TTL = 5 * 60 * 1000; // 5 minutes

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('collapsed');
            localStorage.setItem('sidebarCollapsed', document.getElementById('sidebar').classList.contains('collapsed'));
        }
        function loadSidebarState() {
            if (localStorage.getItem('sidebarCollapsed') === 'true')
                document.getElementById('sidebar').classList.add('collapsed');
        }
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
            const tbody = document.getElementById('adm-items-tbody');
            if (!ADM_ITEMS) {
                tbody.innerHTML = '<tr><td colspan="10" class="loading-row"><div class="loading-spinner"></div> Loading items...</td></tr>';
                return;
            }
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

            if (!filtered.length) { tbody.innerHTML = '<tr><td colspan="10" style="text-align:center; padding:30px;">No items found.</td></tr>'; return; }

            tbody.innerHTML = filtered.map(i => {
                const typeBadge = i.type === 'Supply' ? '<span class="badge-supply"><i class="fas fa-box-open"></i> Supply</span>' : '<span class="badge-equip"><i class="fas fa-tools"></i> Equipment</span>';
                let statusBadge = '';
                if (i.qty_on_hand == 0) statusBadge = '<span class="badge-oos">Out</span>';
                else if (i.qty_on_hand <= i.reorder_level) statusBadge = '<span class="badge-low">Low</span>';
                else statusBadge = '<span class="badge-ok">OK</span>';
                const price = parseFloat(i.price || 0).toFixed(2);
                const beginBal = parseInt(i.beginning_balance || 0);
                return `            <tr>
                    <td style="white-space:nowrap;"><code style="background:#f1f5f9; padding:2px 6px; border-radius:4px;">${escapeHtml(i.item_code)}</code></td>
                    <td><strong>${escapeHtml(i.name)}</strong>${i.description ? `<br><small style="color:#94a3b8;">${escapeHtml(i.description)}</small>` : ''}</td>
                    <td>${typeBadge}</td>
                    <td>${escapeHtml(i.category)}</td>
                    <td>₱ ${price}</td>
                    <td>${escapeHtml(i.unit)}</td>
                    <td style="text-align:center; font-weight:500; color:#64748b;">${beginBal}</td>
                    <td style="text-align:center; font-weight:600; color:${i.qty_on_hand==0?'#dc2626':(i.qty_on_hand<=i.reorder_level?'#ea580c':'#1E326D')};">${i.qty_on_hand}</td>
                    <td style="text-align:center;">${statusBadge}</td>
                    <td style="white-space:nowrap;">
                        <button class="act-btn act-in" title="Stock IN" onclick="admOpenTx('IN',${i.id})"><i class="fas fa-sign-in-alt"></i></button>
                        <button class="act-btn act-out" title="Stock OUT" onclick="admOpenTx('OUT',${i.id})"><i class="fas fa-sign-out-alt"></i></button>
                        <button class="act-btn act-ed" title="Edit" onclick="admOpenItem(${i.id})"><i class="fas fa-pencil-alt"></i></button>
                        <button class="act-btn act-del" title="Delete" onclick="admDeleteItem(${i.id},'${escapeHtml(i.name).replace(/'/g,"\\'")}')"><i class="fas fa-trash-alt"></i></button>
                    </td>
                </tr>`;
            }).join('');
        }

        // Load items with caching
        function loadItems() {
            const tbody = document.getElementById('adm-items-tbody');
            tbody.innerHTML = '<tr><td colspan="10" class="loading-row"><div class="loading-spinner"></div> Loading items...</td></tr>';

            // Try to load from cache
            const cached = sessionStorage.getItem(ITEMS_CACHE_KEY);
            const cachedTime = sessionStorage.getItem(CACHE_TIMESTAMP_KEY);
            if (cached && cachedTime && (Date.now() - parseInt(cachedTime) < CACHE_TTL)) {
                try {
                    ADM_ITEMS = JSON.parse(cached);
                    admRender();
                    return;
                } catch(e) { /* ignore */ }
            }

            // Fetch from API
            fetch('api_stock_items.php?action=list')
                .then(r => r.json())
                .then(data => {
                    if (data.success && data.data) {
                        ADM_ITEMS = data.data;
                        // Cache the data
                        sessionStorage.setItem(ITEMS_CACHE_KEY, JSON.stringify(ADM_ITEMS));
                        sessionStorage.setItem(CACHE_TIMESTAMP_KEY, Date.now().toString());
                        admRender();
                    } else {
                        tbody.innerHTML = '<tr><td colspan="10" style="text-align:center; padding:30px;">Failed to load items.</td></tr>';
                    }
                })
                .catch(err => {
                    console.error(err);
                    tbody.innerHTML = '<tr><td colspan="10" style="text-align:center; padding:30px;">Error loading items.</td></tr>';
                });
        }

        // Clear cache after modifications
        function clearItemsCache() {
            sessionStorage.removeItem(ITEMS_CACHE_KEY);
            sessionStorage.removeItem(CACHE_TIMESTAMP_KEY);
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
            const colCount = isAll ? 14 : 13;
            const tbody = document.getElementById(tbodyId);
            tbody.innerHTML = '<tr><td colspan="' + colCount + '" class="loading-row"><div class="loading-spinner"></div> Loading...</td></tr>';
            fetch(url).then(r=>r.json()).then(data => {
                const list = data.data || [];
                if (!list.length) { tbody.innerHTML = `<tr><td colspan="${colCount}" style="text-align:center; padding:30px;">No records.</td></tr>`; return; }
                tbody.innerHTML = list.map(t => {
                    const date = new Date(t.created_at).toLocaleString('en-PH',{month:'short',day:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'});
                    const typeBadge = t.type==='IN'?'<span class="badge-in">IN</span>':'<span class="badge-out">OUT</span>';
                    const qtyDisplay = t.type==='IN'?`<span style="color:#16a34a;font-weight:700;">+${t.qty}</span>`:`<span style="color:#dc2626;font-weight:700;">-${t.qty}</span>`;
                    const itemTypeBadge = t.item_type==='Supply'?'<span class="badge-supply">Supply</span>':'<span class="badge-equip">Equipment</span>';
                    const typeCol = isAll ? `    <td>${typeBadge}</td>` : '';
                    const price = parseFloat(t.price || 0).toFixed(2);
                    const prevStock = parseInt(t.previous_stock || 0);
                    const actualInv = parseInt(t.actual_inventory || 0);
                    let refDisplay = t.reference || '—';
                    if (refDisplay !== '—') {
                        const parts = refDisplay.split('-');
                        if (parts.length >= 4) refDisplay = parts[parts.length - 2] + '-' + parts[parts.length - 1];
                    }
                    const remarks = t.type === 'IN' ? `<span style="color:#16a34a;font-weight:600;">+${t.qty}</span>` : `<span style="color:#dc2626;font-weight:600;">-${t.qty}</span>`;
                    return `<tr>
                        <td style="white-space:nowrap;">${date}</td>
                        ${isAll ? `<td>${typeBadge}</td>` : ''}
                        <td><code style="background:#f1f5f9;padding:2px 6px;border-radius:4px;">${escapeHtml(t.item_code)}</code></td>
                        <td>${escapeHtml(t.item_name)}</td>
                        <td>${itemTypeBadge}</td>
                        <td style="text-align:center;">${qtyDisplay}</td>
                        <td style="text-align:right;">₱ ${price}</td>
                        <td style="text-align:center; color:#64748b;">${prevStock}</td>
                        <td style="text-align:center; font-weight:600; color:#1E326D;">${actualInv}</td>
                        <td>${escapeHtml(refDisplay)}</td>
                        <td>${escapeHtml(t.handled_by||'—')}</td>
                        <td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${escapeHtml(t.notes||'—')}</td>
                        <td style="text-align:center;">${remarks}</td>
                        <td style="text-align:center; white-space:nowrap;">
                            <button class="act-btn act-info" title="Print Receipt" onclick="printTransaction(${t.id})"><i class="fas fa-print"></i></button>
                            <button class="act-btn act-del" title="Delete" onclick="admDeleteTx(${t.id})"><i class="fas fa-trash-alt"></i></button>
                        </td>
                    </tr>`;
                }).join('');
            }).catch(() => { tbody.innerHTML = `<tr><td colspan="${colCount}" style="text-align:center;color:#dc2626;">Error loading data.</td></tr>`; });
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
            fetch(`api_stock_items.php?action=${action}`,{method,headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)})
                .then(r=>r.json()).then(data=>{ 
                    if(data.success){
                        closeModal('admItemModal');
                        clearItemsCache(); // Invalidate cache
                        loadItems(); // Reload items from server
                    } else {
                        alert(data.message||'Error saving item.');
                    }
                });
        }

        function admDeleteItem(id, name) {
            if (!confirm(`Delete "${name}" and all its transactions? This cannot be undone.`)) return;
            fetch('api_stock_items.php?action=delete', { method:'DELETE', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ id }) })
                .then(r=>r.json()).then(data=>{ 
                    if(data.success) {
                        clearItemsCache();
                        loadItems();
                    } else alert('Error: '+(data.message||'Unknown error'));
                })
                .catch(err=>alert('Delete failed: '+err.message));
        }

        function printTransaction(id) {
            window.open('api_stock_transactions.php?action=print&id='+id, '_blank', 'width=800,height=600');
        }

        function admDeleteTx(id) {
            if (!confirm('Delete this transaction? Stock quantity will be reversed.')) return;
            fetch('api_stock_transactions.php?action=delete', { method:'DELETE', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ id }) })
                .then(r=>r.json()).then(data=>{ 
                    if(data.success) {
                        clearItemsCache(); // Items quantities changed, invalidate cache
                        loadItems(); // Reload items to reflect new quantities
                        // Also reload transaction panels if they are active
                        if (document.getElementById('adm-panel-in').classList.contains('active')) admLoadTx('IN');
                        if (document.getElementById('adm-panel-out').classList.contains('active')) admLoadTx('OUT');
                        if (document.getElementById('adm-panel-history').classList.contains('active')) admLoadTx('ALL');
                    } else alert('Error: '+(data.message||'Unknown error'));
                })
                .catch(err=>alert('Delete failed: '+err.message));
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
            fetch('api_stock_transactions.php?action=add',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({item_id:itemId,type,qty,reference:ref,handled_by:by,notes})})
                .then(r=>r.json()).then(data=>{ 
                    if(data.success){
                        closeModal('admTxModal');
                        clearItemsCache(); // Invalidate items cache
                        loadItems(); // Reload items
                        // Refresh transaction panels if active
                        if (document.getElementById('adm-panel-in').classList.contains('active')) admLoadTx('IN');
                        if (document.getElementById('adm-panel-out').classList.contains('active')) admLoadTx('OUT');
                        if (document.getElementById('adm-panel-history').classList.contains('active')) admLoadTx('ALL');
                    } else {
                        alert(data.message||'Error recording transaction.');
                    }
                });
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
            pw.document.write(`<html><head><title>${title}</title><style>body{font-family:Arial,sans-serif;margin:20px;}h2{color:#1E326D;}table{border-collapse:collapse;width:100%;}th{background:#f2f2f2;padding:8px;text-align:left;}td{padding:6px;border-bottom:1px solid #ddd;}</style></head><body><h2>${title}</h2>${clone.outerHTML}<p><em>Generated on ${new Date().toLocaleString()}</em></p></body></html>`);
            pw.document.close(); pw.focus(); pw.print();
        }

        function exportTableToPDF(type) { if(type==='items') printTable('items-table','Stock Items List'); else alert('PDF export for this panel coming soon.'); }
        function exportTransactionToPDF(panel) { let tid=panel==='IN'?'in-table':(panel==='OUT'?'out-table':'history-table'); let title=panel==='IN'?'Stock IN Records':(panel==='OUT'?'Stock OUT Records':'All Stock Transactions'); printTable(tid,title); }

        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        // Initialise
        window.addEventListener('load', () => {
            createSakuraLeaves();
            buildSelector();
            setBehavior('idle');
            loadItems();      // Load items via AJAX with caching
            admLoadTx('IN');
            admLoadTx('OUT');
            loadSidebarState();
        });
    </script>
</body>
</html>