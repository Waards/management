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

$currentDateTime = date('M d, Y, h:i:s A');
$currentPage = basename($_SERVER['PHP_SELF']);

// Fetch applicants where any stage is rejected/failed
$stmt = $pdo->query("
    SELECT * FROM applicants 
    WHERE (status_screening = 'Reject' 
       OR status_initial_interview = 'Reject' 
       OR status_final_interview = 'Reject' 
       OR status_requirement = 'Failed' 
       OR status_orientation = 'Failed')
      AND deleted_at IS NULL
    ORDER BY created_at DESC
");
$applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Unqualified - CIANAN HR</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <style>
        /* All existing styles (unchanged) */
        :root {
            --navy: #0E162A;
            --navy-dark: #0A0F1E;
            --gold: #FFD103;
            --bg: #f8f9fc;
        }

        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:var(--bg); overflow-x:hidden; font-family:'Barlow',sans-serif; }
        #system-container { display:flex; min-height:100vh; }

        .sidebar {
            width:260px; background:var(--navy-dark); color:white;
            display:flex; flex-direction:column; padding:20px 0;
            box-shadow:3px 0 18px rgba(0,0,0,.18);
            transition:width .3s; overflow:hidden; white-space:nowrap;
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
        .nav-item {
            display:flex; align-items:center; gap:12px;
            padding:13px 22px; color:#c8d4ec;
            text-decoration:none; transition:all .25s;
            font-size:14.5px; border-left:3px solid transparent;
        }
        .sidebar.collapsed .nav-item { padding:13px 0; justify-content:center; gap:0; }
        .sidebar.collapsed .nav-item i { font-size:19px; margin:0; }
        .sidebar.collapsed .nav-item span { display:none; }
        .nav-item i { width:20px; font-size:15px; text-align:center; flex-shrink:0; }
        .nav-item:hover { background:rgba(255,255,255,.08); color:#fff; border-left-color:#fff; }
        .nav-item.active { background:rgba(255,255,255,.12); color:#fff; border-left-color:#fff; }
        .nav-item:last-child { margin-top:auto; border-top:1px solid rgba(255,255,255,.07); }

        .main-content { flex:1; display:flex; flex-direction:column; overflow:hidden; }
        header {
            background:white; padding:14px 28px;
            display:flex; justify-content:space-between; align-items:center;
            box-shadow:0 1px 3px rgba(30,50,109,.08);
            border-bottom:1px solid #e3e8f0;
        }
        .header-left { display:flex; align-items:center; gap:14px; }
        #sidebar-toggle { background:none; border:none; font-size:19px; color:var(--navy); cursor:pointer; padding:6px 10px; border-radius:8px; transition:.2s; }
        #sidebar-toggle:hover { background:#eef1f7; }
        #module-title { font-family:'Barlow Condensed',sans-serif; font-size:1.4rem; font-weight:700; color:var(--navy); letter-spacing:.3px; }
        #current-time { font-size:.88rem; color:var(--navy); font-weight:600; background:var(--bg); padding:8px 18px; border-radius:30px; border:1px solid #e3e8f0; }

        .content-area { padding:28px; overflow-y:auto; flex:1; }

        .table-responsive {
            background:white; border-radius:12px; padding:20px;
            box-shadow:0 1px 3px rgba(0,0,0,.08);
            border:1px solid #e3e8f0;
            overflow-x:auto;
        }
        .unqualified-table {
            width:100%;
            border-collapse:collapse;
            min-width:800px;
        }
        .unqualified-table th {
            text-align:left;
            padding:12px 10px;
            font-size:.8rem;
            font-weight:600;
            color:var(--navy);
            background:#f8fafc;
        }
        .unqualified-table td {
            padding:12px 10px;
            border-bottom:1px solid #e2e8f0;
            vertical-align:middle;
            font-size:.85rem;
        }
        .unqualified-table tr:hover td {
            background:#f8fafc;
        }
        .unqualified-table tr:last-child td {
            border-bottom:none;
        }

        .applicant-name {
            font-weight:600;
            color:var(--navy);
        }
        .applicant-position {
            font-size:.78rem;
            color:#64748b;
            margin-top:2px;
        }

        .action-icon {
            color:#94a3b8;
            font-size:.95rem;
            transition:.2s;
            cursor:pointer;
            background:none;
            border:none;
            padding:8px;
            border-radius:6px;
        }
        .action-icon:hover { background:#f1f5f9; color:var(--navy); }
        .action-icon.view:hover { color:#3b82f6; background:#eff6ff; }
        .action-icon.restore:hover { color:#16a34a; background:#f0fdf4; }
        .action-icon.delete:hover { color:#dc2626; background:#fee2e2; }
        .action-icon.lock-toggle:hover { color:#f97316; }

        .action-icon.disabled {
            opacity:0.4;
            pointer-events:none;
            cursor:not-allowed;
        }

        .cv-link {
            color:#3b82f6;
            font-size:1.1rem;
            transition:color .2s;
        }
        .cv-link:hover { color:var(--gold); }

        .lock-badge {
            display:inline-block;
            background:#e2e8f0;
            color:#334155;
            padding:2px 8px;
            border-radius:6px;
            font-size:.7rem;
            font-weight:600;
            margin-left:8px;
        }

        /* Modal */
        .modal-overlay {
            display:none;
            position:fixed;
            top:0; left:0;
            width:100%; height:100%;
            background:rgba(0,0,0,.5);
            justify-content:center;
            align-items:center;
            z-index:1000;
            animation:fadeIn .2s;
        }
        .modal-overlay.show { display:flex; }
        
        .modal-box {
            background:white;
            border-radius:12px;
            width:90%;
            max-width:600px;
            padding:0;
            box-shadow:0 20px 40px rgba(0,0,0,.2);
            max-height:90vh;
            overflow-y:auto;
            animation:slideUp .3s cubic-bezier(0.34,1.56,0.64,1);
        }

        .modal-header {
            display:flex;
            justify-content:space-between;
            align-items:center;
            padding:20px 24px;
            border-bottom:1px solid #e2e8f0;
            background:#f8fafc;
        }
        .modal-header h3 { 
            color:var(--navy); 
            margin:0; 
            font-family:'Barlow Condensed',sans-serif; 
            font-size:1.3rem;
            font-weight:700;
        }
        .modal-close {
            background:none;
            border:none;
            font-size:1.3rem;
            color:#94a3b8;
            cursor:pointer;
            padding:4px 8px;
            border-radius:6px;
            transition:.2s;
        }
        .modal-close:hover { background:#e2e8f0; color:var(--navy); }

        .modal-body {
            padding:24px;
        }

        .applicant-info {
            background:#f8fafc;
            padding:16px;
            border-radius:8px;
            margin-bottom:20px;
        }
        .applicant-info-row {
            display:flex;
            justify-content:space-between;
            margin-bottom:8px;
        }
        .applicant-info-row:last-child { margin-bottom:0; }
        .info-label {
            font-size:.75rem;
            color:#64748b;
            font-weight:600;
            text-transform:uppercase;
            letter-spacing:.5px;
        }
        .info-value {
            font-size:.9rem;
            color:var(--navy);
            font-weight:600;
        }

        .stages-title {
            font-family:'Barlow Condensed',sans-serif;
            font-size:1.1rem;
            font-weight:700;
            color:var(--navy);
            margin-bottom:16px;
            padding-bottom:8px;
            border-bottom:2px solid #e2e8f0;
        }

        .stage-item {
            display:flex;
            align-items:center;
            justify-content:space-between;
            padding:14px;
            margin-bottom:10px;
            border-radius:8px;
            border:2px solid #e2e8f0;
            transition:.2s;
        }
        .stage-item:last-child { margin-bottom:0; }

        .stage-item.passed {
            background:#f0fdf4;
            border-color:#bbf7d0;
        }
        .stage-item.failed {
            background:#fee2e2;
            border-color:#fecaca;
        }
        .stage-item.not-started {
            background:#f8fafc;
            border-color:#e2e8f0;
        }

        .stage-left {
            display:flex;
            align-items:center;
            gap:12px;
        }

        .stage-icon {
            width:36px;
            height:36px;
            border-radius:8px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:1rem;
        }
        .stage-item.passed .stage-icon {
            background:#dcfce7;
            color:#166534;
        }
        .stage-item.failed .stage-icon {
            background:#fee2e2;
            color:#991b1b;
        }
        .stage-item.not-started .stage-icon {
            background:#e2e8f0;
            color:#64748b;
        }

        .stage-name {
            font-weight:600;
            font-size:.9rem;
            color:var(--navy);
        }

        .stage-badge {
            padding:4px 12px;
            border-radius:6px;
            font-size:.75rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:.5px;
        }
        .stage-badge.passed {
            background:#dcfce7;
            color:#166534;
        }
        .stage-badge.failed {
            background:#fee2e2;
            color:#991b1b;
        }
        .stage-badge.not-started {
            background:#e2e8f0;
            color:#64748b;
        }

        .reject-reason {
            margin-top:8px;
            font-size:.75rem;
            color:#dc2626;
            background:#fef2f2;
            padding:4px 8px;
            border-radius:4px;
            display:inline-block;
        }

        @keyframes fadeIn { from{opacity:0} to{opacity:1} }
        @keyframes slideUp { from{opacity:0;transform:translateY(30px)} to{opacity:1;transform:translateY(0)} }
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
                <i class="fas <?php echo ($role === 'super_admin' ? 'fa-crown' : 'fa-user'); ?>"></i>
                <span class="chip-text"><?php echo strtoupper($role); ?></span>
            </span>
            <div class="username"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
        </div>

        <?php if ($role === 'super_admin'): ?>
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
                <h2 id="module-title">Manage Unqualified</h2>
            </div>
            <div id="current-time"><?php echo $currentDateTime; ?></div>
        </header>

        <div class="content-area">
            <div class="table-responsive">
                <table class="unqualified-table">
                    <thead>
                        <tr>
                            <th>Applicant</th>
                            <th>Application Date</th>
                            <th>Position</th>
                            <th>CV</th>
                            <th>Actions</th>
                        </thead>
                    <tbody>
                        <?php foreach ($applicants as $app): 
                            $appDate = date('M d, Y', strtotime($app['created_at']));
                        ?>
                        <tr data-id="<?php echo $app['id']; ?>" 
                            data-locked="<?php echo $app['locked'] ?? 0; ?>"
                            data-name="<?php echo htmlspecialchars($app['name']); ?>"
                            data-position="<?php echo htmlspecialchars($app['position']); ?>"
                            data-app-date="<?php echo $appDate; ?>"
                            data-screening="<?php echo htmlspecialchars($app['status_screening'] ?? 'Not Started'); ?>"
                            data-screening-reason="<?php echo htmlspecialchars($app['screening_reject_reason'] ?? ''); ?>"
                            data-initial="<?php echo htmlspecialchars($app['status_initial_interview'] ?? 'Not Started'); ?>"
                            data-initial-reason="<?php echo htmlspecialchars($app['initial_reject_reason'] ?? ''); ?>"
                            data-final="<?php echo htmlspecialchars($app['status_final_interview'] ?? 'Not Started'); ?>"
                            data-final-reason="<?php echo htmlspecialchars($app['final_reject_reason'] ?? ''); ?>"
                            data-requirement="<?php echo htmlspecialchars($app['status_requirement'] ?? 'Not Started'); ?>"
                            data-orientation="<?php echo htmlspecialchars($app['status_orientation'] ?? 'Not Started'); ?>">
                            <td>
                                <div class="applicant-name">
                                    <?php echo htmlspecialchars($app['name']); ?>
                                    <?php if ($app['locked']): ?>
                                        <span class="lock-badge"><i class="fas fa-lock"></i> Locked</span>
                                    <?php endif; ?>
                                </div>
                                <div class="applicant-position"><?php echo htmlspecialchars($app['position']); ?></div>
                             </td>
                            <td><?php echo $appDate; ?></td>
                            <td><?php echo htmlspecialchars($app['position']); ?></td>
                            <td>
                                <?php if ($app['resume_path']): ?>
                                    <a href="<?php echo htmlspecialchars($app['resume_path']); ?>" target="_blank" class="cv-link" title="View CV">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                <?php else: ?>
                                    <span style="color:#cbd5e0;">—</span>
                                <?php endif; ?>
                             </td>
                            <td>
                                <button class="action-icon view" onclick="viewApplicant(<?php echo $app['id']; ?>)" title="View Failed Stages">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="action-icon lock-toggle" onclick="toggleLock(<?php echo $app['id']; ?>)" title="<?php echo $app['locked'] ? 'Unlock' : 'Lock'; ?>">
                                    <i class="fas <?php echo $app['locked'] ? 'fa-lock' : 'fa-lock-open'; ?>"></i>
                                </button>
                                <button class="action-icon restore <?php echo $app['locked'] ? 'disabled' : ''; ?>" 
                                        onclick="restoreApplicant(<?php echo $app['id']; ?>)" 
                                        title="<?php echo $app['locked'] ? 'Locked – cannot restore' : 'Restore to active'; ?>"
                                        <?php echo $app['locked'] ? 'disabled' : ''; ?>>
                                    <i class="fas fa-undo-alt"></i>
                                </button>
                                <button class="action-icon delete <?php echo $app['locked'] ? 'disabled' : ''; ?>" 
                                        onclick="deleteApplicant(<?php echo $app['id']; ?>)" 
                                        title="<?php echo $app['locked'] ? 'Locked – cannot delete' : 'Soft Delete'; ?>"
                                        <?php echo $app['locked'] ? 'disabled' : ''; ?>>
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                             </td>
                         </tr>
                        <?php endforeach; ?>
                        <?php if (empty($applicants)): ?>
                        <tr><td colspan="5" style="text-align:center; padding:40px; color:#94a3b8;">No unqualified applicants.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- View Modal -->
<div class="modal-overlay" id="viewModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3><i class="fas fa-user-xmark"></i> Application Status Details</h3>
            <button class="modal-close" onclick="closeViewModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div class="applicant-info">
                <div class="applicant-info-row">
                    <span class="info-label">Applicant Name</span>
                    <span class="info-value" id="modal-name">—</span>
                </div>
                <div class="applicant-info-row">
                    <span class="info-label">Position Applied</span>
                    <span class="info-value" id="modal-position">—</span>
                </div>
                <div class="applicant-info-row">
                    <span class="info-label">Application Date</span>
                    <span class="info-value" id="modal-date">—</span>
                </div>
            </div>

            <div class="stages-title">Application Stages</div>
            <div id="stages-container"></div>
        </div>
    </div>
</div>

<script>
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

    function viewApplicant(applicantId) {
        const row = document.querySelector(`tr[data-id="${applicantId}"]`);
        
        document.getElementById('modal-name').textContent = row.dataset.name;
        document.getElementById('modal-position').textContent = row.dataset.position;
        document.getElementById('modal-date').textContent = row.dataset.appDate;

        const stages = [
            { 
                name: 'Screening', 
                icon: 'fa-clipboard-check', 
                status: row.dataset.screening,
                reason: row.dataset.screeningReason
            },
            { 
                name: 'Initial Interview', 
                icon: 'fa-user-tie', 
                status: row.dataset.initial,
                reason: row.dataset.initialReason
            },
            { 
                name: 'Final Interview', 
                icon: 'fa-handshake', 
                status: row.dataset.final,
                reason: row.dataset.finalReason
            },
            { 
                name: 'Requirements', 
                icon: 'fa-file-alt', 
                status: row.dataset.requirement,
                reason: null
            },
            { 
                name: 'Orientation', 
                icon: 'fa-graduation-cap', 
                status: row.dataset.orientation,
                reason: null
            }
        ];

        const container = document.getElementById('stages-container');
        container.innerHTML = '';

        stages.forEach(stage => {
            const isFailed = (stage.status === 'Reject' || stage.status === 'Failed');
            const statusClass = (stage.status === 'Done' || stage.status === 'Proceed') ? 'passed' : 
                               isFailed ? 'failed' : 'not-started';
            
            let statusText = stage.status === 'Done' ? 'Passed' : 
                            stage.status === 'Proceed' ? 'Proceed' :
                            stage.status === 'Reject' ? 'Rejected' :
                            stage.status === 'Failed' ? 'Failed' : 'Not Started';

            let reasonHtml = '';
            if (isFailed && stage.reason) {
                reasonHtml = `<div class="reject-reason"><i class="fas fa-comment"></i> Reason: ${stage.reason}</div>`;
            }

            const stageHtml = `
                <div class="stage-item ${statusClass}">
                    <div class="stage-left">
                        <div class="stage-icon">
                            <i class="fas ${stage.icon}"></i>
                        </div>
                        <div class="stage-name">${stage.name}</div>
                    </div>
                    <div style="text-align:right;">
                        <span class="stage-badge ${statusClass}">${statusText}</span>
                        ${reasonHtml}
                    </div>
                </div>
            `;
            container.innerHTML += stageHtml;
        });

        document.getElementById('viewModal').classList.add('show');
    }

    function closeViewModal() {
        document.getElementById('viewModal').classList.remove('show');
    }

    // Close modal on outside click
    document.getElementById('viewModal').addEventListener('click', function(e) {
        if (e.target === this) closeViewModal();
    });

    function toggleLock(applicantId) {
        fetch('api_applicants.php?action=toggleLock', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: applicantId })
        })
        .then(res => {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(data => {
            if (data.success) {
                const row = document.querySelector(`tr[data-id="${applicantId}"]`);
                const lockIcon = row.querySelector('.lock-toggle i');
                const restoreBtn = row.querySelector('.restore');
                const deleteBtn = row.querySelector('.delete');
                const nameCell = row.querySelector('.applicant-name');

                if (data.locked) {
                    lockIcon.className = 'fas fa-lock';
                    restoreBtn.classList.add('disabled');
                    deleteBtn.classList.add('disabled');
                    restoreBtn.disabled = true;
                    deleteBtn.disabled = true;
                    restoreBtn.title = 'Locked – cannot restore';
                    deleteBtn.title = 'Locked – cannot delete';
                    if (!nameCell.querySelector('.lock-badge')) {
                        nameCell.innerHTML += ' <span class="lock-badge"><i class="fas fa-lock"></i> Locked</span>';
                    }
                } else {
                    lockIcon.className = 'fas fa-lock-open';
                    restoreBtn.classList.remove('disabled');
                    deleteBtn.classList.remove('disabled');
                    restoreBtn.disabled = false;
                    deleteBtn.disabled = false;
                    restoreBtn.title = 'Restore to active';
                    deleteBtn.title = 'Soft Delete';
                    const badge = nameCell.querySelector('.lock-badge');
                    if (badge) badge.remove();
                }
                row.dataset.locked = data.locked ? '1' : '0';
            } else {
                alert('Failed to toggle lock: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => {
            console.error('toggleLock error:', err);
            alert('Network error toggling lock.');
        });
    }

    function restoreApplicant(applicantId) {
        const row = document.querySelector(`tr[data-id="${applicantId}"]`);
        if (row.dataset.locked === '1') {
            alert('This applicant is locked and cannot be restored.');
            return;
        }
        if (confirm('Restore this applicant to active? All stages will be reset to Not Started.')) {
            fetch('api_unqualified.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'restore', id: applicantId })
            })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                if (data.success) {
                    row.remove();
                } else {
                    alert('Failed to restore: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(err => {
                console.error('restoreApplicant error:', err);
                alert('Network error restoring applicant.');
            });
        }
    }

    function deleteApplicant(applicantId) {
        const row = document.querySelector(`tr[data-id="${applicantId}"]`);
        if (row.dataset.locked === '1') {
            alert('This applicant is locked and cannot be deleted.');
            return;
        }
        if (confirm('Are you sure you want to soft delete this applicant? It will be hidden from all lists.')) {
            fetch('api_unqualified.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id: applicantId })
            })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                if (data.success) {
                    row.remove();
                } else {
                    alert('Failed to delete: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(err => {
                console.error('deleteApplicant error:', err);
                alert('Network error deleting applicant.');
            });
        }
    }
</script>
</body>
</html>