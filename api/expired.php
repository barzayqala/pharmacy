<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/auth.php';
require_authenticated_user();

if (is_demo_user()) {
    require __DIR__ . '/demo_data.php';
    echo json_encode(demo_expired_batches(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $pdo = require __DIR__ . '/db.php';
    $statement = $pdo->query(
        "SELECT p.product_name, b.expiry_date, b.quantity
        FROM inventory_batches b
        INNER JOIN products p ON p.product_id = b.product_id
        WHERE b.expiry_date < CURDATE() AND b.quantity > 0
        ORDER BY b.expiry_date, p.product_name"
    );

    echo json_encode($statement->fetchAll(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Could not load expired batches: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not load expired batches.']);
}
