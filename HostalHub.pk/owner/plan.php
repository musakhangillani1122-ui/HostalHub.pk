<?php
// owner/plan.php - the owner's plan: what he has now, renew or change it, and his payment history.
require_once __DIR__ . '/../includes/init.php';

$user    = require_role('owner');
$ownerId = $user['id'];
$errors  = [];

$plan    = owner_plan($ownerId);       // null = never had a plan
$pending = pending_payment($ownerId);  // a payment still waiting for the admin

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    // Only one payment can wait at a time, so the admin is never confused by two.
    if ($pending) {
        $errors[] = 'You already have a payment waiting for the admin. Please wait until it is checked.';
    }

    $newPlan = find_plan((int)($_POST['plan_id'] ?? 0));
    $months  = (int)($_POST['months'] ?? 1);
    $method  = $_POST['method'] ?? '';
    $txn     = trim($_POST['transaction_id'] ?? '');

    if (!$newPlan) $errors[] = 'Choose a plan.';
    if (!array_key_exists($months, month_options())) $errors[] = 'Choose how many months.';
    check_payment_fields($method, $txn, $errors);

    $receipt = null;
    if (!$errors) {
        $receipt = save_receipt($_FILES['receipt'] ?? null, $uploadError);
        if (!$receipt) $errors[] = $uploadError;
    }

    if (!$errors) {
        $amount = plan_cost($newPlan, $months);      // calculated on the server, never taken from the browser
        try {
            db_run("INSERT INTO payments (owner_id, plan_id, purpose, months, amount, method, transaction_id, receipt_file)
                    VALUES (?, ?, 'renewal', ?, ?, ?, ?, ?)",
                [$ownerId, $newPlan['id'], $months, $amount, $method, $txn, $receipt]);
        } catch (Throwable $e) {
            delete_receipt($receipt);
            throw $e;
        }
        notify_admins($user['name'] . ' sent a payment of ' . rs($amount) . ' for the ' . $newPlan['name'] . ' plan.', 'admin/payments.php');
        flash('success', 'Payment of ' . rs($amount) . ' sent. Your plan will update as soon as the admin checks it.');
        redirect('owner/plan.php');
    }
}

// Payment history, newest first
$history = db_all(
    "SELECT pay.*, p.name AS plan_name
       FROM payments pay JOIN plans p ON p.id = pay.plan_id
      WHERE pay.owner_id = ?
      ORDER BY pay.created_at DESC, pay.id DESC",
    [$ownerId]
);
$methods = payment_methods();

$page_title   = 'My plan';
$page_scripts = ['assets/js/plan-total.js'];
require __DIR__ . '/../includes/header.php';

// Settings for the plan form (includes/payment_form.php)
$fee            = 0;                                  // the verification fee is paid only once
$showMonths     = true;
$currentPlanId  = $plan['plan_id'] ?? 0;
$selectedPlan   = (int)($_POST['plan_id'] ?? $currentPlanId);
$selectedMonths = (int)($_POST['months'] ?? 1);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">My plan</h1>
    <p class="text-muted mb-0">Your hostels are shown to students only while your plan is active.</p>
  </div>

</div>

<div class="row g-4">
  <!-- Left: current plan + renew form -->
  <div class="col-lg-7">
    <?php require __DIR__ . '/../includes/plan_status.php'; ?>

    <div class="hh-panel">
      <?php if ($pending): ?>
        <h2 class="h5"><i class="bi bi-hourglass-split"></i> Payment waiting for the admin</h2>
        <p class="mb-0">
          You sent <strong><?= rs($pending['amount']) ?></strong> for the <strong><?= e($pending['plan_name']) ?></strong> plan
          (<?= (int)$pending['months'] ?> month(s)) on <?= e(date('d M Y', strtotime($pending['created_at']))) ?>.
          Transaction ID <code><?= e($pending['transaction_id']) ?></code>. You can send a new payment after it is checked.
        </p>
      <?php else: ?>
        <h2 class="h5 mb-1"><?= $plan ? 'Renew or change your plan' : 'Choose a plan' ?></h2>
        <p class="small text-muted">
          Same plan: the new months are added after your current plan ends.
          Different plan: it starts as soon as the admin approves it, and the old plan stops.
        </p>

        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger py-2"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="post" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <?php require __DIR__ . '/../includes/payment_form.php'; ?>
          <button class="btn btn-primary w-100"><i class="bi bi-send"></i> Send payment for checking</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <!-- Right: payment history -->
  <div class="col-lg-5">
    <div class="hh-panel">
      <h2 class="h5 mb-3"><i class="bi bi-clock-history"></i> My payments</h2>
      <?php if (!$history): ?>
        <p class="text-muted mb-0">No payments yet.</p>
      <?php else: ?>
        <ul class="list-group list-group-flush">
          <?php foreach ($history as $h): ?>
            <li class="list-group-item px-0">
              <div class="d-flex justify-content-between">
                <span><strong><?= rs($h['amount']) ?></strong> &middot; <?= e($h['plan_name']) ?>, <?= (int)$h['months'] ?> month(s)</span>
                <?= status_badge($h['status']) ?>
              </div>
              <div class="small text-muted">
                <?= e(date('d M Y', strtotime($h['created_at']))) ?> &middot; <?= e($methods[$h['method']] ?? '') ?>
                &middot; <?= $h['purpose'] === 'registration' ? 'Registration (incl. verification fee)' : 'Renewal' ?>
              </div>
              <?php if ($h['status'] === 'rejected' && $h['admin_note']): ?>
                <div class="small text-danger">Reason: <?= e($h['admin_note']) ?></div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
