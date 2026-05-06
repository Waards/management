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

// Ensure required columns exist
try {
    $pdo->query("SELECT employee_id FROM applicants LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN employee_id VARCHAR(50) DEFAULT NULL");
}
try {
    $pdo->query("SELECT biometric_id FROM applicants LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN biometric_id VARCHAR(50) DEFAULT NULL");
}
try {
    $pdo->query("SELECT status_orientation FROM applicants LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN status_orientation VARCHAR(50) DEFAULT 'Not Started'");
}
try {
    $pdo->query("SELECT checklist FROM applicants LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN checklist TEXT DEFAULT NULL");
}

$currentDateTime = date('M d, Y, h:i:s A');
$currentPage = basename($_SERVER['PHP_SELF']);

// Fetch applicants where orientation is Done and not soft-deleted
$stmt = $pdo->prepare("SELECT * FROM applicants WHERE status_orientation = 'Done' AND deleted_at IS NULL ORDER BY created_at DESC");
$stmt->execute();
$applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);

$today = date('Y-m-d');

// Checklist items
$checklistItems = [
    'Identification Details',
    'Uniform',
    'Safety shoes',
    'Biometrics'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Deployment - CIANAN HR</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:#f5f7fa; overflow-x:hidden; font-family:'Barlow', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        #system-container { display:flex; min-height:100vh; }

        /* Sidebar styles (standard HR style) */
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
        .logo-full { max-width:150px; height:auto; filter:drop-shadow(0 0 6px rgba(255,255,255,.25)); border:1px solid rgba(255,255,255,.15); border-radius:6px; padding:6px; background:rgba(0,0,0,.25); display:block; margin:0 auto; }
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

        /* Table card */
        .table-responsive {
            background:white;
            border-radius:24px;
            padding:20px;
            box-shadow:0 12px 30px rgba(0,0,0,0.05);
            overflow-x:auto;
        }
        .deployment-table {
            width:100%;
            border-collapse:collapse;
            min-width:1300px; /* increased for new column */
        }
        .deployment-table th {
            text-align:left;
            padding:16px 12px;
            font-size:0.8rem;
            font-weight:600;
            color:#64748b;
            text-transform:uppercase;
            letter-spacing:0.5px;
            border-bottom:2px solid #e2e8f0;
        }
        .deployment-table td {
            padding:16px 12px;
            border-bottom:1px solid #edf2f7;
            vertical-align:middle;
            font-size:0.9rem;
        }
        .deployment-table tr:hover td {
            background:#fafdff;
        }
        .deployment-table tr:last-child td {
            border-bottom:none;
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

        .starting-date-input {
            padding:8px 12px;
            border:2px solid #e2e8f0;
            border-radius:30px;
            font-size:0.85rem;
            outline:none;
            transition:border-color 0.2s;
            width:150px;
        }
        .starting-date-input:focus {
            border-color:#1e3a8a;
        }

        /* Employee ID / Biometric ID display + edit */
        .id-display {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #f8fafc;
            padding: 4px 12px;
            border-radius: 30px;
            border: 1px solid #e2e8f0;
            font-size: 0.85rem;
        }
        .id-display span {
            color: #1e3a8a;
            font-weight: 500;
        }
        .edit-id-btn {
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 4px;
            border-radius: 20px;
            transition: 0.2s;
        }
        .edit-id-btn:hover {
            background: #e2e8f0;
            color: #1e3a8a;
        }
        .id-edit-form {
            display: inline-flex;
            gap: 8px;
            align-items: center;
        }
        .id-edit-input {
            padding: 6px 10px;
            border: 2px solid #e2e8f0;
            border-radius: 30px;
            font-size: 0.85rem;
            outline: none;
            width: 140px;
        }
        .id-edit-input:focus {
            border-color: #1e3a8a;
        }
        .save-id-btn {
            background: #1e3a8a;
            border: none;
            color: white;
            border-radius: 30px;
            padding: 6px 12px;
            font-size: 0.75rem;
            cursor: pointer;
            transition: 0.2s;
        }
        .save-id-btn:hover {
            background: #fbbf24;
            color: #0f172a;
        }
        .cancel-id-btn {
            background: #e2e8f0;
            border: none;
            color: #334155;
            border-radius: 30px;
            padding: 6px 12px;
            font-size: 0.75rem;
            cursor: pointer;
        }

        /* Checklist styles */
        .checklist-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            background: #e2e8f0;
            color: #334155;
        }
        .checklist-badge.completed {
            background: #c6efce;
            color: #2e7d32;
        }
        .checklist-badge.partial {
            background: #fff3e0;
            color: #ed6c02;
        }

        .action-icon {
            color:#94a3b8;
            font-size:1rem;
            transition:0.2s;
            cursor:pointer;
            background:none;
            border:none;
            padding:8px;
            border-radius:30px;
        }
        .action-icon:hover { background:#f1f5f9; color:#1e3a8a; }
        .action-icon.delete:hover { color:#dc2626; background:#fee2e2; }
        .action-icon.delete.disabled {
            opacity:0.4;
            pointer-events:none;
            cursor:not-allowed;
        }
        .action-icon.checklist:hover { color:#0891b2; }

        .cv-link {
            color:#1e3a8a;
            font-size:1.2rem;
            transition:color 0.2s;
        }
        .cv-link:hover { color:#fbbf24; }

        .badge-deployed {
            display:inline-block;
            padding:4px 12px;
            border-radius:30px;
            background:#c6efce;
            color:#2e7d32;
            font-size:0.7rem;
            font-weight:600;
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
        }
        .modal-box {
            background:white;
            border-radius:12px;
            width:90%;
            max-width:500px;
            padding:24px;
            box-shadow:0 20px 40px rgba(0,0,0,.2);
            max-height:90vh;
            overflow-y:auto;
        }
        .modal-header {
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:20px;
            padding-bottom:12px;
            border-bottom:2px solid #e2e8f0;
        }
        .modal-header h3 {
            color:#0f172a;
            font-size:1.2rem;
            font-weight:700;
        }
        .modal-close {
            background:none;
            border:none;
            font-size:1.3rem;
            cursor:pointer;
            color:#94a3b8;
        }
        .modal-close:hover { color:#0f172a; }

        .checklist-item {
            display:flex;
            align-items:center;
            gap:12px;
            padding:12px;
            border:1px solid #e2e8f0;
            border-radius:8px;
            margin-bottom:10px;
            cursor:pointer;
            transition:all .2s;
        }
        .checklist-item:hover {
            background:#f8fafc;
            border-color:#cbd5e1;
        }
        .checklist-item input[type="checkbox"] {
            width:18px;
            height:18px;
            cursor:pointer;
        }
        .checklist-item label {
            flex:1;
            cursor:pointer;
            font-size:0.9rem;
            font-weight:500;
            color:#1e293b;
        }
        .modal-footer {
            margin-top:20px;
            display:flex;
            justify-content:flex-end;
            gap:10px;
        }
        .btn {
            padding:8px 20px;
            border:none;
            border-radius:30px;
            font-weight:600;
            cursor:pointer;
            transition:.2s;
        }
        .btn-primary {
            background:#1e3a8a;
            color:white;
        }
        .btn-primary:hover {
            background:#fbbf24;
            color:#0f172a;
        }
        .btn-secondary {
            background:#e2e8f0;
            color:#334155;
        }
        .btn-secondary:hover {
            background:#cbd5e1;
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
        <a class="nav-item <?php echo $currentPage=='super_admin_dashboard.php'?'active':''; ?>" href="super_admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> <span>Super Admin Dashboard</span></a>
        <?php endif; ?>
        <a class="nav-item <?php echo $currentPage=='hr_dashboard.php'?'active':''; ?>" href="hr_dashboard.php"><i class="fas fa-chart-pie"></i> <span>HR Dashboard</span></a>
        <a class="nav-item <?php echo $currentPage=='recruitment.php'?'active':''; ?>" href="recruitment.php"><i class="fas fa-columns"></i> <span>Recruitment Board</span></a>
        <a class="nav-item <?php echo $currentPage=='manage_applicants.php'?'active':''; ?>" href="manage_applicants.php"><i class="fas fa-users"></i> <span>Manage Applicants</span></a>
        <a class="nav-item <?php echo $currentPage=='manage_deployment.php'?'active':''; ?>" href="manage_deployment.php"><i class="fas fa-briefcase"></i> <span>Manage Deployment</span></a>
        <a class="nav-item <?php echo $currentPage=='manage_unqualified.php'?'active':''; ?>" href="manage_unqualified.php"><i class="fas fa-user-xmark"></i> <span>Manage Unqualified</span></a>

        <a class="nav-item <?php echo $currentPage=='profile.php'?'active':''; ?>" href="profile.php"><i class="fas fa-user-cog"></i> <span>Profile</span></a>
        <a class="nav-item <?php echo $currentPage=='activity_log.php'?'active':''; ?>" href="activity_log.php"><i class="fas fa-history"></i> <span>Activity Log</span></a>
        <a class="nav-item" style="margin-top:auto;" href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <header>
            <div class="header-left">
                <button id="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <h2 id="module-title">Manage Deployment</h2>
            </div>
            <div id="current-time"><?php echo $currentDateTime; ?></div>
        </header>

        <div class="content-area">
            <div class="table-responsive">
                <table class="deployment-table">
                    <thead>
                        <tr>
                            <th>Applicant</th>
                            <th>Application Date</th>
                            <th>Position</th>
                            <th>CV</th>
                            <th>Employee ID</th>
                            <th>Biometric ID</th>
                            <th>Checklist</th>
                            <th>Starting Date</th>
                            <th>Actions</th>
                        </thead>
                    <tbody>
                        <?php foreach ($applicants as $app): 
                            $appDate = date('M d, Y', strtotime($app['created_at']));
                            $startingDate = $app['starting_date'] ? date('Y-m-d', strtotime($app['starting_date'])) : '';
                            $checklist = json_decode($app['checklist'], true) ?: [];
                            $completedCount = count(array_filter($checklist, function($item) { return $item === true; }));
                            $totalItems = count($checklistItems);
                            $checklistStatus = $completedCount . '/' . $totalItems;
                            $checklistClass = $completedCount === $totalItems ? 'completed' : ($completedCount > 0 ? 'partial' : '');
                        ?>
                        <tr data-id="<?php echo $app['id']; ?>">
                            <td>
                                <div class="applicant-name"><?php echo htmlspecialchars($app['name']); ?></div>
                                <?php if ($app['deployed']): ?>
                                    <span class="badge-deployed"><i class="fas fa-check-circle"></i> Deployed</span>
                                <?php endif; ?>
                                
                                <div class="applicant-position"><?php echo htmlspecialchars($app['position']); ?></div>
                              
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

                               <!-- Employee ID (display + edit) -->
                               <td class="employee-id-cell" data-value="<?php echo htmlspecialchars($app['employee_id'] ?? ''); ?>">
                                    <div class="id-display" id="empDisplay_<?php echo $app['id']; ?>">
                                        <span><?php echo htmlspecialchars($app['employee_id'] ?? '—'); ?></span>
                                        <button class="edit-id-btn" onclick="showEditForm('emp', <?php echo $app['id']; ?>)"><i class="fas fa-pencil-alt"></i></button>
                                    </div>
                                    <div class="id-edit-form" id="empEditForm_<?php echo $app['id']; ?>" style="display:none;">
                                        <input type="text" class="id-edit-input" id="empInput_<?php echo $app['id']; ?>" 
                                               value="<?php echo htmlspecialchars($app['employee_id'] ?? ''); ?>" 
                                               oninput="this.value = this.value.replace(/[^0-9]/g, '')" 
                                               placeholder="Employee ID">
                                        <button class="save-id-btn" onclick="saveIdField(<?php echo $app['id']; ?>, 'employee_id')">Save</button>
                                        <button class="cancel-id-btn" onclick="cancelEdit('emp', <?php echo $app['id']; ?>)">Cancel</button>
                                    </div>
                                </td>

                               <!-- Biometric ID (display + edit) -->
                               <td class="biometric-id-cell" data-value="<?php echo htmlspecialchars($app['biometric_id'] ?? ''); ?>">
                                    <div class="id-display" id="bioDisplay_<?php echo $app['id']; ?>">
                                        <span><?php echo htmlspecialchars($app['biometric_id'] ?? '—'); ?></span>
                                        <button class="edit-id-btn" onclick="showEditForm('bio', <?php echo $app['id']; ?>)"><i class="fas fa-pencil-alt"></i></button>
                                    </div>
                                    <div class="id-edit-form" id="bioEditForm_<?php echo $app['id']; ?>" style="display:none;">
                                        <input type="text" class="id-edit-input" id="bioInput_<?php echo $app['id']; ?>" 
                                               value="<?php echo htmlspecialchars($app['biometric_id'] ?? ''); ?>" 
                                               oninput="this.value = this.value.replace(/[^0-9]/g, '')" 
                                               placeholder="Biometric ID">
                                        <button class="save-id-btn" onclick="saveIdField(<?php echo $app['id']; ?>, 'biometric_id')">Save</button>
                                        <button class="cancel-id-btn" onclick="cancelEdit('bio', <?php echo $app['id']; ?>)">Cancel</button>
                                    </div>
                                </td>

                               <!-- Checklist -->
                               <td>
                                    <span class="checklist-badge <?php echo $checklistClass; ?>">
                                        <?php echo $checklistStatus; ?> completed
                                    </span>
                                </td>

                               <!-- Starting Date -->
                                <td>
                                    <input type="date" class="starting-date-input" value="<?php echo $startingDate; ?>" min="<?php echo $today; ?>" 
                                           onchange="updateStartingDate(<?php echo $app['id']; ?>, this.value)">
                                </td>

                               <!-- Actions -->
                                <td>
                                    <button class="action-icon checklist" onclick="openChecklistModal(<?php echo $app['id']; ?>, '<?php echo htmlspecialchars(addslashes($app['name'])); ?>')" title="Manage Checklist">
                                        <i class="fas fa-list-ul"></i>
                                    </button>
                                    <button class="action-icon" onclick="toggleDeploy(<?php echo $app['id']; ?>)" title="<?php echo $app['deployed'] ? 'Mark Not Deployed' : 'Mark Deployed'; ?>">
                                        <i class="fas <?php echo $app['deployed'] ? 'fa-lock' : 'fa-lock-open'; ?>"></i>
                                    </button>
                                    <button class="action-icon delete <?php echo $app['deployed'] ? 'disabled' : ''; ?>" 
                                            onclick="deleteApplicant(<?php echo $app['id']; ?>)" 
                                            title="<?php echo $app['deployed'] ? 'Cannot delete while deployed' : 'Soft Delete'; ?>"
                                            <?php echo $app['deployed'] ? 'disabled' : ''; ?>>
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($applicants)): ?>
                            <tr><td colspan="9" style="text-align:center; padding:40px; color:#94a3b8;">No applicants ready for deployment.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Checklist Modal -->
<div class="modal-overlay" id="checklistModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Checklist — <span id="checklistApplicantName"></span></h3>
            <button class="modal-close" onclick="closeChecklistModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="checklistApplicantId">
            <div id="checklistItemsContainer">
                <?php foreach ($checklistItems as $item): ?>
                <div class="checklist-item" data-item="<?php echo htmlspecialchars($item); ?>" onclick="toggleCheckbox(this)">
                    <input type="checkbox" class="checklist-checkbox" value="<?php echo htmlspecialchars($item); ?>" id="chk_<?php echo md5($item); ?>">
                    <label for="chk_<?php echo md5($item); ?>"><?php echo htmlspecialchars($item); ?></label>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeChecklistModal()">Cancel</button>
            <button class="btn btn-primary" onclick="saveChecklist()">Save</button>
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

    // --- Employee ID / Biometric ID edit functions (unchanged) ---
    function showEditForm(type, id) {
        const displayDiv = document.getElementById(type === 'emp' ? 'empDisplay_' + id : 'bioDisplay_' + id);
        const editForm = document.getElementById((type === 'emp' ? 'empEditForm_' : 'bioEditForm_') + id);
        if (displayDiv) displayDiv.style.display = 'none';
        if (editForm) editForm.style.display = 'inline-flex';
    }

    function cancelEdit(type, id) {
        const displayDiv = document.getElementById(type === 'emp' ? 'empDisplay_' + id : 'bioDisplay_' + id);
        const editForm = document.getElementById((type === 'emp' ? 'empEditForm_' : 'bioEditForm_') + id);
        if (displayDiv) displayDiv.style.display = 'inline-flex';
        if (editForm) editForm.style.display = 'none';
    }

    function saveIdField(applicantId, field) {
        const inputId = (field === 'employee_id' ? 'empInput_' : 'bioInput_') + applicantId;
        const inputEl = document.getElementById(inputId);
        const value = inputEl.value.trim();

        fetch('api_deployment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'updateField', id: applicantId, field: field, value: value })
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                alert('Failed to update ' + field + (data.message ? ': ' + data.message : ''));
                return;
            }

            const displaySpan = document.querySelector(`#${field === 'employee_id' ? 'empDisplay_' : 'bioDisplay_'}${applicantId} span`);
            if (displaySpan) displaySpan.innerText = value || '—';

            cancelEdit(field === 'employee_id' ? 'emp' : 'bio', applicantId);
        })
        .catch(err => {
            console.error(err);
            alert('Network error while saving.');
        });
    }

    // --- Starting Date update ---
    function updateStartingDate(applicantId, date) {
        fetch('api_deployment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'updateStartingDate', id: applicantId, starting_date: date })
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) alert('Failed to update starting date' + (data.message ? ': ' + data.message : ''));
        })
        .catch(() => alert('Network error'));
    }

    // --- Deploy toggle ---
    function toggleDeploy(applicantId) {
        fetch('api_deployment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'toggleDeploy', id: applicantId })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) location.reload();
            else alert('Failed to update deploy status: ' + (data.message || 'Unknown error'));
        })
        .catch(() => alert('Network error'));
    }

    // --- Soft delete ---
    function deleteApplicant(applicantId) {
        if (confirm('Are you sure you want to soft delete this applicant? It will be hidden from all lists.')) {
            fetch('api_deployment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id: applicantId })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.querySelector(`tr[data-id="${applicantId}"]`).remove();
                } else {
                    alert('Failed to delete: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(() => alert('Network error'));
        }
    }

    // --- Checklist functions ---
    function openChecklistModal(applicantId, applicantName) {
        document.getElementById('checklistApplicantId').value = applicantId;
        document.getElementById('checklistApplicantName').innerText = applicantName;

        // Fetch current checklist from the row's data attribute
        const row = document.querySelector(`tr[data-id="${applicantId}"]`);
        const checklistSpan = row.cells[6]?.querySelector('.checklist-badge'); // column index 6 (zero-based)
        // We can get checklist status from badge, but we need the actual checked items.
        // Better to fetch from server to be sure.
        fetch('api_deployment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'getChecklist', id: applicantId })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const checklist = data.checklist || {};
                document.querySelectorAll('.checklist-checkbox').forEach(cb => {
                    const item = cb.value;
                    cb.checked = checklist[item] === true;
                });
                document.getElementById('checklistModal').style.display = 'flex';
            } else {
                alert('Failed to load checklist: ' + (data.message || ''));
            }
        })
        .catch(err => {
            console.error(err);
            alert('Network error loading checklist.');
        });
    }

    function closeChecklistModal() {
        document.getElementById('checklistModal').style.display = 'none';
    }

    function toggleCheckbox(div) {
        const checkbox = div.querySelector('input[type="checkbox"]');
        if (checkbox) checkbox.checked = !checkbox.checked;
    }

    function saveChecklist() {
        const applicantId = document.getElementById('checklistApplicantId').value;
        const checklist = {};
        document.querySelectorAll('.checklist-checkbox').forEach(cb => {
            checklist[cb.value] = cb.checked;
        });

        fetch('api_deployment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'updateChecklist', id: applicantId, checklist: checklist })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Update the row's badge
                const row = document.querySelector(`tr[data-id="${applicantId}"]`);
                const checklistCell = row.cells[6]; // column index
                const totalItems = <?php echo json_encode(count($checklistItems)); ?>;
                const completedCount = Object.values(checklist).filter(v => v === true).length;
                const statusText = completedCount + '/' + totalItems;
                const badgeClass = completedCount === totalItems ? 'completed' : (completedCount > 0 ? 'partial' : '');
                checklistCell.innerHTML = `<span class="checklist-badge ${badgeClass}">${statusText} completed</span>`;
                closeChecklistModal();
            } else {
                alert('Failed to save checklist: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => {
            console.error(err);
            alert('Network error saving checklist.');
        });
    }

    // Close modal when clicking outside
    document.getElementById('checklistModal').addEventListener('click', function(e) {
        if (e.target === this) closeChecklistModal();
    });
</script>
</body>
</html>