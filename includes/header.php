<?php
// includes/header.php
require_once __DIR__ . '/auth.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="'
         . htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') . '">';
}
function verify_csrf(): void {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403); die('Invalid CSRF token.');
    }
}
function e(mixed $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$role_colours = ['admin' => 'bg-danger', 'doctor' => 'bg-primary', 'nurse' => 'bg-success'];
$role_badge   = $role_colours[$_SESSION['role'] ?? ''] ?? 'bg-secondary';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Healthcare System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <style>
        body{background:#f8f9fa}
        .sidebar{min-height:calc(100vh - 56px);background:#212529}
        .sidebar a{color:#adb5bd;text-decoration:none;display:block;padding:.45rem 1rem;border-radius:4px;margin:1px 6px}
        .sidebar a:hover,.sidebar a.active{background:#343a40;color:#fff}
        .sidebar .section-label{color:#6c757d;font-size:.7rem;text-transform:uppercase;padding:.5rem 1rem .2rem}
        .card-stat{border-left:4px solid}
        .badge-overdue{background-color:#dc3545}
        .badge-upcoming{background-color:#fd7e14}
        .badge-ok{background-color:#198754}
    </style>
</head>
<body>
<nav class="navbar navbar-dark bg-dark px-3">
    <a class="navbar-brand fw-bold" href="<?= url('index.php') ?>">🏥 Healthcare System</a>
    <div class="d-flex align-items-center gap-3 ms-auto">
        <span class="badge <?= $role_badge ?>"><?= e(strtoupper($_SESSION['role'] ?? '')) ?></span>
        <span class="text-white small">👤 <?= e($_SESSION['username'] ?? '') ?></span>
        <?php if (has_role('admin')): ?>
            <a href="<?= url('admin/users.php') ?>" class="text-warning text-decoration-none small">⚙ Users</a>
        <?php endif; ?>
        <a href="<?= url('logout.php') ?>" class="btn btn-sm btn-outline-light">🚪 Logout</a>
    </div>
</nav>
<div class="container-fluid">
<div class="row">
<nav class="col-md-2 sidebar py-3">
    <div class="section-label">Patients</div>
    <a href="<?= url('patients/list.php') ?>">📋 All Patients</a>
    <a href="<?= url('patients/add.php') ?>">➕ Add Patient</a>
    <div class="section-label mt-2">Visits</div>
    <a href="<?= url('visits/list.php') ?>">📅 All Visits</a>
    <?php if (has_role(['admin','doctor','nurse'])): ?>
    <a href="<?= url('visits/add.php') ?>">➕ Add Visit</a>
    <?php endif; ?>
    <div class="section-label mt-2">Reports</div>
    <a href="<?= url('reports/followups.php') ?>">🔔 Follow-Ups</a>
    <a href="<?= url('reports/monthly.php') ?>">📆 Monthly</a>
    <a href="<?= url('reports/birthdays.php') ?>">🎂 Birthdays</a>
    <a href="<?= url('reports/summary.php') ?>">📊 Summary</a>
    <?php if (has_role('admin')): ?>
    <div class="section-label mt-2">Admin</div>
    <a href="<?= url('admin/users.php') ?>">👥 Manage Users</a>
    <?php endif; ?>
</nav>
<main class="col-md-10 py-4 px-4">