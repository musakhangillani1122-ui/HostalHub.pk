<?php
// includes/auth_layout.php - the shared look of the Login and Register pages: one card with two tabs.
// auth_open($mode) prints the welcome side and the tabs; auth_close() closes the card.
// $mode is 'login' or 'register'.

function auth_open(string $mode, string $role = ''): void {
    $points = $role === 'owner'
        ? [['bi-patch-check', 'A Verified badge that students trust'],
           ['bi-inbox', 'Booking requests from students near your hostel'],
           ['bi-door-open', 'Rooms by size with live free seats']]
        : ($role === 'student'
        ? [['bi-geo-alt', 'Hostels near your university, on a map'],
           ['bi-layout-three-columns', 'Compare rent, facilities and rooms side by side'],
           ['bi-signpost-split', 'Track every booking request']]
        : ($mode === 'login'
        ? [['bi-signpost-split', 'Students track every booking request'],
           ['bi-building-check', 'Owners manage hostels, rooms and seats'],
           ['bi-shield-check', 'The admin keeps every listing verified']]
        : [['bi-mortarboard', 'Students: free, find hostels near your university'],
           ['bi-images', 'Real labeled photos and honest reviews'],
           ['bi-building-add', 'Owners: list your hostel with a verified badge']]));
    ?>
    <div class="row justify-content-center">
      <div class="col-xl-11">
        <div class="hh-auth <?= $mode === 'register' ? 'hh-auth-wide' : '' ?>">
          <!-- Left: welcome side with the 3D building -->
          <div class="hh-auth-side d-none d-md-flex">
            <div>
              <h2 class="h3 fw-bold mb-3"><?= $mode === 'login' ? 'Welcome back' : ($role === 'owner' ? 'List your hostel' : ($role === 'student' ? 'Join free' : 'Join ' . e(APP_NAME))) ?></h2>
              <?php foreach ($points as [$icon, $text]): ?>
                <div class="hh-auth-point"><i class="bi <?= $icon ?>"></i><span><?= e($text) ?></span></div>
              <?php endforeach; ?>
            </div>
            <img src="<?= url('assets/img/hostel-3d.svg') ?>" alt="" class="hh-auth-img">
          </div>
          <!-- Right: the tabs and the form -->
          <div class="hh-auth-form">
            <div class="hh-auth-tabs mb-4" role="tablist">
              <a href="<?= url('login.php') ?>" class="<?= $mode === 'login' ? 'active' : '' ?>" role="tab"><i class="bi bi-box-arrow-in-right"></i> Login</a>
              <a href="<?= url('register.php') ?>" class="<?= $mode === 'register' ? 'active' : '' ?>" role="tab"><i class="bi bi-person-plus"></i> Create account</a>
            </div>
    <?php
}

function auth_close(): void {
    echo "          </div>\n        </div>\n      </div>\n    </div>\n";
}
