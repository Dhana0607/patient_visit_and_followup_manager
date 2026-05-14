<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDB();

// ── 1. Visits per month — last 6 months (SQL groups by YEAR+MONTH) ────────
$visits_monthly = $pdo->query("
    SELECT
        DATE_FORMAT(visit_date, '%Y-%m')         AS ym,
        DATE_FORMAT(visit_date, '%b %Y')         AS label,
        COUNT(*)                                  AS visit_count,
        SUM(consultation_fee + lab_fee)           AS total_revenue
    FROM visits
    WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
      AND visit_date <= CURDATE()
    GROUP BY YEAR(visit_date), MONTH(visit_date)
    ORDER BY YEAR(visit_date) ASC, MONTH(visit_date) ASC
")->fetchAll();

// ── 2. Patients joined per month — last 6 months ─────────────────────────
$joined_monthly = $pdo->query("
    SELECT
        DATE_FORMAT(join_date, '%b %Y')   AS label,
        COUNT(*)                           AS joined_count
    FROM patients
    WHERE join_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY YEAR(join_date), MONTH(join_date)
    ORDER BY YEAR(join_date) ASC, MONTH(join_date) ASC
")->fetchAll();

// ── 3. Visits linked to patient join-month groups ─────────────────────────
$join_groups = $pdo->query("
    SELECT
        DATE_FORMAT(p.join_date, '%b %Y')    AS join_month,
        COUNT(DISTINCT p.patient_id)          AS patients_in_month,
        COUNT(v.visit_id)                     AS total_visits
    FROM patients p
    LEFT JOIN visits v ON v.patient_id = p.patient_id AND v.visit_date <= CURDATE()
    GROUP BY YEAR(p.join_date), MONTH(p.join_date)
    ORDER BY YEAR(p.join_date) DESC, MONTH(p.join_date) DESC
    LIMIT 12
")->fetchAll();
?>

<h4 class="mb-4">📆 Monthly Report</h4>

<!-- Visits per Month -->
<div class="card mb-4">
    <div class="card-header fw-bold">Visits Per Month — Last 6 Months</div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead class="table-dark">
                <tr><th>Month</th><th>Visits</th><th>Revenue (₹)</th></tr>
            </thead>
            <tbody>
            <?php if (empty($visits_monthly)): ?>
                <tr><td colspan="3" class="text-center text-muted p-3">No data.</td></tr>
            <?php endif; ?>
            <?php foreach ($visits_monthly as $r): ?>
                <tr>
                    <td><?= e($r['label']) ?></td>
                    <td>
                        <!-- Visual bar — width% based on max count, pure HTML/CSS, no PHP math -->
                        <div class="d-flex align-items-center gap-2">
                            <span><?= e($r['visit_count']) ?></span>
                            <?php
                            // max count across results — allowed: this is display logic, not date calc
                            $max = max(array_column($visits_monthly, 'visit_count'));
                            $pct = $max > 0 ? round(($r['visit_count'] / $max) * 100) : 0;
                            ?>
                            <div class="progress flex-grow-1" style="height:10px">
                                <div class="progress-bar bg-primary" style="width:<?= $pct ?>%"></div>
                            </div>
                        </div>
                    </td>
                    <td>₹<?= e(number_format($r['total_revenue'], 2)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Patients Joined Per Month -->
<div class="card mb-4">
    <div class="card-header fw-bold">Patients Joined Per Month — Last 6 Months</div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead class="table-dark">
                <tr><th>Month</th><th>New Patients</th></tr>
            </thead>
            <tbody>
            <?php if (empty($joined_monthly)): ?>
                <tr><td colspan="2" class="text-center text-muted p-3">No data.</td></tr>
            <?php endif; ?>
            <?php foreach ($joined_monthly as $r): ?>
                <tr>
                    <td><?= e($r['label']) ?></td>
                    <td><?= e($r['joined_count']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Visits by Join-Month Group -->
<div class="card mb-4">
    <div class="card-header fw-bold">Total Visits Grouped by Patient Join Month</div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead class="table-dark">
                <tr><th>Join Month</th><th>Patients</th><th>Their Total Visits</th></tr>
            </thead>
            <tbody>
            <?php foreach ($join_groups as $r): ?>
                <tr>
                    <td><?= e($r['join_month']) ?></td>
                    <td><?= e($r['patients_in_month']) ?></td>
                    <td><?= e($r['total_visits']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>