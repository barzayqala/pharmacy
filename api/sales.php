<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/auth.php';
require_authenticated_user();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (is_demo_user()) {
        require __DIR__ . '/demo_data.php';
        echo json_encode(['sales' => demo_sales()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    try {
        $pdo = require __DIR__ . '/db.php';
        $statement = $pdo->query(
            "SELECT
                s.sale_id,
                DATE_FORMAT(s.sold_at, '%Y-%m-%d') AS sale_date,
                TIME_FORMAT(s.sold_at, '%H:%i:%s') AS sale_time,
                s.total_amount,
                p.product_name,
                si.product_id,
                si.quantity,
                si.unit_price,
                si.line_total
            FROM sales s
            INNER JOIN sale_items si ON si.sale_id = s.sale_id
            INNER JOIN products p ON p.product_id = si.product_id
            ORDER BY s.sold_at DESC, s.sale_id DESC, si.sale_item_id"
        );

        echo json_encode(['sales' => $statement->fetchAll()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } catch (Throwable $error) {
        error_log('Could not load sales: ' . $error->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Could not load sales.']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Use GET to list sales or POST to check out.']);
    exit;
}

require_write_access();

$payload = json_decode(file_get_contents('php://input'), true);
$items = is_array($payload) ? ($payload['items'] ?? null) : null;
if (!is_array($items) || count($items) < 1 || count($items) > 50) {
    http_response_code(400);
    echo json_encode(['error' => 'Add between 1 and 50 products to check out.']);
    exit;
}

$quantities = [];
foreach ($items as $item) {
    if (
        !is_array($item) ||
        !isset($item['product_id'], $item['quantity']) ||
        filter_var($item['product_id'], FILTER_VALIDATE_INT) === false ||
        filter_var($item['quantity'], FILTER_VALIDATE_INT) === false ||
        (int) $item['product_id'] < 1 ||
        (int) $item['quantity'] < 1 ||
        (int) $item['quantity'] > 1000000
    ) {
        http_response_code(400);
        echo json_encode(['error' => 'The checkout items are invalid.']);
        exit;
    }

    $productId = (int) $item['product_id'];
    $quantities[$productId] = ($quantities[$productId] ?? 0) + (int) $item['quantity'];
    if ($quantities[$productId] > 1000000) {
        http_response_code(400);
        echo json_encode(['error' => 'The requested quantity is too large.']);
        exit;
    }
}

ksort($quantities, SORT_NUMERIC);
$pdo = null;

try {
    $pdo = require __DIR__ . '/db.php';
    $pdo->beginTransaction();

    $productIds = array_keys($quantities);
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $productStatement = $pdo->prepare(
        "SELECT product_id, product_name, CAST(unit_price AS UNSIGNED) AS unit_price
        FROM products
        WHERE is_active = 1 AND product_id IN ($placeholders)
        ORDER BY product_id
        FOR UPDATE"
    );
    $productStatement->execute($productIds);
    $products = [];
    foreach ($productStatement->fetchAll() as $product) {
        $products[(int) $product['product_id']] = $product;
    }

    if (count($products) !== count($quantities)) {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['error' => 'A selected product is no longer available.']);
        exit;
    }

    $batchStatement = $pdo->prepare(
        "SELECT batch_id, quantity
        FROM inventory_batches
        WHERE product_id = ?
          AND quantity > 0
          AND (expiry_date IS NULL OR expiry_date >= CURDATE())
        ORDER BY (expiry_date IS NULL), expiry_date, batch_id
        FOR UPDATE"
    );
    $batchUpdate = $pdo->prepare(
        'UPDATE inventory_batches SET quantity = quantity - ? WHERE batch_id = ? AND quantity >= ?'
    );
    $saleLines = [];
    $totalAmount = 0;

    foreach ($quantities as $productId => $quantity) {
        $product = $products[$productId];
        $unitPrice = (int) $product['unit_price'];
        $lineTotal = $unitPrice * $quantity;
        if ($unitPrice <= 0 || $lineTotal > 9999999999) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode(['error' => 'A sale amount exceeds the database limit.']);
            exit;
        }

        $batchStatement->execute([$productId]);
        $batches = $batchStatement->fetchAll();
        $available = array_sum(array_map(static fn(array $batch): int => (int) $batch['quantity'], $batches));
        if ($available < $quantity) {
            $pdo->rollBack();
            http_response_code(409);
            echo json_encode([
                'error' => 'insufficient_stock',
                'product_name' => $product['product_name'],
                'available' => $available,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $remaining = $quantity;
        foreach ($batches as $batch) {
            if ($remaining === 0) {
                break;
            }
            $deduction = min($remaining, (int) $batch['quantity']);
            $batchUpdate->execute([$deduction, $batch['batch_id'], $deduction]);
            if ($batchUpdate->rowCount() !== 1) {
                throw new RuntimeException('Inventory changed during checkout.');
            }
            $remaining -= $deduction;
        }

        $saleLines[] = [
            'product_id' => $productId,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'line_total' => $lineTotal,
        ];
        $totalAmount += $lineTotal;
        if ($totalAmount > 9999999999) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode(['error' => 'The sale total exceeds the database limit.']);
            exit;
        }
    }

    $saleStatement = $pdo->prepare(
        'INSERT INTO sales (sold_at, total_amount, user_id) VALUES (NOW(), ?, ?)'
    );
    $saleStatement->execute([$totalAmount, (int) $_SESSION['user_id']]);
    $saleId = (int) $pdo->lastInsertId();

    $lineStatement = $pdo->prepare(
        'INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, line_total)
        VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($saleLines as $line) {
        $lineStatement->execute([
            $saleId,
            $line['product_id'],
            $line['quantity'],
            $line['unit_price'],
            $line['line_total'],
        ]);
    }

    $pdo->commit();
    echo json_encode([
        'sale_id' => $saleId,
        'total_amount' => $totalAmount,
        'items' => count($saleLines),
    ]);
} catch (Throwable $error) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Could not complete sale: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not complete the sale.']);
}
