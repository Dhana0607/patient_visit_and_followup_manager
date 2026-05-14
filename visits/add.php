<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

$pdo = getDB();
$preselect_patient = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT) ?: 0;
$patient_list = $pdo->query("SELECT patient_id, name FROM patients ORDER BY name")->fetchAll();

$errors = [];
$old = ['patient_id'=>$preselect_patient,'visit_date'=>date('Y-m-d'),'consultation_fee'=>'','lab_fee'=>'','notes'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $old['patient_id']       = filter_input(INPUT_POST, 'patient_id', FILTER_VALIDATE_INT) ?: 0;
    $old['visit_date']       = trim($_POST['visit_date']       ?? '');
    $old['consultation_fee'] = trim($_POST['consultation_fee'] ?? '');
    $old['lab_fee']          = trim($_POST['lab_fee']          ?? '');
    $old['notes']            = trim($_POST['notes']            ?? '');

    if (!$old['patient_id']) { $errors['patient_id'] = 'Please select a patient.'; }
    else {
        $chk = $pdo->prepare("SELECT 1 FROM patients WHERE patient_id = :id");
        $chk->execute([':id' => $old['patient_id']]);
        if (!$chk->fetchColumn()) $errors['patient_id'] = 'Patient does not exist.';
    }
    if ($old['visit_date']==='') $errors['visit_date'] = 'Visit date is required.';
    $consult = filter_var($old['consultation_fee'], FILTER_VALIDATE_FLOAT);
    if ($consult === false || $consult < 0) $errors['consultation_fee'] = 'Enter a valid fee (0 or more).';
    $lab = filter_var($old['lab_fee'], FILTER_VALIDATE_FLOAT);
    if ($lab === false || $lab < 0) $errors['lab_fee'] = 'Enter a valid lab fee (0 or more).';

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO visits (patient_id, visit_date, consultation_fee, lab_fee, notes) VALUES (:patient_id,:visit_date,:consultation_fee,:lab_fee,:notes)");
        $stmt->execute([':patient_id'=>$old['patient_id'],':visit_date'=>$old['visit_date'],':consultation_fee'=>round($consult,2),':lab_fee'=>round($lab,2),':notes'=>$old['notes']!==''?$old['notes']:null]);
        header('Location: ' . url('visits/list.php?added=1'));
        exit;
    }
}
?>
<h4 class="mb-3">Add New Visit</h4>
<div class="alert alert-info small">ℹ️ <strong>Follow-up date</strong> is auto-calculated by MySQL as visit_date + 7 days.</div>
<?php if (!empty($errors)): ?><div class="alert alert-danger">Please fix the errors below.</div><?php endif; ?>
<form method="POST" action="<?= url('visits/add.php') ?>" novalidate>
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-md-5">
            <label class="form-label">Patient *</label>
            <select name="patient_id" class="form-select <?= isset($errors['patient_id'])?'is-invalid':'' ?>">
                <option value="">— Select patient —</option>
                <?php foreach ($patient_list as $pat): ?>
                    <option value="<?= (int)$pat['patient_id'] ?>" <?= (int)$old['patient_id']===(int)$pat['patient_id']?'selected':'' ?>><?= e($pat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['patient_id'])): ?><div class="invalid-feedback"><?= e($errors['patient_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="form-label">Visit Date *</label>
            <input type="date" name="visit_date" class="form-control <?= isset($errors['visit_date'])?'is-invalid':'' ?>" value="<?= e($old['visit_date']) ?>">
            <?php if (isset($errors['visit_date'])): ?><div class="invalid-feedback"><?= e($errors['visit_date']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-2">
            <label class="form-label">Consultation Fee (₹) *</label>
            <input type="number" name="consultation_fee" step="0.01" min="0" class="form-control <?= isset($errors['consultation_fee'])?'is-invalid':'' ?>" value="<?= e($old['consultation_fee']) ?>">
            <?php if (isset($errors['consultation_fee'])): ?><div class="invalid-feedback"><?= e($errors['consultation_fee']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-2">
            <label class="form-label">Lab Fee (₹)</label>
            <input type="number" name="lab_fee" step="0.01" min="0" class="form-control <?= isset($errors['lab_fee'])?'is-invalid':'' ?>" value="<?= e($old['lab_fee']) ?>">
            <?php if (isset($errors['lab_fee'])): ?><div class="invalid-feedback"><?= e($errors['lab_fee']) ?></div><?php endif; ?>
        </div>
        <div class="col-12">
            <label class="form-label">Notes / Diagnosis</label>
            <textarea name="notes" class="form-control" rows="2" placeholder="Optional clinical notes…"><?= e($old['notes']) ?></textarea>
        </div>
    </div>
    <div class="mt-3">
        <button type="submit" class="btn btn-primary">Save Visit</button>
        <a href="<?= url('visits/list.php') ?>" class="btn btn-secondary ms-2">Cancel</a>
    </div>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>