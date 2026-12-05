<?php
declare(strict_types=1);

function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!session_start()) {
        throw new RuntimeException('Could not start the sign-in session.');
    }
}

function require_authenticated_user(): void
{
    start_app_session();
    if (($_SESSION['username'] ?? null) === 'Barzan') {
        return;
    }

    http_response_code(401);
    echo json_encode(['error' => 'Sign in is required.']);
    exit;
}
