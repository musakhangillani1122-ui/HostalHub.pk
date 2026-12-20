<?php
// student/reviews.php - hostels the student can review (approved bookings), and the reviews already written.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('student');

// Hostels where my booking was approved and I have not written a review yet
$toReview = db_all("SELECT DISTINCT h.id, h.name, h.area, h.city
                      FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN hostels h ON h.id = r.hostel_id
                     WHERE b.student_id = ? AND b.status = 'approved'
                       AND NOT EXISTS (SELECT 1 FROM reviews v WHERE v.hostel_id = h.id AND v.student_id = b.student_id)", [$user['id']]);

$mine = db_all('SELECT v.*, h.name AS hostel_name FROM reviews v JOIN hostels h ON h.id = v.hostel_id
                 WHERE v.student_id = ? ORDER BY v.created_at DESC', [$user['id']]);

$page_title = 'Reviews';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h4 mb-1">Reviews</h1>
<p class="text-muted">You can review a hostel after its owner approves your booking. Honest reviews help other students.</p>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2>Waiting for your review</h2></div>
      <?php if (!$toReview): ?><p class="text-muted mb-0">Nothing to review right now.</p><?php endif; ?>
      <?php foreach ($toReview as $h): ?>
        <div class="hh-list-item">
          <?php if ($c = cover_photo((int)$h['id'])): ?><img src="<?= photo_url($c) ?>" class="hh-list-thumb" alt=""><?php endif; ?>
          <div class="flex-grow-1"><div class="fw-semibold"><?= e($h['name']) ?></div><div class="small text-muted"><?= e($h['area'] . ', ' . $h['city']) ?></div></div>
          <a href="<?= url('student/review.php?hostel=' . (int)$h['id']) ?>" class="btn btn-sm btn-primary"><i class="bi bi-star"></i> Review</a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2>My reviews (<?= count($mine) ?>)</h2></div>
      <?php if (!$mine): ?><p class="text-muted mb-0">You have not written any reviews yet.</p><?php endif; ?>
      <?php foreach ($mine as $v): ?>
        <div class="hh-list-item align-items-start">
          <span class="hh-kpi-icon c-amber" style="width: 42px; height: 42px; font-size: 1.1rem"><i class="bi bi-star-fill"></i></span>
          <div class="flex-grow-1">
            <div class="d-flex justify-content-between"><a href="<?= url('hostel.php?id=' . (int)$v['hostel_id']) ?>" class="fw-semibold text-reset"><?= e($v['hostel_name']) ?></a>
              <small class="text-muted"><?= e(date('d M Y', strtotime($v['created_at']))) ?></small></div>
            <div><?= stars((float)$v['rating']) ?> <span class="small <?= $v['facilities_matched'] ? 'text-success' : 'text-danger' ?>">&middot; facilities <?= $v['facilities_matched'] ? 'matched' : 'did not match' ?></span></div>
            <?php if ($v['comment']): ?><div class="small text-muted mt-1"><?= e($v['comment']) ?></div><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
