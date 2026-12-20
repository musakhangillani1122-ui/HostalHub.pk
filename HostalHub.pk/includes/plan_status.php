<?php
// includes/plan_status.php - the box that shows the owner's plan (active, ending soon, expired or none).
// Used on owner/dashboard.php and owner/plan.php. The page must set $plan = owner_plan(...) first.
// $showRenewButton (optional) adds a "Renew / change plan" button.
$showRenewButton = $showRenewButton ?? false;
?>
<?php if (!$plan): ?>
  <div class="hh-panel hh-plan-status hh-expired mb-4">
    <h2 class="h6 mb-1"><i class="bi bi-exclamation-circle text-danger"></i> You have no active plan</h2>
    <p class="mb-0 small">Choose a plan and send your payment. Your hostels are shown to students after the admin approves it.</p>
    <?php if ($showRenewButton): ?>
      <a href="<?= url('owner/plan.php') ?>" class="btn btn-sm btn-primary mt-2">Choose a plan</a>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="hh-panel hh-plan-status mb-4 <?= $plan['is_active'] ? '' : 'hh-expired' ?>">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <div class="small text-muted">Current plan</div>
        <div class="h5 mb-1">
          <?= e($plan['name']) ?>
          <?= $plan['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Expired</span>' ?>
        </div>
        <div class="small">
          <?= e(hostel_limit_text((int)$plan['max_hostels'])) ?> &middot; <?= (int)$plan['max_photos'] ?> photos each
          <?= $plan['top_placement'] ? '&middot; Top of search' : '' ?>
        </div>
      </div>
      <div class="text-md-end">
        <?php if ($plan['is_active']): ?>
          <div class="hh-stat-num"><?= (int)$plan['days_left'] ?> <small class="fs-6 fw-normal">days left</small></div>
          <div class="small text-muted">Paid until <?= e(date('d M Y', strtotime($plan['end_date']))) ?></div>
        <?php else: ?>
          <div class="small text-danger">Ended on <?= e(date('d M Y', strtotime($plan['end_date']))) ?>.<br>Your hostels are hidden from students.</div>
        <?php endif; ?>
        <?php if ($showRenewButton): ?>
          <a href="<?= url('owner/plan.php') ?>" class="btn btn-sm btn-primary mt-2">Renew / change plan</a>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($plan['is_active'] && $plan['days_left'] <= 5): ?>
      <div class="alert alert-warning py-2 small mt-3 mb-0">Your plan ends in <?= (int)$plan['days_left'] ?> day(s). Renew now so your hostels stay visible.</div>
    <?php endif; ?>
  </div>
<?php endif; ?>
