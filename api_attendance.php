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

$action = $_GET['action'] ?? '';

// ----------------------------------------------------------------------
// LIST ATTENDANCE for a given month/year
if ($action === 'list') {
    try {
        $year = intval($_GET['year'] ?? date('Y'));
        $month = intval($_GET['month'] ?? date('m'));

        // Get all non-deleted employees
        $empStmt = $pdo->query("SELECT id, employee_id, full_name, department, position FROM employees WHERE deleted_at IS NULL ORDER BY full_name");
        $employees = $empStmt->fetchAll(PDO::FETCH_ASSOC);

        // Get attendance for the given month
        $start = "$year-$month-01";
        $end = date('Y-m-t', strtotime($start));
        $attStmt = $pdo->prepare("SELECT employee_id, DAY(date) as day, status, time_in, time_out, remarks FROM attendance WHERE date BETWEEN ? AND ? ORDER BY id ASC");
        $attStmt->execute([$start, $end]);
        $attRows = $attStmt->fetchAll(PDO::FETCH_ASSOC);

        // Group attendance by employee
        $attByEmp = [];
        foreach ($attRows as $a) {
            $attByEmp[$a['employee_id']][$a['day']] = [
                'status' => $a['status'],
                'timeIn' => $a['time_in'],
                'timeOut' => $a['time_out'],
                'remarks' => $a['remarks']
            ];
        }

        // Build result
        $result = [];
        foreach ($employees as $emp) {
            $result[] = [
                'id' => $emp['id'],
                'ee_id' => $emp['employee_id'],
                'name' => $emp['full_name'],
                'department' => $emp['department'],
                'position' => $emp['position'] ?? '',
                'status' => 'Active',
                'days' => $attByEmp[$emp['id']] ?? []
            ];
        }

        echo json_encode(['success' => true, 'data' => $result]);
    } catch (Exception $e) {
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// SAVE (insert/update) a single attendance record
elseif ($action === 'save') {
    try {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        if (!$data) {
            returnError('Invalid JSON: ' . json_last_error_msg());
        }

        $employee_id = intval($data['employee_id'] ?? 0);
        $date = $data['date'] ?? '';
        $status = $data['status'] ?? '';
        $timeIn = $data['timeIn'] ?? null;   // from frontend (timeIn)
        $timeOut = $data['timeOut'] ?? null; // from frontend
        $remarks = trim($data['remarks'] ?? '');

        if (!$employee_id || !$date) {
            returnError('Missing employee_id or date');
        }

        // Validate status against allowed values (empty allowed)
        $allowedStatuses = ['P', 'A', 'L', 'U', 'RD', 'HD', 'OL', 'HL', ''];
        if (!in_array($status, $allowedStatuses)) {
            returnError('Invalid status');
        }

        // If status is empty, set to null
        if ($status === '') {
            $status = null;
        }

        // Check if employee exists and not deleted
        $checkEmp = $pdo->prepare("SELECT id FROM employees WHERE id = ? AND deleted_at IS NULL");
        $checkEmp->execute([$employee_id]);
        if (!$checkEmp->fetch()) {
            returnError('Employee not found or deleted');
        }

        // Check for existing record
        $checkAtt = $pdo->prepare("SELECT id FROM attendance WHERE employee_id = ? AND date = ? LIMIT 1");
        $checkAtt->execute([$employee_id, $date]);
        $existing = $checkAtt->fetch();

        if ($existing) {
            $stmt = $pdo->prepare("UPDATE attendance SET status = ?, time_in = ?, time_out = ?, remarks = ? WHERE id = ?");
            $result = $stmt->execute([$status, $timeIn, $timeOut, $remarks, $existing['id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO attendance (employee_id, date, status, time_in, time_out, remarks) VALUES (?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([$employee_id, $date, $status, $timeIn, $timeOut, $remarks]);
        }

        if ($result) {
            echo json_encode(['success' => true]);
        } else {
            returnError('Database error: failed to save');
        }
    } catch (Exception $e) {
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
else {
    returnError('Invalid action');
}