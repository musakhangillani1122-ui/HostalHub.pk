<?php
// admin/settings.php - change the website's settings without editing code:
//   1. General: fees, report limit, payment accounts, contact details (the "settings" table)
//   2. Plans: price and limits of Basic / Standard / Premium
//   3. Universities: add a university (so students in a new city can search near it)
require_once __DIR__ . '/../includes/init.php';

require_role('admin');

// The settings the admin can change: name => [label, type, help]
$fields = [
    'verification_fee'  => ['Verification fee (Rs)', 'number', 'Paid once by a new owner, together with the first month.'],
    'report_hide_limit' => ['Hide a hostel after this many reports', 'number', 'Different students with open reports about the same hostel.'],
    'pay_jazzcash'      => ['JazzCash account', 'text', 'Shown to owners on the payment form.'],
    'pay_easypaisa'     => ['Easypaisa account', 'text', ''],
    'pay_bank'          => ['Bank account', 'text', ''],
    'contact_email'     => ['Contact email', 'email', 'Shown on the Contact page.'],
    'contact_phone'     => ['Contact phone', 'text', ''],
];
$errors  = [];
$section = $_POST['section'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    if ($section === 'general') {
        $new = [];
        foreach ($fields as $name => [$label, $type]) {
            $v = trim($_POST[$name] ?? '');
            if ($type === 'number' && (!ctype_digit($v) || (int)$v < 1 || (int)$v > 100000)) $errors[] = $label . ': enter a whole number from 1 to 100000.';
            elseif ($type === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL))           $errors[] = $label . ': enter a valid email.';
            elseif ($v === '' || mb_strlen($v) > 255)                                      $errors[] = $label . ': required (up to 255 characters).';
            $new[$name] = $v;
        }
        if (!$errors) {
            foreach ($new as $name => $v) {
                db_run('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$name, $v]);
            }
            flash('success', 'Settings saved.');
            redirect('admin/settings.php');
        }
    }

    if ($section === 'plan') {
        $plan   = db_one('SELECT * FROM plans WHERE id = ?', [(int)($_POST['plan_id'] ?? 0)]);
        $price  = (int)($_POST['price'] ?? 0);
        $hostel = (int)($_POST['max_hostels'] ?? 0);
        $photos = (int)($_POST['max_photos'] ?? 0);
        $desc   = trim($_POST['description'] ?? '');
        if (!$plan)                              $errors[] = 'Plan not found.';
        if ($price < 100 || $price > 100000)     $errors[] = 'Price must be between Rs 100 and Rs 100,000.';
        if ($hostel < 1 || $hostel > 999)        $errors[] = 'Hostels: 1 to 999 (999 = unlimited).';
        if ($photos < 4 || $photos > 100)        $errors[] = 'Photos: 4 to 100 (owners need at least 4 for the checklist).';
        if (mb_strlen($desc) > 255)              $errors[] = 'Description is too long.';
        if (!$errors) {
            // Only new payments use the new price. Payments already sent keep their amount.
            db_run('UPDATE plans SET price = ?, max_hostels = ?, max_photos = ?, description = ? WHERE id = ?', [$price, $hostel, $photos, $desc, $plan['id']]);
            flash('success', $plan['name'] . ' plan updated. New payments will use the new price.');
            redirect('admin/settings.php#plans');
        }
    }

    if ($section === 'university') {
        $name  = trim($_POST['uni_name'] ?? '');
        $short = strtoupper(trim($_POST['uni_short'] ?? ''));
        $city  = trim($_POST['uni_city'] ?? '');
        if (mb_strlen($name) < 5 || mb_strlen($name) > 150)    $errors[] = 'University name: 5 to 150 characters.';
        if (!preg_match('/^[A-Z0-9&\- ]{2,20}$/', $short))       $errors[] = 'Short name: 2 to 20 letters, for example UOP.';
        if (mb_strlen($city) < 3 || mb_strlen($city) > 80)      $errors[] = 'Enter the city.';
        if (!$errors && db_val('SELECT id FROM universities WHERE name = ?', [$name])) $errors[] = 'This university is already in the list.';
        if (!$errors && db_val('SELECT id FROM universities WHERE short_name = ?', [$short])) $errors[] = 'Another university already uses the short name ' . $short . '. Choose a different one.';
        if (!$errors) {
            db_run('INSERT INTO universities (name, short_name, city) VALUES (?, ?, ?)', [$name, $short, ucwords(strtolower($city))]);
            flash('success', $name . ' added. Owners can now choose it as their nearest university.');
            redirect('admin/settings.php#universities');
        }
    }
}

$values = array_column(db_all('SELECT name, value FROM settings'), 'value', 'name');
$plans  = db_all('SELECT * FROM plans ORDER BY price');
$unis   = db_all('SELECT un.*, (SELECT COUNT(*) FROM hostels h WHERE h.university_id = un.id) AS hostels
                    FROM universities un ORDER BY un.city, un.name');

$page_title = 'Settings';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h4 mb-1">Settings</h1>
<p class="text-muted">Change fees, payment accounts, plans and universities here. No code changes needed.</p>
<?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>

<div class="row g-3">
  <!-- 1. General -->
  <div class="col-xl-6">
    <div class="hh-panel h-100">
      <div class="hh-section-title"><h2><i class="bi bi-sliders"></i> General</h2></div>
      <form method="post" class="needs-check" novalidate>
        <?= csrf_field() ?><input type="hidden" name="section" value="general">
        <?php foreach ($fields as $name => [$label, $type, $help]):
          $v = $section === 'general' ? ($_POST[$name] ?? '') : ($values[$name] ?? ''); ?>
          <div class="mb-3">
            <label class="form-label" for="<?= $name ?>"><?= e($label) ?></label>
            <input type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>" class="form-control" required maxlength="255"
                   <?= $type === 'number' ? 'min="1" max="100000"' : '' ?> value="<?= e($v) ?>">
            <?php if ($help): ?><div class="form-text"><?= e($help) ?></div><?php endif; ?>
          </div>
        <?php endforeach; ?>
        <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Save settings</button>
      </form>
    </div>
  </div>

  <!-- 2. Plans -->
  <div class="col-xl-6" id="plans">
    <div class="hh-panel mb-3">
      <div class="hh-section-title"><h2><i class="bi bi-gem"></i> Owner plans</h2></div>
      <p class="small text-muted">999 hostels means unlimited. A new price is used for new payments only.</p>
      <?php foreach ($plans as $p): ?>
        <form method="post" class="border rounded-3 p-3 mb-2">
          <?= csrf_field() ?><input type="hidden" name="section" value="plan"><input type="hidden" name="plan_id" value="<?= (int)$p['id'] ?>">
          <div class="fw-bold mb-2"><?= e($p['name']) ?> <?= $p['top_placement'] ? '<span class="badge bg-warning text-dark">Top placement</span>' : '' ?></div>
          <div class="row g-2">
            <div class="col-4"><label class="form-label small mb-0">Price / month</label><input type="number" name="price" class="form-control form-control-sm" min="100" max="100000" value="<?= (int)$p['price'] ?>"></div>
            <div class="col-4"><label class="form-label small mb-0">Hostels</label><input type="number" name="max_hostels" class="form-control form-control-sm" min="1" max="999" value="<?= (int)$p['max_hostels'] ?>"></div>
            <div class="col-4"><label class="form-label small mb-0">Photos each</label><input type="number" name="max_photos" class="form-control form-control-sm" min="4" max="100" value="<?= (int)$p['max_photos'] ?>"></div>
            <div class="col-9"><input type="text" name="description" class="form-control form-control-sm" maxlength="255" value="<?= e($p['description']) ?>" aria-label="Description"></div>
            <div class="col-3 d-grid"><button class="btn btn-sm btn-outline-primary">Save</button></div>
          </div>
        </form>
      <?php endforeach; ?>
    </div>

    <!-- 3. Universities -->
    <div class="hh-panel" id="universities">
      <div class="hh-section-title"><h2><i class="bi bi-mortarboard"></i> Universities (<?= count($unis) ?>)</h2></div>
      <form method="post" class="row g-2 mb-3">
        <?= csrf_field() ?><input type="hidden" name="section" value="university">
        <div class="col-12"><input type="text" name="uni_name" class="form-control form-control-sm" placeholder="Full name, e.g. Abasyn University" maxlength="150" required value="<?= $section === 'university' ? old('uni_name') : '' ?>"></div>
        <div class="col-4"><input type="text" name="uni_short" class="form-control form-control-sm" placeholder="Short, e.g. AUP" maxlength="20" required value="<?= $section === 'university' ? old('uni_short') : '' ?>"></div>
        <div class="col-5"><input type="text" name="uni_city" class="form-control form-control-sm" placeholder="City" maxlength="80" required value="<?= $section === 'university' ? old('uni_city') : '' ?>"></div>
        <div class="col-3 d-grid"><button class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Add</button></div>
      </form>
      <div style="max-height: 260px; overflow: auto">
        <table class="table table-sm small mb-0">
          <thead><tr><th>University</th><th>City</th><th class="text-end">Hostels</th></tr></thead>
          <tbody>
          <?php foreach ($unis as $u): ?>
            <tr><td><strong><?= e($u['short_name']) ?></strong> <span class="text-muted"><?= e($u['name']) ?></span></td><td><?= e($u['city']) ?></td><td class="text-end"><?= (int)$u['hostels'] ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
