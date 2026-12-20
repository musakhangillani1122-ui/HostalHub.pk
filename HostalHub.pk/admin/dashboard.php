<?php
// admin/dashboard.php - the admin's Overview: the four numbers, owners waiting, hostels to verify,
// complaints, new users and a live activity list.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('admin');          // only the admin can open this page

// 1. Platform numbers (each one is a single query)
$stats = [
    'students'        => db_val("SELECT COUNT(*) FROM users WHERE role = 'student'"),
    'owners'          => db_val("SELECT COUNT(*) FROM users WHERE role = 'owner' AND status = 'active'"),
    'hostels'         => db_val("SELECT COUNT(*) FROM hostels WHERE status = 'approved'"),
    'bookings'        => db_val("SELECT COUNT(*) FROM bookings"),
    'earned'          => db_val("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'approved'"),
    'pending_owners'  => db_val("SELECT COUNT(*) FROM users WHERE role = 'owner' AND status = 'pending'"),
    'pending_pay'     => db_val("SELECT COUNT(*) FROM payments WHERE status = 'pending'"),
    'pending_hostels' => db_val("SELECT COUNT(*) FROM hostels WHERE status = 'pending'"),
    'open_reports'    => db_val("SELECT COUNT(*) FROM reports WHERE status = 'open'"),
];

// 2. Owners waiting for approval, with the registration payment they sent (oldest first).
//    LEFT JOIN: owners who registered before payments existed still appear (with no payment).
$pendingOwners = db_all(
    "SELECT u.id, u.name, u.email, u.phone, u.created_at,
            pay.id AS payment_id, pay.amount, pay.method, pay.transaction_id, p.name AS plan_name
       FROM users u
       LEFT JOIN payments pay ON pay.owner_id = u.id AND pay.purpose = 'registration' AND pay.status = 'pending'
       LEFT JOIN plans p      ON p.id = pay.plan_id
      WHERE u.role = 'owner' AND u.status = 'pending'
      ORDER BY u.created_at ASC"
);
$methods = payment_methods();

// 3. Lists for the Overview
$recentUsers = db_all("SELECT id, name, email, role, status, created_at FROM users WHERE role <> 'admin' ORDER BY created_at DESC, id DESC LIMIT 5");
$hostelQueue = db_all("SELECT h.id, h.name, h.area, h.city, h.created_at, u.name AS owner_name
                         FROM hostels h JOIN users u ON u.id = h.owner_id WHERE h.status = 'pending' ORDER BY h.created_at LIMIT 5");
$complaints  = db_all("SELECT r.id, r.reason, r.details, r.created_at, h.id AS hostel_id, h.name AS hostel_name, s.name AS student_name
                         FROM reports r JOIN hostels h ON h.id = r.hostel_id JOIN users s ON s.id = r.student_id
                        WHERE r.status = 'open' ORDER BY r.created_at DESC LIMIT 5");
$reasons = report_reasons();

// 4. Platform activity: the newest events of every kind, mixed together by time
$activity = db_all("
    (SELECT created_at AS at, 'bi-person-plus' AS icon, 'c-blue' AS colour, CONCAT(name, ' joined as ', role) AS text FROM users WHERE role <> 'admin')
    UNION ALL
    (SELECT b.request_date, 'bi-journal-plus', 'c-amber', CONCAT(s.name, ' requested a room at ', h.name)
       FROM bookings b JOIN users s ON s.id = b.student_id JOIN rooms r ON r.id = b.room_id JOIN hostels h ON h.id = r.hostel_id)
    UNION ALL
    (SELECT b.decided_at, 'bi-check2-circle', 'c-teal', CONCAT(h.name, ' ', b.status, ' the booking of ', s.name)
       FROM bookings b JOIN users s ON s.id = b.student_id JOIN rooms r ON r.id = b.room_id JOIN hostels h ON h.id = r.hostel_id
      WHERE b.decided_at IS NOT NULL AND b.status IN ('approved','rejected'))
    UNION ALL
    (SELECT p.created_at, 'bi-cash-coin', 'c-purple', CONCAT(u.name, ' sent a payment of Rs ', FORMAT(p.amount, 0))
       FROM payments p JOIN users u ON u.id = p.owner_id)
    UNION ALL
    (SELECT v.created_at, 'bi-star-fill', 'c-amber', CONCAT(s.name, ' reviewed ', h.name, ' (', v.rating, '/5)')
       FROM reviews v JOIN users s ON s.id = v.student_id JOIN hostels h ON h.id = v.hostel_id)
    UNION ALL
    (SELECT r.created_at, 'bi-flag-fill', 'c-red', CONCAT(s.name, ' reported ', h.name)
       FROM reports r JOIN users s ON s.id = r.student_id JOIN hostels h ON h.id = r.hostel_id)
    ORDER BY at DESC LIMIT 8");

// "2 hours ago" style time for the activity list
function time_ago(string $when): string {
    $sec = time() - strtotime($when);
    if ($sec < 60)     return 'just now';
    if ($sec < 3600)   return floor($sec / 60) . ' min ago';
    if ($sec < 86400)  return floor($sec / 3600) . ' h ago';
    if ($sec < 604800) return floor($sec / 86400) . ' d ago';
    return date('d M', strtotime($when));
}
$waitingTotal = $stats['pending_owners'] + $stats['pending_hostels'] + $stats['pending_pay'];

$page_title   = 'Overview';
$page_scripts = ['assets/js/reject-reason.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="hh-welcome mb-4">
  <div>
    <h1 class="h3 fw-bold mb-1">Welcome back, <?= e($user['name']) ?>!</h1>
    <p class="text-muted mb-0"><?= $waitingTotal ? '<strong>' . plural($waitingTotal, 'thing') . '</strong> ' . ($waitingTotal == 1 ? 'is' : 'are') . ' waiting for you.' : 'Nothing is waiting for you. All clear!' ?></p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= url('admin/hostels.php?status=pending') ?>" class="btn btn-outline-primary"><i class="bi bi-patch-check"></i> Verify hostels</a>
    <a href="<?= url('admin/payments.php') ?>" class="btn btn-primary"><i class="bi bi-cash-coin"></i> Payments</a>
  </div>
</div>

<!-- The four numbers -->
<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><a class="hh-kpi" href="<?= url('admin/users.php?role=student') ?>">
    <span class="hh-kpi-icon c-blue"><i class="bi bi-mortarboard-fill"></i></span>
    <div><div class="hh-kpi-num"><?= (int)$stats['students'] ?></div><div class="hh-kpi-label">Total students</div></div></a></div>
  <div class="col-6 col-xl-3"><a class="hh-kpi" href="<?= url('admin/users.php?role=owner') ?>">
    <span class="hh-kpi-icon c-purple"><i class="bi bi-person-badge-fill"></i></span>
    <div><div class="hh-kpi-num"><?= (int)$stats['owners'] ?></div><div class="hh-kpi-label">Active hostel owners</div></div></a></div>
  <div class="col-6 col-xl-3"><a class="hh-kpi" href="<?= url('admin/hostels.php?status=approved') ?>">
    <span class="hh-kpi-icon c-teal"><i class="bi bi-buildings-fill"></i></span>
    <div><div class="hh-kpi-num"><?= (int)$stats['hostels'] ?></div><div class="hh-kpi-label">Verified hostels</div></div></a></div>
  <div class="col-6 col-xl-3"><a class="hh-kpi <?= $waitingTotal ? 'hh-kpi-alert' : '' ?>" href="<?= url('admin/hostels.php?status=pending') ?>">
    <span class="hh-kpi-icon c-amber"><i class="bi bi-hourglass-split"></i></span>
    <div><div class="hh-kpi-num"><?= (int)$waitingTotal ?></div><div class="hh-kpi-label">Pending approvals</div></div></a></div>
</div>
<!-- What the "pending approvals" number is made of -->
<div class="d-flex flex-wrap gap-2 mb-4 small">
  <a href="#owners" class="hh-chip"><i class="bi bi-person-check"></i> <?= plural($stats['pending_owners'], 'new owner') ?></a>
  <a href="<?= url('admin/hostels.php?status=pending') ?>" class="hh-chip"><i class="bi bi-building-check"></i> <?= plural($stats['pending_hostels'], 'hostel') ?> to verify</a>
  <a href="<?= url('admin/payments.php') ?>" class="hh-chip"><i class="bi bi-receipt"></i> <?= plural($stats['pending_pay'], 'payment') ?> to check</a>
  <a href="<?= url('admin/reports.php') ?>" class="hh-chip"><i class="bi bi-flag"></i> <?= plural($stats['open_reports'], 'open complaint') ?></a>
  <span class="hh-chip"><i class="bi bi-cash-stack"></i> <?= rs($stats['earned']) ?> earned</span>
</div>

<!-- Owners waiting for approval -->
<div class="hh-panel mb-3" id="owners">
  <div class="hh-section-title mb-1"><h2>Owners waiting for approval</h2></div>
  <p class="small text-muted">Open the receipt and check the money arrived in our account with the same transaction ID. Approve = the owner can log in and his plan starts.</p>

  <?php if (!$pendingOwners): ?>
    <p class="text-muted mb-0">No owners are waiting. New owner accounts will appear here.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr><th>Owner</th><th>Phone</th><th>Plan</th><th>Payment</th><th>Registered</th><th class="text-end">Decision</th></tr>
        </thead>
        <tbody>
        <?php foreach ($pendingOwners as $o): ?>
          <tr>
            <td><?= e($o['name']) ?><div class="small text-muted"><?= e($o['email']) ?></div></td>
            <td><?= e($o['phone'] ?: '-') ?></td>
            <?php if ($o['payment_id']): ?>
              <td><?= e($o['plan_name']) ?></td>
              <td>
                <span class="fw-semibold"><?= rs($o['amount']) ?></span> &middot; <?= e($methods[$o['method']] ?? $o['method']) ?>
                <div class="small">ID: <code><?= e($o['transaction_id']) ?></code>
                  &middot; <a href="<?= url('admin/receipt.php?id=' . (int)$o['payment_id']) ?>" target="_blank">View receipt</a></div>
              </td>
            <?php else: ?>
              <td colspan="2"><span class="small text-muted">No payment (registered before plans existed)</span></td>
            <?php endif; ?>
            <td class="small"><?= e(date('d M Y', strtotime($o['created_at']))) ?></td>
            <td class="text-end text-nowrap">
              <!-- Each button sends a small POST form with the secret token, so no other website can approve owners -->
              <form method="post" action="<?= url('admin/owner_action.php') ?>" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="owner_id" value="<?= (int)$o['id'] ?>">
                <button name="action" value="approve" class="btn btn-sm btn-primary"><i class="bi bi-check-lg"></i> Approve</button>
              </form>
              <form method="post" action="<?= url('admin/owner_action.php') ?>" class="d-inline" data-reject-reason>
                <?= csrf_field() ?>
                <input type="hidden" name="owner_id" value="<?= (int)$o['id'] ?>">
                <input type="hidden" name="note" value="">
                <button name="action" value="reject" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i> Reject</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="row g-3">
  <!-- Recently registered users -->
  <div class="col-xl-6">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2>Recently registered users</h2><a href="<?= url('admin/users.php?role=student') ?>" class="small">All users</a></div>
      <?php foreach ($recentUsers as $u): ?>
        <div class="hh-list-item">
          <span class="hh-avatar"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
          <div class="flex-grow-1 min-w-0"><div class="fw-semibold"><?= e($u['name']) ?></div><div class="small text-muted text-truncate"><?= e($u['email']) ?></div></div>
          <span class="badge <?= $u['role'] === 'owner' ? 'bg-primary-subtle text-primary-emphasis' : 'bg-info-subtle text-info-emphasis' ?>"><?= e(ucfirst($u['role'])) ?></span>
          <?= $u['status'] !== 'active' ? status_badge($u['status']) : '' ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <!-- Hostel approval requests -->
  <div class="col-xl-6">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2>Hostel approval requests</h2><a href="<?= url('admin/hostels.php?status=pending') ?>" class="small">See all</a></div>
      <?php if (!$hostelQueue): ?><p class="text-muted mb-0">No hostels waiting for verification.</p><?php endif; ?>
      <?php foreach ($hostelQueue as $h): ?>
        <div class="hh-list-item">
          <?php if ($c = cover_photo((int)$h['id'])): ?><img src="<?= photo_url($c) ?>" class="hh-list-thumb" alt=""><?php endif; ?>
          <div class="flex-grow-1 min-w-0"><div class="fw-semibold text-truncate"><?= e($h['name']) ?></div>
            <div class="small text-muted"><?= e($h['area'] . ', ' . $h['city']) ?> &middot; by <?= e($h['owner_name']) ?></div></div>
          <a href="<?= url('admin/hostel_review.php?id=' . (int)$h['id']) ?>" class="btn btn-sm btn-primary">Check</a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <!-- Recent complaints -->
  <div class="col-xl-6">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2>Recent complaints</h2><a href="<?= url('admin/reports.php') ?>" class="small">See all</a></div>
      <?php if (!$complaints): ?><p class="text-muted mb-0">No open complaints.</p><?php endif; ?>
      <?php foreach ($complaints as $r): ?>
        <div class="hh-list-item align-items-start">
          <span class="hh-kpi-icon c-red" style="width: 40px; height: 40px; font-size: 1rem"><i class="bi bi-flag-fill"></i></span>
          <div class="flex-grow-1 min-w-0">
            <div class="fw-semibold"><?= e($r['hostel_name']) ?> <span class="small text-muted fw-normal">&middot; <?= e($reasons[$r['reason']] ?? $r['reason']) ?></span></div>
            <div class="small text-muted text-truncate">by <?= e($r['student_name']) ?><?= $r['details'] ? ': ' . e($r['details']) : '' ?></div>
          </div>
          <small class="text-muted text-nowrap"><?= e(time_ago($r['created_at'])) ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <!-- Platform activity -->
  <div class="col-xl-6">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2>Platform activity</h2><a href="<?= url('admin/analytics.php') ?>" class="small">Reports</a></div>
      <?php foreach ($activity as $a): ?>
        <div class="hh-list-item">
          <span class="hh-kpi-icon <?= e($a['colour']) ?>" style="width: 36px; height: 36px; font-size: .95rem"><i class="bi <?= e($a['icon']) ?>"></i></span>
          <div class="flex-grow-1 small"><?= e($a['text']) ?></div>
          <small class="text-muted text-nowrap"><?= e(time_ago($a['at'])) ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
