<?php
// student/report.php?hostel=5 - report wrong information about a hostel.
// When the report limit (3, changeable in Settings) different students have open reports, the hostel is hidden automatically
// until the admin reviews the reports (see visible_hostel_sql()).
require_once __DIR__ . '/../includes/init.php';

$user     = require_role('student');
$hostelId = (int)($_GET['hostel'] ?? 0);
$hostel   = find_visible_hostel($hostelId);
if (!$hostel) { flash('warning', 'This hostel is not available.'); redirect('hostels.php'); }
$back = 'hostel.php?id=' . $hostelId;

if (db_val("SELECT id FROM reports WHERE hostel_id = ? AND student_id = ? AND status = 'open'", [$hostelId, $user['id']])) {
    flash('info', 'You already reported this hostel. The admin is checking it.');
    redirect($back);
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $reason  = $_POST['reason'] ?? '';
    $details = trim($_POST['details'] ?? '');

    if (!array_key_exists($reason, report_reasons())) $errors[] = 'Choose what is wrong.';
    if (mb_strlen($details) < 10)                    $errors[] = 'Explain the problem in a few words (at least 10 characters).';
    if (mb_strlen($details) > 500)                   $errors[] = 'Please keep it under 500 characters.';

    if (!$errors) {
        db_run('INSERT INTO reports (hostel_id, student_id, reason, details) VALUES (?, ?, ?, ?)',
            [$hostelId, $user['id'], $reason, $details]);
        $hidden = !find_visible_hostel($hostelId);
        notify_admins('New complaint about ' . $hostel['name'] . ': ' . report_reasons()[$reason] . '.', 'admin/reports.php');
        if ($hidden) notify((int)$hostel['owner_id'], $hostel['name'] . ' is hidden for now because several students reported it. The admin will review it.', 'owner/hostels.php');
        flash('success', 'Thank you. The admin will check your report.' . ($hidden ? ' This hostel is now hidden until then.' : ''));
        redirect($hidden ? 'hostels.php' : $back);
    }
}

$page_title = 'Report ' . $hostel['name'];
$navActive  = 'hostels.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-8 col-lg-6">
    <div class="hh-panel">
      <h1 class="h4 mb-1"><i class="bi bi-flag text-danger"></i> Report <?= e($hostel['name']) ?></h1>
      <p class="text-muted small">If <?= (int)setting('report_hide_limit', '3') ?> students report the same hostel, it is hidden until the admin checks it. Please report only real problems.</p>
      <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>

      <form method="post" class="needs-check" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label d-block">What is wrong?</label>
          <?php foreach (report_reasons() as $key => $text): ?>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="reason" id="r_<?= e($key) ?>" value="<?= e($key) ?>" required <?= ($_POST['reason'] ?? '') === $key ? 'checked' : '' ?>>
              <label class="form-check-label" for="r_<?= e($key) ?>"><?= e($text) ?></label>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="mb-3">
          <label class="form-label" for="details">Details</label>
          <textarea id="details" name="details" class="form-control" rows="4" minlength="10" maxlength="500" required><?= old('details') ?></textarea>
        </div>
        <button class="btn btn-danger">Send report</button>
        <a href="<?= url($back) ?>" class="btn btn-link">Cancel</a>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
