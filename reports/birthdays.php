<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDB();

// ── Birthdays in next 30 days ─────────────────────────────────────────────
// Key trick: compare (month, day) of DOB against today's window,
// wrapping across December → January using DAYOFYEAR with leap-year handling.
// Using DATE_FORMAT to compare MM-DD is the cleanest portable SQL approach.
$upcoming_bdays = $pdo->query("
    SELECT
        patient_id,
        name,
        dob,
        phone,
        TIMESTAMPDIFF(YEAR, dob, CURDATE())         AS current_age,
        TIMESTAMPDIFF(YEAR, dob, CURDATE()) + 1     AS turning_age,
        -- Next birthday this or next year
        CASE
            WHEN DATE_FORMAT(dob, '%m-%d') >= DATE_FORMAT(CURDATE(), '%m-%d')
                THEN DATE(CONCAT(YEAR(CURDATE()), '-', DATE_FORMAT(dob, '%m-%d')))
            ELSE
                DATE(CONCAT(YEAR(CURDATE()) + 1, '-', DATE_FORMAT(dob, '%m-%d')))
        END                                          AS next_birthday,
        DATEDIFF(
            CASE
                WHEN DATE_FORMAT(dob, '%m-%d') >= DATE_FORMAT(CURDATE(), '%m-%d')
                    THEN DATE(CONCAT(YEAR(CURDATE()), '-', DATE_FORMAT(dob, '%m-%d')))
                ELSE
                    DATE(CONCAT(YEAR(CURDATE()) + 1, '-', DATE_FORMAT(dob, '%m-%d')))
            END,
            CURDATE()
        )                                            AS days_until
    FROM patients
    HAVING days_until BETWEEN 0 AND 30
    ORDER BY days_until ASC
")->fetchAll();

// ── Patients turning 40, 50, or 60 this calendar year ────────────────────
$milestones = $pdo->query("
    SELECT
        patient_id,
        name,
        dob,
        phone,
        YEAR(CURDATE()) - YEAR(dob)                AS turning_age,
        DATE(CONCAT(YEAR(CURDATE()), '-', DATE_FORMAT(dob, '%m-%d')))
                                                   AS birthday_this_year
    FROM patients
    WHERE (YEAR(CURDATE()) - YEAR(dob)) IN (40, 50, 60)
    ORDER BY DATE_FORMAT(dob, '%m-%d') ASC
")->fetchAll();
?>

<h4 class="mb-4">🎂 Birthday Report</h4>

<!-- Upcoming birthdays -->
<div class="card mb-4">
    <div class="card-header fw-bold bg-pink" style="background:#f8d7da">
        🎉 Birthdays in Next 30 Days
        <span class="badge bg-danger ms-2"><?= count($upcoming_bdays) ?></span>
    </div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Patient</th><th>Phone</th><th>DOB</th>
                    <th>Turning</th><th>Birthday</th><th>Days Away</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($upcoming_bdays)): ?>
                <tr><td colspan="6" class="text-center text-muted p-3">No birthdays in the next 30 days.</td></tr>
            <?php endif; ?>
            <?php foreach ($upcoming_bdays as $r): ?>
                <tr class="<?= $r['days_until'] == 0 ? 'table-success' : '' ?>">
                    <td>
                        <a href="/patients/view.php?id=<?= (int)$r['patient_id'] ?>">
                            <?= e($r['name']) ?>
                        </a>
                        <?= $r['days_until'] == 0 ? '🎂' : '' ?>
                    </td>
                    <td><?= e($r['phone']) ?></td>
                    <td><?= e($r['dob']) ?></td>
                    <td><?= e($r['turning_age']) ?></td>
                    <td><?= e($r['next_birthday']) ?></td>
                    <td>
                        <?php if ($r['days_until'] == 0): ?>
                            <span class="badge bg-success">Today! 🎉</span>
                        <?php else: ?>
                            <span class="badge bg-secondary"><?= e($r['days_until']) ?> day(s)</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Milestone birthdays -->
<div class="card mb-4">
    <div class="card-header fw-bold">
        🏅 Milestone Birthdays This Year (40 / 50 / 60)
        <span class="badge bg-secondary ms-2"><?= count($milestones) ?></span>
    </div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead class="table-dark">
                <tr><th>Patient</th><th>Phone</th><th>DOB</th><th>Turning</th><th>Date This Year</th></tr>
            </thead>
            <tbody>
            <?php if (empty($milestones)): ?>
                <tr><td colspan="5" class="text-center text-muted p-3">No milestone birthdays this year.</td></tr>
            <?php endif; ?>
            <?php foreach ($milestones as $r): ?>
                <tr>
                    <td><a href="/patients/view.php?id=<?= (int)$r['patient_id'] ?>"><?= e($r['name']) ?></a></td>
                    <td><?= e($r['phone']) ?></td>
                    <td><?= e($r['dob']) ?></td>
                    <td>
                        <span class="badge bg-warning text-dark fs-6">
                            <?= e($r['turning_age']) ?>
                        </span>
                    </td>
                    <td><?= e($r['birthday_this_year']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>