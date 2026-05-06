<?php
header('Content-Type: application/json');
session_start();
require_once 'db_connect.php';

function returnError($message) {
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

// Authentication
if (!isset($_SESSION['logged_in'])) {
    returnError('Unauthorized');
}
$role = $_SESSION['role'] ?? '';
$department = $_SESSION['department'] ?? '';
if (!($role === 'super_admin' || $role === 'admin' || $role === 'hr' || ($role === 'user' && ($department === 'Admin' || $department === 'HR')))) {
    returnError('Access denied');
}

$username = $_SESSION['username'] ?? 'System';
$action = $_GET['action'] ?? '';

// ----------------------------------------------------------------------
// LIST EMPLOYEES (only non-deleted)
if ($action === 'list') {
    try {
        $stmt = $pdo->query("SELECT * FROM employees WHERE deleted_at IS NULL ORDER BY full_name ASC");
        $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $employees]);
    } catch (Exception $e) {
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// GET SINGLE EMPLOYEE
elseif ($action === 'get') {
    try {
        $id = intval($_GET['id'] ?? 0);
        if (!$id) returnError('ID required');
        $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$id]);
        $emp = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$emp) returnError('Employee not found');
        echo json_encode($emp);
    } catch (Exception $e) {
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// ADD EMPLOYEE
elseif ($action === 'add') {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) returnError('Invalid JSON');

        $employee_id = trim($data['employee_id'] ?? '');
        $full_name   = trim($data['full_name'] ?? '');
        $department  = trim($data['department'] ?? '');
        $position    = trim($data['position'] ?? '');
        $hired       = $data['hired'] ?? null;
        $status      = $data['status'] ?? 'Active';  // must be a valid enum value

        if (!$employee_id || !$full_name || !$department) {
            returnError('Employee ID, Full Name, and Department are required.');
        }

        // Check duplicate employee_id
        $stmt = $pdo->prepare("SELECT id FROM employees WHERE employee_id = ?");
        $stmt->execute([$employee_id]);
        if ($stmt->fetch()) returnError('Employee ID already exists');

        $stmt = $pdo->prepare("INSERT INTO employees (employee_id, full_name, department, position, hired, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$employee_id, $full_name, $department, $position, $hired, $status]);

        // Log activity (optional)
        try {
            $logStmt = $pdo->prepare("INSERT INTO activity_log (user, action, details, created_at) VALUES (?, ?, ?, NOW())");
            $logStmt->execute([$username, 'Add employee', "Added employee: $employee_id - $full_name"]);
        } catch (Exception $e) { /* ignore log errors */ }

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// UPDATE EMPLOYEE
elseif ($action === 'update') {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) returnError('Invalid JSON');

        $id = intval($data['id'] ?? 0);
        if (!$id) returnError('ID required');

        $employee_id = trim($data['employee_id'] ?? '');
        $full_name   = trim($data['full_name'] ?? '');
        $department  = trim($data['department'] ?? '');
        $position    = trim($data['position'] ?? '');
        $hired       = $data['hired'] ?? null;
        $status      = $data['status'] ?? 'Active';

        if (!$employee_id || !$full_name || !$department) {
            returnError('Employee ID, Full Name, and Department are required.');
        }

        // Check duplicate employee_id (excluding current)
        $stmt = $pdo->prepare("SELECT id FROM employees WHERE employee_id = ? AND id != ?");
        $stmt->execute([$employee_id, $id]);
        if ($stmt->fetch()) returnError('Employee ID already exists');

        $stmt = $pdo->prepare("UPDATE employees SET employee_id=?, full_name=?, department=?, position=?, hired=?, status=? WHERE id=?");
        $stmt->execute([$employee_id, $full_name, $department, $position, $hired, $status, $id]);

        // Log activity
        try {
            $logStmt = $pdo->prepare("INSERT INTO activity_log (user, action, details, created_at) VALUES (?, ?, ?, NOW())");
            $logStmt->execute([$username, 'Update employee', "Updated employee ID $id"]);
        } catch (Exception $e) { }

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// SOFT DELETE EMPLOYEE (set deleted_at)
elseif ($action === 'delete') {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = intval($data['id'] ?? 0);
        if (!$id) returnError('ID required');

        $stmt = $pdo->prepare("SELECT full_name, employee_id FROM employees WHERE id = ?");
        $stmt->execute([$id]);
        $emp = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$emp) returnError('Employee not found');

        // Soft delete: set deleted_at
        $stmt = $pdo->prepare("UPDATE employees SET deleted_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);

        // Log activity
        try {
            $logStmt = $pdo->prepare("INSERT INTO activity_log (user, action, details, created_at) VALUES (?, ?, ?, NOW())");
            $logStmt->execute([$username, 'Delete employee', "Soft deleted employee: {$emp['employee_id']} - {$emp['full_name']}"]);
        } catch (Exception $e) { }

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// RESTORE EMPLOYEE (set deleted_at = NULL)
elseif ($action === 'restore') {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = intval($data['id'] ?? 0);
        if (!$id) returnError('ID required');

        $stmt = $pdo->prepare("UPDATE employees SET deleted_at = NULL WHERE id = ?");
        $stmt->execute([$id]);

        // Log activity
        try {
            $logStmt = $pdo->prepare("INSERT INTO activity_log (user, action, details, created_at) VALUES (?, ?, ?, NOW())");
            $logStmt->execute([$username, 'Restore employee', "Restored employee ID $id"]);
        } catch (Exception $e) { }

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
else {
    returnError('Invalid action');
}