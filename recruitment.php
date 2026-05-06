<?php
session_start();
require_once 'db_connect.php';
date_default_timezone_set('Asia/Manila');

// Allow access to: super_admin, hr, admin, or user with HR/Admin department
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

// ✅ FIX: Exclude soft‑deleted jobs and applicants (deleted_at IS NULL)
$jobs = $pdo->query("SELECT * FROM jobs WHERE deleted_at IS NULL ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$applicants = $pdo->query("SELECT a.*, j.position as job_position FROM applicants a LEFT JOIN jobs j ON a.job_id = j.id WHERE a.deleted_at IS NULL ORDER BY a.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Separate applicants for columns
$deployment = array_filter($applicants, fn($app) => $app['status_orientation'] === 'Done');
$unqualified = array_filter($applicants, fn($app) => 
    $app['status_screening'] === 'Failed' ||
    $app['status_initial_interview'] === 'Failed' ||
    $app['status_final_interview'] === 'Failed' ||
    $app['status_requirement'] === 'Failed' ||
    $app['status_orientation'] === 'Failed'
);
$applicationList = array_filter($applicants, fn($app) => $app['status_orientation'] !== 'Done' && !in_array($app, $unqualified));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recruitment Board - CIANAN HR</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background-color: #f5f7fa; overflow-x: hidden; font-family:'Barlow', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif; }
        #system-container { display: flex; min-height: 100vh; }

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
        .logo-container {
            text-align: center;
            margin-bottom: 20px;
            padding: 0 20px;
        }
        .sidebar.collapsed .logo-container { padding: 0; }
        .logo-full { max-width:150px; height:auto; filter:drop-shadow(0 0 6px rgba(255,255,255,.25)); border:1px solid rgba(255,255,255,.15); border-radius:6px; padding:6px; background:rgba(0,0,0,.25); display:block; margin:0 auto; }
        .logo-mini {
            max-width: 40px;
            height: auto;
            display: none;
            margin: 0 auto;
        }
        .sidebar.collapsed .logo-full { display: none; }
        .sidebar.collapsed .logo-mini { display: block; }

        .user-info { text-align:center; padding:0 20px 15px; border-bottom:1px solid rgba(255,255,255,.08); }
        .sidebar.collapsed .user-info { padding: 0 5px 15px; }
        .admin-chip { background:#FFD103; color:#0E162A; padding:4px 14px; border-radius:20px; font-size:.78rem; font-weight:700; display:inline-flex; align-items:center; gap:5px; letter-spacing:.3px; }
        .sidebar.collapsed .admin-chip .chip-text,
        .sidebar.collapsed .username { display: none; }
        .sidebar.collapsed .admin-chip { padding: 5px; justify-content: center; }
        .username {
            font-size: 0.75rem;
            color: #94a3b8;
            margin-top: 5px;
        }

        .nav-item { display:flex; align-items:center; gap:12px; padding:13px 22px; color:#c8d4ec; text-decoration:none; transition:all .25s; font-size:14.5px; border-left:3px solid transparent; cursor:pointer; }
        .sidebar.collapsed .nav-item {
            padding: 14px 0;
            justify-content: center;
            gap: 0;
        }
        .sidebar.collapsed .nav-item i { font-size: 20px; margin: 0; }
        .sidebar.collapsed .nav-item span { display: none; }
        .nav-item i { width:20px; font-size:15px; text-align:center; flex-shrink:0; }
        .nav-item:hover { background:rgba(255,255,255,.08); color:#fff; border-left-color:#fff; }
        .nav-item.active { background:rgba(255,255,255,.12); color:#fff; border-left-color:#fff; }
        .nav-item:last-child { margin-top:auto; border-top:1px solid rgba(255,255,255,.07); }

        /* ── MAIN CONTENT ── */
        .main-content { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
        header {
            background: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .header-left { display: flex; align-items: center; gap: 15px; }
        #sidebar-toggle { background: none; border: none; font-size: 20px; color: #1E326D; cursor: pointer; padding: 5px 10px; border-radius: 5px; }
        #sidebar-toggle:hover { background: #f0f2f5; }
        #module-title { font-family:'Barlow Condensed',sans-serif; font-size: 1.3rem; font-weight: 700; color: #1E326D; letter-spacing:.3px; }
        #current-time { font-size: 1rem; color: #1E326D; font-weight: 500; background: #f0f2f5; padding: 8px 16px; border-radius: 30px; }

        .content-area { padding: 30px; overflow-y: auto; flex: 1; }

        /* ── BOARD GRID (unchanged) ── */
        .board-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 30px; margin-top: 20px; }
        .column { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); border-top: 4px solid #FFD103; }
        .column h2 { font-size: 18px; color: #1E326D; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; }
        .column h2 span { background: #f0f2f5; padding: 4px 10px; border-radius: 20px; font-size: 14px; color: #555; }
        .job-item, .applicant-item { padding: 12px 0; border-bottom: 1px solid #eee; display: flex; align-items: center; gap: 8px; }
        .job-item { cursor: pointer; }
        .job-item:hover { background: #f9f9f9; }
        .applicant-item:hover { background: #f9f9f9; }
        .job-title { font-weight: 600; color: #1E326D; flex: 1; }
        .company { font-size: 13px; color: #666; }
        .applicant-info { flex: 1; }
        .applicant-name { font-weight: 500; }
        .applicant-position { font-size: 13px; color: #666; }
        .action-icons { display: flex; gap: 5px; }
        .action-icons i { cursor: pointer; color: #1E326D; font-size: 1rem; transition: color 0.2s; }
        .action-icons i:hover { color: #FFD103; }
        .action-icons .delete:hover { color: #dc2626 !important; }
        .action-icons .restore:hover { color: #16a34a !important; }
        .add-btn { background: #1E326D; color: white; border: none; border-radius: 30px; padding: 8px 16px; font-size: 14px; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 15px; }
        .add-btn:hover { background: #FFD103; color: #1E326D; }
        .search-box { display: flex; align-items: center; background: white; border-radius: 30px; padding: 5px 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .search-box i { color: #999; margin-right: 10px; }
        .search-box input { border: none; padding: 10px 0; width: 250px; outline: none; }
        .cv-icon { color: #1E326D; font-size: 1.1rem; cursor: pointer; transition: color 0.2s; margin-left: 5px; }
        .cv-icon:hover { color: #FFD103; }
        .modal-overlay { display: none; position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index:1000; }
        .modal-box { background: white; border-radius: 20px; width: 90%; max-width: 500px; padding: 30px; box-shadow: 0 20px 40px rgba(0,0,0,0.2); max-height: 90vh; overflow-y: auto; }
        .modal-box.large { max-width: 900px; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .modal-header h3 { color: #1E326D; }
        .modal-header i { cursor: pointer; color: #666; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; color: #555; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 15px; border: 2px solid #e1e1e1; border-radius: 10px; outline: none; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: #1E326D; }
        .btn { padding: 12px 20px; border: none; border-radius: 10px; cursor: pointer; font-weight: 600; width: 100%; }
        .btn-success { background: #1E326D; color: white; }
        .btn-success:hover { background: #FFD103; color: #1E326D; }
        .btn-outline { background: transparent; border: 1px solid #1E326D; color: #1E326D; }
        .btn-outline:hover { background: #1E326D; color: white; }
        .btn-outline-danger { background: transparent; border: 1px solid #dc3545; color: #dc3545; }
        .btn-outline-danger:hover { background: #dc3545; color: white; }
        .flex { display: flex; gap: 10px; align-items: center; }
        .modal-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
        .cv-iframe { width: 100%; height: 600px; border: none; }
        @media (max-width: 1200px) { .board-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 600px) { .board-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div id="system-container">
    <!-- Sidebar (new dark design) -->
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
        <a class="nav-item <?php echo $currentPage=='super_admin_dashboard.php'?'active':''; ?>" href="super_admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> <span>Super Admin Dashboard</span></a>
        <?php endif; ?>
        <a class="nav-item <?php echo $currentPage=='hr_dashboard.php'?'active':''; ?>" href="hr_dashboard.php"><i class="fas fa-chart-pie"></i> <span>HR Dashboard</span></a>
        <a class="nav-item <?php echo $currentPage=='recruitment.php'?'active':''; ?>" href="recruitment.php"><i class="fas fa-columns"></i> <span>Recruitment Board</span></a>
        <a class="nav-item <?php echo $currentPage=='manage_applicants.php'?'active':''; ?>" href="manage_applicants.php"><i class="fas fa-users"></i> <span>Manage Applicants</span></a>
        <a class="nav-item <?php echo $currentPage=='manage_deployment.php'?'active':''; ?>" href="manage_deployment.php"><i class="fas fa-briefcase"></i> <span>Manage Deployment</span></a>
        <a class="nav-item <?php echo $currentPage=='manage_unqualified.php'?'active':''; ?>" href="manage_unqualified.php"><i class="fas fa-user-xmark"></i> <span>Manage Unqualified</span></a>

        <a class="nav-item <?php echo $currentPage=='profile.php'?'active':''; ?>" href="profile.php"><i class="fas fa-user-cog"></i> <span>Profile</span></a>
        <a class="nav-item <?php echo $currentPage=='activity_log.php'?'active':''; ?>" href="activity_log.php"><i class="fas fa-history"></i> <span>Activity Log</span></a>
        <a class="nav-item" style="margin-top: auto;" href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <header>
            <div class="header-left">
                <button id="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <h2 id="module-title">Recruitment Board</h2>
            </div>
            <div id="current-time"><?php echo $currentDateTime; ?></div>
        </header>

        <div class="content-area">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="color: #1E326D;">Recruitment Board</h2>
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="recruitmentSearch" placeholder="Search applicants..." onkeyup="filterApplicants()">
                </div>
            </div>

            <div class="board-grid">
                <!-- Job Vacancies -->
                <div class="column">
                    <h2>JOB VACANCIES <span>Total: <?php echo count($jobs); ?></span></h2>
                    <button class="add-btn" onclick="openAddJobModal()"><i class="fas fa-plus"></i> Add New Job</button>
                    <div id="job-list">
                        <?php foreach ($jobs as $job): ?>
                        <div class="job-item" onclick="viewJobDetails(<?php echo $job['id']; ?>)">
                            <div style="flex:1;">
                                <div class="job-title"><?php echo htmlspecialchars($job['title'] ?: $job['position']); ?></div>
                                <div class="company">Cianan Corp</div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Application List -->
                <div class="column">
                    <h2>APPLICATION LIST <span>Total: <?php echo count($applicationList); ?></span></h2>
                    <div id="applicant-list">
                        <?php foreach ($applicationList as $app): ?>
                        <div class="applicant-item" data-id="<?php echo $app['id']; ?>">
                            <div class="applicant-info">
                                <div class="applicant-name"><?php echo htmlspecialchars($app['name']); ?></div>
                                <div class="applicant-position"><?php echo htmlspecialchars($app['position']); ?></div>
                            </div>
                            <div class="action-icons">
                                <i class="fas fa-pencil-alt" onclick="openEditApplicantModal(<?php echo $app['id']; ?>)" title="Edit"></i>
                                <i class="fas fa-trash-alt delete" onclick="deleteApplicant(<?php echo (int)$app['id']; ?>, this)" title="Delete"></i>
                                <?php if ($app['resume_path']): ?>
                                    <i class="fas fa-file-pdf cv-icon" onclick="previewCV('<?php echo htmlspecialchars($app['resume_path']); ?>','<?php echo htmlspecialchars(addslashes($app['name'])); ?>')" title="Preview CV"></i>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Deployment -->
                <div class="column">
                    <h2>DEPLOYMENT <span>Total: <?php echo count($deployment); ?></span></h2>
                    <div id="deployment-list">
                        <?php foreach ($deployment as $app): ?>
                        <div class="applicant-item">
                            <div class="applicant-info">
                                <div class="applicant-name"><?php echo htmlspecialchars($app['name']); ?></div>
                                <div class="applicant-position"><?php echo htmlspecialchars($app['position']); ?></div>
                            </div>
                            <div class="action-icons">
                                <?php if ($app['resume_path']): ?>
                                    <i class="fas fa-file-pdf cv-icon" onclick="previewCV('<?php echo htmlspecialchars($app['resume_path']); ?>','<?php echo htmlspecialchars(addslashes($app['name'])); ?>')" title="Preview CV"></i>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Unqualified -->
                <div class="column">
                    <h2>UNQUALIFIED <span>Total: <?php echo count($unqualified); ?></span></h2>
                    <div id="unqualified-list">
                        <?php foreach ($unqualified as $app): ?>
                        <div class="applicant-item" data-id="<?php echo $app['id']; ?>">
                            <div class="applicant-info">
                                <div class="applicant-name"><?php echo htmlspecialchars($app['name']); ?></div>
                                <div class="applicant-position"><?php echo htmlspecialchars($app['position']); ?></div>
                            </div>
                            <div class="action-icons">
                                <i class="fas fa-undo-alt restore" onclick="restoreApplicant(<?php echo (int)$app['id']; ?>, this)" title="Restore to Application List"></i>
                                <i class="fas fa-pencil-alt" onclick="openEditApplicantModal(<?php echo (int)$app['id']; ?>)" title="Edit"></i>
                                <i class="fas fa-trash-alt delete" onclick="deleteApplicant(<?php echo (int)$app['id']; ?>, this)" title="Delete"></i>
                                <?php if ($app['resume_path']): ?>
                                    <i class="fas fa-file-pdf cv-icon" onclick="previewCV('<?php echo htmlspecialchars($app['resume_path']); ?>','<?php echo htmlspecialchars(addslashes($app['name'])); ?>')" title="Preview CV"></i>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($unqualified)): ?>
                        <div style="padding:12px 0; color:#999;">No unqualified applicants</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Add/Edit Job -->
<div id="modalAddJob" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <h3 id="jobModalTitle">Add New Job</h3>
            <i class="fas fa-times" onclick="closeModal('modalAddJob')"></i>
        </div>
        <div class="modal-body">
            <input type="hidden" id="editJobId">
            <div class="form-group">
                <label>Job Title</label>
                <input type="text" id="jTitle" placeholder="e.g., Cianan Corp">
            </div>
            <div class="form-group">
                <label>Position *</label>
                <input type="text" id="jPos" placeholder="e.g., Batch Weighing Officer" required>
            </div>
            <div class="form-group">
                <label>Salary Range</label>
                <input type="text" id="jSal" placeholder="₱ 0.00">
            </div>
            <div class="form-group">
                <label>Qualifications</label>
                <textarea id="jQual" rows="3"></textarea>
            </div>
            <button class="btn btn-success" onclick="saveJob()">Save Job</button>
        </div>
    </div>
</div>

<!-- Modal: Job Details -->
<div id="modalJobDetails" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Job Details</h3>
            <div class="flex">
                <button class="btn btn-outline" style="width:auto; padding:8px 14px;" onclick="editJobTrigger()"><i class="far fa-edit"></i> Edit</button>
                <button class="btn btn-outline-danger" style="width:auto; padding:8px 14px;" onclick="deleteJobTrigger()"><i class="far fa-trash-alt"></i> Delete</button>
                <button class="btn btn-success" style="width:auto; padding:8px 14px;" onclick="openAddApplicantModal()"><i class="fas fa-plus"></i> Add Applicant</button>
                <i class="fas fa-times" onclick="closeModal('modalJobDetails')" style="cursor:pointer; color:#666; font-size:18px;"></i>
            </div>
        </div>
        <div class="modal-body" id="jobDetailContent"></div>
    </div>
</div>

<!-- Modal: Add Applicant -->
<div id="modalAddApplicant" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Add Applicant</h3>
            <i class="fas fa-times" onclick="closeModal('modalAddApplicant')"></i>
        </div>
        <div class="modal-body">
            <form id="addApplicantForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Upload Resume (PDF)</label>
                    <input type="file" name="cv" accept=".pdf" onchange="extractName(this)">
                </div>
                <div class="form-group">
                    <label>Applicant Name *</label>
                    <input type="text" name="name" id="appName" required>
                </div>
                <div class="form-group">
                    <label>Position</label>
                    <input type="text" name="position" id="appPos" readonly style="background:#eee">
                </div>
                <input type="hidden" name="job_id" id="appJobId">
                <button type="button" class="btn btn-success" onclick="saveApplicant()">Submit</button>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Applicant -->
<div id="modalEditApplicant" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Edit Applicant</h3>
            <i class="fas fa-times" onclick="closeModal('modalEditApplicant')"></i>
        </div>
        <div class="modal-body">
            <input type="hidden" id="editApplicantId">
            <div class="form-group">
                <label>Applicant Name *</label>
                <input type="text" id="editApplicantName" required>
            </div>
            <div class="form-group">
                <label>Position *</label>
                <input type="text" id="editApplicantPosition" required>
            </div>
            <div class="form-group">
                <label>Job (optional)</label>
                <select id="editApplicantJobId">
                    <option value="">— None —</option>
                    <?php foreach ($jobs as $job): ?>
                    <option value="<?php echo $job['id']; ?>"><?php echo htmlspecialchars($job['position']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-success" onclick="saveEditApplicant()">Save Changes</button>
        </div>
    </div>
</div>

<!-- Modal: CV Preview -->
<div id="cvPreviewModal" class="modal-overlay">
    <div class="modal-box large">
        <div class="modal-header">
            <h3>CV Preview: <span id="cvApplicantName"></span></h3>
            <i class="fas fa-times" onclick="closeModal('cvPreviewModal')"></i>
        </div>
        <div class="modal-body" style="padding: 0;">
            <iframe id="cvIframe" class="cv-iframe" src=""></iframe>
        </div>
        <div class="modal-footer">
            <a id="cvDownloadLink" href="#" class="btn btn-outline" style="width:auto;" download><i class="fas fa-download"></i> Download</a>
            <button class="btn btn-success" style="width:auto;" onclick="closeModal('cvPreviewModal')">Close</button>
        </div>
    </div>
</div>

<script>
    /* ── Sidebar ── */
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('collapsed');
        localStorage.setItem('sidebarCollapsed', document.getElementById('sidebar').classList.contains('collapsed'));
    }
    (function() {
        if (localStorage.getItem('sidebarCollapsed') === 'true') {
            document.getElementById('sidebar').classList.add('collapsed');
        }
    })();

    /* ── Clock ── */
    function updateTime() {
        const opts = { timeZone:'Asia/Manila', hour12:true, month:'short', day:'numeric', year:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit' };
        document.getElementById('current-time').innerText = new Date().toLocaleString('en-US', opts);
    }
    setInterval(updateTime, 1000);
    updateTime();

    /* ── Modals ── */
    function openModal(id) { document.getElementById(id).style.display = 'flex'; }
    function closeModal(id) { document.getElementById(id).style.display = 'none'; }

    /* ── CV Preview ── */
    function previewCV(filePath, applicantName) {
        document.getElementById('cvApplicantName').innerText = applicantName;
        document.getElementById('cvIframe').src = filePath;
        document.getElementById('cvDownloadLink').href = filePath;
        openModal('cvPreviewModal');
    }

    /* ── Jobs ── */
    let currentJobId = null;

    function openAddJobModal() {
        document.getElementById('jobModalTitle').innerText = 'Add New Job';
        document.getElementById('editJobId').value = '';
        ['jTitle','jPos','jSal','jQual'].forEach(id => document.getElementById(id).value = '');
        openModal('modalAddJob');
    }

    function saveJob() {
        const id = document.getElementById('editJobId').value;
        const data = {
            id:       id ? parseInt(id) : null,
            title:    document.getElementById('jTitle').value.trim(),
            position: document.getElementById('jPos').value.trim(),
            salary:   document.getElementById('jSal').value.trim(),
            qual:     document.getElementById('jQual').value.trim()
        };
        if (!data.position) { alert('Position is required'); return; }

        fetch('api_jobs.php?action=' + (id ? 'update' : 'add'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) location.reload();
            else alert(res.message || 'Error saving job');
        })
        .catch(() => alert('Network error. Please try again.'));
    }

    function viewJobDetails(jobId) {
        currentJobId = jobId;
        fetch('api_jobs.php?action=get&id=' + jobId)
            .then(r => r.json())
            .then(job => {
                document.getElementById('jobDetailContent').innerHTML = `
                    <p><strong>Position:</strong> ${job.position || '—'}</p>
                    <p style="margin-top:8px;"><strong>Title:</strong> ${job.title || '—'}</p>
                    <p style="margin-top:8px;"><strong>Salary:</strong> ${job.salary || '—'}</p>
                    <p style="margin-top:8px;"><strong>Qualifications:</strong> ${job.qualifications || '—'}</p>
                `;
                openModal('modalJobDetails');
            });
    }

    function editJobTrigger() {
        closeModal('modalJobDetails');
        fetch('api_jobs.php?action=get&id=' + currentJobId)
            .then(r => r.json())
            .then(job => {
                document.getElementById('jobModalTitle').innerText = 'Edit Job';
                document.getElementById('editJobId').value  = job.id;
                document.getElementById('jTitle').value     = job.title || '';
                document.getElementById('jPos').value       = job.position;
                document.getElementById('jSal').value       = job.salary || '';
                document.getElementById('jQual').value      = job.qualifications || '';
                openModal('modalAddJob');
            });
    }

    function deleteJobTrigger() {
        if (!confirm('Delete this job? This cannot be undone.')) return;
        fetch('api_jobs.php?action=delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: currentJobId })
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                closeModal('modalJobDetails');
                location.reload();
            } else {
                alert('Error: ' + (res.message || 'Could not delete job.'));
            }
        })
        .catch(err => {
            console.error('deleteJob error:', err);
            alert('Network or server error deleting job. Check console.');
        });
    }

    /* ── Add Applicant ── */
    function openAddApplicantModal() {
        fetch('api_jobs.php?action=get&id=' + currentJobId)
            .then(r => r.json())
            .then(job => {
                document.getElementById('appPos').value  = job.position;
                document.getElementById('appJobId').value = job.id;
                document.getElementById('appName').value  = '';
                const cvInput = document.querySelector('input[name="cv"]');
                if (cvInput) cvInput.value = '';
                openModal('modalAddApplicant');
            });
    }

    function extractName(input) {
        if (!input.files[0]) return;
        const file = input.files[0];
        if (file.type !== 'application/pdf') {
            alert('Only PDF files allowed');
            input.value = '';
            document.getElementById('appName').value = '';
            return;
        }
        let name = file.name.replace(/\.pdf$/i, '').replace(/resume|cv|_|-/gi, ' ').trim();
        document.getElementById('appName').value = name.split(' ').map(s => s.charAt(0).toUpperCase() + s.slice(1)).join(' ');
    }

    function saveApplicant() {
        const form = document.getElementById('addApplicantForm');
        const formData = new FormData(form);
        if (!formData.get('name')) { alert('Name is required'); return; }
        fetch('api_applicants.php?action=add', { method:'POST', body:formData })
            .then(r => r.json())
            .then(res => { if (res.success) location.reload(); else alert(res.message); });
    }

    /* ── Search ── */
    function filterApplicants() {
        const search = document.getElementById('recruitmentSearch').value.toLowerCase();
        document.querySelectorAll('#applicant-list .applicant-item').forEach(item => {
            const name = item.querySelector('.applicant-name').innerText.toLowerCase();
            item.style.display = name.includes(search) ? 'flex' : 'none';
        });
    }

    /* ── Edit Applicant ── */
    function openEditApplicantModal(applicantId) {
        fetch('api_applicants.php?action=get&id=' + applicantId)
            .then(r => r.json())
            .then(applicant => {
                document.getElementById('editApplicantId').value       = applicant.id;
                document.getElementById('editApplicantName').value     = applicant.name;
                document.getElementById('editApplicantPosition').value = applicant.position;
                document.getElementById('editApplicantJobId').value    = applicant.job_id || '';
                openModal('modalEditApplicant');
            });
    }

    function saveEditApplicant() {
        const id       = document.getElementById('editApplicantId').value;
        const name     = document.getElementById('editApplicantName').value.trim();
        const position = document.getElementById('editApplicantPosition').value.trim();
        const job_id   = document.getElementById('editApplicantJobId').value || null;
        if (!name || !position) { alert('Name and Position are required.'); return; }

        fetch('api_applicants.php?action=update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, name, position, job_id })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) { closeModal('modalEditApplicant'); location.reload(); }
            else alert('Error updating applicant: ' + (data.message || ''));
        });
    }

    /* ── DELETE APPLICANT (fixed) ── */
    function deleteApplicant(applicantId, triggerEl) {
        if (!confirm('Are you sure you want to delete this applicant?')) return;

        const row = triggerEl ? triggerEl.closest('.applicant-item') : null;

        fetch('api_applicants.php?action=delete', {
            method: 'POST',                                  // POST, not DELETE
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: parseInt(applicantId) })
        })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            if (data.success) {
                if (row) {
                    row.style.transition = 'opacity 0.3s';
                    row.style.opacity = '0';
                    setTimeout(() => row.remove(), 300);
                } else {
                    location.reload();
                }
            } else {
                alert('Error deleting applicant: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => {
            console.error('deleteApplicant error:', err);
            alert('Network or server error. Check your api_applicants.php file.');
        });
    }

    /* ── Restore Applicant ── */
    function restoreApplicant(applicantId, triggerEl) {
        if (!confirm('Restore this applicant? All stages will be reset to Not Started.')) return;
        const row = triggerEl ? triggerEl.closest('.applicant-item') : null;

        fetch('api_unqualified.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'restore', id: parseInt(applicantId) })
        })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            if (data.success) {
                if (row) {
                    row.style.transition = 'opacity 0.3s';
                    row.style.opacity = '0';
                    setTimeout(() => row.remove(), 300);
                } else {
                    location.reload();
                }
            } else {
                alert('Error restoring applicant: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => {
            console.error('restoreApplicant error:', err);
            alert('Network or server error restoring applicant.');
        });
    }
</script>
</body>
</html>