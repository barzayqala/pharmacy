<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/auth.php';
require_authenticated_user();

if (is_demo_user()) {
    require __DIR__ . '/demo_data.php';
    echo json_encode(demo_products(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $pdo = require __DIR__ . '/db.php';
    $statement = $pdo->query(
        "SELECT
            p.product_id,
            p.product_name,
            p.product_type,
            p.strength,
            p.unit,
            p.unit_price,
            p.image_url,
            p.image_credit_url,
            p.image_license,
            COALESCE(SUM(
                CASE
                    WHEN b.expiry_date IS NULL OR b.expiry_date >= CURDATE()
                    THEN b.quantity
                    ELSE 0
                END
            ), 0) AS stock
        FROM products p
        LEFT JOIN inventory_batches b ON b.product_id = p.product_id
        WHERE p.is_active = 1
        GROUP BY
            p.product_id,
            p.product_name,
            p.product_type,
            p.strength,
            p.unit,
            p.unit_price,
            p.image_url,
            p.image_credit_url,
            p.image_license
        ORDER BY p.product_name"
    );

    echo json_encode($statement->fetchAll(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Could not load products: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not load products.']);
}
