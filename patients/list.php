<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDB();
$search      = trim($_GET['q'] ?? '');
$search_bind = '%' . $search . '%';
$per_page    = 10;
$page        = max(1, (int)($_GET['page'] ?? 1));
$offset      = ($page - 1) * $per_page;

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE name LIKE :q OR phone LIKE :q2");
$count_stmt->execute([':q' => $search_bind, ':q2' => $search_bind]);
$total = (int)$count_stmt->fetchColumn();
$pages = (int)ceil($total / $per_page);

$stmt = $pdo->prepare("
    SELECT p.patient_id, p.name, p.dob, p.phone, p.join_date,
        TIMESTAMPDIFF(YEAR, p.dob, CURDATE()) AS age_years,
        YEAR(p.join_date) AS join_year,
        MONTH(p.join_date) AS join_month,
        DAY(p.join_date) AS join_day,
        (SELECT COUNT(*) FROM visits v WHERE v.patient_id = p.patient_id AND v.visit_date <= CURDATE()) AS total_visits
    FROM patients p
    WHERE p.name LIKE :q OR p.phone LIKE :q2
    ORDER BY p.name
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':q', $search_bind, PDO::PARAM_STR);
$stmt->bindValue(':q2', $search_bind, PDO::PARAM_STR);
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$patients = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">All Patients (<?= e($total) ?>)</h4>
    <a href="<?= url('patients/add.php') ?>" class="btn btn-sm btn-primary">➕ Add Patient</a>
</div>
<form method="GET" class="mb-3 d-flex gap-2">
    <input type="text" name="q" class="form-control form-control-sm w-25" placeholder="Search name / phone…" value="<?= e($search) ?>">
    <button class="btn btn-sm btn-outline-secondary">Search</button>
    <?php if ($search): ?>
        <a href="<?= url('patients/list.php') ?>" class="btn btn-sm btn-outline-danger">✕ Clear</a>
    <?php endif; ?>
</form>
<table class="table table-hover table-sm bg-white">
    <thead class="table-dark">
        <tr><th>#</th><th>Name</th><th>DOB</th><th>Age</th><th>Joined</th><th>Phone</th><th>Visits</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php if (empty($patients)): ?>
        <tr><td colspan="8" class="text-center text-muted">No patients found.</td></tr>
    <?php endif; ?>
    <?php foreach ($patients as $p): ?>
        <tr>
            <td><?= e($p['patient_id']) ?></td>
            <td><a href="<?= url('patients/view.php?id=' . (int)$p['patient_id']) ?>"><?= e($p['name']) ?></a></td>
            <td><?= e($p['dob']) ?></td>
            <td><?= e($p['age_years']) ?> yrs</td>
            <td><?= e($p['join_year']) ?>/<?= str_pad($p['join_month'],2,'0',STR_PAD_LEFT) ?>/<?= str_pad($p['join_day'],2,'0',STR_PAD_LEFT) ?></td>
            <td><?= e($p['phone']) ?></td>
            <td><?= e($p['total_visits']) ?></td>
            <td>
                <a href="<?= url('patients/view.php?id=' . (int)$p['patient_id']) ?>" class="btn btn-sm btn-outline-primary py-0">View</a>
                <a href="<?= url('patients/edit.php?id=' . (int)$p['patient_id']) ?>" class="btn btn-sm btn-outline-secondary py-0">Edit</a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php if ($pages > 1): ?>
<nav><ul class="pagination pagination-sm">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
        <li class="page-item <?= $i===$page?'active':'' ?>">
            <a class="page-link" href="?q=<?= urlencode($search) ?>&page=<?= $i ?>"><?= $i ?></a>
        </li>
    <?php endfor; ?>
</ul></nav>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>