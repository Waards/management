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
$data = json_decode(file_get_contents('php://input'), true);
if (!$data || !isset($data['applicant_id'])) {
    returnError('Invalid request');
}

$applicant_id = intval($data['applicant_id']);
$items = is_array($data['items']) ? $data['items'] : [];

// Required items (must match the frontend’s required list)
$requiredItems = [
    'B. 2 Pcs 1x1 Picture White Background',
    'A. SSS ID E1 Form Personal Record',
    'B. Philhealth ID Or Form',
    'C. HDMF ID Or Form',
    'D. TIN ID',
    'G. PSA Birth Certificate',
    'H. Baranggay Clearance',
    'I. Cedula',
];

$checkedRequired = 0;
foreach ($items as $item) {
    if (in_array($item, $requiredItems)) {
        $checkedRequired++;
    }
}
$totalRequired = count($requiredItems);

if ($checkedRequired >= $totalRequired) {
    $newStatus = 'Done';
} elseif ($checkedRequired > 0 || count($items) > 0) {
    $newStatus = 'In Progress';
} else {
    $newStatus = 'Not Started';
}

$json = json_encode($items);

try {
    // Ensure columns exist
    try {
        $pdo->query("SELECT requirements_completed FROM applicants LIMIT 1");
    } catch (Exception $e) {
        $pdo->exec("ALTER TABLE applicants ADD COLUMN requirements_completed TEXT DEFAULT NULL");
    }
    try {
        $pdo->query("SELECT status_requirement FROM applicants LIMIT 1");
    } catch (Exception $e) {
        $pdo->exec("ALTER TABLE applicants ADD COLUMN status_requirement VARCHAR(50) DEFAULT 'Not Started'");
    }

    $stmt = $pdo->prepare("
        UPDATE applicants
        SET requirements_completed = ?,
            status_requirement = ?
        WHERE id = ? AND deleted_at IS NULL
    ");
    $stmt->execute([$json, $newStatus, $applicant_id]);

    // Optional activity log
    try {
        $logStmt = $pdo->prepare("INSERT INTO activity_log (user, action, details, created_at) VALUES (?, ?, ?, NOW())");
        $logStmt->execute([
            $username,
            'Update requirements',
            "Updated requirements for applicant $applicant_id: $checkedRequired/$totalRequired required items completed, status set to $newStatus"
        ]);
    } catch (Exception $e) {}

    echo json_encode(['success' => true, 'status' => $newStatus]);
} catch (Exception $e) {
    returnError('Database error: ' . $e->getMessage());
}