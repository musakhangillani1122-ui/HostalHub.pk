<?php
// hostels.php - search and filter verified hostels (open to everyone, no login needed).
// The filters build ONE MySQL query with ? placeholders. Only hostels that students may see are returned
// (approved + owner's plan active + not hidden by reports: see visible_hostel_sql()).
require_once __DIR__ . '/includes/init.php';
website_only();          // owners and the admin use their own panel

// 1. Read the filters from the address bar (GET), with safe defaults
$f = [
    'q'         => trim($_GET['q'] ?? ''),
    'city'      => trim($_GET['city'] ?? ''),
    'uni'       => (int)($_GET['uni'] ?? 0),                // near this university (location search)
    'max_km'    => (float)($_GET['max_km'] ?? 0),           // within this many km of it
    'type'      => $_GET['type'] ?? '',
    'room_type' => $_GET['room_type'] ?? '',
    'rent_min'  => max(0, (int)($_GET['rent_min'] ?? 0)),
    'rent_max'  => max(0, (int)($_GET['rent_max'] ?? 0)),
    'fac'       => array_map('intval', (array)($_GET['fac'] ?? [])),
    'sort'      => $_GET['sort'] ?? 'recommended',
    'free_only' => !isset($_GET['searched']) || isset($_GET['free_only']),   // ticked by default
];
$sorts = ['recommended' => 'Recommended', 'rent_asc' => 'Rent: low to high', 'rent_desc' => 'Rent: high to low',
          'rating' => 'Best rated', 'distance' => 'Nearest to university', 'newest' => 'Newest'];
if (!isset($sorts[$f['sort']])) $f['sort'] = 'recommended';
// Searching near a university? Then "nearest first" is the natural order.
if ($f['uni'] && !isset($_GET['sort'])) $f['sort'] = 'distance';

// 2. Build the WHERE part. Every value goes in $params, never inside the SQL text (no SQL injection).
$where  = [visible_hostel_sql()];
$params = [];
if ($f['q'] !== '')    { $where[] = '(h.name LIKE ? OR h.area LIKE ?)'; $params[] = '%' . $f['q'] . '%'; $params[] = '%' . $f['q'] . '%'; }
if ($f['city'] !== '') { $where[] = 'h.city = ?';  $params[] = $f['city']; }
if ($f['uni'])          { $where[] = 'h.university_id = ?'; $params[] = $f['uni']; }
if ($f['max_km'] > 0)   { $where[] = 'h.distance_km <= ?';  $params[] = $f['max_km']; }
if (in_array($f['type'], ['boys', 'girls'], true))     { $where[] = 'h.type = ?';      $params[] = $f['type']; }
if (isset(room_sizes()[(int)$f['room_type']]))         { $where[] = 'r.seats_per_room = ?'; $params[] = (int)$f['room_type']; }
if ($f['rent_min'] > 0) { $where[] = 'r.rent >= ?'; $params[] = $f['rent_min']; }
if ($f['rent_max'] > 0) { $where[] = 'r.rent <= ?'; $params[] = $f['rent_max']; }
foreach ($f['fac'] as $fid) {           // the hostel must have EVERY ticked facility
    $where[]  = 'EXISTS (SELECT 1 FROM hostel_facilities hf WHERE hf.hostel_id = h.id AND hf.facility_id = ?)';
    $params[] = $fid;
}

// 3. Sorting. "Recommended" puts Premium-plan hostels first; the other sorts are fair for everyone.
$orderBy = [
    'recommended' => 'top_placement DESC, avg_rating DESC, h.verified_at DESC',
    'rent_asc'    => 'min_rent ASC',
    'rent_desc'   => 'min_rent DESC',
    'rating'      => 'avg_rating DESC, review_count DESC',
    'distance'    => 'h.distance_km ASC',
    'newest'      => 'h.verified_at DESC',
][$f['sort']];

$sql = "SELECT h.id, h.owner_id, h.name, h.city, h.area, h.type, h.distance_km, h.verified_at, un.short_name AS uni_short,
               h.meals, h.bills_included, h.security_deposit, h.latitude, h.longitude,
               GROUP_CONCAT(DISTINCT CASE WHEN r.seats_per_room = 1 THEN 'Single' ELSE CONCAT(r.seats_per_room, '-seater') END
                            ORDER BY r.seats_per_room SEPARATOR ', ') AS room_sizes,
               MIN(r.rent)            AS min_rent,
               SUM(r.available_seats) AS free_seats,
               (SELECT ROUND(AVG(v.rating), 1) FROM reviews v WHERE v.hostel_id = h.id) AS avg_rating,
               (SELECT COUNT(*) FROM reviews v WHERE v.hostel_id = h.id)                AS review_count,
               (SELECT MAX(p.top_placement) FROM subscriptions s JOIN plans p ON p.id = s.plan_id
                 WHERE s.owner_id = h.owner_id AND s.start_date <= CURDATE() AND s.end_date >= CURDATE()) AS top_placement
          FROM hostels h
          JOIN users u ON u.id = h.owner_id
          JOIN rooms r ON r.hostel_id = h.id
          LEFT JOIN universities un ON un.id = h.university_id
         WHERE " . implode(' AND ', $where) . "
         GROUP BY h.id, h.owner_id, h.name, h.city, h.area, h.type, h.distance_km, h.verified_at, un.short_name,
                  h.meals, h.bills_included, h.security_deposit, h.latitude, h.longitude
         " . ($f['free_only'] ? 'HAVING free_seats > 0' : '') . "
         ORDER BY $orderBy
         LIMIT 60";
$hostels = db_all($sql, $params);

// Lists for the filter boxes
$cities     = array_column(db_all("SELECT DISTINCT h.city FROM hostels h JOIN users u ON u.id = h.owner_id
                                    WHERE " . visible_hostel_sql() . " ORDER BY h.city"), 'city');
$facilities   = all_facilities();
$universities = all_universities();
$compare      = $_SESSION['compare'] ?? [];
$user       = current_user();
$saved      = ($user && $user['role'] === 'student')
            ? array_column(db_all('SELECT hostel_id FROM shortlist WHERE student_id = ?', [$user['id']]), 'hostel_id') : [];

// Pins for "Show on map": only hostels the owner has pinned
$mapPoints = [];
foreach ($hostels as $h) {
    if ($h['latitude'] === null) continue;
    $mapPoints[] = ['lat' => (float)$h['latitude'], 'lng' => (float)$h['longitude'], 'name' => $h['name'],
                    'url' => url('hostel.php?id=' . (int)$h['id']), 'rent' => rs($h['min_rent']), 'free' => (int)$h['free_seats']];
}
$use_map = (bool)$mapPoints;

$page_title   = 'Find hostels';
$page_scripts = ['assets/js/live-filter.js'];
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
  <div>
    <h1 class="h4 mb-1">Find a verified hostel</h1>
    <p class="text-muted mb-0">Every hostel here was checked by our admin. Results update as you change the filters.</p>
  </div>
  <?php if ($compare): ?>
    <a href="<?= url('compare.php') ?>" class="btn btn-primary mt-2 mt-md-0"><i class="bi bi-layout-three-columns"></i> Compare (<?= count($compare) ?>)</a>
  <?php endif; ?>
</div>

<div class="row g-4">
  <!-- Filters -->
  <div class="col-lg-3">
    <!-- On phones the filters fold away behind this button (Bootstrap "collapse") -->
    <button class="btn btn-outline-primary w-100 d-lg-none mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#searchForm">
      <i class="bi bi-funnel"></i> Filters
    </button>
    <form id="searchForm" method="get" class="hh-panel hh-filters collapse d-lg-block">
      <input type="hidden" name="searched" value="1">
      <div class="mb-3">
        <label class="form-label" for="q">Name or area</label>
        <input type="search" id="q" name="q" class="form-control" value="<?= e($f['q']) ?>" placeholder="e.g. University Town">
      </div>
      <div class="mb-3">
        <label class="form-label" for="uni"><i class="bi bi-mortarboard"></i> Near university</label>
        <select id="uni" name="uni" class="form-select">
          <option value="">Any university</option>
          <?php foreach ($universities as $uni): ?>
            <option value="<?= (int)$uni['id'] ?>" <?= $f['uni'] === (int)$uni['id'] ? 'selected' : '' ?>><?= e($uni['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label" for="max_km">Within</label>
        <select id="max_km" name="max_km" class="form-select">
          <option value="">Any distance</option>
          <?php foreach ([1, 2, 3, 5, 10] as $km): ?>
            <option value="<?= $km ?>" <?= (float)$f['max_km'] === (float)$km ? 'selected' : '' ?>><?= $km ?> km</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label" for="city">City</label>
        <select id="city" name="city" class="form-select">
          <option value="">All cities</option>
          <?php foreach ($cities as $c): ?>
            <option <?= $f['city'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Hostel for</label>
        <select name="type" class="form-select">
          <option value="">Boys and girls</option>
          <option value="boys"  <?= $f['type'] === 'boys' ? 'selected' : '' ?>>Boys</option>
          <option value="girls" <?= $f['type'] === 'girls' ? 'selected' : '' ?>>Girls</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Monthly rent (Rs)</label>
        <div class="input-group">
          <input type="number" name="rent_min" class="form-control" min="0" step="500" placeholder="Min" value="<?= $f['rent_min'] ?: '' ?>">
          <input type="number" name="rent_max" class="form-control" min="0" step="500" placeholder="Max" value="<?= $f['rent_max'] ?: '' ?>">
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label d-block">Must have</label>
        <?php foreach ($facilities as $fac): ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="fac[]" id="f<?= (int)$fac['id'] ?>" value="<?= (int)$fac['id'] ?>" <?= in_array((int)$fac['id'], $f['fac'], true) ? 'checked' : '' ?>>
            <label class="form-check-label small" for="f<?= (int)$fac['id'] ?>"><?= e($fac['name']) ?></label>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="form-check form-switch mb-3">
        <input class="form-check-input" type="checkbox" role="switch" name="free_only" id="free_only" <?= $f['free_only'] ? 'checked' : '' ?>>
        <label class="form-check-label" for="free_only">Only hostels with free seats</label>
      </div>
      <button class="btn btn-primary w-100">Search</button>
      <a href="<?= url('hostels.php') ?>" class="btn btn-link w-100 btn-sm">Clear filters</a>
    </form>
  </div>

  <!-- Results -->
  <div class="col-lg-9">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <div class="d-flex align-items-center gap-2">
        <span class="text-muted small"><?= count($hostels) ?> hostel(s) found</span>
        <?php if ($mapPoints): ?>
          <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#resultsMap" aria-expanded="false" aria-controls="resultsMap">
            <i class="bi bi-map"></i> Show on map</button>
        <?php endif; ?>
      </div>
      <select name="sort" form="searchForm" class="form-select form-select-sm w-auto" aria-label="Sort">
        <?php foreach ($sorts as $key => $label): ?>
          <option value="<?= e($key) ?>" <?= $f['sort'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Room type: the student chooses the room he wants (Single, 2-seater, 3-seater ...) -->
    <div class="hh-panel py-2 px-3 mb-3 d-flex flex-wrap align-items-center gap-2">
      <span class="fw-semibold me-1"><i class="bi bi-door-open"></i> Room type:</span>
      <input type="radio" class="btn-check" name="room_type" id="rtAny" value="" form="searchForm" <?= isset(room_sizes()[(int)$f['room_type']]) ? '' : 'checked' ?>>
      <label class="btn btn-sm btn-outline-primary rounded-pill" for="rtAny">Any</label>
      <?php foreach (room_sizes() as $n => $label): ?>
        <input type="radio" class="btn-check" name="room_type" id="rt<?= $n ?>" value="<?= $n ?>" form="searchForm" <?= (int)$f['room_type'] === $n ? 'checked' : '' ?>>
        <label class="btn btn-sm btn-outline-primary rounded-pill" for="rt<?= $n ?>"><?= e(room_short_label($n)) ?></label>
      <?php endforeach; ?>
    </div>

    <?php if ($mapPoints): ?>
      <!-- All results on one map (opens with "Show on map") -->
      <div class="collapse mb-3" id="resultsMap">
        <div class="hh-panel p-2">
          <div class="hh-map hh-map-tall" data-map-list data-points="<?= e(json_encode($mapPoints)) ?>"></div>
          <div class="small text-muted px-2 pt-2"><i class="bi bi-hand-index"></i> Click a pin to see the rent and free seats. A pin with &times; is full.</div>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!$hostels): ?>
      <div class="hh-panel text-center text-muted py-5">
        <i class="bi bi-search fs-2 d-block mb-2"></i>
        No hostels match these filters. Try a higher rent or fewer facilities.
      </div>
    <?php endif; ?>

    <div class="row g-3">
      <?php foreach ($hostels as $h):
        $cover = cover_photo((int)$h['id']);
        $facs  = array_column(hostel_facilities((int)$h['id']), 'name'); ?>
        <div class="col-md-6 col-xl-4">
          <div class="hh-card h-100" data-tilt>
            <a href="<?= url('hostel.php?id=' . (int)$h['id']) ?>" class="hh-card-img">
              <?php if ($cover): ?><img src="<?= photo_url($cover) ?>" alt="<?= e($h['name']) ?>" loading="lazy"><?php endif; ?>
              <span class="badge bg-success hh-verified"><i class="bi bi-patch-check-fill"></i> Verified</span>
              <?php if ($h['top_placement'] && $f['sort'] === 'recommended'): ?><span class="badge bg-warning text-dark hh-top">Top hostel</span><?php endif; ?>
            </a>
            <div class="p-3">
              <div class="d-flex justify-content-between">
                <a href="<?= url('hostel.php?id=' . (int)$h['id']) ?>" class="fw-semibold text-reset text-decoration-none"><?= e($h['name']) ?></a>
                <span class="badge <?= $h['type'] === 'girls' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-primary-subtle text-primary-emphasis' ?>"><?= e(ucfirst($h['type'])) ?></span>
              </div>
              <div class="small text-muted"><i class="bi bi-geo-alt"></i> <?= e($h['area'] . ', ' . $h['city']) ?></div>
              <div class="small"><i class="bi bi-mortarboard text-muted"></i> <?= distance_text($h['distance_km'], $h['uni_short']) ?></div>
              <div class="small mt-1">
                <?php if ($h['review_count']): ?><?= stars((float)$h['avg_rating']) ?> <?= e($h['avg_rating']) ?> (<?= (int)$h['review_count'] ?>)
                <?php else: ?><span class="text-muted">No reviews yet</span><?php endif; ?>
              </div>
              <!-- Key facts in one line -->
              <div class="hh-card-facts small mt-2">
                <span title="Meals"><i class="bi bi-egg-fried"></i> <?= $h['meals'] === 'included' ? 'Meals included' : ($h['meals'] === 'paid' ? 'Mess (paid)' : 'No mess') ?></span>
                <span title="Bills"><i class="bi bi-lightning-charge"></i> <?= $h['bills_included'] ? 'Bills included' : 'Bills extra' ?></span>
                <span title="Room sizes"><i class="bi bi-door-open"></i> <?= e($h['room_sizes']) ?></span>
              </div>
              <div class="my-2 small">
                <?php foreach (array_slice($facs, 0, 4) as $fname): ?><span class="hh-chip"><?= e($fname) ?></span><?php endforeach; ?>
                <?php if (count($facs) > 4): ?><span class="hh-chip">+<?= count($facs) - 4 ?></span><?php endif; ?>
              </div>
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-1">
                <div class="text-nowrap"><span class="text-muted small">from</span> <strong><?= rs($h['min_rent']) ?></strong><span class="text-muted small">/month</span></div>
                <?= (int)$h['free_seats'] > 0
                    ? '<span class="badge bg-success-subtle text-success-emphasis">' . (int)$h['free_seats'] . ' seats free</span>'
                    : '<span class="badge bg-danger">Full</span>' ?>
              </div>
              <div class="d-flex gap-2 mt-3">
                <a href="<?= url('hostel.php?id=' . (int)$h['id'] . ($f['room_type'] !== '' && isset(room_sizes()[(int)$f['room_type']]) ? '&size=' . (int)$f['room_type'] : '')) ?>#rooms" class="btn btn-sm btn-primary flex-grow-1">View &amp; book</a>
                <?php require __DIR__ . '/includes/hostel_buttons.php'; ?>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
