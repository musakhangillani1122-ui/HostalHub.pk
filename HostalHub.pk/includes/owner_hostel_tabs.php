<?php
// includes/owner_hostel_tabs.php - top part of the owner's "register / manage hostel" pages.
// Shows the hostel name and status, and the 6 steps to get a hostel verified:
//   1 Details  2 Location on the map  3 Facilities  4 Rooms  5 Photos  6 Send for verification
// Each step gets a green tick when it is done, and a "Next step" button points to the first step not done.
// The page sets $hostel (or null on the "Add a hostel" page) and may set $stepNow (1-6) to mark the open step.
$hid        = $hostel ? (int)$hostel['id'] : 0;
$tabPage    = basename($_SERVER['SCRIPT_NAME']);
$roomCount  = $hid ? (int)db_val('SELECT COUNT(*) FROM rooms WHERE hostel_id = ?', [$hid]) : 0;
$photoCount = $hid ? (int)db_val('SELECT COUNT(*) FROM hostel_photos WHERE hostel_id = ?', [$hid]) : 0;
$facCount   = $hid ? (int)db_val('SELECT COUNT(*) FROM hostel_facilities WHERE hostel_id = ?', [$hid]) : 0;
$missing    = $hid ? missing_photo_labels($hid) : array_keys(array_flip(required_photo_labels()));
$hasPin     = $hostel && $hostel['latitude'] !== null && $hostel['longitude'] !== null;
$sent       = $hostel && in_array($hostel['status'], ['pending', 'approved', 'suspended'], true);
$canSubmit  = $hostel && in_array($hostel['status'], ['draft', 'rejected'], true);
$ready      = $hasPin && $roomCount > 0 && !$missing;
$labels     = photo_labels();
$formUrl    = $hid ? 'owner/hostel_form.php?id=' . $hid : 'owner/hostel_form.php';

// [number, title, short note, link, done?]
$steps = [
    [1, 'Details',    'Name, phone, rules',            $formUrl . '#part-details',    (bool)$hostel],
    [2, 'Location',   $hasPin ? 'Pinned on the map' : 'Pin it on the map', $formUrl . '#part-location', $hasPin],
    [3, 'Facilities', $facCount ? $facCount . ' ticked' : 'Wi-Fi, meals ...', $formUrl . '#part-facilities', $facCount > 0],
    [4, 'Rooms',      $roomCount ? $roomCount . ' room size' . ($roomCount === 1 ? '' : 's') : 'Sizes, rent, seats', $hid ? 'owner/rooms.php?hostel=' . $hid : '', $roomCount > 0],
    [5, 'Photos',     $missing ? count($missing) . ' required missing' : $photoCount . ' uploaded', $hid ? 'owner/photos.php?hostel=' . $hid : '', $hid && !$missing],
    [6, 'Verification', $sent ? ($hostel['status'] === 'approved' ? 'Verified' : ($hostel['status'] === 'pending' ? 'Waiting for admin' : 'Suspended')) : 'Send to the admin', '', $hostel && $hostel['status'] === 'approved'],
];
if (!isset($stepNow)) $stepNow = ['hostel_form.php' => 1, 'rooms.php' => 4, 'photos.php' => 5][$tabPage] ?? 1;
$next = null;
foreach ($steps as $s) { if (!$s[4] && $s[0] < 6) { $next = $s; break; } }
?>
<div class="hh-panel mb-3">
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
      <div class="small text-muted"><?= $hostel ? 'Register your hostel' : 'Register a new hostel' ?></div>
      <h2 class="h5 mb-1"><?= $hostel ? e($hostel['name']) . ' ' . status_badge($hostel['status']) : 'New hostel' ?></h2>
      <?php if ($hostel): ?><div class="small"><?= e(hostel_status_text($hostel['status'])) ?></div><?php endif; ?>
      <?php if ($hostel && $hostel['status'] === 'rejected' && $hostel['admin_note']): ?>
        <div class="small text-danger">Admin's reason: <?= e($hostel['admin_note']) ?></div>
      <?php endif; ?>
    </div>
    <div class="text-end">
      <?php if ($hostel && $hostel['status'] === 'approved'): ?>
        <a href="<?= url('hostel.php?id=' . $hid) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i> View as student</a>
      <?php elseif ($canSubmit && $ready): ?>
        <form method="post" action="<?= url('owner/hostel_submit.php') ?>" class="d-inline">
          <?= csrf_field() ?><input type="hidden" name="hostel_id" value="<?= $hid ?>">
          <button class="btn btn-success"><i class="bi bi-send-check"></i> Step 6: Send for verification</button>
        </form>
      <?php elseif ($next && $hid): ?>
        <a href="<?= url($next[3]) ?>" class="btn btn-primary btn-sm">Next: step <?= $next[0] ?>, <?= e($next[1]) ?> <i class="bi bi-arrow-right"></i></a>
      <?php endif; ?>
    </div>
  </div>

  <!-- The 6 steps -->
  <ol class="hh-steps6">
    <?php foreach ($steps as [$num, $title, $note, $link, $done]):
      $cls = $done ? 'done' : ($num === $stepNow ? 'now' : '');
      $locked = !$link && $num !== 6; ?>
      <li class="<?= $cls ?> <?= $locked ? 'locked' : '' ?> <?= $num === $stepNow ? 'now' : '' ?>">
        <?php if ($link): ?><a href="<?= url($link) ?>"><?php else: ?><span><?php endif; ?>
          <span class="hh-step-dot"><?= $done ? '<i class="bi bi-check-lg"></i>' : $num ?></span>
          <span class="hh-step-text"><strong><?= e($title) ?></strong><small><?= e($note) ?></small></span>
        <?php if ($link): ?></a><?php else: ?></span><?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>
  <?php if ($canSubmit && !$ready && $hid): ?>
    <div class="small text-muted mt-2"><i class="bi bi-info-circle"></i> Before step 6 you still need:
      <?= implode(', ', array_filter([
          $hasPin ? '' : 'the map location (step 2)',
          $roomCount ? '' : 'at least 1 room size (step 4)',
          $missing ? 'photos of ' . implode(', ', array_map(fn($l) => $labels[$l], $missing)) . ' (step 5)' : '',
      ])) ?>.
    </div>
  <?php endif; ?>
</div>
