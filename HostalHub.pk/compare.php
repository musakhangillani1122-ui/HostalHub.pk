<?php
// compare.php - up to 3 hostels side by side: rent, distance, seats, rating and every facility.
require_once __DIR__ . '/includes/init.php';
website_only();          // owners and the admin use their own panel

// The compare list lives in the session. Hostels that are no longer visible are dropped.
$hostels = [];
foreach (array_map('intval', $_SESSION['compare'] ?? []) as $id) {
    $h = find_visible_hostel($id);
    if (!$h) continue;
    $rooms = db_all('SELECT room_type, rent, available_seats, total_seats, room_count FROM rooms WHERE hostel_id = ? ORDER BY seats_per_room, rent', [$id]);
    $h['rooms']      = $rooms;
    $h['min_rent']   = $rooms ? min(array_column($rooms, 'rent')) : 0;
    $h['free_seats'] = array_sum(array_column($rooms, 'available_seats'));
    $h['rating']     = hostel_rating($id);
    $h['fac_ids']    = array_map('intval', array_column(hostel_facilities($id), 'id'));
    $h['cover']      = cover_photo($id);
    $hostels[] = $h;
}
$_SESSION['compare'] = array_column($hostels, 'id');
$facilities = all_facilities();

// Suggestions: other verified hostels the student can add with one click (until 3 are chosen)
$suggest = [];
if (count($hostels) < COMPARE_MAX) {
    $skip = $_SESSION['compare'] ?: [0];
    $suggest = db_all("SELECT h.id, h.name, h.area, h.type, h.distance_km, un.short_name AS uni_short,
                              (SELECT MIN(rent) FROM rooms r WHERE r.hostel_id = h.id) AS min_rent
                         FROM hostels h JOIN users u ON u.id = h.owner_id LEFT JOIN universities un ON un.id = h.university_id
                        WHERE " . visible_hostel_sql() . " AND h.id NOT IN (" . implode(',', array_map('intval', $skip)) . ")
                        ORDER BY h.verified_at DESC LIMIT 6");
}

// Highlight the best value in a row (lowest rent, nearest, best rating)
$best = [];
if (count($hostels) > 1) {
    $best['rent']     = min(array_column($hostels, 'min_rent'));
    $best['distance'] = min(array_column($hostels, 'distance_km'));
    $best['rating']   = max(array_map(fn($h) => $h['rating']['avg'], $hostels));
}

$page_title = 'Compare hostels';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">Compare hostels</h1>
    <p class="text-muted mb-0">Up to <?= COMPARE_MAX ?> hostels side by side. The best value in a row is <span class="hh-best px-1">highlighted</span>.</p>
  </div>
  <div class="mt-2 mt-md-0">
    <a href="<?= url('hostels.php') ?>" class="btn btn-outline-primary"><i class="bi bi-search"></i> Find more hostels</a>
    <?php if ($hostels): ?>
      <form method="post" action="<?= url('compare_action.php') ?>" class="d-inline">
        <?= csrf_field() ?><input type="hidden" name="back" value="compare.php">
        <button name="action" value="clear" class="btn btn-outline-danger">Clear</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php if (!$hostels): ?>
  <div class="hh-panel text-center py-4 mb-3">
    <span class="hh-icon3d mb-2"><i class="bi bi-layout-three-columns"></i></span>
    <h2 class="h5 mb-1">Choose 2 or 3 hostels to compare</h2>
    <p class="text-muted mb-0">Click <strong>Add</strong> below, or <strong>+ Compare</strong> on any hostel. They appear here side by side.</p>
  </div>
<?php endif; ?>

<?php // The "add a hostel" box: above the table when nothing is chosen, below it otherwise
ob_start(); if ($suggest): ?>
  <div class="hh-panel mb-4 mt-4">
    <h2 class="h6 fw-bold mb-3"><i class="bi bi-plus-square"></i> Add a hostel to compare</h2>
    <div class="row g-2">
      <?php foreach ($suggest as $sg): ?>
        <div class="col-md-6 col-lg-4">
          <div class="hh-suggest">
            <div class="min-w-0">
              <div class="fw-semibold text-truncate"><?= e($sg['name']) ?></div>
              <div class="small text-muted"><?= e(ucfirst($sg['type'])) ?> &middot; <?= distance_text($sg['distance_km'], $sg['uni_short']) ?> &middot; from <?= rs($sg['min_rent']) ?></div>
            </div>
            <form method="post" action="<?= url('compare_action.php') ?>">
              <?= csrf_field() ?><input type="hidden" name="hostel_id" value="<?= (int)$sg['id'] ?>"><input type="hidden" name="back" value="compare.php">
              <button name="action" value="add" class="btn btn-sm btn-primary text-nowrap"><i class="bi bi-plus-lg"></i> Add</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; $suggestHtml = ob_get_clean(); ?>

<?php if (!$hostels) echo $suggestHtml; ?>

<?php if ($hostels): ?>
  <div class="hh-panel table-responsive">
    <table class="table align-middle hh-compare mb-0">
      <thead>
        <tr>
          <th style="width: 22%"></th>
          <?php foreach ($hostels as $h): ?>
            <th>
              <?php if ($h['cover']): ?><img src="<?= photo_url($h['cover']) ?>" class="hh-compare-img mb-2" alt=""><?php endif; ?>
              <a href="<?= url('hostel.php?id=' . (int)$h['id']) ?>" class="d-block"><?= e($h['name']) ?></a>
              <form method="post" action="<?= url('compare_action.php') ?>">
                <?= csrf_field() ?><input type="hidden" name="hostel_id" value="<?= (int)$h['id'] ?>"><input type="hidden" name="back" value="compare.php">
                <button name="action" value="remove" class="btn btn-link btn-sm p-0 text-danger">Remove</button>
              </form>
            </th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <tr><th>Hostel for</th><?php foreach ($hostels as $h): ?><td><?= e(ucfirst($h['type'])) ?></td><?php endforeach; ?></tr>
        <tr><th>Area</th><?php foreach ($hostels as $h): ?><td><?= e($h['area'] . ', ' . $h['city']) ?></td><?php endforeach; ?></tr>
        <tr><th>Rent from</th><?php foreach ($hostels as $h): ?>
          <td class="<?= isset($best['rent']) && $h['min_rent'] == $best['rent'] ? 'hh-best' : '' ?>"><strong><?= rs($h['min_rent']) ?></strong> /month</td><?php endforeach; ?></tr>
        <tr><th>Room types</th><?php foreach ($hostels as $h): ?>
          <td class="small"><?php foreach ($h['rooms'] as $r): ?><?= e($r['room_type']) ?>: <?= rs($r['rent']) ?>
            <span class="text-muted">(<?= $r['available_seats'] ? (int)$r['available_seats'] . ' free' : 'full' ?>)</span><br><?php endforeach; ?></td><?php endforeach; ?></tr>
        <tr><th>Security deposit</th><?php foreach ($hostels as $h): ?>
          <td><?= (int)$h['security_deposit'] ? rs($h['security_deposit']) : 'None' ?></td><?php endforeach; ?></tr>
        <tr><th>Meals</th><?php foreach ($hostels as $h): ?>
          <td><?= e(meal_options()[$h['meals']] ?? '-') ?></td><?php endforeach; ?></tr>
        <tr><th>Bills</th><?php foreach ($hostels as $h): ?>
          <td><?= $h['bills_included'] ? '<i class="bi bi-check-circle-fill text-success"></i> Included' : 'Paid separately' ?></td><?php endforeach; ?></tr>
        <tr><th>Gate closes</th><?php foreach ($hostels as $h): ?>
          <td><?= e(gate_text($h['gate_closing'])) ?></td><?php endforeach; ?></tr>
        <tr><th>Distance</th><?php foreach ($hostels as $h): ?>
          <td class="<?= isset($best['distance']) && $h['distance_km'] == $best['distance'] ? 'hh-best' : '' ?>"><?= distance_text($h['distance_km'], $h['uni_short']) ?></td><?php endforeach; ?></tr>
        <tr><th>Free seats</th><?php foreach ($hostels as $h): ?>
          <td><?= $h['free_seats'] > 0 ? (int)$h['free_seats'] : '<span class="badge bg-danger">Full</span>' ?></td><?php endforeach; ?></tr>
        <tr><th>Rating</th><?php foreach ($hostels as $h): ?>
          <td class="<?= !empty($best['rating']) && $h['rating']['avg'] == $best['rating'] ? 'hh-best' : '' ?>">
            <?= $h['rating']['count'] ? stars($h['rating']['avg']) . ' ' . e($h['rating']['avg']) . ' (' . $h['rating']['count'] . ')' : '<span class="text-muted">No reviews</span>' ?></td><?php endforeach; ?></tr>
        <tr><th>Facilities matched</th><?php foreach ($hostels as $h): ?>
          <td><?= $h['rating']['count'] ? $h['rating']['matched'] . '% of reviews' : '-' ?></td><?php endforeach; ?></tr>
        <?php foreach ($facilities as $fac): ?>
          <tr><th class="fw-normal"><?= e($fac['name']) ?></th><?php foreach ($hostels as $h): ?>
            <td><?= in_array((int)$fac['id'], $h['fac_ids'], true)
                  ? '<i class="bi bi-check-circle-fill text-success"></i>'
                  : '<i class="bi bi-x-circle text-muted"></i>' ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        <tr><th></th><?php foreach ($hostels as $h): ?>
          <td><a href="<?= url('hostel.php?id=' . (int)$h['id']) ?>" class="btn btn-sm btn-primary">View and book</a></td><?php endforeach; ?></tr>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php if ($hostels) echo $suggestHtml; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
