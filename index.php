<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();

$stats = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM patients) AS total_patients,
        (SELECT COUNT(*) FROM visits) AS total_visits,
        (SELECT COUNT(*) FROM visits WHERE follow_up_due BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)) AS upcoming_followups,
        (SELECT COUNT(*) FROM visits WHERE follow_up_due < CURDATE() AND visit_date < CURDATE()) AS overdue_followups,
        (SELECT COUNT(DISTINCT patient_id) FROM visits WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) AS active_this_month,
        (SELECT COUNT(*) FROM patients p WHERE NOT EXISTS (SELECT 1 FROM visits v WHERE v.patient_id = p.patient_id)) AS no_visits
")->fetch();
?>
<h4 class="mb-4">Dashboard</h4>
<div class="row g-3 mb-4">
    <div class="col-md-2"><div class="card card-stat border-primary text-center p-3">
        <div class="fs-2 fw-bold text-primary"><?= e($stats['total_patients']) ?></div>
        <div class="text-muted small">Total Patients</div></div></div>
    <div class="col-md-2"><div class="card card-stat border-info text-center p-3">
        <div class="fs-2 fw-bold text-info"><?= e($stats['total_visits']) ?></div>
        <div class="text-muted small">Total Visits</div></div></div>
    <div class="col-md-2"><div class="card card-stat border-warning text-center p-3">
        <div class="fs-2 fw-bold text-warning"><?= e($stats['upcoming_followups']) ?></div>
        <div class="text-muted small">Follow-Ups (7d)</div></div></div>
    <div class="col-md-2"><div class="card card-stat border-danger text-center p-3">
        <div class="fs-2 fw-bold text-danger"><?= e($stats['overdue_followups']) ?></div>
        <div class="text-muted small">Overdue</div></div></div>
    <div class="col-md-2"><div class="card card-stat border-success text-center p-3">
        <div class="fs-2 fw-bold text-success"><?= e($stats['active_this_month']) ?></div>
        <div class="text-muted small">Active This Month</div></div></div>
    <div class="col-md-2"><div class="card card-stat border-secondary text-center p-3">
        <div class="fs-2 fw-bold text-secondary"><?= e($stats['no_visits']) ?></div>
        <div class="text-muted small">Never Visited</div></div></div>
</div>

<?php
$recent = $pdo->query("
    SELECT v.visit_id, p.name, v.visit_date,
        DATEDIFF(CURDATE(), v.visit_date) AS days_ago,
        v.follow_up_due,
        CASE
            WHEN v.follow_up_due < CURDATE() AND v.visit_date < CURDATE() THEN 'overdue'
            WHEN v.follow_up_due BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'upcoming'
            ELSE 'ok'
        END AS followup_status,
        p.patient_id
    FROM visits v
    JOIN patients p ON p.patient_id = v.patient_id
    WHERE v.visit_date <= CURDATE()
    ORDER BY v.visit_date DESC LIMIT 10
");
?>
<h5>Recent Visits</h5>
<table class="table table-sm table-hover bg-white">
    <thead class="table-dark">
        <tr><th>Patient</th><th>Visit Date</th><th>Days Ago</th><th>Follow-Up Due</th><th>Status</th></tr>
    </thead>
    <tbody>
    <?php foreach ($recent as $r): ?>
        <tr>
            <td><a href="<?= url('patients/view.php?id=' . (int)$r['patient_id']) ?>"><?= e($r['name']) ?></a></td>
            <td><?= e($r['visit_date']) ?></td>
            <td><?= e($r['days_ago']) ?></td>
            <td><?= e($r['follow_up_due']) ?></td>
            <td>
                <?php if ($r['followup_status']==='overdue'): ?>
                    <span class="badge bg-danger">Overdue</span>
                <?php elseif ($r['followup_status']==='upcoming'): ?>
                    <span class="badge bg-warning text-dark">Upcoming</span>
                <?php else: ?>
                    <span class="badge bg-success">OK</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require_once __DIR__ . '/includes/footer.php'; ?>