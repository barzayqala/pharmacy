<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/auth.php';
start_app_session();

echo json_encode([
    'authenticated' => ($_SESSION['username'] ?? null) === 'Barzan',
]);
