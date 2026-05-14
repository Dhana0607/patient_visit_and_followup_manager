<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(['cookie_httponly' => true]); }
$_SESSION = [];
session_destroy();
header('Location: ' . url('login.php'));
exit;