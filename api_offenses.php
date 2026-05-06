<?php
header('Content-Type: application/json');
session_start();
require_once 'db_connect.php';
date_default_timezone_set('Asia/Manila');

function returnError($msg) { echo json_encode(['success' => false, 'message' => $msg]); exit; }

if (!isset($_SESSION['logged_in'])) returnError('Unauthorized');
$role = $_SESSION['role'] ?? '';
$department = $_SESSION['department'] ?? '';
$username = $_SESSION['username'] ?? 'System';
if (!($role === 'super_admin' || $role === 'admin' || ($role === 'user' && $department === 'Admin'))) {
    returnError('Unauthorized');
}

// Ensure employee_offenses table exists
$pdo->exec("CREATE TABLE IF NOT EXISTS employee_offenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    offense_level VARCHAR(20) NOT NULL,
    offense_code VARCHAR(50) NOT NULL,
    offense_name TEXT NOT NULL,
    incident_date DATE NOT NULL,
    notes TEXT DEFAULT NULL,
    penalty VARCHAR(100) DEFAULT NULL,
    recorded_by VARCHAR(100) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// Ensure employees table has required columns (if not, create minimal)
try {
    $pdo->query("SELECT id FROM employees LIMIT 1");
} catch (Exception $e) {
    // If table doesn't exist, create it from applicants with orientation = 'Done'
    $pdo->exec("CREATE TABLE IF NOT EXISTS employees (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_id VARCHAR(50) UNIQUE,
        full_name VARCHAR(255) NOT NULL,
        position VARCHAR(255),
        department VARCHAR(100),
        user_id INT NULL,
        status VARCHAR(50) DEFAULT 'Active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        deleted_at DATETIME DEFAULT NULL
    )");
    // Populate from applicants with orientation = 'Done'
    $pdo->exec("INSERT IGNORE INTO employees (full_name, position, employee_id, department)
                SELECT name, position, id, 'Operations'
                FROM applicants
                WHERE status_orientation = 'Done' AND deleted_at IS NULL");
}

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$data = json_decode(file_get_contents('php://input'), true) ?? [];

// Log helper
function logAction($pdo, $user, $act, $detail) {
    try {
        $pdo->prepare("INSERT INTO activity_log (user, action, details, created_at) VALUES (?,?,?,NOW())")->execute([$user, $act, $detail]);
    } catch(Exception $e) {}
}

// ─── GET employees (from employees table)
if ($action === 'getEmployees') {
    $stmt = $pdo->query("SELECT id, employee_id, full_name AS name, position, department, status FROM employees WHERE deleted_at IS NULL AND status != 'Resign' ORDER BY full_name ASC");
    echo json_encode(['success' => true, 'employees' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

// ─── GET offenses for an employee
if ($action === 'getOffenses') {
    $empId = intval($_GET['employee_id'] ?? 0);
    if (!$empId) returnError('Employee ID required');
    $stmt = $pdo->prepare("SELECT * FROM employee_offenses WHERE employee_id = ? ORDER BY incident_date DESC, created_at DESC");
    $stmt->execute([$empId]);
    echo json_encode(['success' => true, 'offenses' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

// ─── ADD offense
if ($action === 'addOffense') {
    $empId     = intval($data['employee_id'] ?? 0);
    $level     = trim($data['offense_level'] ?? '');
    $code      = trim($data['offense_code'] ?? '');
    $name      = trim($data['offense_name'] ?? '');
    $date      = trim($data['incident_date'] ?? '');
    $notes     = trim($data['notes'] ?? '');
    $penalty   = trim($data['penalty'] ?? '');

    if (!$empId || !$level || !$code || !$name || !$date) returnError('Missing required fields');

    $stmt = $pdo->prepare("INSERT INTO employee_offenses (employee_id, offense_level, offense_code, offense_name, incident_date, notes, penalty, recorded_by, created_at) VALUES (?,?,?,?,?,?,?,?,NOW())");
    $stmt->execute([$empId, $level, $code, $name, $date, $notes, $penalty, $username]);

    // Get employee name for log
    $empRow = $pdo->prepare("SELECT full_name FROM employees WHERE id = ?");
    $empRow->execute([$empId]);
    $empName = $empRow->fetchColumn() ?: 'ID '.$empId;

    logAction($pdo, $username, 'Record Offense', "Recorded $level offense '$name' for employee: $empName");
    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    exit;
}

// ─── DELETE offense
if ($action === 'deleteOffense') {
    $id = intval($data['id'] ?? 0);
    if (!$id) returnError('ID required');
    $pdo->prepare("DELETE FROM employee_offenses WHERE id = ?")->execute([$id]);
    logAction($pdo, $username, 'Delete Offense', "Deleted offense record ID $id");
    echo json_encode(['success' => true]);
    exit;
}

// ─── SEARCH EMPLOYEES (for autocomplete)
if ($action === 'searchEmployees') {
    $query = trim($_GET['q'] ?? '');
    if (strlen($query) < 2) {
        echo json_encode([]);
        exit;
    }
    $search = "%$query%";
    $stmt = $pdo->prepare("
        SELECT id, full_name AS name, employee_id AS employee_code, position
        FROM employees
        WHERE (full_name LIKE ? OR employee_id LIKE ?)
          AND deleted_at IS NULL
          AND (status IS NULL OR status != 'Resign')
        ORDER BY full_name
        LIMIT 10
    ");
    $stmt->execute([$search, $search]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($results);
    exit;
}

// ─── GET offense summary per employee (count per level)
if ($action === 'getSummary') {
    $stmt = $pdo->query("
        SELECT e.id, e.full_name AS name, e.position, e.employee_id, e.department,
            SUM(CASE WHEN eo.offense_level = 'level1' THEN 1 ELSE 0 END) AS level1_count,
            SUM(CASE WHEN eo.offense_level = 'level2' THEN 1 ELSE 0 END) AS level2_count,
            SUM(CASE WHEN eo.offense_level = 'level3' THEN 1 ELSE 0 END) AS level3_count,
            SUM(CASE WHEN eo.offense_level = 'level3t' THEN 1 ELSE 0 END) AS level3t_count,
            SUM(CASE WHEN eo.offense_level = 'nct' THEN 1 ELSE 0 END) AS nct_count,
            COUNT(eo.id) AS total_offenses
        FROM employees e
        LEFT JOIN employee_offenses eo ON eo.employee_id = e.id
        WHERE e.deleted_at IS NULL AND (e.status IS NULL OR e.status != 'Resign')
        GROUP BY e.id
        ORDER BY total_offenses DESC, e.full_name ASC
    ");
    echo json_encode(['success' => true, 'summary' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

returnError('Invalid action');