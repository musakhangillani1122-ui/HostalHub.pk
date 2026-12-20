<?php
// admin/payments.php - every payment from owners, the money earned, and the payments waiting to be checked.
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');

// Which payments to show: ?status=pending (default), approved, rejected or all
$filters = ['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'];
$status  = $_GET['status'] ?? 'pending';
if (!isset($filters[$status])) $status = 'pending';

// 1. Money numbers (only approved payments count as earnings)
$earnedTotal = db_val("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'approved'");
$earnedMonth = db_val("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'approved'
                        AND YEAR(decided_at) = YEAR(CURDATE()) AND MONTH(decided_at) = MONTH(CURDATE())");
$waiting     = db_val("SELECT COUNT(*) FROM payments WHERE status = 'pending'");
$activePlans = db_val("SELECT COUNT(DISTINCT owner_id) FROM subscriptions
                        WHERE start_date <= CURDATE() AND end_date >= CURDATE() AND end_date >= start_date");

// 2. The list. The WHERE part is added only when a status is chosen.
$sql = "SELECT pay.*, u.name AS owner_name, u.email AS owner_email, p.name AS plan_name
          FROM payments pay
          JOIN users u ON u.id = pay.owner_id
          JOIN plans p ON p.id = pay.plan_id";
$params = [];
if ($status !== 'all') {
    $sql .= ' WHERE pay.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY pay.created_at DESC, pay.id DESC';
$payments = db_all($sql, $params);

$methods = payment_methods();

$page_title   = 'Payments';
$page_scripts = ['assets/js/reject-reason.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">Payments</h1>
    <p class="text-muted mb-0">Owners pay to list hostels. Check each payment against the account before approving it.</p>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="hh-stat">
    <div class="hh-stat-num"><?= rs($earnedTotal) ?></div><div class="hh-stat-label">Total earned</div>
  </div></div>
  <div class="col-6 col-lg-3"><div class="hh-stat">
    <div class="hh-stat-num"><?= rs($earnedMonth) ?></div><div class="hh-stat-label">Earned this month</div>
  </div></div>
  <div class="col-6 col-lg-3"><div class="hh-stat">
    <div class="hh-stat-num"><?= (int)$activePlans ?></div><div class="hh-stat-label">Owners with an active plan</div>
  </div></div>
  <div class="col-6 col-lg-3"><div class="hh-stat <?= $waiting ? 'hh-stat-alert' : '' ?>">
    <div class="hh-stat-num"><?= (int)$waiting ?></div><div class="hh-stat-label">Payments to check</div>
  </div></div>
</div>

<div class="hh-panel">
  <!-- Filter tabs -->
  <ul class="nav nav-pills mb-3">
    <?php foreach ($filters as $key => $label): ?>
      <li class="nav-item">
        <a class="nav-link <?= $key === $status ? 'active' : '' ?>" href="<?= url('admin/payments.php?status=' . $key) ?>"><?= e($label) ?></a>
      </li>
    <?php endforeach; ?>
  </ul>

  <?php if (!$payments): ?>
    <p class="text-muted mb-0">No payments here.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr><th>Date</th><th>Owner</th><th>For</th><th>Amount</th><th>Paid with</th><th>Transaction ID</th><th>Status</th><th class="text-end">Check</th></tr>
        </thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td class="small"><?= e(date('d M Y', strtotime($p['created_at']))) ?></td>
            <td><?= e($p['owner_name']) ?><div class="small text-muted"><?= e($p['owner_email']) ?></div></td>
            <td class="small">
              <?= e($p['plan_name']) ?>, <?= (int)$p['months'] ?> month(s)
              <div class="text-muted"><?= $p['purpose'] === 'registration' ? 'New owner (incl. verification fee)' : 'Renewal / change' ?></div>
            </td>
            <td class="fw-semibold text-nowrap"><?= rs($p['amount']) ?></td>
            <td><?= e($methods[$p['method']] ?? $p['method']) ?></td>
            <td><code><?= e($p['transaction_id']) ?></code></td>
            <td>
              <?= status_badge($p['status']) ?>
              <?php if ($p['status'] === 'rejected' && $p['admin_note']): ?>
                <div class="small text-muted"><?= e($p['admin_note']) ?></div>
              <?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <a href="<?= url('admin/receipt.php?id=' . (int)$p['id']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-receipt"></i> Receipt
              </a>
              <?php if ($p['status'] === 'pending'): ?>
                <form method="post" action="<?= url('admin/payment_action.php') ?>" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                  <input type="hidden" name="back" value="admin/payments.php">
                  <button name="action" value="approve" class="btn btn-sm btn-primary"><i class="bi bi-check-lg"></i> Approve</button>
                </form>
                <form method="post" action="<?= url('admin/payment_action.php') ?>" class="d-inline" data-reject-reason>
                  <?= csrf_field() ?>
                  <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                  <input type="hidden" name="back" value="admin/payments.php">
                  <input type="hidden" name="note" value="">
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
