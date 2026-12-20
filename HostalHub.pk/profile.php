<?php
// profile.php - every logged-in person can change their name, phone (and university for students)
// and their password. The email cannot be changed, because it is the login name.
require_once __DIR__ . '/includes/init.php';

$user   = require_login();
$me     = db_one('SELECT * FROM users WHERE id = ?', [$user['id']]);
$errors = [];
$pwErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    if (($_POST['action'] ?? '') === 'details') {
        $name  = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $uni   = (int)($_POST['university_id'] ?? 0);

        if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Please enter your name.';
        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) $errors[] = 'Enter a valid phone number.';
        if ($me['role'] === 'owner' && $phone === '') $errors[] = 'Owners must keep a phone number.';
        if ($uni && !db_val('SELECT id FROM universities WHERE id = ?', [$uni])) $errors[] = 'Choose a university from the list.';

        if (!$errors) {
            db_run('UPDATE users SET name = ?, phone = ?, university_id = ? WHERE id = ?',
                [$name, $phone, $me['role'] === 'student' && $uni ? $uni : null, $me['id']]);
            $_SESSION['user']['name'] = $name;          // the menu shows the new name at once
            flash('success', 'Your profile is saved.');
            redirect('profile.php');
        }
    }

    if (($_POST['action'] ?? '') === 'password') {
        $current = $_POST['current'] ?? '';
        $new     = $_POST['new'] ?? '';
        $confirm = $_POST['confirm'] ?? '';
        if (!password_verify($current, $me['password'])) $pwErrors[] = 'Your current password is not correct.';
        if (strlen($new) < 6)                            $pwErrors[] = 'The new password must be at least 6 characters.';
        if ($new !== $confirm)                           $pwErrors[] = 'The two new passwords do not match.';
        if (!$pwErrors) {
            db_run('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            flash('success', 'Your password is changed.');
            redirect('profile.php');
        }
    }
}

$universities = all_universities();
$page_title   = 'Profile';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h4 mb-3">My profile</h1>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="hh-panel">
      <div class="d-flex align-items-center gap-3 mb-3">
        <span class="hh-avatar" style="width: 56px; height: 56px; font-size: 1.4rem"><?= e(mb_strtoupper(mb_substr($me['name'], 0, 1))) ?></span>
        <div>
          <div class="fw-bold fs-5"><?= e($me['name']) ?></div>
          <div class="small text-muted"><?= e(ucfirst($me['role'])) ?> &middot; member since <?= e(date('M Y', strtotime($me['created_at']))) ?></div>
        </div>
      </div>
      <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
      <form method="post" class="needs-check" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="details">
        <div class="mb-3">
          <label class="form-label" for="name">Full name</label>
          <input type="text" id="name" name="name" class="form-control" maxlength="100" required value="<?= e($_POST['name'] ?? $me['name']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label" for="email">Email <span class="text-muted small">(your login, cannot be changed)</span></label>
          <input type="email" id="email" class="form-control" value="<?= e($me['email']) ?>" disabled>
        </div>
        <div class="mb-3">
          <label class="form-label" for="phone">Phone</label>
          <input type="text" id="phone" name="phone" class="form-control" value="<?= e($_POST['phone'] ?? $me['phone']) ?>" placeholder="03xx xxxxxxx">
        </div>
        <?php if ($me['role'] === 'student'): ?>
          <div class="mb-3">
            <label class="form-label" for="university_id">My university</label>
            <select id="university_id" name="university_id" class="form-select">
              <option value="">Not chosen</option>
              <?php foreach ($universities as $uni): ?>
                <option value="<?= (int)$uni['id'] ?>" <?= (int)$me['university_id'] === (int)$uni['id'] ? 'selected' : '' ?>><?= e($uni['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Used to recommend hostels near you on your overview.</div>
          </div>
        <?php endif; ?>
        <button class="btn btn-primary">Save profile</button>
      </form>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="hh-panel">
      <h2 class="h6 fw-bold mb-3"><i class="bi bi-shield-lock"></i> Change password</h2>
      <?php foreach ($pwErrors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
      <form method="post" class="needs-check" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <div class="mb-3"><label class="form-label" for="current">Current password</label><input type="password" id="current" name="current" class="form-control" required></div>
        <div class="mb-3"><label class="form-label" for="new">New password</label><input type="password" id="new" name="new" class="form-control" minlength="6" required></div>
        <div class="mb-3"><label class="form-label" for="confirm">Confirm new password</label><input type="password" id="confirm" name="confirm" class="form-control" minlength="6" required></div>
        <button class="btn btn-outline-primary">Change password</button>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
