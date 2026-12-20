<?php
// admin/hostels.php - all hostels. "Waiting" are the ones owners sent for verification.
require_once __DIR__ . '/../includes/init.php';

require_role('admin');

$filters = ['pending' => 'Waiting for verification', 'approved' => 'Verified', 'rejected' => 'Rejected',
            'suspended' => 'Suspended', 'draft' => 'Drafts', 'all' => 'All'];
$status  = $_GET['status'] ?? 'pending';
if (!isset($filters[$status])) $status = 'pending';

$sql = "SELECT h.*, u.name AS owner_name, u.email AS owner_email,
               (SELECT COUNT(*) FROM hostel_photos p WHERE p.hostel_id = h.id)                 AS photos,
               (SELECT COUNT(*) FROM hostel_photos p WHERE p.hostel_id = h.id AND p.flagged = 1) AS flagged,
               (SELECT COUNT(*) FROM reports r WHERE r.hostel_id = h.id AND r.status = 'open')  AS open_reports
          FROM hostels h JOIN users u ON u.id = h.owner_id";
$params = [];
if ($status !== 'all') { $sql .= ' WHERE h.status = ?'; $params[] = $status; }
$sql .= ' ORDER BY h.created_at DESC, h.id DESC';
$hostels = db_all($sql, $params);

$page_title = $status === 'pending' ? 'Hostel verification' : 'Manage hostels';
$navActive  = $status === 'pending' ? 'admin/hostels.php?status=pending' : 'admin/hostels.php?status=all';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1"><?= e($page_title) ?></h1>
    <p class="text-muted mb-0">Open a hostel to tick the verification checklist and approve or reject it.</p>
  </div>
</div>

<div class="hh-panel">
  <ul class="nav nav-pills mb-3">
    <?php foreach ($filters as $key => $label): ?>
      <li class="nav-item"><a class="nav-link <?= $key === $status ? 'active' : '' ?>" href="<?= url('admin/hostels.php?status=' . $key) ?>"><?= e($label) ?></a></li>
    <?php endforeach; ?>
  </ul>

  <?php if (!$hostels): ?>
    <p class="text-muted mb-0">No hostels here.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Hostel</th><th>Owner</th><th>Photos</th><th>Warnings</th><th>Status</th><th class="text-end"></th></tr></thead>
        <tbody>
        <?php foreach ($hostels as $h): ?>
          <tr>
            <td><?= e($h['name']) ?><div class="small text-muted"><?= e($h['area'] . ', ' . $h['city']) ?> &middot; <?= e(ucfirst($h['type'])) ?></div></td>
            <td><?= e($h['owner_name']) ?><div class="small text-muted"><?= e($h['owner_email']) ?></div></td>
            <td><?= (int)$h['photos'] ?></td>
            <td class="small">
              <?php if ($h['flagged']): ?><div class="text-danger"><i class="bi bi-exclamation-triangle"></i> <?= (int)$h['flagged'] ?> look-alike photo(s)</div><?php endif; ?>
              <?php if ($h['open_reports']): ?><div class="text-danger"><i class="bi bi-flag"></i> <?= (int)$h['open_reports'] ?> open report(s)</div><?php endif; ?>
              <?php if (!$h['flagged'] && !$h['open_reports']): ?><span class="text-muted">-</span><?php endif; ?>
            </td>
            <td><?= status_badge($h['status']) ?></td>
            <td class="text-end"><a href="<?= url('admin/hostel_review.php?id=' . (int)$h['id']) ?>" class="btn btn-sm btn-primary"><?= $h['status'] === 'pending' ? 'Verify' : 'Open' ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
