<?php
// owner/reviews.php - what students wrote about this owner's hostels.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('owner');
$pick = (int)($_GET['hostel'] ?? 0);

$hostels = db_all("SELECT h.id, h.name, COUNT(v.id) AS total, ROUND(AVG(v.rating), 1) AS rating,
                          SUM(v.facilities_matched = 0) AS not_matched
                     FROM hostels h LEFT JOIN reviews v ON v.hostel_id = h.id
                    WHERE h.owner_id = ? GROUP BY h.id ORDER BY h.name", [$user['id']]);

$sql    = 'SELECT v.*, h.name AS hostel_name, s.name AS student_name
             FROM reviews v JOIN hostels h ON h.id = v.hostel_id JOIN users s ON s.id = v.student_id
            WHERE h.owner_id = ?';
$params = [$user['id']];
if ($pick) { $sql .= ' AND h.id = ?'; $params[] = $pick; }
$reviews = db_all($sql . ' ORDER BY v.created_at DESC', $params);

$page_title = 'Reviews';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h4 mb-1">Reviews</h1>
<p class="text-muted">Only students whose booking you approved can review your hostel. Good reviews move your hostel up in search.</p>

<div class="row g-3 mb-4">
  <?php foreach ($hostels as $h): ?>
    <div class="col-md-6 col-xl-4">
      <a href="<?= url('owner/reviews.php' . ($pick === (int)$h['id'] ? '' : '?hostel=' . (int)$h['id'])) ?>"
         class="hh-kpi <?= $pick === (int)$h['id'] ? 'border-primary' : '' ?>">
        <span class="hh-kpi-icon c-amber"><i class="bi bi-star-fill"></i></span>
        <div class="min-w-0">
          <div class="fw-semibold text-truncate"><?= e($h['name']) ?></div>
          <div class="small text-muted"><?= $h['total'] ? e($h['rating']) . ' / 5 from ' . (int)$h['total'] . ' review' . ($h['total'] == 1 ? '' : 's') : 'No reviews yet' ?>
            <?php if ($h['not_matched']): ?><span class="text-danger">&middot; <?= (int)$h['not_matched'] ?> said facilities did not match</span><?php endif; ?></div>
        </div>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<div class="hh-panel">
  <div class="hh-section-title"><h2><?= $pick ? 'Reviews of this hostel' : 'All reviews' ?> (<?= count($reviews) ?>)</h2>
    <?php if ($pick): ?><a href="<?= url('owner/reviews.php') ?>" class="small">Show all hostels</a><?php endif; ?></div>
  <?php if (!$reviews): ?><p class="text-muted mb-0">No reviews yet.</p><?php endif; ?>
  <?php foreach ($reviews as $v): ?>
    <div class="hh-list-item align-items-start">
      <span class="hh-avatar"><?= e(mb_strtoupper(mb_substr($v['student_name'], 0, 1))) ?></span>
      <div class="flex-grow-1">
        <div class="d-flex justify-content-between flex-wrap"><span class="fw-semibold"><?= e($v['student_name']) ?> <span class="small text-muted fw-normal">&middot; <?= e($v['hostel_name']) ?></span></span>
          <small class="text-muted"><?= e(date('d M Y', strtotime($v['created_at']))) ?></small></div>
        <div><?= stars((float)$v['rating']) ?>
          <span class="small <?= $v['facilities_matched'] ? 'text-success' : 'text-danger' ?>">&middot; facilities <?= $v['facilities_matched'] ? 'matched' : 'did not match' ?></span></div>
        <?php if ($v['comment']): ?><div class="small text-muted mt-1"><?= e($v['comment']) ?></div><?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
