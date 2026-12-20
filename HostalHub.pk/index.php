<?php
// index.php - the public home page. Kept simple, in 5 parts:
//   1. Search (city, university, room type, budget)   2. How it works (3 steps)
//   3. Why HostelHub.pk (3 short points)   4. Popular cities   5. For hostel owners
// Login and Create account are in the top menu only.
require_once __DIR__ . '/includes/init.php';

// Cities with their universities and how many verified hostels each has
$cityRows = db_all("SELECT un.city, un.id, un.name, un.short_name,
                           (SELECT COUNT(*) FROM hostels h JOIN users u ON u.id = h.owner_id
                             WHERE h.university_id = un.id AND " . visible_hostel_sql() . ") AS hostels
                      FROM universities un ORDER BY un.city, un.name");
$cities = [];
foreach ($cityRows as $row) {
    $cities[$row['city']]['unis'][] = $row;
    $cities[$row['city']]['hostels'] = ($cities[$row['city']]['hostels'] ?? 0) + (int)$row['hostels'];
}
uasort($cities, fn($a, $b) => $b['hostels'] <=> $a['hostels']);
$cheapestPlan = min(array_column(all_plans(), 'price'));

$layout     = 'website';
$page_title = 'Find your perfect student accommodation';
require __DIR__ . '/includes/header.php';
?>

<!-- 1. SEARCH -->
<section class="hh-hero hh-hero-simple mb-5">
  <div class="row align-items-center g-4">
    <div class="col-lg-8">
      <h1 class="display-5 fw-bold mb-3">Find Your Perfect Student Accommodation</h1>
      <p class="lead opacity-75 mb-0">Verified hostels near your university. Choose your city, university, room type and budget.</p>
    </div>
    <div class="col-lg-4 d-none d-lg-block text-center">
      <img src="<?= url('assets/img/hostel-3d.svg') ?>" alt="" class="hh-hero-img">
    </div>
  </div>

  <form action="<?= url('hostels.php') ?>" method="get" class="hh-hero-search hh-hero-search-grid5 mt-4">
    <input type="hidden" name="searched" value="1">
    <label class="hh-search-field">
      <span class="hh-search-label">City</span>
      <select name="city" class="form-select">
        <option value="">Any city</option>
        <?php foreach (array_keys($cities) as $c): ?><option><?= e($c) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="hh-search-field">
      <span class="hh-search-label">University</span>
      <select name="uni" class="form-select">
        <option value="">Any university</option>
        <?php foreach ($cities as $c => $info): ?>
          <optgroup label="<?= e($c) ?>">
            <?php foreach ($info['unis'] as $un): ?><option value="<?= (int)$un['id'] ?>"><?= e($un['name']) ?></option><?php endforeach; ?>
          </optgroup>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="hh-search-field">
      <span class="hh-search-label">Room type</span>
      <select name="room_type" class="form-select">
        <option value="">Any room</option>
        <?php foreach (room_sizes() as $n => $label): ?><option value="<?= $n ?>"><?= e($label) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="hh-search-field">
      <span class="hh-search-label">Budget per month</span>
      <select name="rent_max" class="form-select">
        <option value="">Any budget</option>
        <?php foreach ([8000, 10000, 12000, 15000, 20000] as $b): ?><option value="<?= $b ?>">Up to <?= rs($b) ?></option><?php endforeach; ?>
      </select>
    </label>
    <button class="btn btn-primary btn-lg"><i class="bi bi-search"></i> Search</button>
  </form>
</section>

<!-- 2. HOW IT WORKS -->
<section class="mb-5">
  <h2 class="h4 mb-3 text-center">How it works</h2>
  <div class="row g-3">
    <?php foreach ([
        ['bi-search', 'Search', 'Choose your city, university, room type (single, 2-seater, 3-seater ...) and budget.'],
        ['bi-layout-three-columns', 'Compare', 'See photos, rent, free seats, facilities and the map. Compare up to 3 hostels.'],
        ['bi-send-check', 'Book', 'Send a booking request. The owner answers and you track it in your dashboard.'],
    ] as $i => [$icon, $title, $text]): ?>
      <div class="col-md-4">
        <div class="hh-panel h-100 text-center">
          <span class="hh-step-big"><?= $i + 1 ?></span>
          <span class="hh-icon3d mb-2"><i class="bi <?= $icon ?>"></i></span>
          <h3 class="h5 fw-bold"><?= e($title) ?></h3>
          <p class="text-muted mb-0"><?= e($text) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- 3. WHY HOSTELHUB.PK -->
<section class="mb-5">
  <h2 class="h4 mb-3 text-center">Why HostelHub.pk?</h2>
  <div class="row g-3">
    <?php foreach ([
        ['bi-patch-check', 'Verified hostels', 'Our admin checks every hostel before students can see it: real photos, the address, the phone number and the owner.'],
        ['bi-layout-three-columns', 'Easy comparison', 'Rent, room types, free seats, facilities and distance from your university, side by side. No visits needed to compare.'],
        ['bi-shield-check', 'Safe booking requests', 'Send a request from the website and follow it in your dashboard. A seat is never given to two students.'],
    ] as [$icon, $title, $text]): ?>
      <div class="col-md-4">
        <div class="hh-why h-100">
          <i class="bi <?= $icon ?>"></i>
          <div>
            <h3 class="h6 fw-bold mb-1"><?= e($title) ?></h3>
            <p class="small text-muted mb-0"><?= e($text) ?></p>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- 4. POPULAR CITIES -->
<section class="mb-5">
  <h2 class="h4 mb-3">Popular cities</h2>
  <div class="row g-3">
    <?php foreach ($cities as $c => $info): ?>
      <div class="col-md-4">
        <a href="<?= url('hostels.php?searched=1&city=' . urlencode($c)) ?>" class="hh-panel hh-city-simple d-flex align-items-center gap-3 text-reset text-decoration-none h-100">
          <span class="hh-icon3d"><i class="bi bi-buildings"></i></span>
          <span class="flex-grow-1">
            <strong class="d-block fs-5"><?= e($c) ?></strong>
            <span class="small text-muted"><?= plural($info['hostels'], 'verified hostel') ?> &middot; <?= count($info['unis']) === 1 ? '1 university' : count($info['unis']) . ' universities' ?></span>
          </span>
          <i class="bi bi-chevron-right text-muted"></i>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- 5. FOR HOSTEL OWNERS -->
<section class="hh-owner-band mb-4" id="owners">
  <div>
    <h2 class="h4 fw-bold mb-1">Do you own a hostel?</h2>
    <p class="mb-0 opacity-75">List it with a Verified badge and get booking requests from students. Plans from <?= rs($cheapestPlan) ?> per month.</p>
  </div>
  <a href="<?= url('register.php?role=owner') ?>" class="btn btn-warning btn-lg fw-bold text-nowrap"><i class="bi bi-building-add"></i> Register your hostel</a>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
