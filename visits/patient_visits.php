<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDB();

$id = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    echo '<div class="alert alert-danger">Invalid patient ID.</div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// Patient info
$p_stmt = $pdo->prepare("
    SELECT patient_id, name, dob,
           TIMESTAMPDIFF(YEAR, dob, CURDATE()) AS age_years
    FROM patients WHERE patient_id = :id
");
$p_stmt->execute([':id' => $id]);
$patient = $p_stmt->fetch();

if (!$patient) {
    http_response_code(404);
    echo '<div class="alert alert-warning">Patient not found.</div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// ── Visit history with full SQL calculations ─────────────────────────────
$v_stmt = $pdo->prepare("
    SELECT
        v.visit_id,
        v.visit_date,
        v.consultation_fee,
        v.lab_fee,
        (v.consultation_fee + v.lab_fee)                                AS total_fee,
        v.follow_up_due,
        DATEDIFF(CURDATE(), v.visit_date)                               AS days_ago,
        CASE
            WHEN v.visit_date > CURDATE()                               THEN 'future'
            WHEN v.follow_up_due < CURDATE() AND v.visit_date < CURDATE() THEN 'overdue'
            WHEN v.follow_up_due BETWEEN CURDATE()
                 AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)                THEN 'upcoming'
            ELSE 'ok'
        END                                                             AS followup_status
    FROM visits v
    WHERE v.patient_id = :id
    ORDER BY v.visit_date DESC
");
$v_stmt->execute([':id' => $id]);
$visits = $v_stmt->fetchAll();

// ── Span stats — total visits, first/last, days between ──────────────────
$span_stmt = $pdo->prepare("
    SELECT
        COUNT(*)                                    AS total_visits,
        MIN(visit_date)                             AS first_visit,
        MAX(visit_date)                             AS last_visit,
        DATEDIFF(MAX(visit_date), MIN(visit_date))  AS days_between,
        SUM(consultation_fee + lab_fee)             AS total_spent
    FROM visits
    WHERE patient_id = :id AND visit_date <= CURDATE()
");
$span_stmt->execute([':id' => $id]);
$span = $span_stmt->fetch();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Visit History — <?= e($patient['name']) ?></h4>
    <a href="/visits/add.php?patient_id=<?= (int)$id ?>" class="btn btn-sm btn-primary">
        ➕ Add Visit
    </a>
</div>

<!-- Summary cards -->
<div class="row g-2 mb-4">
    <div class="col-md-2 col-6">
        <div class="card text-center p-2 border-primary">
            <div class="fs-4 fw-bold text-primary"><?= e($span['total_visits']) ?></div>
            <div class="text-muted small">Total Visits</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card text-center p-2 border-info">
            <div class="fs-6 fw-bold text-info"><?= e($span['first_visit'] ?? '—') ?></div>
            <div class="text-muted small">First Visit</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card text-center p-2 border-info">
            <div class="fs-6 fw-bold text-info"><?= e($span['last_visit'] ?? '—') ?></div>
            <div class="text-muted small">Last Visit</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card text-center p-2 border-secondary">
            <div class="fs-4 fw-bold text-secondary"><?= e($span['days_between'] ?? '—') ?></div>
            <div class="text-muted small">Days (First→Last)</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card text-center p-2 border-success">
            <div class="fs-6 fw-bold text-success">
                ₹<?= e(number_format($span['total_spent'] ?? 0, 2)) ?>
            </div>
            <div class="text-muted small">Total Spent</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card text-center p-2">
            <div class="fs-6 fw-bold"><?= e($patient['age_years']) ?> yrs</div>
            <div class="text-muted small">Patient Age</div>
        </div>
    </div>
</div>

<!-- Visits table -->
<table class="table table-sm table-hover bg-white">
    <thead class="table-dark">
        <tr>
            <th>#</th><th>Date</th><th>Days Ago</th>
            <th>Consult (₹)</th><th>Lab (₹)</th><th>Total (₹)</th>
            <th>Follow-Up Due</th><th>Status</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($visits)): ?>
        <tr><td colspan="8" class="text-center text-muted">No visits recorded.</td></tr>
    <?php endif; ?>
    <?php foreach ($visits as $v): ?>
        <tr>
            <td><?= e($v['visit_id']) ?></td>
            <td><?= e($v['visit_date']) ?></td>
            <td>
                <?= $v['followup_status'] === 'future'
                    ? '<em class="text-info">Scheduled</em>'
                    : e($v['days_ago']) ?>
            </td>
            <td><?= e(number_format($v['consultation_fee'], 2)) ?></td>
            <td><?= e(number_format($v['lab_fee'],          2)) ?></td>
            <td><?= e(number_format($v['total_fee'],        2)) ?></td>
            <td><?= e($v['follow_up_due']) ?></td>
            <td>
                <?php
                $badges = [
                    'overdue'  => '<span class="badge bg-danger">Overdue</span>',
                    'upcoming' => '<span class="badge bg-warning text-dark">Upcoming</span>',
                    'future'   => '<span class="badge bg-info text-dark">Scheduled</span>',
                    'ok'       => '<span class="badge bg-success">OK</span>',
                ];
                echo $badges[$v['followup_status']] ?? '';
                ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<div class="mt-2">
    <a href="/patients/view.php?id=<?= (int)$id ?>"  class="btn btn-sm btn-outline-secondary">← Patient Profile</a>
    <a href="/patients/list.php" class="btn btn-sm btn-outline-secondary ms-1">← All Patients</a>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>