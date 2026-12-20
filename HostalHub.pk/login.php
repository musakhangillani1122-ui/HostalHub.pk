<?php
// login.php - checks email + password and starts the session.
require_once __DIR__ . '/includes/init.php';

// "next" = the page to return to after login (for example the hostel the student wanted to book)
$next = safe_back($_POST['next'] ?? ($_GET['next'] ?? ''), '');

if (is_logged_in()) redirect($next ?: dashboard_path(current_user()['role']));

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    // Find the user by email
    $user = db_one('SELECT * FROM users WHERE email = ?', [$email]);

    // password_verify compares the typed password with the hash stored in the database.
    // We show the same message for a wrong email and a wrong password, so nobody can find out which emails exist.
    if (!$user || !password_verify($password, $user['password'])) {
        $error = 'Wrong email or password.';
    } elseif ($user['status'] === 'pending') {
        $error = 'Your account is waiting for admin approval.';
    } elseif ($user['status'] === 'blocked') {
        $error = 'Your account has been blocked. Contact the admin.';
    } else {
        login_user($user);
        // Back to the page the person came from (students booking a hostel), otherwise their own dashboard.
        // The dashboard already says "Welcome back", so the green message is only shown on other pages.
        if ($next && $user['role'] === 'student') {
            flash('success', 'Welcome, ' . $user['name'] . '! You can book now.');
            redirect($next);
        }
        redirect(dashboard_path($user['role']));
    }
}

$page_title = 'Login';
$layout = 'website';     // login and register use the website look
require __DIR__ . '/includes/header.php';
?>
<?php require __DIR__ . '/includes/auth_layout.php'; auth_open('login'); ?>
        <h1 class="h4 fw-bold mb-1">Login to your account</h1>
        <p class="text-muted small mb-3">Students, hostel owners and the admin all log in here.</p>
        <?php if ($error): ?>
          <div class="alert alert-danger py-2"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($next): ?><div class="alert alert-info py-2 small"><i class="bi bi-info-circle"></i> Log in as a student to send your booking request. You will come back to the hostel.</div><?php endif; ?>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="next" value="<?= e($next) ?>">
          <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control form-control-lg" value="<?= old('email') ?>" required autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label" for="password">Password</label>
            <input type="password" id="password" name="password" class="form-control form-control-lg" required>
          </div>
          <button class="btn btn-primary btn-lg w-100">Login</button>
        </form>
        <div class="text-center small mt-4 mb-2 text-muted">No account yet?</div>
        <div class="row g-2">
          <div class="col-6"><a href="<?= url('register.php?role=student') ?>" class="btn btn-outline-primary w-100"><i class="bi bi-mortarboard"></i> I am a student</a></div>
          <div class="col-6"><a href="<?= url('register.php?role=owner') ?>" class="btn btn-outline-primary w-100"><i class="bi bi-building-add"></i> I own a hostel</a></div>
        </div>
<?php auth_close(); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
