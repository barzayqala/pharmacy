<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/auth.php';
require_authenticated_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Use POST to save an image.']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['error' => 'The image information is invalid.']);
    exit;
}

$productId = filter_var($payload['product_id'] ?? null, FILTER_VALIDATE_INT);
$imageUrl = $payload['image_url'] ?? '';
$creditUrl = $payload['image_credit_url'] ?? '';
$license = $payload['image_license'] ?? '';
$imageHost = is_string($imageUrl) ? parse_url($imageUrl, PHP_URL_HOST) : null;
$creditHost = is_string($creditUrl) ? parse_url($creditUrl, PHP_URL_HOST) : null;

if (
    !$productId ||
    !is_string($imageUrl) ||
    strlen($imageUrl) > 1000 ||
    filter_var($imageUrl, FILTER_VALIDATE_URL) === false ||
    parse_url($imageUrl, PHP_URL_SCHEME) !== 'https' ||
    !in_array($imageHost, ['upload.wikimedia.org', 'thumb.wikimedia.org'], true) ||
    !is_string($creditUrl) ||
    strlen($creditUrl) > 1000 ||
    filter_var($creditUrl, FILTER_VALIDATE_URL) === false ||
    parse_url($creditUrl, PHP_URL_SCHEME) !== 'https' ||
    $creditHost !== 'commons.wikimedia.org' ||
    !is_string($license) ||
    strlen($license) > 120
) {
    http_response_code(400);
    echo json_encode(['error' => 'The image information is invalid.']);
    exit;
}

try {
    $pdo = require __DIR__ . '/db.php';
    $statement = $pdo->prepare(
        "UPDATE products
        SET image_url = ?, image_credit_url = ?, image_license = ?
        WHERE product_id = ? AND (image_url IS NULL OR image_url = '')"
    );
    $statement->execute([$imageUrl, $creditUrl, $license, $productId]);

    echo json_encode(['saved' => $statement->rowCount() === 1]);
} catch (Throwable $error) {
    error_log('Could not save product image: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not save the product image.']);
}
