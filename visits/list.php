<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDB();
$filter_status = $_GET['status'] ?? '';
$search        = trim($_GET['q'] ?? '');
$search_bind   = '%' . $search . '%';
$per_page = 15;
$page     = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page - 1) * $per_page;

$where_parts = ["(p.name LIKE :q OR p.phone LIKE :q2)"];
if ($filter_status === 'overdue')  $where_parts[] = "v.follow_up_due < CURDATE() AND v.visit_date < CURDATE()";
if ($filter_status === 'upcoming') $where_parts[] = "v.follow_up_due BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
if ($filter_status === 'ok')       $where_parts[] = "v.follow_up_due >= DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
$where = 'WHERE ' . implode(' AND ', $where_parts);

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM visits v JOIN patients p ON p.patient_id=v.patient_id $where");
$count_stmt->execute([':q' => $search_bind, ':q2' => $search_bind]);
$total = (int)$count_stmt->fetchColumn();
$pages = (int)ceil($total / $per_page);

$stmt = $pdo->prepare("
    SELECT v.visit_id, p.patient_id, p.name, v.visit_date, v.consultation_fee, v.lab_fee,
        (v.consultation_fee + v.lab_fee) AS total_fee, v.follow_up_due,
        DATEDIFF(CURDATE(), v.visit_date) AS days_since_visit,
        CASE
            WHEN v.visit_date > CURDATE() THEN 'future'
            WHEN v.follow_up_due < CURDATE() AND v.visit_date < CURDATE() THEN 'overdue'
            WHEN v.follow_up_due BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'upcoming'
            ELSE 'ok'
        END AS followup_status
    FROM visits v JOIN patients p ON p.patient_id=v.patient_id
    $where ORDER BY v.visit_date DESC LIMIT :lim OFFSET :off
");
$stmt->bindValue(':q', $search_bind, PDO::PARAM_STR);
$stmt->bindValue(':q2', $search_bind, PDO::PARAM_STR);
$stmt->bindValue(':lim', $per_page, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$visits = $stmt->fetchAll();

$summary = $pdo->query("
    SELECT SUM(follow_up_due < CURDATE() AND visit_date < CURDATE()) AS overdue,
           SUM(follow_up_due BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)) AS upcoming
    FROM visits
")->fetch();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">All Visits (<?= e($total) ?>)</h4>
    <a href="<?= url('visits/add.php') ?>" class="btn btn-sm btn-primary">➕ Add Visit</a>
</div>
<?php if (isset($_GET['added'])): ?><div class="alert alert-success alert-dismissible">Visit added. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
<form method="GET" class="mb-3 d-flex gap-2 flex-wrap align-items-center">
    <input type="text" name="q" class="form-control form-control-sm" style="width:200px" placeholder="Search patient…" value="<?= e($search) ?>">
    <select name="status" class="form-select form-select-sm" style="width:160px">
        <option value="">All Statuses</option>
        <option value="overdue"  <?= $filter_status==='overdue'?'selected':'' ?>>Overdue (<?= e($summary['overdue']) ?>)</option>
        <option value="upcoming" <?= $filter_status==='upcoming'?'selected':'' ?>>Upcoming 7d (<?= e($summary['upcoming']) ?>)</option>
        <option value="ok"       <?= $filter_status==='ok'?'selected':'' ?>>OK</option>
    </select>
    <button class="btn btn-sm btn-outline-secondary">Filter</button>
    <?php if ($search || $filter_status): ?><a href="<?= url('visits/list.php') ?>" class="btn btn-sm btn-outline-danger">✕ Clear</a><?php endif; ?>
</form>
<table class="table table-sm table-hover bg-white">
    <thead class="table-dark">
        <tr><th>#</th><th>Patient</th><th>Visit Date</th><th>Days Ago</th><th>Consult</th><th>Lab</th><th>Total</th><th>Follow-Up Due</th><th>Status</th></tr>
    </thead>
    <tbody>
    <?php if (empty($visits)): ?><tr><td colspan="9" class="text-center text-muted">No visits found.</td></tr><?php endif; ?>
    <?php foreach ($visits as $v): ?>
        <tr>
            <td><?= e($v['visit_id']) ?></td>
            <td><a href="<?= url('patients/view.php?id=' . (int)$v['patient_id']) ?>"><?= e($v['name']) ?></a></td>
            <td><?= e($v['visit_date']) ?></td>
            <td><?= $v['followup_status']==='future' ? '<em class="text-info">Future</em>' : e($v['days_since_visit']) ?></td>
            <td>₹<?= e(number_format($v['consultation_fee'],2)) ?></td>
            <td>₹<?= e(number_format($v['lab_fee'],2)) ?></td>
            <td>₹<?= e(number_format($v['total_fee'],2)) ?></td>
            <td><?= e($v['follow_up_due']) ?></td>
            <td><?php
                $map=['overdue'=>'<span class="badge bg-danger">Overdue</span>','upcoming'=>'<span class="badge bg-warning text-dark">Upcoming</span>','future'=>'<span class="badge bg-info text-dark">Scheduled</span>','ok'=>'<span class="badge bg-success">OK</span>'];
                echo $map[$v['followup_status']] ?? '';
            ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php if ($pages > 1): ?>
<nav><ul class="pagination pagination-sm">
    <?php for ($i=1;$i<=$pages;$i++): ?>
        <li class="page-item <?= $i===$page?'active':'' ?>"><a class="page-link" href="?q=<?= urlencode($search) ?>&status=<?= urlencode($filter_status) ?>&page=<?= $i ?>"><?= $i ?></a></li>
    <?php endfor; ?>
</ul></nav>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>