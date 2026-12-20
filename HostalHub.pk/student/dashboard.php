<?php
// student/dashboard.php - the student's Overview: numbers, latest requests and recommended hostels.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('student');
$sid  = $user['id'];
$me   = db_one('SELECT u.*, un.name AS uni_name, un.short_name AS uni_short, un.city AS uni_city FROM users u
                 LEFT JOIN universities un ON un.id = u.university_id WHERE u.id = ?', [$sid]);

// 1. The four numbers
$counts = db_one("SELECT COUNT(*) AS total, SUM(status = 'pending') AS pending, SUM(status = 'approved') AS approved
                    FROM bookings WHERE student_id = ?", [$sid]);
$saved  = (int)db_val('SELECT COUNT(*) FROM shortlist WHERE student_id = ?', [$sid]);
$toReview = (int)db_val("SELECT COUNT(DISTINCT r.hostel_id) FROM bookings b JOIN rooms r ON r.id = b.room_id
                          WHERE b.student_id = ? AND b.status = 'approved'
                            AND NOT EXISTS (SELECT 1 FROM reviews v WHERE v.hostel_id = r.hostel_id AND v.student_id = b.student_id)", [$sid]);

// 2. Latest 3 requests
$latest = db_all("SELECT b.status, b.request_date, b.move_in_date, r.room_type, h.id AS hostel_id, h.name AS hostel_name
                    FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN hostels h ON h.id = r.hostel_id
                   WHERE b.student_id = ? ORDER BY b.request_date DESC, b.id DESC LIMIT 3", [$sid]);

// 3. Recommended: hostels near MY university first, then in my city, then the best rated anywhere.
//    Hostels I already requested are left out.
$recommended = db_all("SELECT h.id, h.name, h.area, h.city, h.type, h.distance_km, un.short_name AS uni_short,
                              (SELECT MIN(rent) FROM rooms r WHERE r.hostel_id = h.id) AS min_rent,
                              (SELECT COALESCE(SUM(available_seats), 0) FROM rooms r WHERE r.hostel_id = h.id) AS free_seats,
                              (SELECT ROUND(AVG(rating), 1) FROM reviews v WHERE v.hostel_id = h.id) AS rating,
                              (SELECT COUNT(*) FROM reviews v WHERE v.hostel_id = h.id) AS review_count
                         FROM hostels h JOIN users u ON u.id = h.owner_id LEFT JOIN universities un ON un.id = h.university_id
                        WHERE " . visible_hostel_sql() . "
                          AND NOT EXISTS (SELECT 1 FROM bookings b JOIN rooms r ON r.id = b.room_id
                                           WHERE r.hostel_id = h.id AND b.student_id = ? AND b.status IN ('pending','approved'))
                        ORDER BY (h.university_id <=> ?) DESC, (h.city <=> ?) DESC, free_seats > 0 DESC, rating DESC, h.distance_km
                        LIMIT 3", [$sid, $me['university_id'], $me['uni_city']]);
$compare = $_SESSION['compare'] ?? [];
$savedIds = array_column(db_all('SELECT hostel_id FROM shortlist WHERE student_id = ?', [$sid]), 'hostel_id');

$page_title = 'Overview';
require __DIR__ . '/../includes/header.php';
?>
<div class="hh-welcome mb-4">
  <div>
    <h1 class="h3 fw-bold mb-1">Welcome back, <?= e(explode(' ', $me['name'])[0]) ?>!</h1>
    <p class="text-muted mb-0"><?= $me['uni_name'] ? 'Studying at ' . e($me['uni_name']) . '. ' : '' ?>Here is everything about your hostel search.</p>
  </div>
  <a href="<?= url('hostels.php' . ($me['university_id'] ? '?searched=1&free_only=1&uni=' . (int)$me['university_id'] : '')) ?>" class="btn btn-primary"><i class="bi bi-search"></i> Find hostels</a>
</div>

<?php if (!$me['university_id']): ?>
  <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span><i class="bi bi-mortarboard"></i> Tell us your university to see hostels near you first.</span>
    <a href="<?= url('profile.php') ?>" class="btn btn-sm btn-primary">Add my university</a>
  </div>
<?php endif; ?>

<!-- The four numbers -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><a class="hh-kpi" href="<?= url('student/bookings.php') ?>">
    <span class="hh-kpi-icon c-blue"><i class="bi bi-journal-text"></i></span>
    <div><div class="hh-kpi-num"><?= (int)$counts['total'] ?></div><div class="hh-kpi-label">Total booking requests</div></div></a></div>
  <div class="col-6 col-xl-3"><a class="hh-kpi" href="<?= url('student/bookings.php?status=pending') ?>">
    <span class="hh-kpi-icon c-amber"><i class="bi bi-hourglass-split"></i></span>
    <div><div class="hh-kpi-num"><?= (int)$counts['pending'] ?></div><div class="hh-kpi-label">Pending requests</div></div></a></div>
  <div class="col-6 col-xl-3"><a class="hh-kpi" href="<?= url('student/bookings.php?status=approved') ?>">
    <span class="hh-kpi-icon c-teal"><i class="bi bi-check2-circle"></i></span>
    <div><div class="hh-kpi-num"><?= (int)$counts['approved'] ?></div><div class="hh-kpi-label">Approved bookings</div></div></a></div>
  <div class="col-6 col-xl-3"><a class="hh-kpi" href="<?= url('student/shortlist.php') ?>">
    <span class="hh-kpi-icon c-red"><i class="bi bi-heart-fill"></i></span>
    <div><div class="hh-kpi-num"><?= $saved ?></div><div class="hh-kpi-label">Saved hostels</div></div></a></div>
</div>

<div class="row g-3 mb-4">
  <!-- Latest requests -->
  <div class="col-lg-7">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2>Latest booking requests</h2><a href="<?= url('student/bookings.php') ?>" class="small">See all</a></div>
      <?php if (!$latest): ?>
        <p class="text-muted mb-0">No requests yet. Open a hostel and press <strong>Book this room</strong>.</p>
      <?php endif; ?>
      <?php foreach ($latest as $b): ?>
        <div class="hh-list-item">
          <?php if ($c = cover_photo((int)$b['hostel_id'])): ?><img src="<?= photo_url($c) ?>" class="hh-list-thumb" alt=""><?php endif; ?>
          <div class="flex-grow-1 min-w-0">
            <a href="<?= url('hostel.php?id=' . (int)$b['hostel_id']) ?>" class="fw-semibold text-reset"><?= e($b['hostel_name']) ?></a>
            <div class="small text-muted"><?= e($b['room_type']) ?> &middot; move in <?= $b['move_in_date'] ? e(date('d M', strtotime($b['move_in_date']))) : '-' ?></div>
          </div>
          <?= status_badge($b['status']) ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <!-- Quick actions -->
  <div class="col-lg-5">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2>Quick actions</h2></div>
      <div class="d-grid gap-2">
        <a href="<?= url('hostels.php') ?>" class="btn btn-outline-primary text-start"><i class="bi bi-search me-2"></i> Find a hostel near my university</a>
        <a href="<?= url('compare.php') ?>" class="btn btn-outline-primary text-start"><i class="bi bi-layout-three-columns me-2"></i> Compare hostels side by side</a>
        <a href="<?= url('student/reviews.php') ?>" class="btn btn-outline-primary text-start"><i class="bi bi-star me-2"></i> Write a review
          <?php if ($toReview): ?><span class="badge bg-warning text-dark ms-1"><?= $toReview ?> waiting</span><?php endif; ?></a>
        <a href="<?= url('profile.php') ?>" class="btn btn-outline-primary text-start"><i class="bi bi-person-circle me-2"></i> Update my profile</a>
      </div>
    </div>
  </div>
</div>

<!-- Recommended hostels -->
<div class="hh-section-title">
  <h2><?= $me['uni_short'] ? 'Recommended near ' . e($me['uni_short']) : 'Recommended for you' ?></h2>
  <a href="<?= url('hostels.php') ?>" class="small">Explore all</a>
</div>
<div class="row g-3">
  <?php if (!$recommended): ?><div class="col-12"><div class="hh-panel text-muted">No more hostels to recommend right now.</div></div><?php endif; ?>
  <?php foreach ($recommended as $h): $cover = cover_photo((int)$h['id']); $saved = $savedIds; ?>
    <div class="col-md-6 col-xl-4">
      <div class="hh-card h-100" data-tilt>
        <a href="<?= url('hostel.php?id=' . (int)$h['id']) ?>" class="hh-card-img">
          <?php if ($cover): ?><img src="<?= photo_url($cover) ?>" alt="" loading="lazy"><?php endif; ?>
          <span class="badge bg-success hh-verified"><i class="bi bi-patch-check-fill"></i> Verified</span>
        </a>
        <div class="p-3">
          <div class="d-flex justify-content-between"><a href="<?= url('hostel.php?id=' . (int)$h['id']) ?>" class="fw-bold text-reset text-decoration-none"><?= e($h['name']) ?></a>
            <span class="badge <?= $h['type'] === 'girls' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-primary-subtle text-primary-emphasis' ?>"><?= e(ucfirst($h['type'])) ?></span></div>
          <div class="small text-muted"><i class="bi bi-geo-alt"></i> <?= e($h['area'] . ', ' . $h['city']) ?> &middot; <?= distance_text($h['distance_km'], $h['uni_short']) ?></div>
          <div class="small mt-1"><?php if ($h['review_count']): ?><?= stars((float)$h['rating']) ?> <?= e($h['rating']) ?><?php else: ?><span class="text-muted">No reviews yet</span><?php endif; ?></div>
          <div class="d-flex justify-content-between align-items-center mt-2">
            <span><span class="small text-muted">from</span> <strong><?= rs($h['min_rent']) ?></strong></span>
            <?= (int)$h['free_seats'] > 0 ? '<span class="badge bg-success-subtle text-success-emphasis">' . (int)$h['free_seats'] . ' free</span>' : '<span class="badge bg-danger">Full</span>' ?>
          </div>
          <div class="d-flex gap-2 mt-3">
            <a href="<?= url('hostel.php?id=' . (int)$h['id']) ?>#rooms" class="btn btn-sm btn-primary flex-grow-1">View &amp; book</a>
            <?php require __DIR__ . '/../includes/hostel_buttons.php'; ?>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
