<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDB();

// ── 1. Upcoming follow-ups (next 7 days) ─────────────────────────────────
$upcoming = $pdo->query("
    SELECT
        p.name,
        p.phone,
        v.visit_date,
        v.follow_up_due,
        DATEDIFF(v.follow_up_due, CURDATE()) AS days_until
    FROM visits v
    JOIN patients p ON p.patient_id = v.patient_id
    WHERE v.follow_up_due BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ORDER BY v.follow_up_due ASC
")->fetchAll();

// ── 2. Overdue follow-ups ─────────────────────────────────────────────────
$overdue = $pdo->query("
    SELECT
        p.name,
        p.phone,
        v.visit_date,
        v.follow_up_due,
        DATEDIFF(CURDATE(), v.follow_up_due) AS days_overdue
    FROM visits v
    JOIN patients p ON p.patient_id = v.patient_id
    WHERE v.follow_up_due < CURDATE()
      AND v.visit_date < CURDATE()
    ORDER BY v.follow_up_due ASC
")->fetchAll();

// ── 3. Missed follow-ups: follow_up_due passed and no newer visit after it
$missed = $pdo->query("
    SELECT
        p.name,
        p.phone,
        v.visit_date,
        v.follow_up_due,
        DATEDIFF(CURDATE(), v.follow_up_due)  AS days_missed
    FROM visits v
    JOIN patients p ON p.patient_id = v.patient_id
    WHERE v.follow_up_due < CURDATE()
      AND NOT EXISTS (
          SELECT 1 FROM visits v2
          WHERE v2.patient_id = v.patient_id
            AND v2.visit_date > v.follow_up_due
      )
    ORDER BY v.follow_up_due ASC
")->fetchAll();
?>

<h4 class="mb-4">🔔 Follow-Up Report</h4>

<!-- Upcoming -->
<div class="card mb-4">
    <div class="card-header bg-warning text-dark fw-bold">
        Upcoming Follow-Ups — Next 7 Days
        <span class="badge bg-dark ms-2"><?= count($upcoming) ?></span>
    </div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead class="table-light">
                <tr><th>Patient</th><th>Phone</th><th>Visit Date</th><th>Follow-Up Due</th><th>Days Until</th></tr>
            </thead>
            <tbody>
            <?php if (empty($upcoming)): ?>
                <tr><td colspan="5" class="text-center text-muted p-3">No upcoming follow-ups in next 7 days.</td></tr>
            <?php endif; ?>
            <?php foreach ($upcoming as $r): ?>
                <tr>
                    <td><?= e($r['name']) ?></td>
                    <td><?= e($r['phone']) ?></td>
                    <td><?= e($r['visit_date']) ?></td>
                    <td><?= e($r['follow_up_due']) ?></td>
                    <td><span class="badge bg-warning text-dark"><?= e($r['days_until']) ?> day(s)</span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Overdue -->
<div class="card mb-4">
    <div class="card-header bg-danger text-white fw-bold">
        Overdue Follow-Ups
        <span class="badge bg-light text-danger ms-2"><?= count($overdue) ?></span>
    </div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead class="table-light">
                <tr><th>Patient</th><th>Phone</th><th>Visit Date</th><th>Was Due</th><th>Days Overdue</th></tr>
            </thead>
            <tbody>
            <?php if (empty($overdue)): ?>
                <tr><td colspan="5" class="text-center text-muted p-3">No overdue follow-ups. ✅</td></tr>
            <?php endif; ?>
            <?php foreach ($overdue as $r): ?>
                <tr class="table-danger">
                    <td><?= e($r['name']) ?></td>
                    <td><?= e($r['phone']) ?></td>
                    <td><?= e($r['visit_date']) ?></td>
                    <td><?= e($r['follow_up_due']) ?></td>
                    <td><span class="badge bg-danger"><?= e($r['days_overdue']) ?> day(s)</span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Missed -->
<div class="card mb-4">
    <div class="card-header bg-secondary text-white fw-bold">
        Missed Follow-Ups (no return visit after due date)
        <span class="badge bg-light text-dark ms-2"><?= count($missed) ?></span>
    </div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead class="table-light">
                <tr><th>Patient</th><th>Phone</th><th>Visit Date</th><th>Due Date</th><th>Days Missed</th></tr>
            </thead>
            <tbody>
            <?php if (empty($missed)): ?>
                <tr><td colspan="5" class="text-center text-muted p-3">No missed follow-ups.</td></tr>
            <?php endif; ?>
            <?php foreach ($missed as $r): ?>
                <tr>
                    <td><?= e($r['name']) ?></td>
                    <td><?= e($r['phone']) ?></td>
                    <td><?= e($r['visit_date']) ?></td>
                    <td><?= e($r['follow_up_due']) ?></td>
                    <td><?= e($r['days_missed']) ?> day(s)</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>