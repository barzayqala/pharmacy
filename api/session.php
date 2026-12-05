<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/auth.php';
start_app_session();

$demo = is_demo_user();
$username = $_SESSION['username'] ?? null;

echo json_encode([
    'authenticated' => $username === 'Barzan' || $demo,
    'demo' => $demo,
]);
