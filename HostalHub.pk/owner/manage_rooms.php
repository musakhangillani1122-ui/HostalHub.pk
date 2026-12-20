<?php
// owner/manage_rooms.php - "Manage rooms" in the sidebar: pick a hostel, then edit its rooms.
// An owner with only one hostel goes straight to its rooms page.
require_once __DIR__ . '/../includes/init.php';

$user    = require_role('owner');
$hostels = db_all("SELECT h.id, h.name, h.area, h.city, h.status,
                          COUNT(r.id) AS kinds, COALESCE(SUM(r.room_count), 0) AS rooms,
                          COALESCE(SUM(r.total_seats), 0) AS seats, COALESCE(SUM(r.available_seats), 0) AS free
                     FROM hostels h LEFT JOIN rooms r ON r.hostel_id = h.id
                    WHERE h.owner_id = ? GROUP BY h.id ORDER BY h.created_at DESC", [$user['id']]);

if (count($hostels) === 1) redirect('owner/rooms.php?hostel=' . (int)$hostels[0]['id']);

$page_title = 'Manage rooms';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h4 mb-1">Manage rooms</h1>
<p class="text-muted">Choose a hostel to add room sizes, change rent, or mark a student who moved in or left.</p>

<?php if (!$hostels): ?>
  <div class="hh-panel text-center py-5">
    <span class="hh-icon3d mb-3"><i class="bi bi-door-open"></i></span>
    <p class="text-muted">You have no hostels yet. Add a hostel first, then its rooms.</p>
    <a href="<?= url('owner/hostel_form.php') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add new hostel</a>
  </div>
<?php endif; ?>

<div class="row g-3">
  <?php foreach ($hostels as $h): $taken = $h['seats'] - $h['free']; ?>
    <div class="col-md-6 col-xl-4">
      <a href="<?= url('owner/rooms.php?hostel=' . (int)$h['id']) ?>" class="hh-panel d-block text-reset text-decoration-none h-100 hh-pick">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <div><div class="fw-bold"><?= e($h['name']) ?></div><div class="small text-muted"><?= e($h['area'] . ', ' . $h['city']) ?></div></div>
          <?= status_badge($h['status']) ?>
        </div>
        <?php if ($h['kinds']): ?>
          <div class="small mb-1"><?= (int)$h['rooms'] ?> rooms &middot; <?= (int)$h['seats'] ?> seats &middot;
            <span class="<?= $h['free'] ? 'text-success' : 'text-danger' ?> fw-semibold"><?= (int)$h['free'] ?> free</span></div>
          <div class="hh-bar"><div style="width: <?= $h['seats'] ? round($taken * 100 / $h['seats']) : 0 ?>%"></div></div>
        <?php else: ?>
          <div class="small text-warning"><i class="bi bi-exclamation-circle"></i> No rooms added yet</div>
        <?php endif; ?>
        <div class="mt-3 small fw-semibold text-primary">Open rooms <i class="bi bi-arrow-right"></i></div>
      </a>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
