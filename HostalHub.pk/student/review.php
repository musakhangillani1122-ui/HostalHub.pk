<?php
// student/review.php?hostel=5 - write a review. Only a student whose booking at this hostel was APPROVED
// may review it, and only once. The review also asks: "did the facilities match the listing?"
require_once __DIR__ . '/../includes/init.php';

$user     = require_role('student');
$hostelId = (int)($_GET['hostel'] ?? 0);
$hostel   = db_one('SELECT id, name, owner_id FROM hostels WHERE id = ?', [$hostelId]);
$back     = 'hostel.php?id=' . $hostelId;

$stayed = $hostel && db_val("SELECT COUNT(*) FROM bookings b JOIN rooms r ON r.id = b.room_id
                               WHERE b.student_id = ? AND r.hostel_id = ? AND b.status = 'approved'", [$user['id'], $hostelId]);
if (!$stayed) {
    flash('warning', 'You can review a hostel only after the owner approves your booking there.');
    redirect($hostel ? $back : 'student/bookings.php');
}
if (db_val('SELECT id FROM reviews WHERE hostel_id = ? AND student_id = ?', [$hostelId, $user['id']])) {
    flash('info', 'You have already reviewed this hostel.');
    redirect($back);
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $rating  = (int)($_POST['rating'] ?? 0);
    $matched = $_POST['facilities_matched'] ?? '';
    $comment = trim($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5)              $errors[] = 'Choose 1 to 5 stars.';
    if (!in_array($matched, ['1', '0'], true))   $errors[] = 'Tell us if the facilities matched the listing.';
    if (mb_strlen($comment) > 1000)             $errors[] = 'The comment is too long (1000 characters at most).';

    if (!$errors) {
        db_run('INSERT INTO reviews (hostel_id, student_id, rating, comment, facilities_matched) VALUES (?, ?, ?, ?, ?)',
            [$hostelId, $user['id'], $rating, $comment, (int)$matched]);
        notify((int)$hostel['owner_id'], $user['name'] . ' gave ' . $hostel['name'] . ' ' . $rating . ' star' . ($rating > 1 ? 's' : '') . '.', 'owner/reviews.php');
        flash('success', 'Thank you! Your review helps other students.');
        redirect($back);
    }
}

$page_title = 'Review ' . $hostel['name'];
$navActive  = 'student/reviews.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-8 col-lg-6">
    <div class="hh-panel">
      <h1 class="h4 mb-1">Review <?= e($hostel['name']) ?></h1>
      <p class="text-muted small">Be honest and fair. Your name is shown with the review.</p>
      <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>

      <form method="post" class="needs-check" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label d-block">Your rating</label>
          <!-- 5 radio buttons styled as stars (see .hh-rate in style.css) -->
          <div class="hh-rate">
            <?php for ($i = 5; $i >= 1; $i--): ?>
              <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" required <?= (int)($_POST['rating'] ?? 0) === $i ? 'checked' : '' ?>>
              <label for="star<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>"><i class="bi bi-star-fill"></i></label>
            <?php endfor; ?>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label d-block">Did the facilities match what the listing promised?</label>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="facilities_matched" id="m1" value="1" required <?= ($_POST['facilities_matched'] ?? '') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="m1">Yes</label>
          </div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="facilities_matched" id="m0" value="0" <?= ($_POST['facilities_matched'] ?? '') === '0' ? 'checked' : '' ?>>
            <label class="form-check-label" for="m0">No</label>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="comment">Your experience <span class="text-muted small">(optional)</span></label>
          <textarea id="comment" name="comment" class="form-control" rows="4" maxlength="1000"><?= old('comment') ?></textarea>
        </div>
        <button class="btn btn-primary">Post review</button>
        <a href="<?= url($back) ?>" class="btn btn-link">Cancel</a>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
