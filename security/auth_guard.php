<?php
declare(strict_types=1);
require_once __DIR__ . '/session.php';

function require_login(): array
{
    if (empty($_SESSION['user'])) {
        header('Location: /php_project/auth/login.php');
        exit;
    }
    return $_SESSION['user'];
}

function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('Access denied.');
    }
    return $user;
}
