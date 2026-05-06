<?php
session_start();
require_once 'db_connect.php';

// ========== Authentication (matches manage_deployment.php) ==========
if (!isset($_SESSION['logged_in'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$role = $_SESSION['role'] ?? '';
$department = $_SESSION['department'] ?? '';
if (!($role === 'super_admin' || $role === 'hr' || $role === 'admin' || ($role === 'user' && (strtolower($department) === 'hr' || strtolower($department) === 'admin')))) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$username = $_SESSION['username'] ?? 'System';
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

// ========== Ensure required columns exist ==========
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
    $pdo->query("SELECT checklist FROM applicants LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE applicants ADD COLUMN checklist TEXT DEFAULT NULL");
}

// ========== Prepare log statement (ignore if table doesn't exist) ==========
$logStmt = null;
try {
    $logStmt = $pdo->prepare("INSERT INTO activity_log (user, action, details, created_at) VALUES (?, ?, ?, NOW())");
} catch (Exception $e) {
    // logging not available – continue
}

function logAction($pdo, $username, $action, $details) {
    global $logStmt;
    if ($logStmt) {
        try {
            $logStmt->execute([$username, $action, $details]);
        } catch (Exception $e) {
            // ignore logging errors
        }
    }
}

// Helper to get applicant name
function getApplicantName($pdo, $id) {
    $stmt = $pdo->prepare("SELECT name FROM applicants WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetchColumn();
}

// ========== Process actions ==========
if ($action === 'updateStartingDate') {
    $id = $data['id'] ?? 0;
    $date = $data['starting_date'] ?? null;
    $stmt = $pdo->prepare("UPDATE applicants SET starting_date = ? WHERE id = ?");
    $success = $stmt->execute([$date, $id]);
    if (!$success) {
        $error = $stmt->errorInfo();
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $error[2]]);
        exit;
    }
    $applicantName = getApplicantName($pdo, $id);
    logAction($pdo, $username, 'Update starting date', "Applicant \"$applicantName\" (ID $id) starting date set to $date");
    echo json_encode(['success' => true]);

} elseif ($action === 'updateField') {
    $id = $data['id'] ?? 0;
    $field = $data['field'] ?? '';
    $value = $data['value'] ?? '';
    $allowedFields = ['employee_id', 'biometric_id'];
    if (!in_array($field, $allowedFields)) {
        echo json_encode(['success' => false, 'message' => 'Invalid field']);
        exit;
    }
    $stmt = $pdo->prepare("UPDATE applicants SET $field = ? WHERE id = ?");
    $success = $stmt->execute([$value, $id]);
    if (!$success) {
        $error = $stmt->errorInfo();
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $error[2]]);
        exit;
    }
    $applicantName = getApplicantName($pdo, $id);
    $fieldLabel = ($field === 'employee_id') ? 'Employee ID' : 'Biometric ID';
    logAction($pdo, $username, "Update $fieldLabel", "Applicant \"$applicantName\" (ID $id) $fieldLabel set to '$value'");
    echo json_encode(['success' => true]);

} elseif ($action === 'toggleDeploy') {
    $id = $data['id'] ?? 0;
    $stmt = $pdo->prepare("SELECT deployed FROM applicants WHERE id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetchColumn();
    $new = $current ? 0 : 1;
    $stmt = $pdo->prepare("UPDATE applicants SET deployed = ? WHERE id = ?");
    $success = $stmt->execute([$new, $id]);
    if (!$success) {
        $error = $stmt->errorInfo();
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $error[2]]);
        exit;
    }
    $applicantName = getApplicantName($pdo, $id);
    $statusText = $new ? 'deployed' : 'undeployed';
    logAction($pdo, $username, 'Toggle deploy', "Applicant \"$applicantName\" (ID $id) marked as $statusText");
    echo json_encode(['success' => true, 'deployed' => $new]);

} elseif ($action === 'delete') {
    $id = $data['id'] ?? 0;
    $applicantName = getApplicantName($pdo, $id);
    $stmt = $pdo->prepare("UPDATE applicants SET deleted_at = NOW() WHERE id = ?");
    $success = $stmt->execute([$id]);
    if (!$success) {
        $error = $stmt->errorInfo();
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $error[2]]);
        exit;
    }
    logAction($pdo, $username, 'Soft delete applicant', "Soft deleted applicant \"$applicantName\" (ID $id)");
    echo json_encode(['success' => true]);

} elseif ($action === 'getChecklist') {
    $id = $data['id'] ?? 0;
    $stmt = $pdo->prepare("SELECT checklist FROM applicants WHERE id = ?");
    $stmt->execute([$id]);
    $checklist = $stmt->fetchColumn();
    $checklistArray = $checklist ? json_decode($checklist, true) : [];
    echo json_encode(['success' => true, 'checklist' => $checklistArray]);

} elseif ($action === 'updateChecklist') {
    $id = $data['id'] ?? 0;
    $checklist = $data['checklist'] ?? [];
    if (!is_array($checklist)) {
        echo json_encode(['success' => false, 'message' => 'Invalid checklist format']);
        exit;
    }
    $json = json_encode($checklist);
    $stmt = $pdo->prepare("UPDATE applicants SET checklist = ? WHERE id = ?");
    $success = $stmt->execute([$json, $id]);
    if (!$success) {
        $error = $stmt->errorInfo();
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $error[2]]);
        exit;
    }
    $applicantName = getApplicantName($pdo, $id);
    logAction($pdo, $username, 'Update checklist', "Updated checklist for applicant \"$applicantName\" (ID $id)");
    echo json_encode(['success' => true]);

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}