<?php
// about.php - what HostelHub.pk is and why it exists.
require_once __DIR__ . '/includes/init.php';

$stats = db_one("SELECT (SELECT COUNT(*) FROM hostels WHERE status = 'approved') AS hostels,
                        (SELECT COUNT(*) FROM users WHERE role = 'student') AS students,
                        (SELECT COUNT(*) FROM universities) AS unis,
                        (SELECT COUNT(*) FROM bookings WHERE status = 'approved') AS bookings");
$layout     = 'website';
$page_title = 'About us';
require __DIR__ . '/includes/header.php';
?>
<section class="hh-hero mb-5">
  <div class="row align-items-center g-4">
    <div class="col-lg-7">
      <span class="hh-eyebrow"><i class="bi bi-info-circle"></i> About <?= e(APP_NAME) ?></span>
      <h1 class="display-6 fw-bold mt-3">A safe home near campus, without the guesswork</h1>
      <p class="lead opacity-75 mb-0">Students in Pakistan usually find hostels through word of mouth and social media groups, where listings are often fake,
        old or missing details. <?= e(APP_NAME) ?> brings verified hostels, honest reviews and live free seats into one place.</p>
    </div>
    <div class="col-lg-5 d-none d-lg-block"><img src="<?= url('assets/img/hostel-3d.svg') ?>" alt="" class="w-100" style="filter: drop-shadow(0 24px 24px rgba(0,0,0,.35))"></div>
  </div>
</section>

<div class="row g-3 mb-5 text-center">
  <?php foreach ([['bi-buildings', $stats['hostels'], 'verified hostels'], ['bi-mortarboard', $stats['unis'], 'universities'],
                  ['bi-people', $stats['students'], 'students'], ['bi-check2-circle', $stats['bookings'], 'approved bookings']] as [$icon, $num, $label]): ?>
    <div class="col-6 col-md-3"><div class="hh-panel h-100"><span class="hh-icon3d mb-2"><i class="bi <?= $icon ?>"></i></span>
      <div class="fs-3 fw-bold"><?= (int)$num ?></div><div class="text-muted small"><?= e($label) ?></div></div></div>
  <?php endforeach; ?>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-6">
    <div class="hh-panel h-100">
      <h2 class="h5 fw-bold">Our mission</h2>
      <p class="text-muted">Help every student find a safe, honest and affordable place to live near their university, and help good hostel
        owners reach those students without brokers.</p>
      <h2 class="h5 fw-bold mt-4">How it works</h2>
      <ul class="text-muted mb-0">
        <li><strong>Students</strong> search by university, budget and facilities, compare hostels and send booking requests for free.</li>
        <li><strong>Hostel owners</strong> pay a small verification fee and a monthly plan, list their rooms and answer requests.</li>
        <li><strong>Our admin team</strong> verifies every hostel and owner, checks payments and handles complaints.</li>
      </ul>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="hh-panel h-100">
      <h2 class="h5 fw-bold">What makes us different</h2>
      <div class="hh-list-item"><span class="hh-kpi-icon c-teal"><i class="bi bi-patch-check"></i></span><div><strong>4-point verification</strong><div class="small text-muted">Photos, address, phone and owner identity are checked before a hostel goes live.</div></div></div>
      <div class="hh-list-item"><span class="hh-kpi-icon c-amber"><i class="bi bi-copy"></i></span><div><strong>Copied photo detection</strong><div class="small text-muted">Photos already used by another hostel are flagged automatically.</div></div></div>
      <div class="hh-list-item"><span class="hh-kpi-icon c-blue"><i class="bi bi-door-open"></i></span><div><strong>Live free seats</strong><div class="small text-muted">Seats go down the moment an owner approves a booking, so a full room is never given twice.</div></div></div>
      <div class="hh-list-item"><span class="hh-kpi-icon c-purple"><i class="bi bi-star"></i></span><div><strong>Real reviews only</strong><div class="small text-muted">Only students whose booking was approved can write a review.</div></div></div>
    </div>
  </div>
</div>
<p class="small text-muted text-center">Built as a Web Engineering project by Musawer Khan (ID 16380), City University Peshawar. Instructor: Kazim Ullah.</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
