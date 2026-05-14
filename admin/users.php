<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

// ── Admin only ─────────────────────────────────────────────────────────────
require_role('admin');

$pdo    = getDB();
$errors = [];
$success = '';

// ── Handle POST actions ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    // ── Add new user ───────────────────────────────────────────────────────
    if ($action === 'add') {
        $new_username = trim($_POST['username'] ?? '');
        $new_password = trim($_POST['password'] ?? '');
        $new_role     = trim($_POST['role']     ?? '');

        $allowed_roles = ['admin', 'doctor', 'nurse'];

        if ($new_username === '')
            $errors['username'] = 'Username required.';
        elseif (mb_strlen($new_username) > 50)
            $errors['username'] = 'Max 50 characters.';

        if (strlen($new_password) < 6)
            $errors['password'] = 'Password must be at least 6 characters.';

        if (!in_array($new_role, $allowed_roles, true))
            $errors['role'] = 'Invalid role.';

        if (empty($errors)) {
            // Check username uniqueness
            $chk = $pdo->prepare("SELECT 1 FROM users WHERE username = :u");
            $chk->execute([':u' => $new_username]);
            if ($chk->fetchColumn()) {
                $errors['username'] = 'Username already taken.';
            }
        }

        if (empty($errors)) {
            $hash = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => 12]);
            $ins  = $pdo->prepare("
                INSERT INTO users (username, password_hash, role)
                VALUES (:u, :h, :r)
            ");
            $ins->execute([':u' => $new_username, ':h' => $hash, ':r' => $new_role]);
            $success = "User '{$new_username}' created successfully.";
        }
    }

    // ── Delete user ────────────────────────────────────────────────────────
    if ($action === 'delete') {
        $del_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        // Prevent deleting yourself
        if ($del_id && $del_id !== (int)$_SESSION['user_id']) {
            $del = $pdo->prepare("DELETE FROM users WHERE user_id = :id");
            $del->execute([':id' => $del_id]);
            $success = 'User deleted.';
        } else {
            $errors['delete'] = 'Cannot delete your own account.';
        }
    }
}

// ── List all users ─────────────────────────────────────────────────────────
$users = $pdo->query("
    SELECT user_id, username, role, created_at
    FROM users
    ORDER BY created_at DESC
")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">👥 Manage Users</h4>
    <span class="badge bg-secondary"><?= count($users) ?> user(s)</span>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible">
        <?= e($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<!-- Users table -->
<div class="card mb-4">
    <div class="card-header fw-bold">All Users</div>
    <div class="card-body p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-dark">
                <tr><th>#</th><th>Username</th><th>Role</th><th>Created</th><th>Action</th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['user_id']) ?></td>
                    <td>
                        <?= e($u['username']) ?>
                        <?php if ((int)$u['user_id'] === (int)$_SESSION['user_id']): ?>
                            <span class="badge bg-secondary ms-1">You</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php
                        $rc = ['admin' => 'danger', 'doctor' => 'primary', 'nurse' => 'success'];
                        $c  = $rc[$u['role']] ?? 'secondary';
                        ?>
                        <span class="badge bg-<?= $c ?>"><?= e($u['role']) ?></span>
                    </td>
                    <td><?= e($u['created_at']) ?></td>
                    <td>
                        <?php if ((int)$u['user_id'] !== (int)$_SESSION['user_id']): ?>
                            <form method="POST" style="display:inline"
                                  onsubmit="return confirm('Delete user <?= e($u['username']) ?>?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action"  value="delete">
                                <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                                <button class="btn btn-sm btn-outline-danger py-0">Delete</button>
                            </form>
                        <?php else: ?>
                            <span class="text-muted small">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add new user form -->
<div class="card">
    <div class="card-header fw-bold">➕ Add New User</div>
    <div class="card-body">
        <form method="POST" action="<?= url('admin/users.php') ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Username *</label>
                    <input type="text" name="username"
                           class="form-control <?= isset($errors['username'])?'is-invalid':'' ?>"
                           maxlength="50" autocomplete="off">
                    <?php if (isset($errors['username'])): ?>
                        <div class="invalid-feedback"><?= e($errors['username']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Password * <small class="text-muted">(min 6 chars)</small></label>
                    <input type="password" name="password"
                           class="form-control <?= isset($errors['password'])?'is-invalid':'' ?>"
                           autocomplete="new-password">
                    <?php if (isset($errors['password'])): ?>
                        <div class="invalid-feedback"><?= e($errors['password']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Role *</label>
                    <select name="role"
                            class="form-select <?= isset($errors['role'])?'is-invalid':'' ?>">
                        <option value="">— Select —</option>
                        <option value="admin">Admin</option>
                        <option value="doctor">Doctor</option>
                        <option value="nurse">Nurse</option>
                    </select>
                    <?php if (isset($errors['role'])): ?>
                        <div class="invalid-feedback"><?= e($errors['role']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Create User</button>
            </div>
        </form>
    </div>
</div>

<!-- Role permissions reference -->
<div class="card mt-4">
    <div class="card-header fw-bold">Role Permissions</div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead class="table-light">
                <tr><th>Feature</th><th>Admin</th><th>Doctor</th><th>Nurse</th></tr>
            </thead>
            <tbody>
                <tr><td>View patients &amp; reports</td><td>✅</td><td>✅</td><td>✅</td></tr>
                <tr><td>Add / edit patients</td>       <td>✅</td><td>✅</td><td>✅</td></tr>
                <tr><td>Add visits</td>                <td>✅</td><td>✅</td><td>✅</td></tr>
                <tr><td>Manage users</td>              <td>✅</td><td>❌</td><td>❌</td></tr>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>