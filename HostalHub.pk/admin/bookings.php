<?php
// admin/bookings.php - Booking management: every booking request on the platform, with filters.
// The admin only watches here; owners approve or reject. The admin can cancel a request that is stuck or abusive.
require_once __DIR__ . '/../includes/init.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $b = db_one("SELECT b.id, b.student_id, r.room_type, h.name AS hostel_name FROM bookings b
                   JOIN rooms r ON r.id = b.room_id JOIN hostels h ON h.id = r.hostel_id
                  WHERE b.id = ? AND b.status = 'pending'", [(int)($_POST['booking_id'] ?? 0)]);
    if ($b && ($_POST['action'] ?? '') === 'cancel') {
        db_run("UPDATE bookings SET status = 'cancelled', decided_at = NOW() WHERE id = ? AND status = 'pending'", [$b['id']]);
        notify((int)$b['student_id'], 'Your request for a ' . $b['room_type'] . ' at ' . $b['hostel_name'] . ' was cancelled by the admin.', 'student/bookings.php?status=cancelled');
        flash('info', 'Request cancelled and the student was told.');
    } else {
        flash('warning', 'Only pending requests can be cancelled.');
    }
    redirect(safe_back($_POST['back'] ?? '', 'admin/bookings.php'));
}

$tabs   = ['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'];
$status = $_GET['status'] ?? 'all';
if (!isset($tabs[$status])) $status = 'all';
$q    = trim($_GET['q'] ?? '');
$city = trim($_GET['city'] ?? '');

$counts = array_column(db_all('SELECT status, COUNT(*) AS n FROM bookings GROUP BY status'), 'n', 'status');
$counts['all'] = array_sum($counts);

$sql = "SELECT b.*, r.room_type, h.id AS hostel_id, h.name AS hostel_name, h.city,
               s.name AS student_name, s.email AS student_email, o.name AS owner_name
          FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN hostels h ON h.id = r.hostel_id
          JOIN users s ON s.id = b.student_id JOIN users o ON o.id = h.owner_id WHERE 1";
$params = [];
if ($status !== 'all') { $sql .= ' AND b.status = ?'; $params[] = $status; }
if ($city !== '')      { $sql .= ' AND h.city = ?';   $params[] = $city; }
if ($q !== '')         { $sql .= ' AND (s.name LIKE ? OR s.email LIKE ? OR h.name LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
$bookings = db_all($sql . ' ORDER BY b.request_date DESC, b.id DESC LIMIT 300', $params);
$cities   = array_column(db_all('SELECT DISTINCT city FROM hostels ORDER BY city'), 'city');
$self     = 'admin/bookings.php?' . http_build_query(array_filter(['status' => $status === 'all' ? '' : $status, 'q' => $q, 'city' => $city]));

$page_title = 'Booking management';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h4 mb-1">Booking management</h1>
<p class="text-muted">All booking requests on <?= e(APP_NAME) ?>. Owners answer them; you can cancel a request that is stuck or abusive.</p>

<ul class="nav nav-pills mb-3 flex-wrap">
  <?php foreach ($tabs as $key => $label): ?>
    <li class="nav-item"><a class="nav-link <?= $status === $key ? 'active' : '' ?>"
      href="<?= url('admin/bookings.php?' . http_build_query(array_filter(['status' => $key === 'all' ? '' : $key, 'q' => $q, 'city' => $city]))) ?>">
      <?= e($label) ?> <span class="badge bg-light text-dark"><?= (int)($counts[$key] ?? 0) ?></span></a></li>
  <?php endforeach; ?>
</ul>

<div class="hh-panel">
  <form class="row g-2 mb-3" method="get">
    <?php if ($status !== 'all'): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <div class="col-md-6"><input type="search" name="q" class="form-control" placeholder="Search student name, email or hostel" value="<?= e($q) ?>"></div>
    <div class="col-md-4"><select name="city" class="form-select"><option value="">All cities</option>
      <?php foreach ($cities as $c): ?><option <?= $c === $city ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button></div>
  </form>

  <?php if (!$bookings): ?>
    <p class="text-muted mb-0">No booking requests match.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Student</th><th>Hostel &amp; room</th><th>Owner</th><th>Requested</th><th>Move in</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
          <tr>
            <td><?= e($b['student_name']) ?><div class="small text-muted"><?= e($b['student_email']) ?></div></td>
            <td><a href="<?= url('hostel.php?id=' . (int)$b['hostel_id']) ?>"><?= e($b['hostel_name']) ?></a><div class="small text-muted"><?= e($b['room_type']) ?> &middot; <?= e($b['city']) ?></div></td>
            <td class="small"><?= e($b['owner_name']) ?></td>
            <td class="small"><?= e(date('d M Y', strtotime($b['request_date']))) ?></td>
            <td class="small"><?= $b['move_in_date'] ? e(date('d M Y', strtotime($b['move_in_date']))) : '-' ?></td>
            <td><?= status_badge($b['status']) ?></td>
            <td class="text-end">
              <?php if ($b['status'] === 'pending'): ?>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="back" value="<?= e($self) ?>">
                  <button name="action" value="cancel" class="btn btn-sm btn-outline-danger" onclick="return confirm('Cancel this request? The student will be told.');">Cancel</button></form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
