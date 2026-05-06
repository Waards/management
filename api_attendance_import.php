<?php
session_start();
require_once 'db_connect.php';
require_once 'vendor/autoload.php'; // PhpSpreadsheet

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$role = $_SESSION['role'] ?? '';
$department = $_SESSION['department'] ?? '';
if (!($role === 'super_admin' || $role === 'admin' || ($role === 'user' && $department === 'Admin'))) {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$month = isset($_POST['month']) ? intval($_POST['month']) : 0;
$year = isset($_POST['year']) ? intval($_POST['year']) : 0;
if ($month < 1 || $month > 12 || $year < 2000) {
    echo json_encode(['success' => false, 'message' => 'Invalid month or year']);
    exit;
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'File upload error']);
    exit;
}

$tmpPath = $_FILES['file']['tmp_name'];

try {
    $spreadsheet = IOFactory::load($tmpPath);
    $sheetNames = $spreadsheet->getSheetNames();

    // Month names for matching sheet name
    $monthNames = ['', 'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];
    $targetSheetName = 'AR -' . $monthNames[$month]; // e.g., "AR -JAN"

    $foundSheet = null;
    foreach ($sheetNames as $index => $name) {
        if (stripos($name, $targetSheetName) !== false) {
            $foundSheet = $spreadsheet->getSheet($index);
            break;
        }
    }

    if (!$foundSheet) {
        echo json_encode(['success' => false, 'message' => 'Sheet "' . $targetSheetName . '" not found in the file.']);
        exit;
    }

    $rows = $foundSheet->toArray(); // All rows as array

    // Find column indexes: we expect B = EE ID, C = Employee Name, F = Department, then day columns start at G
    $eeIdCol = 1; // B
    $nameCol = 2; // C
    $deptCol = 5; // F
    $firstDayCol = 6; // G

    // Determine last column with data (usually around 40–50)
    $lastCol = $foundSheet->getHighestColumn();
    $lastColIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($lastCol);

    // Determine number of days in month
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);

    // Prepare statement for inserting/updating attendance
    $checkStmt = $pdo->prepare("SELECT id FROM employees WHERE employee_id = ?");
    $attStmt = $pdo->prepare("INSERT INTO attendance (employee_id, date, status, remarks) VALUES (?, ?, ?, ?)
                               ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks)");

    $addedCount = 0;

    // Data rows start at row 8 (index 7) as per sample
    for ($r = 7; $r < count($rows); $r++) {
        $row = $rows[$r];
        if (empty($row[$eeIdCol]) || empty($row[$nameCol])) continue;

        $eeId = trim($row[$eeIdCol]);
        $fullName = trim($row[$nameCol]);
        $department = isset($row[$deptCol]) ? trim($row[$deptCol]) : '';

        // Find employee in DB by EE ID
        $checkStmt->execute([$eeId]);
        $emp = $checkStmt->fetch(PDO::FETCH_ASSOC);
        if (!$emp) {
            // Employee not found – optionally create a placeholder
            // You may decide to skip or create. We'll skip.
            continue;
        }
        $empId = $emp['id'];

        // Remarks column: it's usually near the end, after day columns. We'll find it.
        // In the sample, remarks is at column after attendance stats. Let's assume last column contains remarks.
        $remarks = '';
        if ($lastColIndex >= $firstDayCol + $daysInMonth) {
            $remarksCol = $lastColIndex; // last column
            if (isset($row[$remarksCol])) {
                $remarks = trim($row[$remarksCol]);
            }
        }

        // Process each day column
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $colIndex = $firstDayCol + ($d - 1);
            if ($colIndex > $lastColIndex) break;
            $cellValue = isset($row[$colIndex]) ? $row[$colIndex] : '';

            // Determine status: treat "True" or TRUE as present, "False" as absent
            $status = '';
            if (is_bool($cellValue)) {
                $status = $cellValue ? 'P' : 'A';
            } elseif (is_string($cellValue)) {
                $val = strtolower(trim($cellValue));
                if ($val === 'true' || $val === 'present') {
                    $status = 'P';
                } elseif ($val === 'false' || $val === 'absent') {
                    $status = 'A';
                } else {
                    // Any other non-empty string might indicate special leave – we'll skip or treat as P?
                    // For now, skip.
                    continue;
                }
            } else {
                // Null or other – skip
                continue;
            }

            $date = sprintf('%04d-%02d-%02d', $year, $month, $d);

            // Insert/update attendance
            $attStmt->execute([$empId, $date, $status, $remarks]);
            $addedCount++;
        }
    }

    echo json_encode(['success' => true, 'added' => $addedCount]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error processing file: ' . $e->getMessage()]);
}