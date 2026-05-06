<?php
header('Content-Type: application/json');
session_start();
require_once 'db_connect.php';

function returnError($message) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

// Authentication check
if (!isset($_SESSION['logged_in'])) {
    returnError('Unauthorized');
}
$role = $_SESSION['role'] ?? '';
$department = $_SESSION['department'] ?? '';
if (!($role === 'super_admin' || $role === 'admin' || ($role === 'user' && strtolower($department) === 'admin'))) {
    returnError('Unauthorized');
}

$username = $_SESSION['username'] ?? 'System';
$action = $_GET['action'] ?? '';

try {
    $logStmt = $pdo->prepare("INSERT INTO activity_log (user, action, details, created_at) VALUES (?, ?, ?, NOW())");
} catch (Exception $e) {
    returnError('Log preparation failed: ' . $e->getMessage());
}

// ----------------------------------------------------------------------
// GET NEXT ITEM CODE (read‑only, does not increment)
if ($action === 'getNextCode') {
    try {
        $type = $_GET['type'] ?? '';
        if (!in_array($type, ['Supply', 'Equipment'])) {
            returnError('Invalid type');
        }

        // Ensure counter table exists
        $pdo->exec("CREATE TABLE IF NOT EXISTS item_code_counters (
            id INT AUTO_INCREMENT PRIMARY KEY,
            type VARCHAR(20) NOT NULL UNIQUE,
            last_number INT NOT NULL DEFAULT 0
        )");

        // Get current last_number (no lock, just read)
        $stmt = $pdo->prepare("SELECT last_number FROM item_code_counters WHERE type = ?");
        $stmt->execute([$type]);
        $counter = $stmt->fetch(PDO::FETCH_ASSOC);

        $next = $counter ? $counter['last_number'] + 1 : 1;
        $prefix = ($type === 'Supply') ? 'SUP' : 'EQUIP';
        $code = $prefix . '-' . str_pad($next, 3, '0', STR_PAD_LEFT);
        echo json_encode(['success' => true, 'code' => $code]);
    } catch (Exception $e) {
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// ADD NEW ITEM (now increments counter atomically and includes price + beginning_balance)
elseif ($action === 'add') {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) returnError('Invalid JSON input');

        $item_code = trim($data['item_code'] ?? '');
        $name = trim($data['name'] ?? '');
        $type = $data['type'] ?? '';
        $category = trim($data['category'] ?? '');
        $price = floatval($data['price'] ?? 0);
        $unit = $data['unit'] ?? '';
        $reorder_level = intval($data['reorder_level'] ?? 0);
        $qty_on_hand = intval($data['qty_on_hand'] ?? 0);
        $beginning_balance = intval($data['beginning_balance'] ?? $qty_on_hand); // Default to qty_on_hand if not provided
        $description = trim($data['description'] ?? '');

        if (!$item_code || !$name || !$type || !$category || !$unit) {
            returnError('Missing required fields');
        }

        // Start transaction
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT id FROM stock_items WHERE item_code = ?");
        $stmt->execute([$item_code]);
        if ($stmt->fetch()) {
            $pdo->rollBack();
            returnError('Item code already exists. Please choose a different code.');
        }

        $prefix = ($type === 'Supply') ? 'SUP' : 'EQUIP';
        if (preg_match('/^' . $prefix . '-0*(\d+)$/', $item_code, $matches)) {
            $num = intval($matches[1]);
            $stmt = $pdo->prepare("SELECT last_number FROM item_code_counters WHERE type = ? FOR UPDATE");
            $stmt->execute([$type]);
            $counter = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($counter) {
                if ($num > $counter['last_number']) {
                    $stmt = $pdo->prepare("UPDATE item_code_counters SET last_number = ? WHERE type = ?");
                    $stmt->execute([$num, $type]);
                }
            } else {
                $stmt = $pdo->prepare("INSERT INTO item_code_counters (type, last_number) VALUES (?, ?)");
                $stmt->execute([$type, $num]);
            }
        }

        // Insert the new item with price and beginning_balance
        $stmt = $pdo->prepare("INSERT INTO stock_items (item_code, name, type, category, price, unit, reorder_level, qty_on_hand, beginning_balance, description, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$item_code, $name, $type, $category, $price, $unit, $reorder_level, $qty_on_hand, $beginning_balance, $description]);
        $item_id = $pdo->lastInsertId();

        if ($qty_on_hand > 0) {
            $stmt = $pdo->prepare("INSERT INTO stock_transactions (item_id, type, qty, price, previous_stock, actual_inventory, reference, handled_by, notes, created_at) VALUES (?, 'IN', ?, ?, 0, ?, 'INITIAL-STOCK', ?, 'Beginning balance addition', NOW())");
            $stmt->execute([$item_id, $qty_on_hand, $price, $qty_on_hand, $username]);
        }

        $logStmt->execute([$username, 'Add item', "Added item: $item_code - $name (Beginning Balance: $beginning_balance)"]);

        $pdo->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $pdo->rollBack();
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// UPDATE ITEM (includes price and beginning_balance)
elseif ($action === 'update') {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) returnError('Invalid JSON input');

        $id = intval($data['id'] ?? 0);
        if (!$id) returnError('Item ID required');

        $stmt = $pdo->prepare("SELECT item_code, name, beginning_balance FROM stock_items WHERE id = ?");
        $stmt->execute([$id]);
        $old = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$old) returnError('Item not found');

        $item_code = trim($data['item_code'] ?? '');
        $name = trim($data['name'] ?? '');
        $type = $data['type'] ?? '';
        $category = trim($data['category'] ?? '');
        $price = floatval($data['price'] ?? 0);
        $unit = $data['unit'] ?? '';
        $reorder_level = intval($data['reorder_level'] ?? 0);
        $beginning_balance = intval($data['beginning_balance'] ?? 0);
        $description = trim($data['description'] ?? '');

        if (!$item_code || !$name || !$type || !$category || !$unit) {
            returnError('Missing required fields');
        }

        // Check if new code already exists (excluding current item)
        $stmt = $pdo->prepare("SELECT id FROM stock_items WHERE item_code = ? AND id != ?");
        $stmt->execute([$item_code, $id]);
        if ($stmt->fetch()) returnError('Item code already exists');

        $stmt = $pdo->prepare("UPDATE stock_items SET item_code=?, name=?, type=?, category=?, price=?, unit=?, reorder_level=?, beginning_balance=?, description=? WHERE id=?");
        $stmt->execute([$item_code, $name, $type, $category, $price, $unit, $reorder_level, $beginning_balance, $description, $id]);

        $logStmt->execute([$username, 'Update item', "Updated item: {$old['item_code']} -> $item_code, {$old['name']} -> $name, Beginning Balance: {$old['beginning_balance']} -> $beginning_balance"]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// DELETE ITEM (soft delete)
elseif ($action === 'delete') {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = intval($data['id'] ?? 0);
        if (!$id) returnError('ID required');

        $stmt = $pdo->prepare("SELECT item_code, name FROM stock_items WHERE id = ?");
        $stmt->execute([$id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$item) returnError('Item not found');

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE stock_items SET deleted_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);

        $stmt = $pdo->prepare("UPDATE stock_transactions SET deleted_at = NOW() WHERE item_id = ?");
        $stmt->execute([$id]);

        $logStmt->execute([$username, 'Delete item', "Deleted item: {$item['item_code']} - {$item['name']} and all its transactions"]);

        $pdo->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $pdo->rollBack();
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// EXPORT ITEMS (Excel/PDF) with current filters – now includes beginning_balance
elseif ($action === 'export') {
    try {
        $format = $_GET['format'] ?? 'excel';
        $type   = $_GET['type'] ?? 'all';
        $status = $_GET['status'] ?? 'all';
        $search = $_GET['search'] ?? '';

        $sql = "SELECT * FROM stock_items WHERE deleted_at IS NULL";
        $params = [];

        if ($type !== 'all') {
            $sql .= " AND type = ?";
            $params[] = $type;
        }

        if (!empty($search)) {
            $sql .= " AND (item_code LIKE ? OR name LIKE ? OR category LIKE ?)";
            $like = "%$search%";
            $params = array_merge($params, [$like, $like, $like]);
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($status !== 'all') {
            $items = array_filter($items, function($item) use ($status) {
                $qty = $item['qty_on_hand'];
                $reorder = $item['reorder_level'];
                if ($status === 'low')  return ($qty > 0 && $qty <= $reorder);
                if ($status === 'out')  return ($qty == 0);
                if ($status === 'high') return ($qty > $reorder);
                return true;
            });
        }

        if ($format === 'excel') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=stock_items.csv');
            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($output, ['Code', 'Name', 'Type', 'Category', 'Price', 'Unit', 'Beginning Balance', 'Qty On Hand', 'Reorder Level', 'Description']);
            foreach ($items as $item) {
                fputcsv($output, [
                    $item['item_code'],
                    $item['name'],
                    $item['type'],
                    $item['category'],
                    $item['price'],
                    $item['unit'],
                    $item['beginning_balance'],
                    $item['qty_on_hand'],
                    $item['reorder_level'],
                    $item['description']
                ]);
            }
            fclose($output);
            exit;
        } elseif ($format === 'pdf') {
            $autoloadPath = __DIR__ . '/vendor/autoload.php';
            if (!file_exists($autoloadPath)) {
                returnError('PDF export requires Dompdf. Please run "composer require dompdf/dompdf" in the directory: ' . __DIR__);
            }
            require_once $autoloadPath;

            $html = '<h1>Stock Items</h1>';
            $html .= '<table border="1" cellpadding="5" style="border-collapse:collapse; width:100%;">';
            $html .= '<thead><tr>';
            $html .= '<th>Code</th><th>Name</th><th>Type</th><th>Category</th><th>Price</th><th>Unit</th><th>Beginning Bal.</th><th>Qty</th><th>Reorder</th><th>Description</th>';
            $html .= '</tr></thead><tbody>';
            foreach ($items as $item) {
                $html .= '<tr>';
                $html .= '<td>' . htmlspecialchars($item['item_code']) . '</td>';
                $html .= '<td>' . htmlspecialchars($item['name']) . '</td>';
                $html .= '<td>' . htmlspecialchars($item['type']) . '</td>';
                $html .= '<td>' . htmlspecialchars($item['category']) . '</td>';
                $html .= '<td>' . number_format($item['price'], 2) . '</td>';
                $html .= '<td>' . htmlspecialchars($item['unit']) . '</td>';
                $html .= '<td>' . $item['beginning_balance'] . '</td>';
                $html .= '<td>' . $item['qty_on_hand'] . '</td>';
                $html .= '<td>' . $item['reorder_level'] . '</td>';
                $html .= '<td>' . htmlspecialchars($item['description']) . '</td>';
                $html .= '</tr>';
            }
            $html .= '</tbody></table>';

            $dompdf = new Dompdf\Dompdf();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();
            $dompdf->stream("stock_items.pdf", array("Attachment" => true));
            exit;
        } else {
            returnError('Invalid format');
        }
    } catch (Exception $e) {
        returnError('Export error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// LIST STOCK ITEMS (non-deleted) – NEW ACTION
elseif ($action === 'list') {
    try {
        $stmt = $pdo->query("SELECT * FROM stock_items WHERE deleted_at IS NULL ORDER BY id DESC");
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $items]);
    } catch (Exception $e) {
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// If no action matched
else {
    returnError('Invalid action');
}