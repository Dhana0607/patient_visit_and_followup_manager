<?php
// includes/auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
}

function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . url('login.php'));
        exit;
    }
}

function require_role(string|array $roles): void {
    require_login();
    $roles = (array) $roles;
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        http_response_code(403);
        include __DIR__ . '/403.php';
        exit;
    }
}

function has_role(string|array $roles): bool {
    return in_array($_SESSION['role'] ?? '', (array) $roles, true);
}

require_login();