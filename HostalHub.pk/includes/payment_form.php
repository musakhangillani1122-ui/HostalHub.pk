<?php
// includes/payment_form.php - the "choose a plan and pay" part of a form.
// Used by register.php (new owner) and owner/plan.php (renew or change plan),
// so the plan cards and payment fields look the same everywhere.
//
// The page sets these before including this file:
//   $fee            verification fee to add (0 when renewing)
//   $showMonths     true = the owner can pick 1, 3 or 12 months
//   $selectedPlan   plan id that is ticked
//   $selectedMonths months that are selected
//   $currentPlanId  (optional) the owner's plan now, to label it "Your plan"

$plans         = all_plans();
$currentPlanId = $currentPlanId ?? 0;

// Work out the first total in PHP, so it is correct even before JavaScript runs.
$firstPlan = null;
foreach ($plans as $p) { if ((int)$p['id'] === (int)$selectedPlan) $firstPlan = $p; }
$firstPlan  = $firstPlan ?? $plans[0];
$firstCost  = plan_cost($firstPlan, (int)$selectedMonths);
?>
<div data-plan-form data-fee="<?= (int)$fee ?>">

  <!-- 1. Plan cards: each one is a radio button styled as a card -->
  <div class="row g-2 mb-3">
    <?php foreach ($plans as $p): ?>
      <div class="col-md-4">
        <input type="radio" class="btn-check" name="plan_id" id="plan<?= (int)$p['id'] ?>"
               value="<?= (int)$p['id'] ?>" data-price="<?= (int)$p['price'] ?>" data-name="<?= e($p['name']) ?>"
               <?= (int)$p['id'] === (int)$firstPlan['id'] ? 'checked' : '' ?>>
        <label class="hh-plan" for="plan<?= (int)$p['id'] ?>">
          <span class="fw-semibold"><?= e($p['name']) ?></span>
          <?php if ((int)$p['id'] === (int)$currentPlanId): ?>
            <span class="badge bg-secondary ms-1">Your plan</span>
          <?php endif; ?>
          <span class="hh-plan-price d-block"><?= rs($p['price']) ?><small class="text-muted fw-normal"> /month</small></span>
          <span class="small text-muted d-block">
            <?= e(hostel_limit_text((int)$p['max_hostels'])) ?> &middot; <?= (int)$p['max_photos'] ?> photos each
            <?= $p['top_placement'] ? '&middot; Top of search' : '' ?>
          </span>
        </label>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- 2. How many months (only when renewing) -->
  <?php if ($showMonths): ?>
    <div class="mb-3">
      <label class="form-label" for="months">Pay for</label>
      <select id="months" name="months" class="form-select">
        <?php foreach (month_options() as $m => $label): ?>
          <option value="<?= $m ?>" <?= (int)$selectedMonths === $m ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  <?php else: ?>
    <input type="hidden" name="months" value="1">
  <?php endif; ?>

  <!-- 3. The bill. JavaScript (assets/js/plan-total.js) updates it when the owner changes the plan. -->
  <div class="hh-total mb-3">
    <?php if ($fee > 0): ?>
      <div class="d-flex justify-content-between"><span>Verification fee (one time)</span><span><?= rs($fee) ?></span></div>
    <?php endif; ?>
    <div class="d-flex justify-content-between">
      <span id="planLine"><?= e($firstPlan['name']) ?> plan, <?= (int)$selectedMonths ?> month(s)</span>
      <span id="planCost"><?= rs($firstCost) ?></span>
    </div>
    <hr class="my-2">
    <div class="d-flex justify-content-between fw-bold">
      <span>Total to pay</span><span id="totalAmount"><?= rs($fee + $firstCost) ?></span>
    </div>
  </div>

  <!-- 4. Where to send the money -->
  <div class="hh-paybox mb-3 small">
    <div class="fw-semibold mb-1"><i class="bi bi-wallet2"></i> Send the total to one of these accounts, then fill in the details below:</div>
    <div><strong>JazzCash:</strong> <?= e(setting('pay_jazzcash')) ?></div>
    <div><strong>Easypaisa:</strong> <?= e(setting('pay_easypaisa')) ?></div>
    <div><strong>Bank:</strong> <?= e(setting('pay_bank')) ?></div>
  </div>

  <!-- 5. Proof of payment. data-pay-required = JavaScript makes these required when they are visible. -->
  <div class="row">
    <div class="col-md-5 mb-3">
      <label class="form-label" for="method">Paid with</label>
      <select id="method" name="method" class="form-select" data-pay-required>
        <option value="">Choose...</option>
        <?php foreach (payment_methods() as $key => $label): ?>
          <option value="<?= e($key) ?>" <?= ($_POST['method'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-7 mb-3">
      <label class="form-label" for="transaction_id">Transaction ID</label>
      <input type="text" id="transaction_id" name="transaction_id" class="form-control" maxlength="40"
             value="<?= old('transaction_id') ?>" placeholder="From your SMS or receipt" data-pay-required>
    </div>
  </div>
  <div class="mb-3">
    <label class="form-label" for="receipt">Receipt screenshot</label>
    <input type="file" id="receipt" name="receipt" class="form-control" accept="image/jpeg,image/png,image/webp" data-pay-required>
    <div class="form-text">JPG, PNG or WEBP, up to 3 MB. The admin checks it before your plan starts.</div>
  </div>
</div>
