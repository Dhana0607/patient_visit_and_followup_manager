<?php
require_once __DIR__ . '/../config/db.php';
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><title>403</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="text-center mt-5">
    <div class="fs-1">🚫</div>
    <h3>Access Denied</h3>
    <p class="text-muted">Your role does not have permission to view this page.</p>
    <a href="<?= url('index.php') ?>" class="btn btn-primary">← Back to Dashboard</a>
</div>
</body>
</html>