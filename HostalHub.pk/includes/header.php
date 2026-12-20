<?php
// includes/header.php - the top of every page.
// There are TWO layouts:
//   1. WEBSITE  - the public pages (Home, Explore hostels, About, Contact) with a menu bar at the top.
//   2. DASHBOARD - after login: a side menu with the tools of that role (student, owner or admin),
//                  and a top bar with the notification bell and the profile menu.
// A page sets $page_title (and optionally $layout = 'website') before including this file.
$user    = current_user();          // null if nobody is logged in
$flashes = take_flashes();
$layout  = $layout ?? ($user ? 'dashboard' : 'website');
$dash    = ($layout === 'dashboard' && $user);

// Which menu link is the current page? (some links have ?status=... so we compare with and without it)
$navPath = ltrim(substr(strtok($_SERVER['REQUEST_URI'], '?'), strlen(BASE_URL)), '/');
$navFull = ltrim(substr($_SERVER['REQUEST_URI'], strlen(BASE_URL)), '/');
if ($navPath === '') $navPath = 'index.php';
function nav_is_active(string $link, string $path, string $full, ?string $forced): bool {
    if ($forced !== null) return $forced === $link;
    return strpos($link, '?') !== false ? $full === $link : $path === $link;
}
$navActive = $navActive ?? null;     // a page can force which link is highlighted

if ($dash) {
    $uid = (int)$user['id'];
    // Side menu: [address, text, icon, number badge]. null = a small heading.
    if ($user['role'] === 'student') {
        $sideLinks = [
            ['student/dashboard.php', 'Overview',        'bi-grid-1x2',      0],
            ['hostels.php',           'Find hostels',    'bi-search',        0],
            ['compare.php',           'Compare hostels', 'bi-layout-three-columns', count($_SESSION['compare'] ?? [])],
            ['student/bookings.php',  'My bookings',     'bi-signpost-split', (int)db_val("SELECT COUNT(*) FROM bookings WHERE student_id = ? AND status = 'pending'", [$uid])],
            ['student/shortlist.php', 'Favorites',       'bi-heart',         (int)db_val('SELECT COUNT(*) FROM shortlist WHERE student_id = ?', [$uid])],
            ['student/reviews.php',   'Reviews',         'bi-star',          0],
        ];
        $roleName = 'Student';
    } elseif ($user['role'] === 'owner') {
        $sideLinks = [
            ['owner/dashboard.php',   'Overview',         'bi-grid-1x2',  0],
            ['owner/hostels.php',     'My hostels',       'bi-building',  0],
            ['owner/hostel_form.php', 'Add new hostel',   'bi-plus-square', 0],
            ['owner/manage_rooms.php','Manage rooms',     'bi-door-open', 0],
            ['owner/bookings.php',    'Booking requests', 'bi-inbox',     (int)db_val("SELECT COUNT(*) FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN hostels h ON h.id = r.hostel_id
                                                                                  WHERE h.owner_id = ? AND b.status = 'pending'", [$uid])],
            ['owner/reviews.php',     'Reviews',          'bi-star',      0],
            ['owner/earnings.php',    'Earnings',         'bi-graph-up-arrow', 0],
            ['owner/plan.php',        'My plan',          'bi-gem',       0],
        ];
        $roleName = 'Hostel owner';
    } else {
        $sideLinks = [
            ['admin/dashboard.php',               'Overview',            'bi-grid-1x2',     (int)db_val("SELECT COUNT(*) FROM users WHERE role = 'owner' AND status = 'pending'")],
            ['admin/users.php?role=student',      'Manage students',     'bi-mortarboard',  0],
            ['admin/users.php?role=owner',        'Manage owners',       'bi-person-badge', 0],
            ['admin/hostels.php?status=all',      'Manage hostels',      'bi-buildings',    0],
            ['admin/hostels.php?status=pending',  'Hostel verification', 'bi-patch-check',  (int)db_val("SELECT COUNT(*) FROM hostels WHERE status = 'pending'")],
            ['admin/bookings.php',                'Booking management',  'bi-journal-check', 0],
            ['admin/reports.php',                 'Reviews & complaints','bi-flag',         (int)db_val("SELECT COUNT(*) FROM reports WHERE status = 'open'")
                                                                                            + (int)db_val('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')],
            ['admin/payments.php',                'Payments',            'bi-cash-coin',    (int)db_val("SELECT COUNT(*) FROM payments WHERE status = 'pending'")],
            ['admin/analytics.php',               'Reports',             'bi-bar-chart-line', 0],
            ['admin/settings.php',                'Settings',            'bi-gear',         0],
        ];
        $roleName = 'Administrator';
    }
    // The bell: unread count and the newest messages
    $unread = (int)db_val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$uid]);
    $bell   = db_all('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 6', [$uid]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(($page_title ?? 'Home') . ' - ' . APP_NAME) ?></title>
  <!-- Bootstrap and icons come from the internet (CDN) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <!-- Font (if there is no internet, the computer's own font is used) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <!-- Tells our CSS that JavaScript works (used for the fade-up animation) -->
  <script>document.documentElement.classList.add('js');</script>
  <!-- Our own style -->
  <?php if (!empty($use_map)): ?>
  <!-- Map (Leaflet + OpenStreetMap, free, no key). Only on pages that show a map ($use_map = true). -->
  <link href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
  <?php endif; ?>
  <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="<?= $dash ? 'hh-dash-body' : '' ?>">

<?php if ($dash): ?>
<!-- ================= DASHBOARD LAYOUT (after login) ================= -->
<div class="hh-shell">
  <!-- Side menu. On phones it slides in from the left (Bootstrap "offcanvas"). -->
  <aside class="hh-side offcanvas-lg offcanvas-start" tabindex="-1" id="sideMenu">
    <div class="hh-side-inner">
      <a class="hh-side-brand" href="<?= url('index.php') ?>" title="Go to the HostelHub.pk website">
        <span class="hh-brand-icon"><i class="bi bi-house-heart-fill"></i></span>
        <span><?= e(APP_NAME) ?><small><?= e($roleName) ?> dashboard</small></span>
      </a>

      <nav class="hh-side-nav">
        <?php foreach ($sideLinks as [$link, $text, $icon, $count]): ?>
          <a href="<?= url($link) ?>" class="<?= nav_is_active($link, $navPath, $navFull, $navActive) ? 'active' : '' ?>">
            <i class="bi <?= $icon ?>"></i><span><?= e($text) ?></span>
            <?php if ($count): ?><em><?= $count ?></em><?php endif; ?>
          </a>
        <?php endforeach; ?>
        <div class="hh-side-sep"></div>
        <a href="<?= url('profile.php') ?>" class="<?= nav_is_active('profile.php', $navPath, $navFull, $navActive) ? 'active' : '' ?>"><i class="bi bi-person-circle"></i><span>Profile</span></a>
        <a href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a>
      </nav>
    </div>
  </aside>

  <div class="hh-dash-main">
    <!-- Top bar: menu button (phones), title / search, bell, profile -->
    <header class="hh-topbar">
      <button class="btn btn-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sideMenu" aria-label="Menu"><i class="bi bi-list fs-5"></i></button>
      <?php if ($user['role'] === 'student'): ?>
        <form action="<?= url('hostels.php') ?>" method="get" class="hh-topsearch d-none d-md-flex">
          <input type="hidden" name="searched" value="1"><input type="hidden" name="free_only" value="1">
          <i class="bi bi-search"></i>
          <input type="search" name="q" placeholder="Search hostels by name or area..." aria-label="Search hostels">
        </form>
      <?php else: ?>
        <div class="hh-toptitle d-none d-md-block"><?= e($page_title ?? '') ?></div>
      <?php endif; ?>

      <div class="ms-auto d-flex align-items-center gap-2">
        <!-- Notification bell -->
        <div class="dropdown">
          <button class="hh-bell" type="button" data-bs-toggle="dropdown" aria-label="Notifications">
            <i class="bi bi-bell"></i><?php if ($unread): ?><span><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?>
          </button>
          <div class="dropdown-menu dropdown-menu-end hh-bell-menu">
            <div class="d-flex justify-content-between align-items-center px-3 py-2">
              <strong>Notifications</strong>
              <a href="<?= url('notifications.php') ?>" class="small">See all</a>
            </div>
            <?php if (!$bell): ?><div class="px-3 pb-3 small text-muted">No notifications yet.</div><?php endif; ?>
            <?php foreach ($bell as $n): ?>
              <a class="hh-bell-item <?= $n['is_read'] ? '' : 'unread' ?>" href="<?= url('notifications.php?open=' . (int)$n['id']) ?>">
                <span><?= e($n['message']) ?></span>
                <small><?= e(date('d M, g:i a', strtotime($n['created_at']))) ?></small>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
        <!-- Profile -->
        <div class="dropdown">
          <button class="hh-userbtn" type="button" data-bs-toggle="dropdown">
            <span class="hh-avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
            <span class="d-none d-sm-inline text-start"><strong><?= e($user['name']) ?></strong><small><?= e($roleName) ?></small></span>
            <i class="bi bi-chevron-down small"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="<?= url('profile.php') ?>"><i class="bi bi-person-circle"></i> Profile</a></li>
            <li><a class="dropdown-item" href="<?= url('index.php') ?>"><i class="bi bi-globe"></i> Website home</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
          </ul>
        </div>
      </div>
    </header>
    <main class="hh-dash-content">
<?php else: ?>
<!-- ================= WEBSITE LAYOUT (public pages) ================= -->
<nav class="navbar navbar-expand-lg navbar-dark hh-navbar sticky-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="<?= url('index.php') ?>">
      <span class="hh-brand-icon"><i class="bi bi-house-heart-fill"></i></span><?= e(APP_NAME) ?>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainMenu" aria-label="Menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainMenu">
      <ul class="navbar-nav mx-auto">
        <?php
          $navLinks = [['index.php', 'Home'], ['hostels.php', 'Explore hostels'], ['about.php', 'About'], ['contact.php', 'Contact']];
          if (!empty($_SESSION['compare']) && (!$user || $user['role'] === 'student')) $navLinks[] = ['compare.php', 'Compare (' . count($_SESSION['compare']) . ')'];
          foreach ($navLinks as [$navLink, $navText]): ?>
          <li class="nav-item"><a class="nav-link <?= $navPath === $navLink ? 'active' : '' ?>" href="<?= url($navLink) ?>"><?= e($navText) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <ul class="navbar-nav align-items-lg-center gap-2">
        <?php if ($user): ?>
          <li class="nav-item"><a class="btn btn-primary" href="<?= url(dashboard_path($user['role'])) ?>"><i class="bi bi-grid-1x2"></i> My dashboard</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="btn btn-outline-light" href="<?= url('login.php') ?>"><i class="bi bi-box-arrow-in-right"></i> Login</a></li>
          <li class="nav-item dropdown">
            <a class="btn btn-primary dropdown-toggle" href="<?= url('register.php') ?>" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-person-plus"></i> Create account</a>
            <ul class="dropdown-menu dropdown-menu-end shadow">
              <li><a class="dropdown-item py-2" href="<?= url('register.php?role=student') ?>"><i class="bi bi-mortarboard text-primary me-2"></i><strong>I am a student</strong><div class="small text-muted ms-4">Free: find and book hostels</div></a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item py-2" href="<?= url('register.php?role=owner') ?>"><i class="bi bi-building-add text-warning me-2"></i><strong>I own a hostel</strong><div class="small text-muted ms-4">List your hostel with a plan</div></a></li>
            </ul>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- Page content starts here -->
<main class="container py-4">
<?php endif; ?>

<?php foreach ($flashes as $flashMsg): ?>
  <div class="alert alert-<?= e($flashMsg['type']) ?> alert-dismissible fade show" role="alert">
    <?= e($flashMsg['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endforeach; ?>
