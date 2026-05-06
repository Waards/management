<?php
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
// LIST TRANSACTIONS (now includes price, previous_stock, actual_inventory)
if ($action === 'list') {
    header('Content-Type: application/json');
    try {
        $type = $_GET['type'] ?? '';
        $start = $_GET['start'] ?? '';
        $end = $_GET['end'] ?? '';

        $sql = "SELECT t.*, i.item_code, i.name AS item_name, i.type AS item_type, i.unit, i.price AS item_price 
                FROM stock_transactions t 
                JOIN stock_items i ON t.item_id = i.id
                WHERE t.deleted_at IS NULL";
        $conditions = [];
        $params = [];

        if ($type && $type !== 'ALL') {
            $conditions[] = "t.type = ?";
            $params[] = $type;
        }
        if (!empty($start)) {
            $conditions[] = "DATE(t.created_at) >= ?";
            $params[] = $start;
        }
        if (!empty($end)) {
            $conditions[] = "DATE(t.created_at) <= ?";
            $params[] = $end;
        }

        if (!empty($conditions)) {
            $sql .= " AND " . implode(" AND ", $conditions);
        }
        $sql .= " ORDER BY t.created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $data]);
    } catch (Exception $e) {
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// ADD TRANSACTION (now captures price, previous_stock, actual_inventory)
elseif ($action === 'add') {
    header('Content-Type: application/json');
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) returnError('Invalid JSON input');

        $item_id = $data['item_id'] ?? 0;
        $type = $data['type'] ?? '';
        $qty = $data['qty'] ?? 0;
        $reference = $data['reference'] ?? '';
        $handled_by = $data['handled_by'] ?? '';
        $notes = $data['notes'] ?? '';

        if (!$item_id || !$type || $qty <= 0) returnError('Invalid data');

        $pdo->beginTransaction();

        // Get current item info including price and qty_on_hand
        $stmt = $pdo->prepare("SELECT qty_on_hand, item_code, name, price FROM stock_items WHERE id = ? FOR UPDATE");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$item) {
            $pdo->rollBack();
            returnError('Item not found');
        }

        // Store previous stock (before transaction)
        $previous_stock = $item['qty_on_hand'];
        $price = $item['price'];

        // Check sufficient stock for OUT transactions
        if ($type === 'OUT') {
            if ($previous_stock < $qty) {
                $pdo->rollBack();
                returnError('Insufficient stock');
            }
        }

        // Calculate actual inventory (after transaction)
        $actual_inventory = ($type === 'IN') ? ($previous_stock + $qty) : ($previous_stock - $qty);

        // Insert transaction with price, previous_stock, and actual_inventory
        $stmt = $pdo->prepare("INSERT INTO stock_transactions (item_id, type, qty, price, previous_stock, actual_inventory, reference, handled_by, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$item_id, $type, $qty, $price, $previous_stock, $actual_inventory, $reference, $handled_by, $notes]);

        // Update stock_items qty_on_hand
        $sign = ($type === 'IN') ? '+' : '-';
        $pdo->exec("UPDATE stock_items SET qty_on_hand = qty_on_hand $sign $qty WHERE id = $item_id");

        $logStmt->execute([$username, "Stock $type", "Item: {$item['item_code']} - {$item['name']}, Qty: $qty, Price: $price, Previous: $previous_stock, Actual: $actual_inventory, Ref: $reference, Handled by: $handled_by"]);

        $pdo->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $pdo->rollBack();
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// DELETE TRANSACTION (reverses stock and soft deletes)
elseif ($action === 'delete') {
    header('Content-Type: application/json');
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['id'] ?? 0;
        if (!$id) returnError('ID required');

        $stmt = $pdo->prepare("SELECT t.*, i.item_code, i.name FROM stock_transactions t JOIN stock_items i ON t.item_id = i.id WHERE t.id = ?");
        $stmt->execute([$id]);
        $tx = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$tx) returnError('Transaction not found');

        $pdo->beginTransaction();

        // Reverse the stock change
        $sign = ($tx['type'] === 'IN') ? '-' : '+';
        $pdo->exec("UPDATE stock_items SET qty_on_hand = qty_on_hand $sign {$tx['qty']} WHERE id = {$tx['item_id']}");

        // Soft delete the transaction
        $stmt = $pdo->prepare("UPDATE stock_transactions SET deleted_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);

        $logStmt->execute([$username, "Delete transaction", "Deleted transaction ID $id, Item: {$tx['item_code']} - {$tx['name']}, Qty: {$tx['qty']}, Type: {$tx['type']}, Ref: {$tx['reference']}"]);

        $pdo->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $pdo->rollBack();
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// GET NEXT REFERENCE NUMBER
elseif ($action === 'getNextReference') {
    header('Content-Type: application/json');
    try {
        $type = $_GET['type'] ?? '';
        $item_id = $_GET['item_id'] ?? 0;
        if (!$type || !$item_id) returnError('Missing parameters');

        $stmt = $pdo->prepare("SELECT type FROM stock_items WHERE id = ?");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$item) returnError('Item not found');
        $item_type = $item['type'];

        $year = date('Y');
        $prefix = $type . '-' . ($item_type === 'Supply' ? 'SUPPLY' : 'EQUIP') . '-' . $year . '-';

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT last_number FROM reference_counters WHERE type = ? AND item_type = ? AND year = ? FOR UPDATE");
        $stmt->execute([$type, $item_type, $year]);
        $counter = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($counter) {
            $next_number = $counter['last_number'] + 1;
            $stmt = $pdo->prepare("UPDATE reference_counters SET last_number = ?, last_updated_by = ?, last_item_id = ? WHERE type = ? AND item_type = ? AND year = ?");
            $stmt->execute([$next_number, $username, $item_id, $type, $item_type, $year]);
        } else {
            $next_number = 1;
            $stmt = $pdo->prepare("INSERT INTO reference_counters (type, item_type, year, last_number, last_updated_by, last_item_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$type, $item_type, $year, $next_number, $username, $item_id]);
        }

        $pdo->commit();

        $reference = $prefix . str_pad($next_number, 4, '0', STR_PAD_LEFT);
        echo json_encode(['success' => true, 'reference' => $reference]);
    } catch (Exception $e) {
        $pdo->rollBack();
        returnError('Database error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// EXPORT TRANSACTIONS (Excel/PDF) with current filters - now includes price, previous_stock, actual_inventory
elseif ($action === 'export') {
    try {
        $format = $_GET['format'] ?? 'excel';
        $type   = $_GET['type'] ?? '';      // IN, OUT, or empty for all
        $which  = $_GET['which'] ?? 'ALL';  // IN, OUT, ALL (for tab context)
        $start  = $_GET['start'] ?? '';
        $end    = $_GET['end'] ?? '';

        // Base query with join
        $sql = "SELECT t.*, i.item_code, i.name AS item_name, i.type AS item_type, i.unit, i.price AS item_price 
                FROM stock_transactions t 
                JOIN stock_items i ON t.item_id = i.id
                WHERE t.deleted_at IS NULL";
        $params = [];

        // Type filter (if provided)
        if (!empty($type)) {
            $sql .= " AND t.type = ?";
            $params[] = $type;
        }

        // Date filters
        if (!empty($start)) {
            $sql .= " AND DATE(t.created_at) >= ?";
            $params[] = $start;
        }
        if (!empty($end)) {
            $sql .= " AND DATE(t.created_at) <= ?";
            $params[] = $end;
        }

        $sql .= " ORDER BY t.created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Generate export
        if ($format === 'excel') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=transactions.csv');
            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM

            // Headers with new columns
            if ($which === 'ALL') {
                fputcsv($output, ['Date', 'Type', 'Code', 'Item Name', 'Item Type', 'Qty', 'Price', 'Previous Stock', 'Actual Inventory', 'Reference', 'Handled By', 'Notes']);
            } else {
                fputcsv($output, ['Date', 'Code', 'Item Name', 'Item Type', 'Qty', 'Price', 'Previous Stock', 'Actual Inventory', 'Reference', 'Handled By', 'Notes']);
            }

            foreach ($transactions as $tx) {
                $date = date('Y-m-d H:i:s', strtotime($tx['created_at']));
                $qtyDisplay = ($tx['type'] === 'IN' ? '+' : '-') . $tx['qty'];
                $price = number_format($tx['price'], 2);
                $prevStock = $tx['previous_stock'];
                $actualInventory = $tx['actual_inventory'];
                
                if ($which === 'ALL') {
                    fputcsv($output, [
                        $date,
                        $tx['type'],
                        $tx['item_code'],
                        $tx['item_name'],
                        $tx['item_type'],
                        $qtyDisplay,
                        $price,
                        $prevStock,
                        $actualInventory,
                        $tx['reference'],
                        $tx['handled_by'],
                        $tx['notes']
                    ]);
                } else {
                    fputcsv($output, [
                        $date,
                        $tx['item_code'],
                        $tx['item_name'],
                        $tx['item_type'],
                        $qtyDisplay,
                        $price,
                        $prevStock,
                        $actualInventory,
                        $tx['reference'],
                        $tx['handled_by'],
                        $tx['notes']
                    ]);
                }
            }
            fclose($output);
            exit;
        } elseif ($format === 'pdf') {
            // Check if Dompdf is available
            $autoloadPath = __DIR__ . '/vendor/autoload.php';
            if (!file_exists($autoloadPath)) {
                returnError('PDF export requires Dompdf. Please run "composer require dompdf/dompdf" in the directory: ' . __DIR__);
            }
            require_once $autoloadPath;

            // Build HTML
            $html = '<h1>Stock Transactions</h1>';
            $html .= '<table border="1" cellpadding="5" style="border-collapse:collapse; width:100%; font-size: 9px;">';
            $html .= '<thead><tr>';
            if ($which === 'ALL') {
                $html .= '<th>Date</th><th>Type</th><th>Code</th><th>Item Name</th><th>Item Type</th><th>Qty</th><th>Price</th><th>Prev Stock</th><th>Actual Inv</th><th>Reference</th><th>Handled By</th><th>Notes</th>';
            } else {
                $html .= '<th>Date</th><th>Code</th><th>Item Name</th><th>Item Type</th><th>Qty</th><th>Price</th><th>Prev Stock</th><th>Actual Inv</th><th>Reference</th><th>Handled By</th><th>Notes</th>';
            }
            $html .= '</tr></thead><tbody>';
            foreach ($transactions as $tx) {
                $date = date('Y-m-d H:i:s', strtotime($tx['created_at']));
                $qtyDisplay = ($tx['type'] === 'IN' ? '+' : '-') . $tx['qty'];
                $price = number_format($tx['price'], 2);
                $prevStock = $tx['previous_stock'];
                $actualInventory = $tx['actual_inventory'];
                
                $html .= '<tr>';
                if ($which === 'ALL') {
                    $html .= '<td>' . htmlspecialchars($date) . '</td>';
                    $html .= '<td>' . htmlspecialchars($tx['type']) . '</td>';
                    $html .= '<td>' . htmlspecialchars($tx['item_code']) . '</td>';
                    $html .= '<td>' . htmlspecialchars($tx['item_name']) . '</td>';
                    $html .= '<td>' . htmlspecialchars($tx['item_type']) . '</td>';
                    $html .= '<td>' . $qtyDisplay . '</td>';
                    $html .= '<td>' . $price . '</td>';
                    $html .= '<td>' . $prevStock . '</td>';
                    $html .= '<td>' . $actualInventory . '</td>';
                    $html .= '<td>' . htmlspecialchars($tx['reference']) . '</td>';
                    $html .= '<td>' . htmlspecialchars($tx['handled_by']) . '</td>';
                    $html .= '<td>' . htmlspecialchars($tx['notes']) . '</td>';
                } else {
                    $html .= '<td>' . htmlspecialchars($date) . '</td>';
                    $html .= '<td>' . htmlspecialchars($tx['item_code']) . '</td>';
                    $html .= '<td>' . htmlspecialchars($tx['item_name']) . '</td>';
                    $html .= '<td>' . htmlspecialchars($tx['item_type']) . '</td>';
                    $html .= '<td>' . $qtyDisplay . '</td>';
                    $html .= '<td>' . $price . '</td>';
                    $html .= '<td>' . $prevStock . '</td>';
                    $html .= '<td>' . $actualInventory . '</td>';
                    $html .= '<td>' . htmlspecialchars($tx['reference']) . '</td>';
                    $html .= '<td>' . htmlspecialchars($tx['handled_by']) . '</td>';
                    $html .= '<td>' . htmlspecialchars($tx['notes']) . '</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</tbody></table>';

            $dompdf = new Dompdf\Dompdf();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();
            $dompdf->stream("transactions.pdf", array("Attachment" => true));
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
// PRINT TRANSACTION (generates printable HTML for a single transaction)
elseif ($action === 'print') {
    try {
        $id = $_GET['id'] ?? 0;
        if (!$id) returnError('Transaction ID required');

        $stmt = $pdo->prepare("SELECT t.*, i.item_code, i.name AS item_name, i.type AS item_type, i.unit, i.category 
                               FROM stock_transactions t 
                               JOIN stock_items i ON t.item_id = i.id 
                               WHERE t.id = ? AND t.deleted_at IS NULL");
        $stmt->execute([$id]);
        $tx = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$tx) returnError('Transaction not found');

        // Format reference to show only year-number (e.g., "2026-0029")
        $refDisplay = $tx['reference'];
        if ($refDisplay) {
            $parts = explode('-', $refDisplay);
            if (count($parts) >= 4) {
                $refDisplay = $parts[count($parts) - 2] . '-' . $parts[count($parts) - 1];
            }
        }

        // Generate HTML for printing
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Transaction Receipt</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { margin: 0; font-size: 24px; }
        .header p { margin: 5px 0; color: #666; }
        .transaction-info { margin: 20px 0; }
        .info-row { display: flex; margin: 10px 0; }
        .info-label { font-weight: bold; width: 200px; }
        .info-value { flex: 1; }
        .divider { border-top: 2px solid #333; margin: 20px 0; }
        .footer { margin-top: 30px; text-align: center; color: #666; font-size: 12px; }
        @media print {
            body { margin: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>STOCK TRANSACTION RECEIPT</h1>
        <p>Transaction Type: ' . htmlspecialchars($tx['type']) . '</p>
        <p>Date: ' . date('F d, Y h:i A', strtotime($tx['created_at'])) . '</p>
    </div>
    
    <div class="divider"></div>
    
    <div class="transaction-info">
        <div class="info-row">
            <div class="info-label">Transaction ID:</div>
            <div class="info-value">#' . $tx['id'] . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Reference Number:</div>
            <div class="info-value">' . htmlspecialchars($refDisplay) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Item Code:</div>
            <div class="info-value">' . htmlspecialchars($tx['item_code']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Item Name:</div>
            <div class="info-value">' . htmlspecialchars($tx['item_name']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Item Type:</div>
            <div class="info-value">' . htmlspecialchars($tx['item_type']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Category:</div>
            <div class="info-value">' . htmlspecialchars($tx['category']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Unit:</div>
            <div class="info-value">' . htmlspecialchars($tx['unit']) . '</div>
        </div>
    </div>
    
    <div class="divider"></div>
    
    <div class="transaction-info">
        <div class="info-row">
            <div class="info-label">Quantity (' . $tx['type'] . '):</div>
            <div class="info-value">' . ($tx['type'] === 'IN' ? '+' : '-') . $tx['qty'] . ' ' . htmlspecialchars($tx['unit']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Unit Price:</div>
            <div class="info-value">₱ ' . number_format($tx['price'], 2) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Total Value:</div>
            <div class="info-value">₱ ' . number_format($tx['price'] * $tx['qty'], 2) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Previous Stock:</div>
            <div class="info-value">' . $tx['previous_stock'] . ' ' . htmlspecialchars($tx['unit']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Actual Inventory:</div>
            <div class="info-value">' . $tx['actual_inventory'] . ' ' . htmlspecialchars($tx['unit']) . '</div>
        </div>
    </div>
    
    <div class="divider"></div>
    
    <div class="transaction-info">
        <div class="info-row">
            <div class="info-label">Handled By:</div>
            <div class="info-value">' . htmlspecialchars($tx['handled_by']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Notes:</div>
            <div class="info-value">' . htmlspecialchars($tx['notes']) . '</div>
        </div>
    </div>
    
    <div class="footer">
        <p>Generated on ' . date('F d, Y h:i A') . ' by ' . htmlspecialchars($username) . '</p>
        <p>This is a computer-generated document. No signature required.</p>
    </div>
    
    <script>
        window.onload = function() { 
            window.print(); 
        }
    </script>
</body>
</html>';

        echo $html;
    } catch (Exception $e) {
        returnError('Print error: ' . $e->getMessage());
    }
    exit;
}

// ----------------------------------------------------------------------
// If no action matched
else {
    returnError('Invalid action');
}