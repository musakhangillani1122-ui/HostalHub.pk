<?php
// owner/bookings.php - booking requests for the owner's hostels. Approve = one free seat less, automatically.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('owner');

$filters = ['pending' => 'New requests', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'];
$status  = $_GET['status'] ?? 'pending';
if (!isset($filters[$status])) $status = 'pending';

$sql = "SELECT b.*, r.room_type, r.rent, r.available_seats, h.name AS hostel_name,
               s.name AS student_name, s.email AS student_email, s.phone AS student_phone
          FROM bookings b
          JOIN rooms r   ON r.id = b.room_id
          JOIN hostels h ON h.id = r.hostel_id
          JOIN users s   ON s.id = b.student_id
         WHERE h.owner_id = ?";
$params = [$user['id']];
if ($status !== 'all') { $sql .= ' AND b.status = ?'; $params[] = $status; }
$sql .= ' ORDER BY b.request_date DESC, b.id DESC';
$bookings = db_all($sql, $params);

$page_title = 'Booking requests';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">Booking requests</h1>
    <p class="text-muted mb-0">When you approve a request, the free seats of that room go down by one automatically.</p>
  </div>

</div>

<div class="hh-panel">
  <ul class="nav nav-pills mb-3">
    <?php foreach ($filters as $key => $label): ?>
      <li class="nav-item"><a class="nav-link <?= $key === $status ? 'active' : '' ?>" href="<?= url('owner/bookings.php?status=' . $key) ?>"><?= e($label) ?></a></li>
    <?php endforeach; ?>
  </ul>

  <?php if (!$bookings): ?>
    <p class="text-muted mb-0">No requests here.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Student</th><th>Hostel and room</th><th>Move in</th><th>Message</th><th>Status</th><th class="text-end">Decision</th></tr></thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
          <tr>
            <td><?= e($b['student_name']) ?>
              <div class="small text-muted"><?= e($b['student_email']) ?><?= $b['student_phone'] ? ' &middot; ' . e($b['student_phone']) : '' ?></div></td>
            <td><?= e($b['hostel_name']) ?>
              <div class="small text-muted"><?= e($b['room_type']) ?> &middot; <?= rs($b['rent']) ?> &middot; <?= (int)$b['available_seats'] ?> seat(s) free</div></td>
            <td class="small text-nowrap"><?= $b['move_in_date'] ? e(date('d M Y', strtotime($b['move_in_date']))) : '-' ?></td>
            <td class="small"><?= e($b['message'] ?: '-') ?></td>
            <td><?= status_badge($b['status']) ?><div class="small text-muted"><?= e(date('d M', strtotime($b['request_date']))) ?></div></td>
            <td class="text-end text-nowrap">
              <?php if ($b['status'] === 'pending'): ?>
                <form method="post" action="<?= url('owner/booking_action.php') ?>" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                  <button name="action" value="approve" class="btn btn-sm btn-primary" <?= (int)$b['available_seats'] > 0 ? '' : 'disabled title="No free seats"' ?>><i class="bi bi-check-lg"></i> Approve</button>
                </form>
                <form method="post" action="<?= url('owner/booking_action.php') ?>" class="d-inline" onsubmit="return confirm('Reject this request?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                  <button name="action" value="reject" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i> Reject</button>
                </form>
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
