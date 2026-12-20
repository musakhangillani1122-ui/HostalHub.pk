<?php
// student/shortlist.php - hostels the student saved with the heart button.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('student');

// Saved hostels. A saved hostel that is hidden now (plan ended, suspended ...) is shown greyed out.
$rows = db_all('SELECT h.id, h.name, h.area, h.city, h.type, h.distance_km, un.short_name AS uni_short, s.id AS saved_id,
                       (SELECT MIN(rent) FROM rooms r WHERE r.hostel_id = h.id) AS min_rent,
                       (SELECT COALESCE(SUM(available_seats), 0) FROM rooms r WHERE r.hostel_id = h.id) AS free_seats
                  FROM shortlist s JOIN hostels h ON h.id = s.hostel_id LEFT JOIN universities un ON un.id = h.university_id
                 WHERE s.student_id = ? ORDER BY s.id DESC', [$user['id']]);

$compare = $_SESSION['compare'] ?? [];
$saved   = array_column($rows, 'id');

$page_title = 'Favorites';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">Favorites</h1>
    <p class="text-muted mb-0">Hostels you saved. Add up to <?= COMPARE_MAX ?> to compare them side by side.</p>
  </div>
  <?php if ($compare): ?><a href="<?= url('compare.php') ?>" class="btn btn-primary mt-2 mt-md-0"><i class="bi bi-layout-three-columns"></i> Compare (<?= count($compare) ?>)</a><?php endif; ?>
</div>

<div class="hh-panel">
  <?php if (!$rows): ?>
    <p class="text-muted mb-0">Nothing saved yet. Tap the <i class="bi bi-heart text-danger"></i> on a hostel to save it. <a href="<?= url('hostels.php') ?>">Find hostels</a></p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Hostel</th><th>From</th><th>Seats</th><th class="text-end"></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $h): $visible = (bool)find_visible_hostel((int)$h['id']); ?>
          <tr class="<?= $visible ? '' : 'opacity-50' ?>">
            <td>
              <?php if ($visible): ?><a href="<?= url('hostel.php?id=' . (int)$h['id']) ?>" class="fw-semibold"><?= e($h['name']) ?></a>
              <?php else: ?><span class="fw-semibold"><?= e($h['name']) ?></span> <span class="badge bg-secondary">Not available now</span><?php endif; ?>
              <div class="small text-muted"><?= e($h['area'] . ', ' . $h['city']) ?> &middot; <?= e(ucfirst($h['type'])) ?> &middot; <?= distance_text($h['distance_km'], $h['uni_short']) ?></div>
            </td>
            <td class="text-nowrap"><?= $h['min_rent'] ? rs($h['min_rent']) : '-' ?></td>
            <td><?= (int)$h['free_seats'] > 0 ? (int)$h['free_seats'] . ' free' : '<span class="badge bg-danger">Full</span>' ?></td>
            <td class="text-end text-nowrap"><?php if ($visible) require __DIR__ . '/../includes/hostel_buttons.php'; else { ?>
              <form method="post" action="<?= url('student/shortlist_toggle.php') ?>" class="d-inline">
                <?= csrf_field() ?><input type="hidden" name="hostel_id" value="<?= (int)$h['id'] ?>"><input type="hidden" name="back" value="student/shortlist.php">
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
              </form><?php } ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
