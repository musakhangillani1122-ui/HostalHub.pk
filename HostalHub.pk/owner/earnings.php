<?php
// owner/earnings.php - expected monthly rent from the seats that are filled, and what the owner paid HostelHub.pk.
// Rent is paid by students directly to the owner, so this is an estimate: occupied seats x rent per seat.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('owner');

// Every room size of every hostel, with how many seats are taken
$rooms = db_all('SELECT r.*, h.name AS hostel_name, (r.total_seats - r.available_seats) AS taken
                   FROM rooms r JOIN hostels h ON h.id = r.hostel_id
                  WHERE h.owner_id = ? ORDER BY h.name, r.seats_per_room', [$user['id']]);

$byHostel = [];
$expected = $possible = 0;
foreach ($rooms as $r) {
    $now  = $r['taken'] * $r['rent'];
    $full = $r['total_seats'] * $r['rent'];
    $expected += $now;
    $possible += $full;
    $byHostel[$r['hostel_name']]['rooms'][] = $r + ['now' => $now, 'full' => $full];
    $byHostel[$r['hostel_name']]['now']  = ($byHostel[$r['hostel_name']]['now'] ?? 0) + $now;
    $byHostel[$r['hostel_name']]['full'] = ($byHostel[$r['hostel_name']]['full'] ?? 0) + $full;
}
$newThisMonth = (int)db_val("SELECT COUNT(*) FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN hostels h ON h.id = r.hostel_id
                              WHERE h.owner_id = ? AND b.status = 'approved'
                                AND YEAR(b.request_date) = YEAR(CURDATE()) AND MONTH(b.request_date) = MONTH(CURDATE())", [$user['id']]);
$paid = db_all("SELECT pay.*, p.name AS plan_name FROM payments pay JOIN plans p ON p.id = pay.plan_id
                 WHERE pay.owner_id = ? ORDER BY pay.created_at DESC LIMIT 6", [$user['id']]);
$paidTotal = (int)db_val("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE owner_id = ? AND status = 'approved'", [$user['id']]);

$page_title = 'Earnings';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h4 mb-1">Earnings</h1>
<p class="text-muted"><i class="bi bi-info-circle"></i> Students pay rent to you directly, not through <?= e(APP_NAME) ?>. These numbers are an estimate: <strong>occupied seats &times; rent per seat</strong>.</p>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><div class="hh-kpi"><span class="hh-kpi-icon c-teal"><i class="bi bi-cash-stack"></i></span>
    <div><div class="hh-kpi-num"><?= rs($expected) ?></div><div class="hh-kpi-label">Expected rent this month</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="hh-kpi"><span class="hh-kpi-icon c-blue"><i class="bi bi-graph-up-arrow"></i></span>
    <div><div class="hh-kpi-num"><?= rs($possible) ?></div><div class="hh-kpi-label">If every seat is full</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="hh-kpi"><span class="hh-kpi-icon c-purple"><i class="bi bi-percent"></i></span>
    <div><div class="hh-kpi-num"><?= $possible ? round($expected * 100 / $possible) : 0 ?>%</div><div class="hh-kpi-label">Hostel full</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="hh-kpi"><span class="hh-kpi-icon c-amber"><i class="bi bi-person-plus"></i></span>
    <div><div class="hh-kpi-num"><?= $newThisMonth ?></div><div class="hh-kpi-label">Online bookings approved this month</div></div></div></div>
</div>

<div class="row g-3">
  <div class="col-xl-8">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2>Rent by hostel and room size</h2></div>
      <?php if (!$byHostel): ?><p class="text-muted mb-0">Add rooms to your hostels to see expected rent.</p><?php endif; ?>
      <?php foreach ($byHostel as $name => $h): ?>
        <div class="mb-4">
          <div class="d-flex justify-content-between fw-semibold"><span><?= e($name) ?></span><span><?= rs($h['now']) ?> <span class="text-muted fw-normal small">/ <?= rs($h['full']) ?></span></span></div>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 mt-2">
              <thead class="small text-muted"><tr><th>Room size</th><th class="text-end">Rent per seat</th><th class="text-end">Seats taken</th><th class="text-end">Expected</th></tr></thead>
              <tbody>
              <?php foreach ($h['rooms'] as $r): ?>
                <tr><td><?= e($r['room_type']) ?> <span class="text-muted small">&times; <?= (int)$r['room_count'] ?></span></td>
                    <td class="text-end"><?= rs($r['rent']) ?></td>
                    <td class="text-end"><?= (int)$r['taken'] ?> / <?= (int)$r['total_seats'] ?></td>
                    <td class="text-end fw-semibold"><?= rs($r['now']) ?></td></tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="col-xl-4">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2>Paid to <?= e(APP_NAME) ?></h2><a href="<?= url('owner/plan.php') ?>" class="small">My plan</a></div>
      <p class="small text-muted">Total approved: <strong><?= rs($paidTotal) ?></strong></p>
      <?php if (!$paid): ?><p class="text-muted mb-0 small">No payments yet.</p><?php endif; ?>
      <?php foreach ($paid as $p): ?>
        <div class="hh-list-item">
          <div class="flex-grow-1"><div class="fw-semibold"><?= rs($p['amount']) ?></div>
            <div class="small text-muted"><?= e($p['plan_name']) ?> &middot; <?= e(date('d M Y', strtotime($p['created_at']))) ?></div></div>
          <?= status_badge($p['status']) ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
