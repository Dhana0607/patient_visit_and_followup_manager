<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDB();

// ── Search & pagination ────────────────────────────────────────────────────
$search      = trim($_GET['q'] ?? '');
$search_bind = '%' . $search . '%';
$per_page    = 15;
$page        = max(1, (int)($_GET['page'] ?? 1));
$offset      = ($page - 1) * $per_page;

$count_stmt = $pdo->prepare("
    SELECT COUNT(*) FROM patients WHERE name LIKE :q
");
$count_stmt->execute([':q' => $search_bind]);
$total = (int)$count_stmt->fetchColumn();
$pages = (int)ceil($total / $per_page);

// ── Full summary — every column calculated in SQL ─────────────────────────
$stmt = $pdo->prepare("
    SELECT
        p.patient_id,
        p.name,
        p.dob,
        p.phone,
        -- Age
        TIMESTAMPDIFF(YEAR, p.dob, CURDATE())                              AS age_years,
        CONCAT(
            TIMESTAMPDIFF(YEAR, p.dob, CURDATE()), ' yrs ',
            MOD(TIMESTAMPDIFF(MONTH, p.dob, CURDATE()), 12), ' mo'
        )                                                                   AS age_full,
        -- Visit counts
        (SELECT COUNT(*) FROM visits v
         WHERE v.patient_id = p.patient_id AND v.visit_date <= CURDATE())   AS total_visits,
        -- Last visit
        (SELECT MAX(visit_date) FROM visits v
         WHERE v.patient_id = p.patient_id AND v.visit_date <= CURDATE())   AS last_visit,
        -- Days since last visit
        DATEDIFF(CURDATE(),
            (SELECT MAX(visit_date) FROM visits v
             WHERE v.patient_id = p.patient_id AND v.visit_date <= CURDATE())
        )                                                                   AS days_since_last,
        -- Next follow-up (from most recent visit's generated column)
        (SELECT MAX(follow_up_due) FROM visits v
         WHERE v.patient_id = p.patient_id AND v.visit_date <= CURDATE())   AS next_followup,
        -- Overdue flag (SQL comparison only)
        CASE
            WHEN (SELECT MAX(follow_up_due) FROM visits v
                  WHERE v.patient_id = p.patient_id AND v.visit_date <= CURDATE())
                  < CURDATE()
                 THEN 1
            ELSE 0
        END                                                                 AS followup_overdue,
        -- Inactive flag (180+ days since last visit)
        CASE
            WHEN DATEDIFF(CURDATE(),
                (SELECT MAX(visit_date) FROM visits v
                 WHERE v.patient_id = p.patient_id AND v.visit_date <= CURDATE())
            ) >= 180 THEN 1
            ELSE 0
        END                                                                 AS is_inactive,
        -- No visits at all
        CASE
            WHEN NOT EXISTS (SELECT 1 FROM visits v WHERE v.patient_id = p.patient_id)
                 THEN 1
            ELSE 0
        END                                                                 AS no_visits
    FROM patients p
    WHERE p.name LIKE :q
    ORDER BY p.name
    LIMIT :lim OFFSET :off
");
$stmt->bindValue(':q',   $search_bind, PDO::PARAM_STR);
$stmt->bindValue(':lim', $per_page,    PDO::PARAM_INT);
$stmt->bindValue(':off', $offset,      PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

// ── Global totals ─────────────────────────────────────────────────────────
$totals = $pdo->query("
    SELECT
        COUNT(DISTINCT p.patient_id)                                    AS total_patients,
        COUNT(v.visit_id)                                               AS total_visits,
        ROUND(AVG(TIMESTAMPDIFF(YEAR, p.dob, CURDATE())), 1)           AS avg_age,
        SUM(v.consultation_fee + v.lab_fee)                             AS total_revenue
    FROM patients p
    LEFT JOIN visits v ON v.patient_id = p.patient_id AND v.visit_date <= CURDATE()
")->fetch();
?>

<h4 class="mb-3">📊 Full Summary Report</h4>

<!-- Totals strip -->
<div class="row g-2 mb-4">
    <div class="col-md-3">
        <div class="card text-center p-2 border-primary">
            <div class="fs-3 fw-bold text-primary"><?= e($totals['total_patients']) ?></div>
            <div class="text-muted small">Total Patients</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center p-2 border-info">
            <div class="fs-3 fw-bold text-info"><?= e($totals['total_visits']) ?></div>
            <div class="text-muted small">Total Visits</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center p-2 border-secondary">
            <div class="fs-3 fw-bold text-secondary"><?= e($totals['avg_age']) ?></div>
            <div class="text-muted small">Avg Patient Age</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center p-2 border-success">
            <div class="fs-5 fw-bold text-success">₹<?= e(number_format($totals['total_revenue'] ?? 0, 2)) ?></div>
            <div class="text-muted small">Total Revenue</div>
        </div>
    </div>
</div>

<!-- Search -->
<form method="GET" class="mb-3 d-flex gap-2">
    <input type="text" name="q" class="form-control form-control-sm w-25"
           placeholder="Search patient name…" value="<?= e($search) ?>">
    <button class="btn btn-sm btn-outline-secondary">Search</button>
    <?php if ($search): ?>
        <a href="/reports/summary.php" class="btn btn-sm btn-outline-danger">✕ Clear</a>
    <?php endif; ?>
</form>

<div class="table-responsive">
<table class="table table-sm table-hover bg-white">
    <thead class="table-dark">
        <tr>
            <th>Name</th>
            <th>Age</th>
            <th>Visits</th>
            <th>Last Visit</th>
            <th>Days Since Last</th>
            <th>Next Follow-Up</th>
            <th>Follow-Up</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($rows)): ?>
        <tr><td colspan="8" class="text-center text-muted">No patients found.</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td>
                <a href="/patients/view.php?id=<?= (int)$r['patient_id'] ?>">
                    <?= e($r['name']) ?>
                </a>
            </td>
            <td title="<?= e($r['age_full']) ?>"><?= e($r['age_years']) ?> yrs</td>
            <td><?= e($r['total_visits']) ?></td>
            <td><?= e($r['last_visit'] ?? '—') ?></td>
            <td><?= $r['no_visits'] ? '<span class="text-muted">—</span>' : e($r['days_since_last']) ?></td>
            <td><?= e($r['next_followup'] ?? '—') ?></td>
            <td>
                <?php if ($r['no_visits']): ?>
                    <span class="badge bg-secondary">No Visits</span>
                <?php elseif ($r['followup_overdue']): ?>
                    <span class="badge bg-danger">Overdue</span>
                <?php else: ?>
                    <span class="badge bg-success">OK</span>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($r['is_inactive'] && !$r['no_visits']): ?>
                    <span class="badge bg-warning text-dark">Inactive 180d</span>
                <?php elseif ($r['no_visits']): ?>
                    <span class="badge bg-light text-dark border">Never Visited</span>
                <?php else: ?>
                    <span class="text-success small">Active</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<!-- Pagination -->
<?php if ($pages > 1): ?>
<nav>
    <ul class="pagination pagination-sm">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <li class="page-item <?= $i===$page?'active':'' ?>">
                <a class="page-link"
                   href="?q=<?= urlencode($search) ?>&page=<?= $i ?>">
                    <?= $i ?>
                </a>
            </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>