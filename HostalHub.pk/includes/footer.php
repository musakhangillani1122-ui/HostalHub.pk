<?php
// includes/footer.php - the bottom of every page.
?>
<?php if (!empty($dash)): ?>
    </main>
    <div class="hh-dash-foot small"><?= e(APP_NAME) ?> &middot; Web Engineering project &middot; Musawer Khan &middot; ID 16380</div>
  </div><!-- /hh-dash-main -->
</div><!-- /hh-shell -->
<?php else: ?>
</main>
<!-- Page content ends here -->

<footer class="hh-footer pt-5 pb-4 mt-5">
  <div class="container">
    <div class="row g-4 small">
      <div class="col-md-5">
        <div class="d-flex align-items-center fw-bold fs-5 text-white mb-2">
          <span class="hh-brand-icon"><i class="bi bi-house-heart-fill"></i></span><?= e(APP_NAME) ?>
        </div>
        <p class="mb-0">Verified hostels near your university. Every hostel is checked by our team before students can see it.</p>
      </div>
      <div class="col-6 col-md-2">
        <div class="fw-semibold text-white mb-2">HostelHub.pk</div>
        <a href="<?= url('about.php') ?>">About us</a><br>
        <a href="<?= url('contact.php') ?>">Contact</a><br>
        <a href="<?= url('privacy.php') ?>">Privacy policy</a>
      </div>
      <div class="col-6 col-md-2">
        <div class="fw-semibold text-white mb-2">Students</div>
        <a href="<?= url('hostels.php') ?>">Find hostels</a><br>
        <a href="<?= url('compare.php') ?>">Compare hostels</a><br>
        <a href="<?= url('register.php') ?>">Create a free account</a>
      </div>
      <div class="col-6 col-md-3">
        <div class="fw-semibold text-white mb-2">Hostel owners</div>
        <a href="<?= url('register.php?role=owner') ?>">List your hostel</a><br>
        <a href="<?= url('register.php?role=owner') ?>">Plans and pricing</a><br>
        <a href="<?= url('login.php') ?>">Owner login</a>
      </div>
    </div>
    <hr class="border-secondary my-4">
    <div class="small text-center">Web Engineering project &middot; Musawer Khan &middot; ID 16380 &middot; Instructor: Kazim Ullah</div>
  </div>
</footer>
<?php endif; ?>

<?php
// Compare bar: stays at the bottom of every page while the student is choosing hostels to compare
$trayIds = array_map('intval', $_SESSION['compare'] ?? []);
if ($trayIds && (!$user || $user['role'] === 'student') && basename($_SERVER['SCRIPT_NAME']) !== 'compare.php'):
    $trayHostels = db_all('SELECT id, name FROM hostels WHERE id IN (' . implode(',', array_fill(0, count($trayIds), '?')) . ')', $trayIds);
    $trayBack    = ltrim(substr($_SERVER['REQUEST_URI'], strlen(BASE_URL)), '/');
?>
<div class="hh-tray-space"></div>
<div class="hh-compare-tray">
  <div class="container d-flex flex-wrap align-items-center gap-2">
    <strong class="me-1"><i class="bi bi-layout-three-columns"></i> Compare <?= count($trayIds) ?>/<?= COMPARE_MAX ?></strong>
    <?php foreach ($trayHostels as $th): ?><span class="hh-tray-item"><?= e($th['name']) ?></span><?php endforeach; ?>
    <?php if (count($trayIds) < 2): ?><span class="small opacity-75">Add one more hostel to compare side by side</span><?php endif; ?>
    <div class="ms-auto d-flex gap-2">
      <form method="post" action="<?= url('compare_action.php') ?>">
        <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($trayBack) ?>">
        <button name="action" value="clear" class="btn btn-sm btn-outline-light">Clear</button>
      </form>
      <a href="<?= url('compare.php') ?>" class="btn btn-sm btn-light fw-bold">Compare now <i class="bi bi-arrow-right"></i></a>
    </div>
  </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Our own JavaScript: eye button on password boxes -->
<script src="<?= url('assets/js/password-toggle.js') ?>"></script>
<!-- Our own JavaScript: checks forms before they are sent -->
<script src="<?= url('assets/js/form-check.js') ?>"></script>
<!-- Our own JavaScript: 3D tilt, the moving home scene and fade-up animations -->
<script src="<?= url('assets/js/ui3d.js') ?>"></script>
<?php if (!empty($use_map)): ?>
<!-- Map: Leaflet library, then our map code (assets/js/maps.js) -->
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= url('assets/js/maps.js') ?>"></script>
<?php endif; ?>
<?php foreach (($page_scripts ?? []) as $script): ?>
<!-- Extra JavaScript that only this page needs (the page sets $page_scripts) -->
<script src="<?= url($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
