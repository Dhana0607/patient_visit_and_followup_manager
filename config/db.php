<?php
// config/db.php

define('DB_HOST', 'localhost');
define('DB_NAME', 'healthcare_db');
define('DB_USER', 'root');        // change to your DB user
define('DB_PASS', '');            // change to your DB password
define('DB_CHARSET', 'utf8mb4');

// ── Auto-detect base URL from the actual folder name on disk ──────────────
// Works regardless of whether folder is "healthcare", "healthcare_task006", etc.
// __DIR__ here = /path/to/htdocs/healthcare_task006/config
// We go up one level to get the project root folder name.
if (!defined('BASE_URL')) {
    $folder = basename(dirname(__DIR__));          // e.g. "healthcare_task006"
    define('BASE_URL', '/' . $folder);             // e.g. "/healthcare_task006"
}

// Helper: build a URL relative to the project root
function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST
             . ";dbname=" . DB_NAME
             . ";charset=" . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Never expose raw DB errors to the browser
            error_log('DB connection failed: ' . $e->getMessage());
            die('Database connection error. Please contact the administrator.');
        }
    }
    return $pdo;
}