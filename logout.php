<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

ensure_session();

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'] ?? '',
        (bool) $params['secure'],
        (bool) $params['httponly']
    );
}

session_destroy();

ensure_session();
set_flash('info', 'You have been logged out safely.');
redirect('login.php');
