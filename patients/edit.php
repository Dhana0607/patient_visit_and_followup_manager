<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDB();
$id  = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) { echo '<div class="alert alert-danger">Invalid ID.</div>'; require_once __DIR__.'/../includes/footer.php'; exit; }

$fetch = $pdo->prepare("SELECT * FROM patients WHERE patient_id = :id");
$fetch->execute([':id' => $id]);
$patient = $fetch->fetch();
if (!$patient) { echo '<div class="alert alert-warning">Not found.</div>'; require_once __DIR__.'/../includes/footer.php'; exit; }

$errors = [];
$old    = $patient;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $old['name']      = trim($_POST['name']      ?? '');
    $old['dob']       = trim($_POST['dob']        ?? '');
    $old['join_date'] = trim($_POST['join_date']  ?? '');
    $old['phone']     = trim($_POST['phone']      ?? '');
    $old['address']   = trim($_POST['address']    ?? '');

    if ($old['name']==='')    $errors['name']      = 'Name is required.';
    if ($old['dob']==='')     $errors['dob']       = 'DOB is required.';
    if ($old['join_date']==='') $errors['join_date'] = 'Join date is required.';
    if ($old['phone']==='')   $errors['phone']     = 'Phone is required.';
    if ($old['address']==='') $errors['address']   = 'Address is required.';

    if (!isset($errors['dob']) && $old['dob']!=='') {
        $chk = $pdo->prepare("SELECT STR_TO_DATE(?, '%Y-%m-%d') < CURDATE() AS valid_dob");
        $chk->execute([$old['dob']]);
        if (!(int)$chk->fetchColumn()) $errors['dob'] = 'DOB must be a past date.';
    }

    if (empty($errors)) {
        $upd = $pdo->prepare("UPDATE patients SET name=:name,dob=:dob,join_date=:join_date,phone=:phone,address=:address WHERE patient_id=:id");
        $upd->execute([':name'=>$old['name'],':dob'=>$old['dob'],':join_date'=>$old['join_date'],':phone'=>$old['phone'],':address'=>$old['address'],':id'=>$id]);
        header('Location: ' . url('patients/view.php?id=' . $id . '&updated=1'));
        exit;
    }
}
?>
<h4 class="mb-3">Edit Patient — <?= e($patient['name']) ?></h4>
<?php if (!empty($errors)): ?><div class="alert alert-danger">Please fix the errors below.</div><?php endif; ?>
<form method="POST" action="<?= url('patients/edit.php?id=' . (int)$id) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Full Name *</label>
            <input type="text" name="name" class="form-control <?= isset($errors['name'])?'is-invalid':'' ?>" value="<?= e($old['name']) ?>" maxlength="120">
            <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="form-label">Date of Birth *</label>
            <input type="date" name="dob" class="form-control <?= isset($errors['dob'])?'is-invalid':'' ?>" value="<?= e($old['dob']) ?>" max="<?= date('Y-m-d', strtotime('-1 day')) ?>">
            <?php if (isset($errors['dob'])): ?><div class="invalid-feedback"><?= e($errors['dob']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="form-label">Join Date *</label>
            <input type="date" name="join_date" class="form-control <?= isset($errors['join_date'])?'is-invalid':'' ?>" value="<?= e($old['join_date']) ?>">
            <?php if (isset($errors['join_date'])): ?><div class="invalid-feedback"><?= e($errors['join_date']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4">
            <label class="form-label">Phone *</label>
            <input type="tel" name="phone" class="form-control <?= isset($errors['phone'])?'is-invalid':'' ?>" value="<?= e($old['phone']) ?>" maxlength="20">
            <?php if (isset($errors['phone'])): ?><div class="invalid-feedback"><?= e($errors['phone']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-8">
            <label class="form-label">Address *</label>
            <input type="text" name="address" class="form-control <?= isset($errors['address'])?'is-invalid':'' ?>" value="<?= e($old['address']) ?>" maxlength="255">
            <?php if (isset($errors['address'])): ?><div class="invalid-feedback"><?= e($errors['address']) ?></div><?php endif; ?>
        </div>
    </div>
    <div class="mt-3">
        <button type="submit" class="btn btn-primary">Update Patient</button>
        <a href="<?= url('patients/view.php?id=' . (int)$id) ?>" class="btn btn-secondary ms-2">Cancel</a>
    </div>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>