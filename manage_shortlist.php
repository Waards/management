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

// Fetch applicants where no stage is Failed, not deployed, not locked, not soft-deleted
$stmt = $pdo->query("
    SELECT * FROM applicants 
    WHERE status_screening != 'Failed'
      AND status_initial_interview != 'Failed'
      AND status_final_interview != 'Failed'
      AND status_requirement != 'Failed'
      AND status_orientation != 'Failed'
      AND (deployed IS NULL OR deployed = 0)
      AND (locked IS NULL OR locked = 0)
      AND deleted_at IS NULL
    ORDER BY created_at DESC
");
$all = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Shortlist = progress between 50% and 60%
$shortlisted = array_filter($all, function($app) {
    $stages = [
        $app['status_screening'],
        $app['status_initial_interview'],
        $app['status_final_interview'],
        $app['status_requirement'],
        $app['status_orientation']
    ];
    $doneCount = count(array_filter($stages, fn($s) => $s === 'Done'));
    $percent = ($doneCount / 5) * 100;
    return $percent >= 50 && $percent <= 60;
});

// Helper for default status
function st($val) { return $val ?: 'Not Started'; }
function scls($s) { return 'status-' . strtolower(str_replace(' ', '-', $s)); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Short List - CIANAN HR</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link rel="icon" type="image/x-icon" href="favicon.png">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif; }
        body { background:#f5f7fa; overflow-x:hidden; }
        #system-container { display:flex; min-height:100vh; }

        /* ── SIDEBAR (modern dark blue) ── */
        .sidebar {
            width:260px;
            background:#0f172a;
            color:white;
            display:flex;
            flex-direction:column;
            padding:20px 0;
            box-shadow:4px 0 10px rgba(0,0,0,0.05);
            transition:width .3s;
            overflow:hidden;
            white-space:nowrap;
        }
        .sidebar.collapsed { width:70px; }
        .logo-container { text-align:center; margin-bottom:20px; padding:0 20px; }
        .sidebar.collapsed .logo-container { padding:0; }
        .logo-full { max-width:150px; height:auto; filter:drop-shadow(0 0 4px rgba(255,255,255,.3)); border:1px solid rgba(255,255,255,.2); border-radius:4px; padding:5px; background:rgba(0,0,0,.2); display:block; margin:0 auto; }
        .logo-mini { max-width:40px; height:auto; display:none; margin:0 auto; }
        .sidebar.collapsed .logo-full { display:none; }
        .sidebar.collapsed .logo-mini { display:block; }

        .user-info { text-align:center; padding:0 20px 15px; border-bottom:1px solid #334155; }
        .sidebar.collapsed .user-info { padding:0 5px 15px; }
        .admin-chip {
            background:#fbbf24;
            color:#0f172a;
            padding:3px 12px;
            border-radius:20px;
            font-size:.8rem;
            font-weight:700;
            display:inline-flex;
            align-items:center;
            gap:5px;
        }
        .sidebar.collapsed .admin-chip .chip-text,
        .sidebar.collapsed .username { display:none; }
        .sidebar.collapsed .admin-chip { padding:5px; justify-content:center; }
        .username { font-size:.75rem; color:#94a3b8; margin-top:5px; }

        .nav-item {
            display:flex;
            align-items:center;
            gap:12px;
            padding:14px 24px;
            color:#cbd5e1;
            text-decoration:none;
            transition:all .3s;
            font-size:15px;
            border-left:4px solid transparent;
        }
        .sidebar.collapsed .nav-item {
            padding:14px 0;
            justify-content:center;
            gap:0;
        }
        .sidebar.collapsed .nav-item i { font-size:20px; margin:0; }
        .sidebar.collapsed .nav-item span { display:none; }
        .nav-item i { width:20px; font-size:16px; text-align:center; }
        .nav-item:hover {
            background:rgba(255,255,255,.08);
            color:#fff;
            border-left-color:#fff;
        }
        .nav-item.active {
            background:rgba(255,255,255,.12);
            color:#fff;
            border-left-color:#fff;
        }
        .nav-item:last-child { margin-top:auto; border-top:1px solid #334155; }

        .main-content { flex:1; display:flex; flex-direction:column; overflow:hidden; }
        header { background:white; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 10px rgba(0,0,0,.05); }
        .header-left { display:flex; align-items:center; gap:15px; }
        #sidebar-toggle { background:none; border:none; font-size:20px; color:#1E326D; cursor:pointer; padding:5px 10px; border-radius:5px; }
        #sidebar-toggle:hover { background:#f0f2f5; }
        #module-title { font-size:1.3rem; font-weight:600; color:#1E326D; }
        #current-time { font-size:1rem; color:#1E326D; font-weight:500; background:#f0f2f5; padding:8px 16px; border-radius:30px; }
        .content-area { padding:30px; overflow-y:auto; flex:1; }

        /* Shortlist Table – card style */
        .table-responsive {
            background:white;
            border-radius:24px;
            padding:20px;
            box-shadow:0 12px 30px rgba(0,0,0,0.05);
            overflow-x:auto;
        }
        .shortlist-table {
            width:100%;
            border-collapse:collapse;
            min-width:800px;
        }
        .shortlist-table th {
            text-align:left;
            padding:16px 12px;
            font-size:0.8rem;
            font-weight:600;
            color:#64748b;
            text-transform:uppercase;
            letter-spacing:0.5px;
            border-bottom:2px solid #e2e8f0;
        }
        .shortlist-table td {
            padding:16px 12px;
            border-bottom:1px solid #edf2f7;
            vertical-align:middle;
            font-size:0.9rem;
        }
        .shortlist-table tr:hover td {
            background:#fafdff;
        }

        .applicant-name {
            font-weight:600;
            color:#0f172a;
        }
        .applicant-position {
            font-size:0.8rem;
            color:#64748b;
            margin-top:2px;
        }

        /* Progress bar – updated gradient to navy → gold */
        .progress-wrap {
            min-width:100px;
        }
        .progress-percent {
            font-size:0.75rem;
            font-weight:600;
            color:#1E326D; /* navy */
            margin-bottom:4px;
        }
        .progress-bg {
            background:#e2e8f0;
            height:6px;
            border-radius:10px;
            overflow:hidden;
        }
        .progress-fill {
            height:100%;
            background:linear-gradient(90deg, #1E326D, #FFD103);
            border-radius:10px;
            width:0%;
        }

        /* Status badges (small version) */
        .status-badge {
            display:inline-block;
            padding:3px 10px;
            border-radius:30px;
            font-size:0.7rem;
            font-weight:600;
            min-width:80px;
            text-align:center;
            background:#e2e8f0;
            color:#334155;
        }
        .status-badge[data-status="Not Started"] { background:#f0f0f0; color:#444; }
        .status-badge[data-status="In Progress"] { background:#ffd966; color:#1E326D; }
        .status-badge[data-status="Done"]        { background:#c6efce; color:#2e7d32; }
        .status-badge[data-status="Failed"]      { background:#ffcdd2; color:#b71c1c; }

        /* Action icons – hover gold */
        .action-icon {
            color:#94a3b8;
            font-size:1rem;
            transition:0.2s;
            cursor:pointer;
            background:none;
            border:none;
            padding:4px;
        }
        .action-icon:hover { color:#FFD103; }

        /* Modal styles */
        .modal-overlay {
            display:none;
            position:fixed;
            inset:0;
            background:rgba(0,0,0,0.5);
            justify-content:center;
            align-items:center;
            z-index:1000;
        }
        .modal-box {
            background:white;
            border-radius:28px;
            width:90%;
            max-width:550px;
            padding:30px;
            box-shadow:0 30px 60px rgba(0,0,0,0.3);
            max-height:90vh;
            overflow-y:auto;
        }
        .modal-header {
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:24px;
        }
        .modal-header h3 { color:#0f172a; font-size:1.3rem; }
        .modal-header i { cursor:pointer; color:#94a3b8; font-size:1.2rem; }
        .detail-row {
            display:flex;
            margin-bottom:12px;
            border-bottom:1px solid #eee;
            padding-bottom:8px;
        }
        .detail-label {
            font-weight:600;
            width:130px;
            color:#334155;
        }
        .detail-value {
            flex:1;
            color:#1e293b;
        }
        .progress-container {
            width:100%;
            background:#e2e8f0;
            border-radius:20px;
            height:10px;
            overflow:hidden;
            margin:15px 0;
        }
        .progress-bar {
            height:100%;
            background:linear-gradient(90deg, #1E326D, #FFD103);
            border-radius:20px;
        }
        .modal-footer {
            display:flex;
            justify-content:flex-end;
            gap:10px;
            margin-top:20px;
        }
        .btn {
            padding:10px 20px;
            border:none;
            border-radius:40px;
            font-weight:600;
            cursor:pointer;
            transition:0.2s;
            font-size:0.85rem;
        }
        .btn-blue {
            background:#1E326D;
            color:white;
        }
        .btn-blue:hover {
            background:#FFD103;
            color:#1E326D;
        }
        .btn-outline {
            background:transparent;
            border:1px solid #1E326D;
            color:#1E326D;
        }
        .btn-outline:hover {
            background:#1E326D;
            color:white;
        }

        .cv-link {
            color:#1E326D;
            font-size:1.2rem;
            transition:color 0.2s;
        }
        .cv-link:hover {
            color:#FFD103;
        }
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
                <i class="fas <?php echo ($role==='super_admin'?'fa-crown':'fa-user'); ?>"></i>
                <span class="chip-text"><?php echo strtoupper($role); ?></span>
            </span>
            <div class="username"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
        </div>
        <?php if ($role==='super_admin'): ?>
        <a class="nav-item" href="super_admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> <span>Super Admin Dashboard</span></a>
        <?php endif; ?>
        <a class="nav-item" href="hr_dashboard.php"><i class="fas fa-chart-pie"></i> <span>HR Dashboard</span></a>
        <a class="nav-item" href="recruitment.php"><i class="fas fa-columns"></i> <span>Recruitment Board</span></a>
        <a class="nav-item" href="manage_applicants.php"><i class="fas fa-users"></i> <span>Manage Applicants</span></a>
        <a class="nav-item" href="manage_deployment.php"><i class="fas fa-briefcase"></i> <span>Manage Deployment</span></a>
        <a class="nav-item" href="manage_unqualified.php"><i class="fas fa-user-xmark"></i> <span>Manage Unqualified</span></a>
        <a class="nav-item active" href="manage_shortlist.php"><i class="fas fa-user-check"></i> <span>Manage Short List</span></a>
        <a class="nav-item" href="profile.php"><i class="fas fa-user-cog"></i> <span>Profile</span></a>
        <a class="nav-item" href="activity_log.php"><i class="fas fa-history"></i> <span>Activity Log</span></a>
        <a class="nav-item" style="margin-top:auto;" href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <header>
            <div class="header-left">
                <button id="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <h2 id="module-title">Manage Short List</h2>
            </div>
            <div id="current-time"><?php echo $currentDateTime; ?></div>
        </header>

        <div class="content-area">
            <div class="table-responsive">
                <table class="shortlist-table">
                    <thead>
                        <tr>
                            <th>Applicant</th>
                            <th>Position</th>
                            <th>Application Date</th>
                            <th>Progress</th>
                            <th>CV</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($shortlisted as $app): 
                            $stages = [
                                $app['status_screening'],
                                $app['status_initial_interview'],
                                $app['status_final_interview'],
                                $app['status_requirement'],
                                $app['status_orientation']
                            ];
                            $doneCount = count(array_filter($stages, fn($s) => $s === 'Done'));
                            $percent = round(($doneCount / 5) * 100);
                            $appDate = date('M d, Y', strtotime($app['created_at']));
                        ?>
                        <tr data-id="<?php echo $app['id']; ?>">
                            <td>
                                <div class="applicant-name"><?php echo htmlspecialchars($app['name']); ?></div>
                                <div class="applicant-position"><?php echo htmlspecialchars($app['position']); ?></div>
                            </td>
                            <td><?php echo htmlspecialchars($app['position']); ?></td>
                            <td><?php echo $appDate; ?></td>
                            <td>
                                <div class="progress-wrap">
                                    <div class="progress-percent"><?php echo $percent; ?>%</div>
                                    <div class="progress-bg">
                                        <div class="progress-fill" style="width: <?php echo $percent; ?>%;"></div>
                                    </div>
                                </div>
                            </td>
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
                                <button class="action-icon" onclick="viewDetails(<?php echo $app['id']; ?>)" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($shortlisted)): ?>
                        <tr><td colspan="6" style="text-align:center; padding:40px; color:#94a3b8;">No candidates in short list.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Details Modal -->
<div class="modal-overlay" id="detailsModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Applicant Details</h3>
            <i class="fas fa-times" onclick="closeModal('detailsModal')"></i>
        </div>
        <div class="modal-body" id="detailsContent">
            <!-- Content loaded via AJAX -->
            <div style="text-align:center; color:#94a3b8;">Loading...</div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-blue" onclick="closeModal('detailsModal')">Close</button>
        </div>
    </div>
</div>

<script>
    // Sidebar toggle
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('collapsed');
        localStorage.setItem('sidebarCollapsed', document.getElementById('sidebar').classList.contains('collapsed'));
    }
    (function() {
        if (localStorage.getItem('sidebarCollapsed') === 'true')
            document.getElementById('sidebar').classList.add('collapsed');
    })();

    // Clock
    function updateTime() {
        document.getElementById('current-time').innerText = new Date().toLocaleString('en-US', {
            timeZone:'Asia/Manila', hour12:true, month:'short', day:'numeric',
            year:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit'
        });
    }
    setInterval(updateTime, 1000); updateTime();

    // Modal helpers
    function openModal(id) { document.getElementById(id).style.display = 'flex'; }
    function closeModal(id) { document.getElementById(id).style.display = 'none'; }

    // View details via API
    function viewDetails(applicantId) {
        const modalBody = document.getElementById('detailsContent');
        modalBody.innerHTML = '<div style="text-align:center; color:#94a3b8;">Loading...</div>';
        openModal('detailsModal');

        fetch('api_applicants.php?action=get&id=' + applicantId)
            .then(res => res.json())
            .then(applicant => {
                if (!applicant || applicant.error) {
                    modalBody.innerHTML = '<div style="color:#b91c1c;">Applicant not found.</div>';
                    return;
                }

                const stages = [
                    applicant.status_screening,
                    applicant.status_initial_interview,
                    applicant.status_final_interview,
                    applicant.status_requirement,
                    applicant.status_orientation
                ];
                const doneCount = stages.filter(s => s === 'Done').length;
                const percent = Math.round((doneCount / 5) * 100);

                const cvLink = applicant.resume_path 
                    ? `<a href="${applicant.resume_path}" target="_blank" class="btn btn-outline" style="margin-top:10px; display:inline-block;"><i class="fas fa-file-pdf"></i> View CV</a>`
                    : '<span style="color:#94a3b8;">No CV uploaded</span>';

                modalBody.innerHTML = `
                    <div class="detail-row"><span class="detail-label">Name:</span> <span class="detail-value">${escapeHtml(applicant.name)}</span></div>
                    <div class="detail-row"><span class="detail-label">Position:</span> <span class="detail-value">${escapeHtml(applicant.position)}</span></div>
                    <div class="detail-row"><span class="detail-label">Applied:</span> <span class="detail-value">${new Date(applicant.created_at).toLocaleDateString()}</span></div>
                    <div class="detail-row"><span class="detail-label">Screening:</span> <span class="detail-value"><span class="status-badge" data-status="${applicant.status_screening}">${applicant.status_screening || 'Not Started'}</span></span></div>
                    <div class="detail-row"><span class="detail-label">Initial Interview:</span> <span class="detail-value"><span class="status-badge" data-status="${applicant.status_initial_interview}">${applicant.status_initial_interview || 'Not Started'}</span></span></div>
                    <div class="detail-row"><span class="detail-label">Final Interview:</span> <span class="detail-value"><span class="status-badge" data-status="${applicant.status_final_interview}">${applicant.status_final_interview || 'Not Started'}</span></span></div>
                    <div class="detail-row"><span class="detail-label">Requirement:</span> <span class="detail-value"><span class="status-badge" data-status="${applicant.status_requirement}">${applicant.status_requirement || 'Not Started'}</span></span></div>
                    <div class="detail-row"><span class="detail-label">Orientation:</span> <span class="detail-value"><span class="status-badge" data-status="${applicant.status_orientation}">${applicant.status_orientation || 'Not Started'}</span></span></div>
                    <div class="detail-row"><span class="detail-label">Progress:</span> <span class="detail-value">${percent}%</span></div>
                    <div class="progress-container"><div class="progress-bar" style="width: ${percent}%;"></div></div>
                    <div style="margin-top:15px;">${cvLink}</div>
                `;
            })
            .catch(err => {
                console.error(err);
                modalBody.innerHTML = '<div style="color:#b91c1c;">Error loading details.</div>';
            });
    }

    function escapeHtml(unsafe) {
        if (!unsafe) return '';
        return unsafe
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
</script>
</body>
</html>