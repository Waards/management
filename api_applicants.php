<?php
header('Content-Type: application/json');
session_start();
require_once 'db_connect.php';

function returnError($message) {
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

if (!isset($_SESSION['logged_in'])) {
    returnError('Unauthorized');
}
$role = $_SESSION['role'] ?? '';
$department = $_SESSION['department'] ?? '';
if (!($role === 'super_admin' || $role === 'admin' || $role === 'hr' || ($role === 'user' && (strtolower($department) === 'hr' || strtolower($department) === 'admin')))) {
    returnError('Unauthorized');
}

$username = $_SESSION['username'] ?? 'System';
$action = $_GET['action'] ?? '';
$data = json_decode(file_get_contents('php://input'), true);

// Helper: ensure column is VARCHAR(50) (not ENUM)
function ensureVarcharColumn($pdo, $table, $column, $default = 'Not Started') {
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM $table LIKE '$column'");
        $col = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$col) {
            $pdo->exec("ALTER TABLE $table ADD COLUMN $column VARCHAR(50) DEFAULT '$default'");
        } else {
            $type = $col['Type'];
            if (stripos($type, 'enum') !== false || !preg_match('/varchar\((\d+)\)/i', $type, $matches) || $matches[1] < 50) {
                $pdo->exec("ALTER TABLE $table MODIFY $column VARCHAR(50) DEFAULT '$default'");
            }
        }
    } catch (Exception $e) {
        // ignore
    }
}

// Ensure all status columns are VARCHAR(50)
ensureVarcharColumn($pdo, 'applicants', 'status_screening', 'Not Started');
ensureVarcharColumn($pdo, 'applicants', 'status_initial_interview', 'Not Started');
ensureVarcharColumn($pdo, 'applicants', 'status_final_interview', 'Not Started');
ensureVarcharColumn($pdo, 'applicants', 'status_requirement', 'Not Started');
ensureVarcharColumn($pdo, 'applicants', 'status_orientation', 'Not Started');

// Ensure reason columns exist as TEXT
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

// ===== NEW: requirement_reject_reason column =====
try {
    $pdo->query("SELECT requirement_reject_reason FROM applicants LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN requirement_reject_reason TEXT DEFAULT NULL");
}

// ===== NEW: orientation_reject_reason column =====
try {
    $pdo->query("SELECT orientation_reject_reason FROM applicants LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN orientation_reject_reason TEXT DEFAULT NULL");
}

// Ensure orientation_type column exists as TEXT
try {
    $pdo->query("SELECT orientation_type FROM applicants LIMIT 1");
    $pdo->exec("ALTER TABLE applicants MODIFY COLUMN orientation_type TEXT DEFAULT NULL");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN orientation_type TEXT DEFAULT NULL");
}

// Ensure deleted_at column exists (for soft delete)
try {
    $pdo->query("SELECT deleted_at FROM applicants LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN deleted_at DATETIME DEFAULT NULL");
}

// Ensure locked column exists (for unqualified lock)
try {
    $pdo->query("SELECT locked FROM applicants LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN locked TINYINT(1) DEFAULT 0");
}

// Prepare log statement
$logStmt = null;
try {
    $logStmt = $pdo->prepare("INSERT INTO activity_log (user, action, details, created_at) VALUES (?, ?, ?, NOW())");
} catch (Exception $e) {
    // ignore
}

function logAction($pdo, $username, $action, $details) {
    global $logStmt;
    if ($logStmt) {
        try {
            $logStmt->execute([$username, $action, $details]);
        } catch (Exception $e) {}
    }
}

// ========== RECRUITMENT BOARD ACTIONS ==========

// ----------------------------------------------------------------------
// GET single applicant
if ($action === 'get' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM applicants WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$id]);
    $applicant = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($applicant) {
        echo json_encode($applicant);
    } else {
        returnError('Applicant not found');
    }
    exit;
}

// ----------------------------------------------------------------------
// ADD applicant (with optional CV upload)
if ($action === 'add') {
    $name = trim($_POST['name'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $job_id = !empty($_POST['job_id']) ? intval($_POST['job_id']) : null;

    if (!$name || !$position) {
        returnError('Name and position are required');
    }

    // Handle file upload
    $resume_path = '';
    if (isset($_FILES['cv']) && $_FILES['cv']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['cv'];
        if ($file['type'] !== 'application/pdf') {
            returnError('Only PDF files are allowed');
        }
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('cv_') . '.' . $ext;
        $upload_dir = 'uploads/cvs/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $dest = $upload_dir . $filename;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $resume_path = $dest;
        } else {
            returnError('Failed to upload CV');
        }
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO applicants (name, position, job_id, resume_path, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$name, $position, $job_id, $resume_path]);

    logAction($pdo, $username, 'Add applicant', "Added applicant: $name, position: $position");

    $pdo->commit();
    echo json_encode(['success' => true]);
    exit;
}

// ----------------------------------------------------------------------
// UPDATE applicant (name, position, job_id)
if ($action === 'update') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        returnError('Invalid JSON');
    }

    $id = intval($data['id'] ?? 0);
    $name = trim($data['name'] ?? '');
    $position = trim($data['position'] ?? '');
    $job_id = !empty($data['job_id']) ? intval($data['job_id']) : null;

    if (!$id || !$name || !$position) {
        returnError('Missing required fields (id, name, position)');
    }

    // Get old values for logging
    $stmt = $pdo->prepare("SELECT name, position FROM applicants WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$id]);
    $old = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$old) {
        returnError('Applicant not found');
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("UPDATE applicants SET name = ?, position = ?, job_id = ? WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$name, $position, $job_id, $id]);

    logAction($pdo, $username, 'Update applicant', "Updated applicant ID $id: {$old['name']} -> $name, {$old['position']} -> $position");

    $pdo->commit();
    echo json_encode(['success' => true]);
    exit;
}

// ----------------------------------------------------------------------
// DELETE applicant (soft delete)
if ($action === 'delete') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        returnError('Invalid JSON');
    }
    $id = intval($data['id'] ?? 0);
    if (!$id) {
        returnError('ID required');
    }

    // Get applicant name for logging
    $stmt = $pdo->prepare("SELECT name FROM applicants WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$id]);
    $applicant = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$applicant) {
        returnError('Applicant not found');
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("UPDATE applicants SET deleted_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);

    logAction($pdo, $username, 'Delete applicant', "Soft deleted applicant ID $id: {$applicant['name']}");

    $pdo->commit();
    echo json_encode(['success' => true]);
    exit;
}

// ----------------------------------------------------------------------
// TOGGLE LOCK (for unqualified page)
if ($action === 'toggleLock') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        returnError('Invalid JSON');
    }
    $id = intval($data['id'] ?? 0);
    if (!$id) {
        returnError('ID required');
    }

    // Get current lock status and applicant name
    $stmt = $pdo->prepare("SELECT locked, name FROM applicants WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$id]);
    $applicant = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$applicant) {
        returnError('Applicant not found');
    }

    $newValue = $applicant['locked'] ? 0 : 1;
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("UPDATE applicants SET locked = ? WHERE id = ?");
    $stmt->execute([$newValue, $id]);

    // Log the action
    $actionText = $newValue ? 'Lock applicant' : 'Unlock applicant';
    logAction($pdo, $username, $actionText, "Toggled lock for applicant ID $id: {$applicant['name']}");

    $pdo->commit();
    echo json_encode(['success' => true, 'locked' => $newValue]);
    exit;
}

// ----------------------------------------------------------------------
// UPDATE STATUS (screening, initial, final) – with reason
if ($action === 'updateStatus') {
    try {
        $id = intval($data['id'] ?? 0);
        $stage = $data['stage'] ?? '';
        $status = $data['status'] ?? '';
        $reason = $data['reason'] ?? null;

        if (!$id || !$stage || !$status) {
            returnError('Missing parameters');
        }

        $statusMap = [
            'screening' => 'status_screening',
            'initial'   => 'status_initial_interview',
            'final'     => 'status_final_interview'
        ];
        $reasonMap = [
            'screening' => 'screening_reject_reason',
            'initial'   => 'initial_reject_reason',
            'final'     => 'final_reject_reason'
        ];

        if (!isset($statusMap[$stage]) || !isset($reasonMap[$stage])) {
            returnError('Invalid stage');
        }

        $statusCol = $statusMap[$stage];
        $reasonCol = $reasonMap[$stage];

        $stmt = $pdo->prepare("UPDATE applicants SET $statusCol = ?, $reasonCol = ? WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$status, $reason, $id]);

        // Log
        $applicantName = $pdo->prepare("SELECT name FROM applicants WHERE id = ?");
        $applicantName->execute([$id]);
        $name = $applicantName->fetchColumn();
        logAction($pdo, $username, "Update $stage", "Applicant \"$name\" (ID $id) $stage status set to $status" . ($reason ? " with reason: $reason" : ""));

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// UPDATE ORIENTATION – also updates status_orientation
if ($action === 'updateOrientation') {
    try {
        $id = intval($data['id'] ?? 0);
        $orientations = $data['orientations'] ?? [];

        if (!is_array($orientations)) {
            $orientations = [];
        }

        $json = json_encode($orientations);
        $newOrientationStatus = empty($orientations) ? 'Not Started' : 'Done';

        $stmt = $pdo->prepare("UPDATE applicants SET orientation_type = ?, status_orientation = ? WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$json, $newOrientationStatus, $id]);

        // Log
        $applicantName = $pdo->prepare("SELECT name FROM applicants WHERE id = ?");
        $applicantName->execute([$id]);
        $name = $applicantName->fetchColumn();
        $oriText = empty($orientations) ? 'None' : implode(', ', $orientations);
        logAction($pdo, $username, 'Update orientation', "Applicant \"$name\" (ID $id) orientation set to $oriText (status: $newOrientationStatus)");

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ========== NEW: REJECT REQUIREMENT ==========
if ($action === 'rejectRequirement') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        returnError('Invalid JSON');
    }
    $id = intval($data['id'] ?? 0);
    $reason = trim($data['reason'] ?? '');
    if (!$id) {
        returnError('Applicant ID required');
    }
    if (!$reason) {
        returnError('Please provide a reason for rejection.');
    }

    // Get applicant name for logging
    $stmt = $pdo->prepare("SELECT name FROM applicants WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$id]);
    $applicant = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$applicant) {
        returnError('Applicant not found');
    }

    $pdo->beginTransaction();

    // Set requirement status to 'Failed' and store reason, clear completed requirements
    $stmt = $pdo->prepare("UPDATE applicants SET status_requirement = 'Failed', requirement_reject_reason = ?, requirements_completed = NULL WHERE id = ?");
    $stmt->execute([$reason, $id]);

    // Clear orientation data
    $stmt = $pdo->prepare("UPDATE applicants SET orientation_type = NULL, status_orientation = 'Not Started' WHERE id = ?");
    $stmt->execute([$id]);

    // Log the action
    logAction($pdo, $username, 'Reject requirement', "Applicant \"{$applicant['name']}\" (ID $id) rejected at requirement stage. Reason: $reason");

    $pdo->commit();
    echo json_encode(['success' => true]);
    exit;
}

// ========== NEW: REJECT ORIENTATION ==========
if ($action === 'rejectOrientation') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        returnError('Invalid JSON');
    }
    $id = intval($data['id'] ?? 0);
    $reason = trim($data['reason'] ?? '');
    if (!$id) {
        returnError('Applicant ID required');
    }
    if (!$reason) {
        returnError('Please provide a reason for rejection.');
    }

    // Get applicant name for logging
    $stmt = $pdo->prepare("SELECT name FROM applicants WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$id]);
    $applicant = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$applicant) {
        returnError('Applicant not found');
    }

    $pdo->beginTransaction();

    // Set orientation status to 'Reject' and store reason
    $stmt = $pdo->prepare("UPDATE applicants SET status_orientation = 'Reject', orientation_reject_reason = ? WHERE id = ?");
    $stmt->execute([$reason, $id]);

    // Log the action
    logAction($pdo, $username, 'Reject orientation', "Applicant \"{$applicant['name']}\" (ID $id) rejected at orientation stage. Reason: $reason");

    $pdo->commit();
    echo json_encode(['success' => true]);
    exit;
}

// ----------------------------------------------------------------------
returnError('Invalid action');