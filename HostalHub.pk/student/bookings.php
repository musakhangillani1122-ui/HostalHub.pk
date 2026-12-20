<?php
// student/bookings.php - My bookings: every booking request with a status tracker (pending, approved, rejected, cancelled).
require_once __DIR__ . '/../includes/init.php';

$user = require_role('student');        // only students can open this page
$studentId = $user['id'];

// 1. All of this student's booking requests, with the room, hostel and university (newest first)
$all = db_all(
    "SELECT b.id, b.status, b.request_date, b.decided_at, b.move_in_date, b.message,
            r.room_type, r.rent,
            h.id AS hostel_id, h.name AS hostel_name, h.area, h.city, h.contact_phone, h.distance_km,
            un.short_name AS uni_short,
            (SELECT COUNT(*) FROM reviews v WHERE v.hostel_id = h.id AND v.student_id = b.student_id) AS reviewed,
            (SELECT filename FROM hostel_photos p WHERE p.hostel_id = h.id ORDER BY p.label = 'front_gate' DESC, p.id LIMIT 1) AS cover
       FROM bookings b
       JOIN rooms r   ON r.id = b.room_id
       JOIN hostels h ON h.id = r.hostel_id
       LEFT JOIN universities un ON un.id = h.university_id
      WHERE b.student_id = ?
      ORDER BY b.request_date DESC, b.id DESC",
    [$studentId]
);

// 2. Count each status for the tabs, then keep only the chosen tab
$statuses = ['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'];
$counts   = array_fill_keys(array_keys($statuses), 0);
$counts['all'] = count($all);
foreach ($all as $b) $counts[$b['status']]++;

$tab = $_GET['status'] ?? 'all';
if (!isset($statuses[$tab])) $tab = 'all';
$bookings = $tab === 'all' ? $all : array_values(array_filter($all, fn($b) => $b['status'] === $tab));

$saved = db_val("SELECT COUNT(*) FROM shortlist WHERE student_id = ?", [$studentId]);

$page_title = 'My bookings';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">My bookings</h1>
    <p class="text-muted mb-0">Every booking request you sent, and where it is now.</p>
  </div>
  <a href="<?= url('hostels.php') ?>" class="btn btn-primary mt-2 mt-md-0"><i class="bi bi-search"></i> Find hostels</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="hh-stat <?= $counts['pending'] ? 'hh-stat-alert' : '' ?>">
    <div class="hh-stat-num"><?= $counts['pending'] ?></div><div class="hh-stat-label">Waiting for owner</div>
  </div></div>
  <div class="col-6 col-lg-3"><div class="hh-stat">
    <div class="hh-stat-num"><?= $counts['approved'] ?></div><div class="hh-stat-label">Approved</div>
  </div></div>
  <div class="col-6 col-lg-3"><div class="hh-stat">
    <div class="hh-stat-num"><?= $counts['rejected'] + $counts['cancelled'] ?></div><div class="hh-stat-label">Rejected or cancelled</div>
  </div></div>
  <div class="col-6 col-lg-3"><a class="text-decoration-none text-reset" href="<?= url('student/shortlist.php') ?>"><div class="hh-stat">
    <div class="hh-stat-num"><?= (int)$saved ?></div><div class="hh-stat-label">Saved hostels <i class="bi bi-arrow-right"></i></div>
  </div></a></div>
</div>

<div class="hh-panel">
  <h2 class="h5 mb-3"><i class="bi bi-signpost-split"></i> My booking requests</h2>

  <!-- Status tabs with counts -->
  <ul class="nav nav-pills mb-3 flex-nowrap overflow-auto">
    <?php foreach ($statuses as $key => $label): ?>
      <li class="nav-item">
        <a class="nav-link text-nowrap <?= $key === $tab ? 'active' : '' ?>" href="<?= url('student/bookings.php' . ($key === 'all' ? '' : '?status=' . $key)) ?>">
          <?= e($label) ?> <span class="badge rounded-pill <?= $key === $tab ? 'bg-light text-dark' : 'bg-secondary-subtle text-secondary-emphasis' ?>"><?= $counts[$key] ?></span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>

  <?php if (!$all): ?>
    <!-- First time: show how booking works -->
    <div class="row g-3 text-center">
      <?php foreach ([['bi-search', '1. Find a hostel', 'Choose your university and filters on Find hostels.'],
                      ['bi-calendar-check', '2. Book this room', 'Open a hostel, press "Book this room", pick a date, press Send.'],
                      ['bi-signpost-split', '3. Track it here', 'The owner approves or rejects. You see every step on this page.']] as [$icon, $title, $text]): ?>
        <div class="col-md-4">
          <div class="p-3 h-100">
            <span class="hh-icon3d mb-2"><i class="bi <?= $icon ?>"></i></span>
            <div class="fw-bold"><?= e($title) ?></div>
            <div class="small text-muted"><?= e($text) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-2"><a href="<?= url('hostels.php') ?>" class="btn btn-primary btn-lg"><i class="bi bi-search"></i> Find a hostel now</a></div>
  <?php elseif (!$bookings): ?>
    <p class="text-muted mb-0">No <?= e(strtolower($statuses[$tab])) ?> requests.</p>
  <?php endif; ?>

  <?php foreach ($bookings as $b):
    // The tracker: step 1 = sent, step 2 = owner reviewing, step 3 = the answer
    $final = ['approved' => ['Approved', 'bi-check-lg', 'ok'], 'rejected' => ['Rejected', 'bi-x-lg', 'bad'],
              'cancelled' => ['Cancelled', 'bi-slash-circle', 'off']][$b['status']] ?? ['Owner answers', 'bi-hourglass', 'wait'];
    $done2 = $b['status'] !== 'pending'; ?>
    <div class="hh-booking">
      <div class="d-flex gap-3">
        <a href="<?= url('hostel.php?id=' . (int)$b['hostel_id']) ?>" class="hh-booking-img flex-shrink-0">
          <?php if ($b['cover']): ?><img src="<?= photo_url($b['cover']) ?>" alt=""><?php endif; ?>
        </a>
        <div class="flex-grow-1 min-w-0">
          <div class="d-flex flex-wrap justify-content-between gap-2">
            <div>
              <a href="<?= url('hostel.php?id=' . (int)$b['hostel_id']) ?>" class="fw-semibold text-reset"><?= e($b['hostel_name']) ?></a>
              <div class="small text-muted"><?= e($b['room_type']) ?> &middot; <?= rs($b['rent']) ?>/month &middot; <?= distance_text($b['distance_km'], $b['uni_short']) ?></div>
              <div class="small text-muted">Move in: <?= $b['move_in_date'] ? e(date('d M Y', strtotime($b['move_in_date']))) : '-' ?></div>
            </div>
            <div><?= status_badge($b['status']) ?></div>
          </div>

          <!-- Progress tracker -->
          <ol class="hh-track">
            <li class="done"><span><i class="bi bi-send"></i></span>Request sent<small><?= e(date('d M', strtotime($b['request_date']))) ?></small></li>
            <li class="<?= $done2 ? 'done' : 'now' ?>"><span><i class="bi bi-person-check"></i></span>Owner reviewing</li>
            <li class="<?= $done2 ? 'done ' . $final[2] : '' ?>"><span><i class="bi <?= $final[1] ?>"></i></span><?= e($final[0]) ?>
              <?php if ($b['decided_at']): ?><small><?= e(date('d M', strtotime($b['decided_at']))) ?></small><?php endif; ?></li>
          </ol>

          <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if ($b['status'] === 'approved'): ?>
              <span class="small text-success"><i class="bi bi-telephone"></i> Call the owner to arrange moving in: <?= e($b['contact_phone']) ?></span>
              <?php if (!$b['reviewed']): ?>
                <a href="<?= url('student/review.php?hostel=' . (int)$b['hostel_id']) ?>" class="btn btn-sm btn-primary ms-auto"><i class="bi bi-star"></i> Write a review</a>
              <?php endif; ?>
            <?php elseif ($b['status'] === 'pending'): ?>
              <span class="small text-muted">The owner will accept or reject your request.</span>
              <form method="post" action="<?= url('student/booking_cancel.php') ?>" class="ms-auto" onsubmit="return confirm('Cancel this request?');">
                <?= csrf_field() ?>
                <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">Cancel request</button>
              </form>
            <?php elseif ($b['status'] === 'rejected'): ?>
              <span class="small text-muted">This seat was not given. Try another room or hostel.</span>
              <a href="<?= url('hostels.php') ?>" class="btn btn-sm btn-outline-primary ms-auto">Find another hostel</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
