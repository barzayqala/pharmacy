<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Use POST to sign in.']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
$username = is_array($payload) ? ($payload['username'] ?? null) : null;
$password = is_array($payload) ? ($payload['password'] ?? null) : null;

if ($username === 'demo' && $password === '') {
    require __DIR__ . '/auth.php';
    start_app_session();
    session_regenerate_id(true);
    $_SESSION = ['username' => 'demo', 'demo_mode' => true];

    echo json_encode(['authenticated' => true, 'username' => 'Demo', 'demo' => true]);
    exit;
}

if ($username !== 'Barzan' || !is_string($password)) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid username or password.']);
    exit;
}

try {
    $pdo = require __DIR__ . '/db.php';
    $statement = $pdo->prepare(
        'SELECT user_id, password_hash
        FROM users
        WHERE BINARY username = :username
        LIMIT 1'
    );
    $statement->execute(['username' => 'Barzan']);
    $user = $statement->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid username or password.']);
        exit;
    }

    require __DIR__ . '/auth.php';
    start_app_session();
    session_regenerate_id(true);
    $_SESSION = [
        'user_id' => (int) $user['user_id'],
        'username' => 'Barzan',
    ];

    echo json_encode(['authenticated' => true, 'username' => 'Barzan', 'demo' => false]);
} catch (Throwable $error) {
    error_log('Could not sign in: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not sign in.']);
}
