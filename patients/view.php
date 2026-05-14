<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDB();
$id  = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) { http_response_code(400); echo '<div class="alert alert-danger">Invalid patient ID.</div>'; require_once __DIR__.'/../includes/footer.php'; exit; }

$stmt = $pdo->prepare("
    SELECT p.*,
        TIMESTAMPDIFF(YEAR, p.dob, CURDATE()) AS age_years,
        CONCAT(TIMESTAMPDIFF(YEAR,p.dob,CURDATE()),' yrs ',MOD(TIMESTAMPDIFF(MONTH,p.dob,CURDATE()),12),' mo') AS age_full,
        (SELECT MAX(visit_date) FROM visits v WHERE v.patient_id=p.patient_id AND v.visit_date<=CURDATE()) AS last_visit_date,
        DATEDIFF(CURDATE(),(SELECT MAX(visit_date) FROM visits v WHERE v.patient_id=p.patient_id AND v.visit_date<=CURDATE())) AS days_since_last_visit,
        (SELECT MAX(follow_up_due) FROM visits v WHERE v.patient_id=p.patient_id AND v.visit_date<=CURDATE()) AS next_followup,
        CASE WHEN (SELECT MAX(follow_up_due) FROM visits v WHERE v.patient_id=p.patient_id AND v.visit_date<=CURDATE()) < CURDATE() THEN 1 ELSE 0 END AS followup_overdue,
        (SELECT COUNT(*) FROM visits v WHERE v.patient_id=p.patient_id AND v.visit_date<=CURDATE()) AS total_visits
    FROM patients p WHERE p.patient_id = :id
");
$stmt->execute([':id' => $id]);
$p = $stmt->fetch();
if (!$p) { http_response_code(404); echo '<div class="alert alert-warning">Patient not found.</div>'; require_once __DIR__.'/../includes/footer.php'; exit; }

$visits_stmt = $pdo->prepare("
    SELECT v.visit_id, v.visit_date, v.consultation_fee, v.lab_fee,
        (v.consultation_fee + v.lab_fee) AS total_fee,
        v.follow_up_due, v.notes,
        DATEDIFF(CURDATE(), v.visit_date) AS days_ago,
        CASE
            WHEN v.visit_date > CURDATE() THEN 'future'
            WHEN v.follow_up_due < CURDATE() THEN 'overdue'
            WHEN v.follow_up_due BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'upcoming'
            ELSE 'ok'
        END AS followup_status
    FROM visits v WHERE v.patient_id = :id ORDER BY v.visit_date DESC
");
$visits_stmt->execute([':id' => $id]);
$visits = $visits_stmt->fetchAll();
?>
<?php if (isset($_GET['added'])): ?><div class="alert alert-success alert-dismissible">Patient added. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
<?php if (isset($_GET['updated'])): ?><div class="alert alert-success alert-dismissible">Patient updated. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><?= e($p['name']) ?></h4>
    <div>
        <a href="<?= url('patients/edit.php?id=' . (int)$id) ?>" class="btn btn-sm btn-outline-secondary">✏ Edit</a>
        <a href="<?= url('visits/add.php?patient_id=' . (int)$id) ?>" class="btn btn-sm btn-primary ms-1">➕ Add Visit</a>
    </div>
</div>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card p-3">
        <h6 class="text-muted mb-2">Patient Info</h6>
        <table class="table table-sm mb-0">
            <tr><th>DOB</th><td><?= e($p['dob']) ?></td></tr>
            <tr><th>Age</th><td><?= e($p['age_full']) ?></td></tr>
            <tr><th>Phone</th><td><?= e($p['phone']) ?></td></tr>
            <tr><th>Address</th><td><?= e($p['address']) ?></td></tr>
            <tr><th>Joined</th><td><?= e($p['join_date']) ?></td></tr>
        </table>
    </div></div>
    <div class="col-md-4"><div class="card p-3">
        <h6 class="text-muted mb-2">Visit Summary</h6>
        <table class="table table-sm mb-0">
            <tr><th>Total Visits</th><td><?= e($p['total_visits']) ?></td></tr>
            <tr><th>Last Visit</th><td><?= e($p['last_visit_date'] ?? '—') ?></td></tr>
            <tr><th>Days Since Last</th><td><?= e($p['days_since_last_visit'] ?? '—') ?></td></tr>
        </table>
    </div></div>
    <div class="col-md-4"><div class="card p-3">
        <h6 class="text-muted mb-2">Follow-Up</h6>
        <table class="table table-sm mb-0">
            <tr><th>Next Follow-Up</th><td><?= e($p['next_followup'] ?? '—') ?></td></tr>
            <tr><th>Status</th><td>
                <?php if ($p['followup_overdue'] && $p['last_visit_date']): ?>
                    <span class="badge bg-danger">Overdue</span>
                <?php elseif ($p['last_visit_date']): ?>
                    <span class="badge bg-success">On Track</span>
                <?php else: ?>
                    <span class="badge bg-secondary">No Visits</span>
                <?php endif; ?>
            </td></tr>
        </table>
    </div></div>
</div>

<h5>Visit History</h5>
<table class="table table-sm table-hover bg-white">
    <thead class="table-dark">
        <tr><th>#</th><th>Date</th><th>Days Ago</th><th>Consult</th><th>Lab</th><th>Total</th><th>Follow-Up Due</th><th>Status</th><th>Notes</th></tr>
    </thead>
    <tbody>
    <?php foreach ($visits as $v): ?>
        <tr>
            <td><?= e($v['visit_id']) ?></td>
            <td><?= e($v['visit_date']) ?></td>
            <td><?= $v['followup_status']==='future' ? '<em>Future</em>' : e($v['days_ago']) ?></td>
            <td>₹<?= e(number_format($v['consultation_fee'],2)) ?></td>
            <td>₹<?= e(number_format($v['lab_fee'],2)) ?></td>
            <td>₹<?= e(number_format($v['total_fee'],2)) ?></td>
            <td><?= e($v['follow_up_due']) ?></td>
            <td><?php
                $badges=['overdue'=>'<span class="badge bg-danger">Overdue</span>','upcoming'=>'<span class="badge bg-warning text-dark">Upcoming</span>','future'=>'<span class="badge bg-info text-dark">Scheduled</span>','ok'=>'<span class="badge bg-success">OK</span>'];
                echo $badges[$v['followup_status']] ?? '';
            ?></td>
            <td><small class="text-muted"><?= e($v['notes'] ?? '') ?></small></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<a href="<?= url('patients/list.php') ?>" class="btn btn-sm btn-outline-secondary">← Back to List</a>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>