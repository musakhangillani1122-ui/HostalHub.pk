<?php
// owner/hostels.php - My hostels: every hostel of this owner with its room sizes, free seats, facilities and status.
require_once __DIR__ . '/../includes/init.php';

$user    = require_role('owner');          // only owners can open this page
$ownerId = $user['id'];

// 1. Numbers. Bookings belong to rooms, and rooms belong to hostels,
//    so we JOIN bookings -> rooms -> hostels to find this owner's bookings.
$stats = [
    'hostels'    => db_val("SELECT COUNT(*) FROM hostels WHERE owner_id = ?", [$ownerId]),
    'live'       => db_val("SELECT COUNT(*) FROM hostels WHERE owner_id = ? AND status = 'approved'", [$ownerId]),
    'free_seats' => db_val("SELECT COALESCE(SUM(r.available_seats), 0)
                              FROM rooms r JOIN hostels h ON h.id = r.hostel_id
                             WHERE h.owner_id = ? AND h.status = 'approved'", [$ownerId]),
    'requests'   => db_val("SELECT COUNT(*)
                              FROM bookings b
                              JOIN rooms r   ON r.id = b.room_id
                              JOIN hostels h ON h.id = r.hostel_id
                             WHERE h.owner_id = ? AND b.status = 'pending'", [$ownerId]),
];

// 2. His plan: which plan, until when, and a payment still being checked
$plan    = owner_plan($ownerId);
$pending = pending_payment($ownerId);
$canAdd  = $plan && $plan['is_active'] && (int)$stats['hostels'] < (int)$plan['max_hostels'];

// 3. His hostels with rooms, photos, seats and rating
$hostels = db_all(
    "SELECT h.*,
            (SELECT COALESCE(SUM(r.room_count), 0) FROM rooms r WHERE r.hostel_id = h.id) AS room_count,
            (SELECT COALESCE(SUM(available_seats), 0) FROM rooms r WHERE r.hostel_id = h.id) AS free_seats,
            (SELECT COUNT(*) FROM hostel_photos p WHERE p.hostel_id = h.id)       AS photo_count,
            (SELECT ROUND(AVG(rating), 1) FROM reviews v WHERE v.hostel_id = h.id) AS rating,
            (SELECT COUNT(*) FROM reports rp WHERE rp.hostel_id = h.id AND rp.status = 'open') AS open_reports
       FROM hostels h
      WHERE h.owner_id = ?
      ORDER BY h.created_at DESC",
    [$ownerId]
);

// 4. Every room size of every hostel, and each hostel's facilities, for the breakdown under each hostel
$roomsBy = [];
foreach (db_all('SELECT r.* FROM rooms r JOIN hostels h ON h.id = r.hostel_id WHERE h.owner_id = ? ORDER BY r.seats_per_room, r.rent', [$ownerId]) as $r) {
    $roomsBy[$r['hostel_id']][] = $r;
}
$facsBy = [];
foreach (db_all('SELECT hf.hostel_id, f.name FROM hostel_facilities hf JOIN facilities f ON f.id = hf.facility_id
                   JOIN hostels h ON h.id = hf.hostel_id WHERE h.owner_id = ? ORDER BY f.name', [$ownerId]) as $fa) {
    $facsBy[$fa['hostel_id']][] = $fa['name'];
}

$page_title = 'My hostels';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">My hostels</h1>
    <p class="text-muted mb-0">Welcome, <?= e($user['name']) ?>. Your hostels, rooms, free seats and booking requests.</p>
  </div>
  <div class="mt-2 mt-md-0">
    <a href="<?= url('owner/bookings.php') ?>" class="btn btn-outline-primary"><i class="bi bi-inbox"></i> Booking requests</a>
    <?php if ($canAdd): ?>
      <a href="<?= url('owner/hostel_form.php') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add hostel</a>
    <?php endif; ?>
  </div>
</div>

<!-- Plan box (includes/plan_status.php) -->
<?php $showRenewButton = !$pending; require __DIR__ . '/../includes/plan_status.php'; ?>
<?php if ($pending): ?>
  <div class="alert alert-info small">
    <i class="bi bi-hourglass-split"></i> Your payment of <strong><?= rs($pending['amount']) ?></strong>
    for the <?= e($pending['plan_name']) ?> plan is waiting for the admin. <a href="<?= url('owner/plan.php') ?>">See details</a>
  </div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="hh-stat">
    <div class="hh-stat-num"><?= (int)$stats['hostels'] ?></div><div class="hh-stat-label">My hostels</div>
  </div></div>
  <div class="col-6 col-lg-3"><div class="hh-stat">
    <div class="hh-stat-num"><?= (int)$stats['live'] ?></div><div class="hh-stat-label">Verified</div>
  </div></div>
  <div class="col-6 col-lg-3"><div class="hh-stat">
    <div class="hh-stat-num"><?= (int)$stats['free_seats'] ?></div><div class="hh-stat-label">Free seats</div>
  </div></div>
  <div class="col-6 col-lg-3"><a class="text-decoration-none text-reset" href="<?= url('owner/bookings.php') ?>">
    <div class="hh-stat <?= $stats['requests'] ? 'hh-stat-alert' : '' ?>">
      <div class="hh-stat-num"><?= (int)$stats['requests'] ?></div><div class="hh-stat-label">New booking requests</div>
    </div></a></div>
</div>

<div class="hh-panel">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h5 mb-0"><i class="bi bi-building"></i> My hostels</h2>
    <?php if ($plan && $plan['is_active']): ?>
      <span class="small text-muted"><?= (int)$plan['max_hostels'] >= 999
          ? (int)$stats['hostels'] . ' hostel(s), no limit on your plan'
          : (int)$stats['hostels'] . ' of ' . (int)$plan['max_hostels'] . ' hostel(s) used' ?></span>
    <?php endif; ?>
  </div>

  <?php if (!$hostels): ?>
    <p class="text-muted mb-0">
      You have not added a hostel yet.
      <?= $canAdd ? 'Click <strong>Add hostel</strong> to start.' : 'You need an active plan first.' ?>
    </p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Hostel</th><th>Rooms</th><th>Photos</th><th>Free seats</th><th>Rating</th><th>Status</th><th class="text-end">Manage</th></tr></thead>
        <tbody>
        <?php foreach ($hostels as $h): ?>
          <tr>
            <td><?= e($h['name']) ?><div class="small text-muted"><?= e($h['area'] . ', ' . $h['city']) ?> &middot; <?= e(ucfirst($h['type'])) ?></div></td>
            <td><?= (int)$h['room_count'] ?></td>
            <td><?= (int)$h['photo_count'] ?></td>
            <td><?= (int)$h['free_seats'] ?></td>
            <td><?= $h['rating'] ? e($h['rating']) . ' <i class="bi bi-star-fill text-warning"></i>' : '-' ?></td>
            <td>
              <?= status_badge($h['status']) ?>
              <?php if ($h['open_reports']): ?><div class="small text-danger"><?= (int)$h['open_reports'] ?> open report(s)</div><?php endif; ?>
              <?php if ($h['status'] === 'rejected' && $h['admin_note']): ?><div class="small text-danger">Reason: <?= e($h['admin_note']) ?></div><?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-primary" href="<?= url('owner/hostel_form.php?id=' . (int)$h['id']) ?>" title="Edit details and facilities"><i class="bi bi-pencil"></i></a>
              <a class="btn btn-sm btn-outline-primary" href="<?= url('owner/rooms.php?hostel=' . (int)$h['id']) ?>" title="Rooms"><i class="bi bi-door-open"></i></a>
              <a class="btn btn-sm btn-outline-primary" href="<?= url('owner/photos.php?hostel=' . (int)$h['id']) ?>" title="Photos"><i class="bi bi-images"></i></a>
              <?php if ($h['status'] === 'approved'): ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?= url('hostel.php?id=' . (int)$h['id']) ?>" title="View as student"><i class="bi bi-eye"></i></a>
              <?php endif; ?>
            </td>
          </tr>
          <!-- Breakdown: each room size with its free seats, and the facilities of this hostel -->
          <tr class="hh-breakdown">
            <td colspan="7">
              <?php if (empty($roomsBy[$h['id']])): ?>
                <span class="small text-muted">No rooms yet. <a href="<?= url('owner/rooms.php?hostel=' . (int)$h['id']) ?>">Add rooms</a></span>
              <?php else: ?>
                <div class="d-flex flex-wrap gap-2 mb-2">
                  <?php foreach ($roomsBy[$h['id']] as $r): ?>
                    <a href="<?= url('owner/rooms.php?hostel=' . (int)$h['id']) ?>" class="hh-seatpill <?= $r['available_seats'] ? '' : 'full' ?>">
                      <strong><?= e($r['room_type']) ?></strong>
                      <span><?= (int)$r['room_count'] ?> room<?= $r['room_count'] > 1 ? 's' : '' ?> &middot; <?= (int)$r['total_seats'] ?> seats</span>
                      <em><?= $r['available_seats'] ? (int)$r['available_seats'] . ' free' : 'Full' ?></em>
                    </a>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <div class="small text-muted"><i class="bi bi-stars"></i> Facilities:
                <?= !empty($facsBy[$h['id']]) ? e(implode(', ', $facsBy[$h['id']])) : 'none ticked yet' ?>
                &middot; <i class="bi bi-egg-fried"></i> <?= e(meal_options()[$h['meals']] ?? '-') ?>
                &middot; <i class="bi bi-lightning-charge"></i> <?= $h['bills_included'] ? 'Bills included' : 'Bills separate' ?></div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
