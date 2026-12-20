<?php
// hostel.php?id=5 - one hostel: photos, rooms, facilities, rules, reviews, and the booking request form.
require_once __DIR__ . '/includes/init.php';

$id     = (int)($_GET['id'] ?? 0);
$user   = current_user();
$hostel = find_visible_hostel($id);

// The owner and the admin may preview a hostel that students cannot see yet.
if (!$hostel && $user && in_array($user['role'], ['owner', 'admin'], true)) {
    $hostel = db_one('SELECT h.*, u.name AS owner_name, un.name AS uni_name, un.short_name AS uni_short
                        FROM hostels h JOIN users u ON u.id = h.owner_id LEFT JOIN universities un ON un.id = h.university_id
                       WHERE h.id = ?', [$id]);
    if ($hostel && $user['role'] === 'owner' && (int)$hostel['owner_id'] !== (int)$user['id']) $hostel = null;
    $preview = (bool)$hostel;
}
if (!$hostel) {
    flash('warning', 'This hostel is not available.');
    redirect('hostels.php');
}
$preview = $preview ?? false;

$photos     = db_all('SELECT * FROM hostel_photos WHERE hostel_id = ? ORDER BY FIELD(label, "front_gate","room","washroom","kitchen","facility","other"), id', [$id]);
$rooms      = db_all('SELECT * FROM rooms WHERE hostel_id = ? ORDER BY seats_per_room, rent', [$id]);
$facilities = hostel_facilities($id);
$rating     = hostel_rating($id);
$reviews    = db_all('SELECT v.*, u.name AS student_name FROM reviews v JOIN users u ON u.id = v.student_id
                       WHERE v.hostel_id = ? ORDER BY v.created_at DESC', [$id]);
$labels     = photo_labels();
$freeSeats  = array_sum(array_column($rooms, 'available_seats'));
$totalSeats = array_sum(array_column($rooms, 'total_seats'));
$rents      = array_column($rooms, 'rent');

// Key facts shown as tiles: [icon, label, value]
$facts = [
    ['bi-cash-stack',    'Rent per seat',  $rents ? (min($rents) === max($rents) ? rs(min($rents)) : rs(min($rents)) . ' - ' . rs(max($rents))) . ' /month' : '-'],
    ['bi-safe',          'Security deposit', (int)$hostel['security_deposit'] ? rs($hostel['security_deposit']) . ' (refundable)' : 'No deposit'],
    ['bi-egg-fried',     'Meals',          meal_options()[$hostel['meals']] ?? '-'],
    ['bi-lightning-charge', 'Bills',       $hostel['bills_included'] ? 'Electricity and gas included' : 'Bills paid separately'],
    ['bi-door-closed',   'Gate closes',    gate_text($hostel['gate_closing'])],
    ['bi-mortarboard',   'Distance',       $hostel['distance_km'] . ' km from ' . ($hostel['uni_short'] ?? 'university')],
    ['bi-people',        'Seats',          $freeSeats . ' free of ' . $totalSeats],
    ['bi-patch-check',   'Verified',       $hostel['verified_at'] ? 'On ' . date('d M Y', strtotime($hostel['verified_at'])) : 'Not yet'],
];

// What can THIS student do here?
$isStudent   = $user && $user['role'] === 'student';
$isPanelUser = $user && in_array($user['role'], ['owner', 'admin'], true);   // owner or admin looking at the page
$myBooking = $canReview = $myReport = null;
if ($isStudent) {
    $myBooking = db_one("SELECT b.*, r.room_type FROM bookings b JOIN rooms r ON r.id = b.room_id
                          WHERE b.student_id = ? AND r.hostel_id = ? AND b.status IN ('pending','approved')
                          ORDER BY b.id DESC LIMIT 1", [$user['id'], $id]);
    $canReview = db_val("SELECT COUNT(*) FROM bookings b JOIN rooms r ON r.id = b.room_id
                          WHERE b.student_id = ? AND r.hostel_id = ? AND b.status = 'approved'", [$user['id'], $id])
              && !db_val('SELECT id FROM reviews WHERE hostel_id = ? AND student_id = ?', [$id, $user['id']]);
    $myReport  = db_val("SELECT id FROM reports WHERE hostel_id = ? AND student_id = ? AND status = 'open'", [$id, $user['id']]);
}
$h       = $hostel;              // for includes/hostel_buttons.php
$compare = $_SESSION['compare'] ?? [];
$saved   = $isStudent ? array_column(db_all('SELECT hostel_id FROM shortlist WHERE student_id = ?', [$user['id']]), 'hostel_id') : [];

// What the booking buttons should do for THIS visitor
if ($preview)              $bookState = 'preview';   // owner/admin looking at an unverified hostel
elseif ($myBooking)        $bookState = 'mine';      // this student already has a request here
elseif ($freeSeats <= 0)   $bookState = 'full';
elseif ($isStudent)        $bookState = 'student';   // can book
elseif (!$user)            $bookState = 'guest';     // must log in first
else                       $bookState = 'other';     // owner or admin account
$loginToBook = url('login.php?next=' . urlencode('hostel.php?id=' . $id));

$page_title   = $hostel['name'];
$use_map      = true;
$wantSize     = (int)($_GET['size'] ?? 0);              // room type the student chose in the search (2 = 2-seater)
if (!isset(room_sizes()[$wantSize])) $wantSize = 0;
if ($wantSize) usort($rooms, fn($a, $b) => ((int)$b['seats_per_room'] === $wantSize) <=> ((int)$a['seats_per_room'] === $wantSize));  // chosen size first                                 // the Location part has a map
$mapLinks     = map_links($hostel);                   // [open in Google Maps, directions]
$navActive    = ['student' => 'hostels.php', 'owner' => 'owner/hostels.php', 'admin' => 'admin/hostels.php?status=all'][$user['role'] ?? ''] ?? null;
$page_scripts = ['assets/js/booking-modal.js'];
require __DIR__ . '/includes/header.php';
?>
<?php if ($isPanelUser): ?>
  <!-- Owner / admin: this is how STUDENTS see the hostel -->
  <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span><i class="bi bi-eye"></i> You are viewing this page <strong>as students see it</strong>.
      <?= $preview ? 'Students cannot see it yet (status: ' . e($hostel['status']) . ').' : '' ?></span>
    <a href="<?= url($user['role'] === 'admin' ? 'admin/hostel_review.php?id=' . $id : 'owner/hostels.php') ?>" class="btn btn-sm btn-primary"><i class="bi bi-arrow-left"></i> Back to my panel</a>
  </div>
<?php endif; ?>

<!-- Title -->
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div>
    <?php if (!$isPanelUser): ?><a href="<?= url('hostels.php') ?>" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> All hostels</a><?php endif; ?>
    <h1 class="h3 mb-1 mt-1"><?= e($hostel['name']) ?>
      <?php if ($hostel['status'] === 'approved'): ?><span class="badge bg-success fs-6 align-middle"><i class="bi bi-patch-check-fill"></i> Verified</span><?php endif; ?>
      <span class="badge <?= $hostel['type'] === 'girls' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-primary-subtle text-primary-emphasis' ?> fs-6 align-middle"><?= e(ucfirst($hostel['type'])) ?> hostel</span>
    </h1>
    <div class="text-muted"><i class="bi bi-geo-alt"></i> <?= e($hostel['area'] . ', ' . $hostel['city']) ?> &middot; <i class="bi bi-mortarboard"></i> <strong><?= e($hostel['distance_km']) ?> km</strong> from <?= e($hostel['uni_name'] ?? 'the university') ?></div>
    <div class="mt-1">
      <?php if ($rating['count']): ?>
        <?= stars($rating['avg']) ?> <strong><?= e($rating['avg']) ?></strong> (<?= $rating['count'] ?> review<?= $rating['count'] > 1 ? 's' : '' ?>)
        &middot; <span class="small"><?= $rating['matched'] ?>% say facilities matched the listing</span>
      <?php else: ?><span class="text-muted small">No reviews yet</span><?php endif; ?>
    </div>
  </div>
  <?php if (!$preview && !$isPanelUser): ?><div class="d-flex gap-2"><?php $showSaveText = true; require __DIR__ . '/includes/hostel_buttons.php'; ?></div><?php endif; ?>
</div>

<!-- Photos: each one shows its label, so students know what they are looking at -->
<?php if ($photos): ?>
  <div class="hh-gallery mb-4">
    <?php foreach ($photos as $i => $p): ?>
      <a href="<?= photo_url($p['filename']) ?>" target="_blank" class="hh-gallery-item <?= $i === 0 ? 'hh-gallery-main' : '' ?>">
        <img src="<?= photo_url($p['filename']) ?>" alt="<?= e($labels[$p['label']]) ?>" loading="lazy">
        <span class="hh-gallery-label"><?= e($labels[$p['label']]) ?><?= $p['caption'] ? ': ' . e($p['caption']) : '' ?></span>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- Key facts: the things students ask first -->
<div class="row g-2 mb-4">
  <?php foreach ($facts as [$icon, $label, $value]): ?>
    <div class="col-6 col-md-3">
      <div class="hh-fact">
        <i class="bi <?= $icon ?>"></i>
        <div><div class="hh-fact-label"><?= e($label) ?></div><div class="hh-fact-value"><?= e($value) ?></div></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="hh-panel mb-4">
      <h2 class="h5">About</h2>
      <p class="mb-0" style="white-space: pre-line"><?= e($hostel['description']) ?></p>
    </div>

    <div class="hh-panel mb-4">
      <h2 class="h5" id="rooms">Rooms and rent</h2>
      <p class="small text-muted">Rent is per seat, per month. Free seats change live when the owner approves a booking.</p>
      <?php foreach ($rooms as $r): $names = room_feature_names($r['features']); $mine = $wantSize && (int)$r['seats_per_room'] === $wantSize; ?>
        <div class="hh-roomkind <?= $mine ? 'hh-roomkind-match' : '' ?>">
          <div class="d-flex flex-wrap justify-content-between gap-2">
            <div>
              <div class="fw-bold"><i class="bi bi-door-open text-muted"></i> <?= e($r['room_type']) ?>
                <?php if ($mine): ?><span class="badge bg-primary ms-1"><i class="bi bi-check2"></i> Your choice</span><?php endif; ?></div>
              <div class="small text-muted"><?= room_size_text($r) ?></div>
            </div>
            <div class="text-end">
              <div class="fw-bold fs-5"><?= rs($r['rent']) ?> <small class="fs-6 fw-normal text-muted">/seat</small></div>
              <?= (int)$r['available_seats'] > 0
                  ? '<span class="badge bg-success-subtle text-success-emphasis">' . (int)$r['available_seats'] . ' of ' . (int)$r['total_seats'] . ' seats free</span>'
                  : '<span class="badge bg-danger">Full</span>' ?>
            </div>
          </div>
          <?php if ($names): ?>
            <div class="small mt-2"><span class="text-muted me-1">Every room has:</span><?php foreach ($names as $n): ?><span class="hh-chip"><i class="bi bi-check2"></i> <?= e($n) ?></span><?php endforeach; ?></div>
          <?php endif; ?>
          <!-- Book this room size -->
          <div class="mt-2 text-end">
            <?php if ((int)$r['available_seats'] <= 0): ?>
              <button class="btn btn-sm btn-outline-secondary" disabled>Full</button>
            <?php elseif ($bookState === 'student'): ?>
              <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bookModal" data-room="<?= (int)$r['id'] ?>"><i class="bi bi-calendar-check"></i> Book this room</button>
            <?php elseif ($bookState === 'guest'): ?>
              <a href="<?= $loginToBook ?>" class="btn btn-primary"><i class="bi bi-box-arrow-in-right"></i> Login to book</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Facilities: everything, with what this hostel has and does not have -->
    <div class="hh-panel mb-4" id="facilities">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h5 mb-0">Facilities</h2>
        <span class="small text-muted"><?= count($facilities) ?> of <?= count(all_facilities()) ?> available</span>
      </div>
      <?= facility_grid($facilities) ?>
      <?php if ($hostel['rules']): ?>
        <h3 class="h6 mt-3">Rules</h3>
        <p class="mb-0 small" style="white-space: pre-line"><?= e($hostel['rules']) ?></p>
      <?php endif; ?>
    </div>

    <!-- Location: map, address and directions -->
    <div class="hh-panel mb-4" id="location">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h2 class="h5 mb-0">Location</h2>
        <div class="d-flex gap-2">
          <a href="<?= e($mapLinks[0]) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="bi bi-map"></i> Open in Google Maps</a>
          <a href="<?= e($mapLinks[1]) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><i class="bi bi-sign-turn-right"></i> Directions</a>
        </div>
      </div>
      <p class="small mb-2"><i class="bi bi-geo-alt-fill text-danger"></i> <?= e(full_address($hostel)) ?>
        <?php if ($hostel['uni_short']): ?><span class="text-muted">&middot; <?= distance_text($hostel['distance_km'], $hostel['uni_short']) ?></span><?php endif; ?></p>
      <?php if ($hostel['latitude'] !== null): ?>
        <div class="hh-map" data-map data-lat="<?= e($hostel['latitude']) ?>" data-lng="<?= e($hostel['longitude']) ?>" data-title="<?= e($hostel['name']) ?>"></div>
      <?php else: ?>
        <div class="hh-map-off"><i class="bi bi-pin-map"></i> The owner has not pinned this hostel on the map yet. Use "Open in Google Maps" to find the address.</div>
      <?php endif; ?>
    </div>

    <!-- Reviews -->
    <div class="hh-panel">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h5 mb-0">Reviews</h2>
        <?php if ($canReview): ?>
          <a href="<?= url('student/review.php?hostel=' . $id) ?>" class="btn btn-sm btn-primary"><i class="bi bi-star"></i> Write a review</a>
        <?php endif; ?>
      </div>
      <p class="small text-muted">Only students whose booking was approved can review, so every review is from a real resident.</p>
      <?php if (!$reviews): ?><p class="text-muted mb-0">No reviews yet.</p><?php endif; ?>
      <?php foreach ($reviews as $v): ?>
        <div class="border-top pt-2 mt-2">
          <div class="d-flex justify-content-between">
            <strong><?= e($v['student_name']) ?></strong>
            <span class="small text-muted"><?= e(date('d M Y', strtotime($v['created_at']))) ?></span>
          </div>
          <div><?= stars((float)$v['rating']) ?>
            <span class="small <?= $v['facilities_matched'] ? 'text-success' : 'text-danger' ?>">
              &middot; Facilities <?= $v['facilities_matched'] ? 'matched' : 'did NOT match' ?> the listing
            </span></div>
          <?php if ($v['comment']): ?><p class="mb-0 small mt-1"><?= e($v['comment']) ?></p><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Right: booking request -->
  <div class="col-lg-4">
    <div class="hh-panel hh-sticky">
      <div class="mb-2"><span class="text-muted small">from</span> <span class="fs-4 fw-bold"><?= rs($rooms ? min(array_column($rooms, 'rent')) : 0) ?></span><span class="text-muted small"> /month</span></div>

      <?php if ($bookState === 'preview'): ?>
        <p class="small text-muted mb-0">Booking is available after the admin verifies this hostel.</p>
      <?php elseif ($bookState === 'mine'): ?>
        <div class="alert <?= $myBooking['status'] === 'approved' ? 'alert-success' : 'alert-info' ?> small mb-2">
          Your request for a <strong><?= e($myBooking['room_type']) ?></strong> seat is <strong><?= e($myBooking['status']) ?></strong>.
        </div>
        <a href="<?= url('student/bookings.php') ?>" class="btn btn-outline-primary w-100">Track it in My bookings</a>
      <?php elseif ($bookState === 'full'): ?>
        <div class="alert alert-danger small mb-0">This hostel is full right now. Save it with the heart and check again later.</div>
      <?php elseif ($bookState === 'other'): ?>
        <p class="small text-muted mb-0">Students send booking requests from this box. Owners answer them under <strong>Booking requests</strong> in the owner panel.</p>
      <?php else: ?>
        <h2 class="h6 fw-bold mb-2">Book a seat in 3 easy steps</h2>
        <ol class="hh-steps small">
          <li><strong>Choose a room size</strong> and press <em>Book this room</em></li>
          <li><strong>Pick your move-in date</strong> and press <em>Send</em></li>
          <li><strong>The owner answers</strong>. Follow it on your dashboard</li>
        </ol>
        <?php if ($bookState === 'student'): ?>
          <button class="btn btn-primary btn-lg w-100" data-bs-toggle="modal" data-bs-target="#bookModal"><i class="bi bi-calendar-check"></i> Book a seat</button>
          <p class="small text-muted mt-2 mb-0">Free. You pay rent to the hostel only after you see it.</p>
        <?php else: ?>
          <a href="<?= $loginToBook ?>" class="btn btn-primary btn-lg w-100 mb-2"><i class="bi bi-box-arrow-in-right"></i> Login to book</a>
          <a href="<?= url('register.php') ?>" class="btn btn-outline-primary w-100">New? Create a free student account</a>
        <?php endif; ?>
      <?php endif; ?>

      <hr>
      <div class="small"><i class="bi bi-geo-alt"></i> <?= e($hostel['address']) ?></div>
      <div class="small"><i class="bi bi-telephone"></i> <?= e($hostel['contact_phone']) ?></div>
      <div class="small text-muted">Listed by <?= e($hostel['owner_name']) ?> &middot; verified owner</div>

      <?php if ($isStudent && !$preview): ?>
        <hr>
        <?php if ($myReport): ?>
          <div class="small text-muted"><i class="bi bi-flag-fill"></i> You reported this hostel. The admin is checking it.</div>
        <?php else: ?>
          <a href="<?= url('student/report.php?hostel=' . $id) ?>" class="small text-danger"><i class="bi bi-flag"></i> Report wrong information</a>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php if ($bookState === 'student'): ?>
<!-- The booking form opens in this pop-up. assets/js/booking-modal.js selects the room that was clicked. -->
<div class="modal fade" id="bookModal" tabindex="-1" aria-labelledby="bookTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" action="<?= url('student/booking_request.php') ?>" class="modal-content needs-check" novalidate>
      <?= csrf_field() ?>
      <div class="modal-header border-0 pb-0">
        <div>
          <h2 class="modal-title h5 fw-bold" id="bookTitle">Book a seat</h2>
          <div class="small text-muted"><?= e($hostel['name']) ?></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label fw-semibold" for="room_id">1. Room size</label>
          <select id="room_id" name="room_id" class="form-select form-select-lg" required>
            <?php foreach ($rooms as $r): if ((int)$r['available_seats'] <= 0) continue; ?>
              <option value="<?= (int)$r['id'] ?>"><?= e($r['room_type']) ?> &middot; <?= rs($r['rent']) ?>/seat &middot; <?= (int)$r['available_seats'] ?> free</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold" for="move_in_date">2. When do you want to move in?</label>
          <input type="date" id="move_in_date" name="move_in_date" class="form-control form-control-lg" required
                 min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+6 months')) ?>" value="<?= date('Y-m-d', strtotime('+7 days')) ?>">
          <div class="invalid-feedback">Choose a date from today up to 6 months.</div>
        </div>
        <div class="mb-2">
          <label class="form-label fw-semibold" for="message">3. Message to the owner <span class="text-muted fw-normal">(optional)</span></label>
          <textarea id="message" name="message" class="form-control" rows="2" maxlength="255" placeholder="e.g. I am a 3rd semester student at City University"></textarea>
        </div>
        <div class="small text-muted"><i class="bi bi-info-circle"></i> The owner accepts or rejects your request. You will see the answer on your dashboard.</div>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary btn-lg px-4"><i class="bi bi-send"></i> Send request</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if (in_array($bookState, ['student', 'guest'], true)): ?>
<!-- Phones: a "Book a seat" bar stays at the bottom of the screen -->
<div class="hh-bookbar d-lg-none">
  <div><span class="small text-muted">from</span> <strong><?= rs($rooms ? min(array_column($rooms, 'rent')) : 0) ?></strong><span class="small text-muted">/month</span></div>
  <?php if ($bookState === 'student'): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bookModal"><i class="bi bi-calendar-check"></i> Book a seat</button>
  <?php else: ?>
    <a href="<?= $loginToBook ?>" class="btn btn-primary"><i class="bi bi-box-arrow-in-right"></i> Login to book</a>
  <?php endif; ?>
</div>
<div class="hh-tray-space d-lg-none"></div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
