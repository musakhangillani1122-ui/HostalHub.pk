<?php
// admin/analytics.php - "Reports" in the sidebar: platform numbers for the last 6 months, drawn as simple bar charts (CSS only).
require_once __DIR__ . '/../includes/init.php';

require_role('admin');

// The last 6 months, oldest first: ['2026-07' => 'Jul', ...]
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $t = strtotime("first day of -$i month");
    $months[date('Y-m', $t)] = date('M', $t);
}
$since = array_key_first($months) . '-01';

// One query per chart: count (or sum) grouped by month
function by_month(string $sql, string $since, array $months): array {
    $rows = array_column(db_all($sql, [$since]), 'n', 'm');
    $out  = [];
    foreach ($months as $key => $label) $out[$label] = (int)($rows[$key] ?? 0);
    return $out;
}
$charts = [
    ['Booking requests',     'c-amber', '', by_month("SELECT DATE_FORMAT(request_date, '%Y-%m') AS m, COUNT(*) AS n FROM bookings WHERE request_date >= ? GROUP BY m", $since, $months)],
    ['New students',         'c-blue',  '', by_month("SELECT DATE_FORMAT(created_at, '%Y-%m') AS m, COUNT(*) AS n FROM users WHERE role = 'student' AND created_at >= ? GROUP BY m", $since, $months)],
    ['New hostel owners',    'c-purple','', by_month("SELECT DATE_FORMAT(created_at, '%Y-%m') AS m, COUNT(*) AS n FROM users WHERE role = 'owner' AND created_at >= ? GROUP BY m", $since, $months)],
    ['Earnings (approved payments)', 'c-teal', 'Rs ', by_month("SELECT DATE_FORMAT(COALESCE(decided_at, created_at), '%Y-%m') AS m, SUM(amount) AS n FROM payments WHERE status = 'approved' AND COALESCE(decided_at, created_at) >= ? GROUP BY m", $since, $months)],
];

// Totals
$bookingStats = array_column(db_all('SELECT status, COUNT(*) AS n FROM bookings GROUP BY status'), 'n', 'status');
$bookingTotal = array_sum($bookingStats);
$approvedRate = $bookingTotal ? round(($bookingStats['approved'] ?? 0) * 100 / $bookingTotal) : 0;
$seats        = db_one("SELECT COALESCE(SUM(r.total_seats), 0) AS total, COALESCE(SUM(r.available_seats), 0) AS free
                          FROM rooms r JOIN hostels h ON h.id = r.hostel_id WHERE h.status = 'approved'");
$byCity = db_all("SELECT un.city, COUNT(DISTINCT h.id) AS hostels, COUNT(DISTINCT un.id) AS unis
                    FROM universities un LEFT JOIN hostels h ON h.university_id = un.id AND h.status = 'approved'
                   GROUP BY un.city ORDER BY hostels DESC, un.city");
$byUni  = db_all("SELECT un.short_name, un.city, COUNT(h.id) AS n FROM universities un
                    LEFT JOIN hostels h ON h.university_id = un.id AND h.status = 'approved'
                   GROUP BY un.id HAVING n > 0 ORDER BY n DESC LIMIT 8");
$plans  = db_all("SELECT p.name, p.price, COUNT(DISTINCT s.owner_id) AS n FROM plans p
                    LEFT JOIN subscriptions s ON s.plan_id = p.id AND s.start_date <= CURDATE() AND s.end_date >= CURDATE() AND s.end_date >= s.start_date
                   GROUP BY p.id ORDER BY p.price");
$monthlyIncome = array_sum(array_map(fn($p) => $p['price'] * $p['n'], $plans));
$topHostels = db_all("SELECT h.id, h.name, h.city, COUNT(b.id) AS n FROM hostels h
                        JOIN rooms r ON r.hostel_id = h.id JOIN bookings b ON b.room_id = r.id
                       GROUP BY h.id ORDER BY n DESC LIMIT 5");

$page_title = 'Reports';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h4 mb-1">Reports</h1>
<p class="text-muted">How <?= e(APP_NAME) ?> is doing over the last 6 months (<?= e(reset($months)) ?> to <?= e(end($months)) ?>).</p>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><div class="hh-kpi"><span class="hh-kpi-icon c-amber"><i class="bi bi-journal-text"></i></span>
    <div><div class="hh-kpi-num"><?= (int)$bookingTotal ?></div><div class="hh-kpi-label">Booking requests (all time)</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="hh-kpi"><span class="hh-kpi-icon c-teal"><i class="bi bi-check2-circle"></i></span>
    <div><div class="hh-kpi-num"><?= $approvedRate ?>%</div><div class="hh-kpi-label">Requests approved</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="hh-kpi"><span class="hh-kpi-icon c-blue"><i class="bi bi-door-open"></i></span>
    <div><div class="hh-kpi-num"><?= $seats['total'] ? round(($seats['total'] - $seats['free']) * 100 / $seats['total']) : 0 ?>%</div><div class="hh-kpi-label">Seats filled (<?= (int)$seats['free'] ?> free)</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="hh-kpi"><span class="hh-kpi-icon c-purple"><i class="bi bi-cash-coin"></i></span>
    <div><div class="hh-kpi-num"><?= rs($monthlyIncome) ?></div><div class="hh-kpi-label">Monthly plan income now</div></div></div></div>
</div>

<!-- Monthly bar charts -->
<div class="row g-3 mb-3">
  <?php foreach ($charts as [$title, $colour, $prefix, $data]): $max = max($data) ?: 1; ?>
    <div class="col-md-6">
      <div class="hh-panel h-100">
        <div class="hh-section-title"><h2><?= e($title) ?></h2><span class="small text-muted">Total: <?= $prefix ? rs(array_sum($data)) : array_sum($data) ?></span></div>
        <div class="hh-chart" role="img" aria-label="<?= e($title) ?> per month">
          <?php foreach ($data as $label => $n): ?>
            <div class="hh-chart-col">
              <span class="hh-chart-val"><?= $n ? ($prefix ? number_format($n / 1000, $n % 1000 ? 1 : 0) . 'k' : $n) : '' ?></span>
              <div class="hh-chart-bar <?= $colour ?>" style="height: <?= max(2, round($n * 85 / $max)) ?>%"></div>
              <span class="hh-chart-label"><?= e($label) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2>Verified hostels by city</h2></div>
      <?php $max = max(array_column($byCity, 'hostels') ?: [1]) ?: 1; foreach ($byCity as $c): ?>
        <div class="d-flex justify-content-between small"><span><?= e($c['city']) ?> <span class="text-muted">(<?= (int)$c['unis'] ?> universities)</span></span><strong><?= (int)$c['hostels'] ?></strong></div>
        <div class="hh-bar mb-2"><div style="width: <?= round($c['hostels'] * 100 / $max) ?>%"></div></div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2>Hostels near each university</h2></div>
      <?php if (!$byUni): ?><p class="small text-muted mb-0">None yet.</p><?php endif; ?>
      <?php $max = max(array_column($byUni, 'n') ?: [1]) ?: 1; foreach ($byUni as $u): ?>
        <div class="d-flex justify-content-between small"><span><?= e($u['short_name']) ?> <span class="text-muted"><?= e($u['city']) ?></span></span><strong><?= (int)$u['n'] ?></strong></div>
        <div class="hh-bar mb-2"><div style="width: <?= round($u['n'] * 100 / $max) ?>%"></div></div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2>Owners on each plan</h2></div>
      <?php foreach ($plans as $p): ?>
        <div class="d-flex justify-content-between small mb-2"><span><?= e($p['name']) ?> <span class="text-muted">(<?= rs($p['price']) ?>/month)</span></span><strong><?= (int)$p['n'] ?></strong></div>
      <?php endforeach; ?>
      <div class="hh-section-title mt-3"><h2>Most requested hostels</h2></div>
      <?php if (!$topHostels): ?><p class="small text-muted mb-0">No bookings yet.</p><?php endif; ?>
      <?php foreach ($topHostels as $i => $h): ?>
        <div class="d-flex justify-content-between small mb-1"><span><?= $i + 1 ?>. <?= e($h['name']) ?> <span class="text-muted"><?= e($h['city']) ?></span></span><strong><?= (int)$h['n'] ?></strong></div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
