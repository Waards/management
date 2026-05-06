<?php
/**
 * api_jobs.php
 * Handles: get, add, update, delete (soft delete using deleted_at)
 */
session_start();
require_once 'db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';
$body = json_decode(file_get_contents('php://input'), true) ?? [];

// Ensure the jobs table has a deleted_at column
try {
    $pdo->query("SELECT deleted_at FROM jobs LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE jobs ADD COLUMN deleted_at DATETIME DEFAULT NULL");
}

// ========== GET single job ==========
if ($action === 'get') {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Missing id']);
        exit;
    }
    $stmt = $pdo->prepare("SELECT * FROM jobs WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$id]);
    $job = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($job) {
        echo json_encode($job);
    } else {
        echo json_encode(['success' => false, 'message' => 'Job not found']);
    }
    exit;
}

// ========== ADD job ==========
if ($action === 'add') {
    $title    = trim($body['title'] ?? '');
    $position = trim($body['position'] ?? '');
    $salary   = trim($body['salary'] ?? '');
    $qual     = trim($body['qual'] ?? '');

    if (!$position) {
        echo json_encode(['success' => false, 'message' => 'Position is required']);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO jobs (title, position, salary, qualifications, created_at) VALUES (?, ?, ?, ?, NOW())");
    if ($stmt->execute([$title, $position, $salary, $qual])) {
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database insert failed']);
    }
    exit;
}

// ========== UPDATE job ==========
if ($action === 'update') {
    $id       = intval($body['id'] ?? 0);
    $title    = trim($body['title'] ?? '');
    $position = trim($body['position'] ?? '');
    $salary   = trim($body['salary'] ?? '');
    $qual     = trim($body['qual'] ?? '');

    if (!$id || !$position) {
        echo json_encode(['success' => false, 'message' => 'ID and position are required']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE jobs SET title = ?, position = ?, salary = ?, qualifications = ? WHERE id = ? AND deleted_at IS NULL");
    if ($stmt->execute([$title, $position, $salary, $qual, $id])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database update failed']);
    }
    exit;
}

// ========== DELETE job (soft delete) ==========
if ($action === 'delete') {
    $id = intval($body['id'] ?? $_GET['id'] ?? 0);
    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Missing job id']);
        exit;
    }

    // Optional: also soft delete linked applicants? (You can leave that to the UI)
    // $pdo->prepare("UPDATE applicants SET deleted_at = NOW() WHERE job_id = ?")->execute([$id]);

    $stmt = $pdo->prepare("UPDATE jobs SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL");
    if ($stmt->execute([$id])) {
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Job not found or already deleted']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Database delete failed']);
    }
    exit;
}

// ========== Default ==========
echo json_encode(['success' => false, 'message' => 'Invalid action']);