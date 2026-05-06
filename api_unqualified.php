<?php
header('Content-Type: application/json');
session_start();
require_once 'db_connect.php';

function returnError($message) {
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

// Authorization: same as other pages
if (!isset($_SESSION['logged_in'])) {
    returnError('Unauthorized');
}
$role = $_SESSION['role'] ?? '';
$department = $_SESSION['department'] ?? '';
if (!($role === 'super_admin' || $role === 'admin' || $role === 'hr' || ($role === 'user' && ($department === 'HR' || $department === 'Admin')))) {
    returnError('Unauthorized');
}

$username = $_SESSION['username'] ?? 'System';

$data = json_decode(file_get_contents('php://input'), true);
if (!$data || !isset($data['action']) || !isset($data['id'])) {
    returnError('Invalid request');
}

$action = $data['action'];
$id = intval($data['id']);

// Prepare log statement
try {
    $logStmt = $pdo->prepare("INSERT INTO activity_log (user, action, details, created_at) VALUES (?, ?, ?, NOW())");
} catch (Exception $e) {
    returnError('Log preparation failed: ' . $e->getMessage());
}

// ----------------------------------------------------------------------
// RESTORE applicant
if ($action === 'restore') {
    // Check if locked
    $stmt = $pdo->prepare("SELECT locked, name FROM applicants WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$id]);
    $applicant = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$applicant) returnError('Applicant not found');
    if ($applicant['locked']) returnError('Cannot restore a locked applicant');

    $pdo->beginTransaction();
    // Reset all stages to 'Not Started', remove deleted_at, set deployed=0, locked=0
    $stmt = $pdo->prepare("UPDATE applicants SET 
        status_screening = 'Not Started',
        status_initial_interview = 'Not Started',
        status_final_interview = 'Not Started',
        status_requirement = 'Not Started',
        status_orientation = 'Not Started',
        deployed = 0,
        locked = 0,
        deleted_at = NULL
        WHERE id = ?");
    $stmt->execute([$id]);

    // Also reset requirements_completed
    $stmt2 = $pdo->prepare("UPDATE applicants SET requirements_completed = NULL WHERE id = ?");
    $stmt2->execute([$id]);

    // Log the action
    $logStmt->execute([$username, 'Restore applicant', "Restored applicant ID $id: {$applicant['name']}"]);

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

    // Ensure locked column exists
    try {
        $pdo->query("SELECT locked FROM applicants LIMIT 1");
    } catch (Exception $e) {
        $pdo->exec("ALTER TABLE applicants ADD COLUMN locked TINYINT(1) DEFAULT 0");
    }

    // Get current lock status and applicant name
    $stmt = $pdo->prepare("SELECT locked, name FROM applicants WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$id]);
    $applicant = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$applicant) {
        returnError('Applicant not found');
    }

    $newValue = $applicant['locked'] ? 0 : 1;
    $stmt = $pdo->prepare("UPDATE applicants SET locked = ? WHERE id = ?");
    $success = $stmt->execute([$newValue, $id]);

    if (!$success) {
        returnError('Database update failed');
    }

    // Log the action
    $actionText = $newValue ? 'Lock applicant' : 'Unlock applicant';
    logAction($pdo, $username, $actionText, "Toggled lock for applicant ID $id: {$applicant['name']}");

    echo json_encode(['success' => true, 'locked' => $newValue]);
    exit;
}

// ----------------------------------------------------------------------
// SOFT DELETE applicant
elseif ($action === 'delete') {
    // Check if locked
    $stmt = $pdo->prepare("SELECT locked, name FROM applicants WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$id]);
    $applicant = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$applicant) returnError('Applicant not found');
    if ($applicant['locked']) returnError('Cannot delete a locked applicant');

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("UPDATE applicants SET deleted_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);

    // Log the action
    $logStmt->execute([$username, 'Delete applicant', "Soft deleted applicant ID $id: {$applicant['name']}"]);

    $pdo->commit();
    echo json_encode(['success' => true]);
    exit;
}

// ----------------------------------------------------------------------
else {
    returnError('Invalid action');
}