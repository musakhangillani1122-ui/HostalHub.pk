<?php
// includes/hostel_buttons.php - the small "Compare" and "Save" (shortlist) buttons of one hostel.
// The page must set: $h (the hostel row), $compare (ids in the compare list), $saved (shortlist ids), $user.
$inCompare = in_array((int)$h['id'], array_map('intval', $compare), true);
$isSaved   = in_array((int)$h['id'], array_map('intval', $saved), true);
$here      = ltrim(substr($_SERVER['REQUEST_URI'], strlen(BASE_URL)), '/');   // come back to this same page
?>
<form method="post" action="<?= url('compare_action.php') ?>" class="d-inline">
  <?= csrf_field() ?>
  <input type="hidden" name="hostel_id" value="<?= (int)$h['id'] ?>">
  <input type="hidden" name="back" value="<?= e($here) ?>">
  <button name="action" value="<?= $inCompare ? 'remove' : 'add' ?>"
          class="btn btn-sm hh-compare-btn <?= $inCompare ? 'is-on' : '' ?>"
          title="<?= $inCompare ? 'Remove from compare' : 'Add to compare (up to ' . COMPARE_MAX . ')' ?>">
    <i class="bi <?= $inCompare ? 'bi-check2-square' : 'bi-plus-square' ?>"></i> <?= $inCompare ? 'In compare' : 'Compare' ?>
  </button>
</form>
<?php if ($user && $user['role'] === 'student'): ?>
  <form method="post" action="<?= url('student/shortlist_toggle.php') ?>" class="d-inline">
    <?= csrf_field() ?>
    <input type="hidden" name="hostel_id" value="<?= (int)$h['id'] ?>">
    <input type="hidden" name="back" value="<?= e($here) ?>">
    <button class="btn btn-sm <?= $isSaved ? 'btn-danger' : 'btn-outline-danger' ?>" title="<?= $isSaved ? 'Remove from shortlist' : 'Save to shortlist' ?>">
      <i class="bi <?= $isSaved ? 'bi-heart-fill' : 'bi-heart' ?>"></i><?= !empty($showSaveText) ? ($isSaved ? ' Saved' : ' Save') : '' ?>
    </button>
  </form>
<?php endif; ?>
