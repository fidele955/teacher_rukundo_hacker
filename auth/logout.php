<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/session.php';
require_once __DIR__ . '/../includes/functions.php';

if (!empty($_SESSION['user'])) {
    $pdo = database();
    log_activity($pdo, (int)$_SESSION['user']['id'], 'logout.success', 'User signed out.');
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
redirect('/php_project/auth/login.php');
