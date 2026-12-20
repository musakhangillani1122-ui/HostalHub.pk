<?php
// register.php - new students and hostel owners create an account.
// Students: free, can log in at once.
// Owners: choose a plan and send proof of payment. The admin checks the payment, then approves the account.
require_once __DIR__ . '/includes/init.php';

// A person who is already logged in does not need this page.
if (is_logged_in()) redirect(dashboard_path(current_user()['role']));

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();                                   // checks the secret form token

    // 1. Read what the person typed
    $name     = trim($_POST['name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $phone    = trim($_POST['phone'] ?? '');
    $role     = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    // 2. Check it. Never trust the browser: only students and owners may register (never admins).
    if ($name === '' || mb_strlen($name) > 100)         $errors[] = 'Please enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))     $errors[] = 'Enter a valid email address.';
    if ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) $errors[] = 'Enter a valid phone number.';
    if (strlen($password) < 6)                          $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm)                         $errors[] = 'The two passwords do not match.';
    if (!in_array($role, ['student', 'owner'], true))   $errors[] = 'Choose a valid account type.';
    $uni = (int)($_POST['university_id'] ?? 0);
    if ($role !== 'student' || !db_val('SELECT id FROM universities WHERE id = ?', [$uni])) $uni = null;   // optional, students only

    // Is this email already used?
    if (!$errors && db_val('SELECT id FROM users WHERE email = ?', [$email])) {
        $errors[] = 'This email is already registered.';
    }

    // 3. Owners only: plan + payment. The amount is calculated HERE, never taken from the browser.
    $plan = null;
    if ($role === 'owner') {
        if ($phone === '') $errors[] = 'Owners must give a phone number, so the admin can call to verify.';
        $plan = find_plan((int)($_POST['plan_id'] ?? 0));
        if (!$plan) $errors[] = 'Choose a plan.';
        $method = $_POST['method'] ?? '';
        $txn    = trim($_POST['transaction_id'] ?? '');
        check_payment_fields($method, $txn, $errors);
    }

    // The receipt is saved last, only when everything else is correct (so no extra files are left behind).
    $receipt = null;
    if (!$errors && $role === 'owner') {
        $receipt = save_receipt($_FILES['receipt'] ?? null, $uploadError);
        if (!$receipt) $errors[] = $uploadError;
    }

    // 4. Save the new user (and the owner's payment) together
    if (!$errors) {
        // Students can log in at once. Owners wait until the admin checks the payment.
        $status = ($role === 'owner') ? 'pending' : 'active';

        $pdo->beginTransaction();
        try {
            db_run('INSERT INTO users (name, email, password, role, phone, status, university_id) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $phone, $status, $uni]);
            $userId = (int)$pdo->lastInsertId();

            if ($role === 'owner') {
                $amount = (int)setting('verification_fee', '1000') + plan_cost($plan, 1);     // fee + first month
                db_run("INSERT INTO payments (owner_id, plan_id, purpose, months, amount, method, transaction_id, receipt_file)
                        VALUES (?, ?, 'registration', 1, ?, ?, ?, ?)",
                    [$userId, $plan['id'], $amount, $method, $txn, $receipt]);
            }
            $pdo->commit();
            if ($role === 'owner') notify_admins('New hostel owner ' . $name . ' registered and paid ' . rs($amount) . '. Check and approve.', 'admin/dashboard.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            delete_receipt($receipt);              // the account was not saved, so remove the picture too
            throw $e;
        }

        flash('success', $role === 'owner'
            ? 'Account created. Your payment of ' . rs($amount) . ' is being checked. You can log in after the admin approves it.'
            : 'Account created. You can log in now.');
        redirect('login.php');
    }
}

// Which sign-up form? No choice yet = show the two big cards (Student / Hostel owner).
$selectedRole = $_POST['role'] ?? ($_GET['role'] ?? '');
if (!in_array($selectedRole, ['student', 'owner'], true)) $selectedRole = '';

$page_title   = $selectedRole === 'owner' ? 'Register as a hostel owner' : ($selectedRole === 'student' ? 'Create a student account' : 'Create account');
$page_scripts = $selectedRole === 'owner' ? ['assets/js/plan-total.js'] : [];
$layout = 'website';     // login and register use the website look
require __DIR__ . '/includes/header.php';

// Settings for the plan form (includes/payment_form.php)
$fee            = (int)setting('verification_fee', '1000');
$showMonths     = false;                       // the first payment is always 1 month
$selectedPlan   = (int)($_POST['plan_id'] ?? 0);
$selectedMonths = 1;
require __DIR__ . '/includes/auth_layout.php';
auth_open('register', $selectedRole);
?>
<?php if ($selectedRole === ''): ?>
      <!-- STEP 0: choose the kind of account -->
      <h1 class="h4 fw-bold mb-1">Create your account</h1>
      <p class="text-muted small mb-3">Who are you? Choose one.</p>
      <a href="<?= url('register.php?role=student') ?>" class="hh-role-card mb-3">
        <span class="hh-kpi-icon c-blue"><i class="bi bi-mortarboard-fill"></i></span>
        <span class="flex-grow-1">
          <strong class="d-block">I am a student <span class="badge bg-success ms-1">Free</span></strong>
          <span class="small text-muted">Find verified hostels near your university, compare them and send booking requests.</span>
        </span>
        <i class="bi bi-chevron-right"></i>
      </a>
      <a href="<?= url('register.php?role=owner') ?>" class="hh-role-card">
        <span class="hh-kpi-icon c-amber"><i class="bi bi-building-fill-add"></i></span>
        <span class="flex-grow-1">
          <strong class="d-block">I own a hostel</strong>
          <span class="small text-muted">List your hostel with a Verified badge and get booking requests. Plans from <?= rs(min(array_column(all_plans(), 'price'))) ?>/month.</span>
        </span>
        <i class="bi bi-chevron-right"></i>
      </a>
      <p class="mt-4 mb-0 small text-center">Already have an account? <a href="<?= url('login.php') ?>" class="fw-semibold">Login</a></p>

<?php else: ?>
      <a href="<?= url('register.php') ?>" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Change account type</a>
      <h1 class="h4 fw-bold mt-2 mb-1"><?= $selectedRole === 'owner' ? 'Register as a hostel owner' : 'Create a student account' ?></h1>
      <p class="text-muted small"><?= $selectedRole === 'owner'
          ? 'Three parts: your details, your plan, and your payment. The admin checks the payment, then you can add your hostel.'
          : 'Free forever. Takes one minute.' ?></p>

      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger py-2"><?= e($err) ?></div>
      <?php endforeach; ?>
      <?php if ($errors && $selectedRole === 'owner'): ?>
        <div class="alert alert-warning py-2 small">For safety, please choose your receipt picture again.</div>
      <?php endif; ?>

      <!-- enctype="multipart/form-data" is needed to upload a file (the owner's receipt) -->
      <form method="post" enctype="multipart/form-data" class="needs-check" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="role" value="<?= e($selectedRole) ?>">

        <?php if ($selectedRole === 'owner'): ?><div class="hh-form-part"><span class="hh-part-num">1</span> Your details</div><?php endif; ?>
        <div class="mb-3">
          <label class="form-label" for="name">Full name</label>
          <input type="text" id="name" name="name" class="form-control" value="<?= old('name') ?>" maxlength="100" required>
        </div>
        <div class="row">
          <div class="col-md-7 mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control" value="<?= old('email') ?>" required>
          </div>
          <div class="col-md-5 mb-3">
            <label class="form-label" for="phone">Phone<?= $selectedRole === 'student' ? ' <span class="text-muted small">(optional)</span>' : '' ?></label>
            <input type="text" id="phone" name="phone" class="form-control" value="<?= old('phone') ?>" placeholder="03xx xxxxxxx" <?= $selectedRole === 'owner' ? 'required' : '' ?>>
          </div>
        </div>
        <?php if ($selectedRole === 'student'): ?>
          <div class="mb-3">
            <label class="form-label" for="university_id">Your university <span class="text-muted small">(shows hostels near you first)</span></label>
            <select id="university_id" name="university_id" class="form-select">
              <option value="">Choose later</option>
              <?php foreach (all_universities() as $uni): ?>
                <option value="<?= (int)$uni['id'] ?>" <?= (int)($_POST['university_id'] ?? 0) === (int)$uni['id'] ? 'selected' : '' ?>><?= e($uni['name']) ?> (<?= e($uni['city']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label" for="password">Password</label>
            <input type="password" id="password" name="password" class="form-control" minlength="6" required>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label" for="confirm">Confirm password</label>
            <input type="password" id="confirm" name="confirm" class="form-control" minlength="6" required>
          </div>
        </div>

        <?php if ($selectedRole === 'owner'): ?>
          <div class="hh-form-part mt-2"><span class="hh-part-num">2</span> Choose your plan <span class="hh-part-num ms-3">3</span> Pay and upload the receipt</div>
          <p class="small text-muted">
            Every owner pays a one-time verification fee of <?= rs($fee) ?> and the first month of a plan.
            Pay to one of our accounts, then type the transaction ID and upload a picture of the receipt.
          </p>
          <div id="ownerPay"><?php require __DIR__ . '/includes/payment_form.php'; ?></div>
          <div class="alert alert-light border small mt-3 mb-3">
            <strong>What happens next?</strong> The admin checks your payment (usually within a day) and you can log in.
            Then you add your hostel in 6 easy steps: details, location on the map, facilities, rooms, photos, and send for verification.
          </div>
        <?php endif; ?>

        <button class="btn btn-primary btn-lg w-100"><?= $selectedRole === 'owner' ? 'Register and send payment' : 'Create my student account' ?></button>
      </form>
      <p class="mt-3 mb-0 small text-center">Already registered? <a href="<?= url('login.php') ?>" class="fw-semibold">Login</a></p>
<?php endif; ?>
<?php auth_close(); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
