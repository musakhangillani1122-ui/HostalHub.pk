<?php
// owner/photos.php?hostel=5 - labeled photos of one hostel.
// Required before verification: front gate, room, washroom and kitchen.
// Every photo gets two fingerprints; a photo already used by another hostel is flagged for the admin.
require_once __DIR__ . '/../includes/init.php';

$user   = require_role('owner');
$hostel = find_owner_hostel((int)($_GET['hostel'] ?? 0), $user['id']);
if (!$hostel) { flash('danger', 'Hostel not found.'); redirect('owner/hostels.php'); }

$plan     = owner_plan($user['id']);
$maxPhoto = $plan ? (int)$plan['max_photos'] : 0;
$count    = (int)db_val('SELECT COUNT(*) FROM hostel_photos WHERE hostel_id = ?', [$hostel['id']]);
$back     = 'owner/photos.php?hostel=' . $hostel['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $photo = db_one('SELECT * FROM hostel_photos WHERE id = ? AND hostel_id = ?', [(int)($_POST['photo_id'] ?? 0), $hostel['id']]);
        if ($photo) {
            db_run('DELETE FROM hostel_photos WHERE id = ?', [$photo['id']]);
            $path = PHOTO_DIR . '/' . basename($photo['filename']);
            if (is_file($path)) unlink($path);
            flash('info', 'Photo deleted.');
        }
        redirect($back);
    }

    if ($action === 'upload') {
        if (!$plan || !$plan['is_active']) {
            flash('warning', 'You need an active plan to upload photos.');
        } elseif ($count >= $maxPhoto) {
            flash('warning', 'Your ' . $plan['name'] . ' plan allows ' . $maxPhoto . ' photos per hostel. Delete one or upgrade your plan.');
        } else {
            [$ok, $msg] = save_hostel_photo($_FILES['photo'] ?? [], (int)$hostel['id'], $_POST['label'] ?? '', trim($_POST['caption'] ?? ''));
            if ($ok && $hostel['status'] === 'approved') {
                // New photos on a verified hostel must be checked again.
                db_run("UPDATE hostels SET status = 'pending', verified_at = NULL WHERE id = ?", [$hostel['id']]);
                $msg .= ' The admin will verify the hostel again before it is shown.';
            }
            flash($ok ? (strpos($msg, 'looks like') !== false ? 'warning' : 'success') : 'danger', $msg);
        }
        redirect($back);
    }
}

$photos = db_all('SELECT * FROM hostel_photos WHERE hostel_id = ? ORDER BY FIELD(label, "front_gate","room","washroom","kitchen","facility","other"), id', [$hostel['id']]);
$labels = photo_labels();
$have   = array_unique(array_column($photos, 'label'));
// Pre-select the first required photo that is still missing (or "Facility" when all are there).
$stillMissing = array_values(array_diff(required_photo_labels(), $have));
$defaultLabel = $stillMissing[0] ?? 'facility';

$page_title   = 'Photos - ' . $hostel['name'];
$navActive    = 'owner/hostels.php';
$page_scripts = ['assets/js/photo-preview.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-9">
    <?php require __DIR__ . '/../includes/owner_hostel_tabs.php'; ?>

    <div class="row g-3">
      <div class="col-md-5 order-md-2">
        <div class="hh-panel">
          <h1 class="h5 mb-2">Upload a photo</h1>

          <!-- Checklist of required photos -->
          <ul class="list-unstyled small mb-3">
            <?php foreach (required_photo_labels() as $req): ?>
              <li>
                <?= in_array($req, $have, true)
                    ? '<i class="bi bi-check-circle-fill text-success"></i>'
                    : '<i class="bi bi-circle text-muted"></i>' ?>
                <?= e($labels[$req]) ?> <span class="text-muted">(required)</span>
              </li>
            <?php endforeach; ?>
            <li><i class="bi bi-plus-circle text-muted"></i> One photo of each facility you ticked <span class="text-muted">(recommended)</span></li>
          </ul>

          <form method="post" enctype="multipart/form-data" class="needs-check" novalidate>
            <?= csrf_field() ?>
            <div class="mb-2">
              <label class="form-label" for="photo">Photo</label>
              <input type="file" id="photo" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp" required data-preview="#photoPreview">
              <div class="form-text">Your own real photo, JPG/PNG/WEBP, up to <?= PHOTO_MAX_MB ?> MB.</div>
            </div>
            <!-- JavaScript shows the chosen picture here before uploading -->
            <img id="photoPreview" class="hh-preview d-none mb-2" alt="Preview">
            <div class="mb-2">
              <label class="form-label" for="label">What does it show?</label>
              <select id="label" name="label" class="form-select" required>
                <?php foreach ($labels as $key => $text): ?>
                  <option value="<?= e($key) ?>" <?= $key === $defaultLabel ? 'selected' : '' ?>><?= e($text) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label" for="caption">Caption <span class="text-muted small">(optional)</span></label>
              <input type="text" id="caption" name="caption" class="form-control" maxlength="120" placeholder="e.g. Wi-Fi router, study room">
            </div>
            <button name="action" value="upload" class="btn btn-primary w-100" <?= $count >= $maxPhoto ? 'disabled' : '' ?>>
              <i class="bi bi-upload"></i> Upload
            </button>
            <div class="small text-muted mt-2"><?= $count ?> of <?= $maxPhoto ?> photos used (<?= e($plan['name'] ?? 'no') ?> plan)</div>
          </form>
        </div>
      </div>

      <div class="col-md-7 order-md-1">
        <div class="hh-panel">
          <h2 class="h5 mb-3">Photos</h2>
          <?php if (!$photos): ?>
            <p class="text-muted mb-0">No photos yet. Start with the front gate.</p>
          <?php else: ?>
            <div class="row g-2">
              <?php foreach ($photos as $p): ?>
                <div class="col-6">
                  <div class="hh-photo <?= $p['flagged'] ? 'hh-photo-flagged' : '' ?>">
                    <img src="<?= photo_url($p['filename']) ?>" alt="<?= e($labels[$p['label']]) ?>">
                    <div class="d-flex justify-content-between align-items-center p-2">
                      <div class="small">
                        <strong><?= e($labels[$p['label']]) ?></strong>
                        <?php if ($p['caption']): ?><div class="text-muted"><?= e($p['caption']) ?></div><?php endif; ?>
                        <?php if ($p['flagged']): ?><div class="text-danger"><i class="bi bi-exclamation-triangle"></i> Looks like another hostel's photo</div><?php endif; ?>
                      </div>
                      <form method="post" onsubmit="return confirm('Delete this photo?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="photo_id" value="<?= (int)$p['id'] ?>">
                        <button name="action" value="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                      </form>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
