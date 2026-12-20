<?php
// owner/dashboard.php - the owner's Overview: the four numbers, recent booking requests,
// the hostel listings and how full each room size is.
require_once __DIR__ . '/../includes/init.php';

$user    = require_role('owner');
$ownerId = $user['id'];
$plan    = owner_plan($ownerId);
$pending = pending_payment($ownerId);

// 1. The numbers (rooms and seats of all my hostels)
$seats = db_one("SELECT COALESCE(SUM(r.room_count), 0) AS rooms, COALESCE(SUM(r.total_seats), 0) AS total,
                        COALESCE(SUM(r.available_seats), 0) AS free
                   FROM rooms r JOIN hostels h ON h.id = r.hostel_id WHERE h.owner_id = ?", [$ownerId]);
$hostelCount = (int)db_val('SELECT COUNT(*) FROM hostels WHERE owner_id = ?', [$ownerId]);
$verified    = (int)db_val("SELECT COUNT(*) FROM hostels WHERE owner_id = ? AND status = 'approved'", [$ownerId]);
$waiting     = (int)db_val("SELECT COUNT(*) FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN hostels h ON h.id = r.hostel_id
                             WHERE h.owner_id = ? AND b.status = 'pending'", [$ownerId]);
$occupied    = $seats['total'] - $seats['free'];

// 2. Recent booking requests (newest 5, any status)
$recent = db_all("SELECT b.*, r.room_type, r.available_seats, h.name AS hostel_name, s.name AS student_name, s.phone AS student_phone
                    FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN hostels h ON h.id = r.hostel_id JOIN users s ON s.id = b.student_id
                   WHERE h.owner_id = ? ORDER BY b.status = 'pending' DESC, b.request_date DESC, b.id DESC LIMIT 5", [$ownerId]);

// 3. My hostels and their room sizes
$hostels = db_all("SELECT h.id, h.name, h.area, h.city, h.status,
                          (SELECT ROUND(AVG(rating), 1) FROM reviews v WHERE v.hostel_id = h.id) AS rating
                     FROM hostels h WHERE h.owner_id = ? ORDER BY h.created_at DESC", [$ownerId]);
$roomsBy = [];
foreach (db_all('SELECT r.* FROM rooms r JOIN hostels h ON h.id = r.hostel_id WHERE h.owner_id = ? ORDER BY r.seats_per_room', [$ownerId]) as $r) {
    $roomsBy[$r['hostel_id']][] = $r;
}

$page_title = 'Overview';
require __DIR__ . '/../includes/header.php';
?>
<div class="hh-welcome mb-4">
  <div>
    <h1 class="h3 fw-bold mb-1">Welcome back, <?= e(explode(' ', $user['name'])[0]) ?>!</h1>
    <p class="text-muted mb-0">
      <?php if ($plan && $plan['is_active']): ?><?= e($plan['name']) ?> plan &middot; <?= (int)$plan['days_left'] ?> days left.
      <?php else: ?><span class="text-danger">No active plan: your hostels are hidden.</span> <a href="<?= url('owner/plan.php') ?>">Choose a plan</a><?php endif; ?>
    </p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= url('owner/bookings.php') ?>" class="btn btn-outline-primary"><i class="bi bi-inbox"></i> Booking requests</a>
    <a href="<?= url('owner/hostel_form.php') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add new hostel</a>
  </div>
</div>
<?php if ($pending): ?>
  <div class="alert alert-info small"><i class="bi bi-hourglass-split"></i> Your payment of <strong><?= rs($pending['amount']) ?></strong> is waiting for the admin.</div>
<?php endif; ?>

<!-- The four numbers -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><a class="hh-kpi" href="<?= url('owner/hostels.php') ?>">
    <span class="hh-kpi-icon c-blue"><i class="bi bi-building"></i></span>
    <div><div class="hh-kpi-num"><?= $hostelCount ?></div><div class="hh-kpi-label">Total hostels (<?= $verified ?> verified)</div></div></a></div>
  <div class="col-6 col-xl-3"><a class="hh-kpi" href="<?= url('owner/manage_rooms.php') ?>">
    <span class="hh-kpi-icon c-teal"><i class="bi bi-door-open"></i></span>
    <div><div class="hh-kpi-num"><?= (int)$seats['free'] ?></div><div class="hh-kpi-label">Available seats</div></div></a></div>
  <div class="col-6 col-xl-3"><a class="hh-kpi" href="<?= url('owner/manage_rooms.php') ?>">
    <span class="hh-kpi-icon c-purple"><i class="bi bi-people-fill"></i></span>
    <div><div class="hh-kpi-num"><?= $occupied ?></div><div class="hh-kpi-label">Occupied seats (<?= (int)$seats['rooms'] ?> rooms)</div></div></a></div>
  <div class="col-6 col-xl-3"><a class="hh-kpi" href="<?= url('owner/bookings.php') ?>">
    <span class="hh-kpi-icon c-amber"><i class="bi bi-inbox-fill"></i></span>
    <div><div class="hh-kpi-num"><?= $waiting ?></div><div class="hh-kpi-label">Pending booking requests</div></div></a></div>
</div>

<div class="row g-3 mb-3">
  <!-- Recent booking requests -->
  <div class="col-xl-7">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2>Recent booking requests</h2><a href="<?= url('owner/bookings.php?status=all') ?>" class="small">See all</a></div>
      <?php if (!$recent): ?><p class="text-muted mb-0">No booking requests yet. They appear here when students book your rooms.</p><?php endif; ?>
      <?php foreach ($recent as $b): ?>
        <div class="hh-list-item">
          <span class="hh-avatar"><?= e(mb_strtoupper(mb_substr($b['student_name'], 0, 1))) ?></span>
          <div class="flex-grow-1 min-w-0">
            <div class="fw-semibold"><?= e($b['student_name']) ?> <span class="small text-muted fw-normal">&middot; <?= e($b['student_phone'] ?: '') ?></span></div>
            <div class="small text-muted text-truncate"><?= e($b['hostel_name']) ?> &middot; <?= e($b['room_type']) ?> &middot; move in <?= $b['move_in_date'] ? e(date('d M', strtotime($b['move_in_date']))) : '-' ?></div>
          </div>
          <?php if ($b['status'] === 'pending'): ?>
            <form method="post" action="<?= url('owner/booking_action.php') ?>" class="d-flex gap-1">
              <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="back" value="owner/dashboard.php">
              <button name="action" value="approve" class="btn btn-sm btn-primary" <?= $b['available_seats'] > 0 ? '' : 'disabled' ?> title="Approve"><i class="bi bi-check-lg"></i></button>
              <button name="action" value="reject" class="btn btn-sm btn-outline-danger" title="Reject" onclick="return confirm('Reject this request?');"><i class="bi bi-x-lg"></i></button>
            </form>
          <?php else: ?>
            <?= status_badge($b['status']) ?>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <!-- My hostel listings -->
  <div class="col-xl-5">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2>Your hostel listings</h2><a href="<?= url('owner/hostels.php') ?>" class="small">Manage</a></div>
      <?php if (!$hostels): ?><p class="text-muted mb-0">No hostels yet. <a href="<?= url('owner/hostel_form.php') ?>">Add your first hostel</a>.</p><?php endif; ?>
      <?php foreach ($hostels as $h): ?>
        <div class="hh-list-item">
          <?php if ($c = cover_photo((int)$h['id'])): ?><img src="<?= photo_url($c) ?>" class="hh-list-thumb" alt=""><?php else: ?><span class="hh-list-thumb d-inline-flex align-items-center justify-content-center"><i class="bi bi-image text-muted"></i></span><?php endif; ?>
          <div class="flex-grow-1 min-w-0">
            <div class="fw-semibold text-truncate"><?= e($h['name']) ?></div>
            <div class="small text-muted"><?= e($h['area'] . ', ' . $h['city']) ?><?= $h['rating'] ? ' &middot; ' . e($h['rating']) . ' <i class="bi bi-star-fill text-warning"></i>' : '' ?></div>
          </div>
          <?= status_badge($h['status']) ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Room availability -->
<div class="hh-panel">
  <div class="hh-section-title"><h2>Room availability</h2><a href="<?= url('owner/manage_rooms.php') ?>" class="small">Manage rooms</a></div>
  <?php if (!$roomsBy): ?><p class="text-muted mb-0">Add rooms to your hostels to see how full they are.</p><?php endif; ?>
  <div class="row g-3">
    <?php foreach ($hostels as $h): if (empty($roomsBy[$h['id']])) continue; ?>
      <div class="col-lg-6">
        <div class="fw-semibold mb-2"><?= e($h['name']) ?></div>
        <?php foreach ($roomsBy[$h['id']] as $r): $taken = $r['total_seats'] - $r['available_seats']; ?>
          <div class="mb-2">
            <div class="d-flex justify-content-between small">
              <span><?= e($r['room_type']) ?> &middot; <?= (int)$r['room_count'] ?> rooms</span>
              <span class="<?= $r['available_seats'] ? 'text-success' : 'text-danger' ?> fw-semibold"><?= $r['available_seats'] ? (int)$r['available_seats'] . ' free' : 'Full' ?> <span class="text-muted fw-normal">/ <?= (int)$r['total_seats'] ?></span></span>
            </div>
            <div class="hh-bar"><div style="width: <?= $r['total_seats'] ? round($taken * 100 / $r['total_seats']) : 0 ?>%"></div></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
