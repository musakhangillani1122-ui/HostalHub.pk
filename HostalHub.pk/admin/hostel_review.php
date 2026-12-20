<?php
// admin/hostel_review.php?id=5 - verify one hostel with the 4-point checklist:
//   photos OK, address OK, phone OK, owner identity OK.
// The Verified badge (status 'approved') is only possible when all 4 are ticked.
require_once __DIR__ . '/../includes/init.php';

$admin  = require_role('admin');
$id     = (int)($_GET['id'] ?? 0);
$hostel = db_one('SELECT h.*, un.name AS uni_name, u.name AS owner_name, u.email AS owner_email, u.phone AS owner_phone, u.created_at AS owner_since, u.status AS owner_status
                    FROM hostels h JOIN users u ON u.id = h.owner_id LEFT JOIN universities un ON un.id = h.university_id WHERE h.id = ?', [$id]);
if (!$hostel) { flash('danger', 'Hostel not found.'); redirect('admin/hostels.php'); }

$checks = db_one('SELECT * FROM hostel_checks WHERE hostel_id = ?', [$id])
       ?: ['photos_ok' => 0, 'address_ok' => 0, 'phone_ok' => 0, 'owner_ok' => 0, 'notes' => '', 'checked_at' => null];
$checkNames = ['photos_ok' => 'Photos are real and match the labels (gate, room, washroom, kitchen, facilities)',
               'address_ok' => 'Address exists, the map pin is on it, and it matches the area / distance given',
               'phone_ok' => 'Called the contact phone and the owner answered',
               'owner_ok' => 'Owner identity checked (CNIC / property papers)'];
$self = 'admin/hostel_review.php?id=' . $id;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $action = $_POST['action'] ?? '';

    // 1. Save the checklist (every action saves it first)
    $ticks = [];
    foreach (array_keys($checkNames) as $k) $ticks[$k] = isset($_POST[$k]) ? 1 : 0;
    $notes = mb_substr(trim($_POST['notes'] ?? ''), 0, 255);
    db_run('INSERT INTO hostel_checks (hostel_id, photos_ok, address_ok, phone_ok, owner_ok, notes, admin_id, checked_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE photos_ok = VALUES(photos_ok), address_ok = VALUES(address_ok), phone_ok = VALUES(phone_ok),
                                    owner_ok = VALUES(owner_ok), notes = VALUES(notes), admin_id = VALUES(admin_id), checked_at = NOW()',
        [$id, $ticks['photos_ok'], $ticks['address_ok'], $ticks['phone_ok'], $ticks['owner_ok'], $notes, $admin['id']]);

    // 2. The decision
    if ($action === 'approve') {
        if (array_sum($ticks) < 4) {
            flash('warning', 'Tick all 4 checks before giving the Verified badge.');
        } elseif ($hostel['owner_status'] !== 'active') {
            flash('warning', 'The owner account is not active.');
        } elseif (!db_val('SELECT COUNT(*) FROM rooms WHERE hostel_id = ?', [$id])) {
            flash('warning', 'This hostel has no rooms.');
        } else {
            db_run("UPDATE hostels SET status = 'approved', verified_at = NOW(), admin_note = NULL WHERE id = ?", [$id]);
            notify((int)$hostel['owner_id'], 'Congratulations! ' . $hostel['name'] . ' is verified and now visible to students.', 'owner/hostels.php');
            flash('success', $hostel['name'] . ' is verified and now visible to students.');
            redirect('admin/hostels.php');
        }
    } elseif ($action === 'reject') {
        $reason = trim($_POST['reason'] ?? '');
        if ($reason === '') {
            flash('warning', 'Write the reason, so the owner knows what to fix.');
        } else {
            db_run("UPDATE hostels SET status = 'rejected', admin_note = ?, verified_at = NULL WHERE id = ?", [mb_substr($reason, 0, 255), $id]);
            notify((int)$hostel['owner_id'], $hostel['name'] . ' was not verified: ' . $reason . '. Fix it and send it again.', 'owner/hostels.php');
            flash('info', $hostel['name'] . ' was rejected. The owner sees your reason.');
            redirect('admin/hostels.php');
        }
    } elseif ($action === 'suspend') {
        db_run("UPDATE hostels SET status = 'suspended', admin_note = ? WHERE id = ?", [mb_substr(trim($_POST['reason'] ?? '') ?: 'Suspended by the admin.', 0, 255), $id]);
        notify((int)$hostel['owner_id'], $hostel['name'] . ' was suspended by the admin and is hidden from students.', 'owner/hostels.php');
        flash('info', $hostel['name'] . ' is suspended and hidden from students.');
    } elseif ($action === 'reactivate') {
        db_run("UPDATE hostels SET status = 'approved', admin_note = NULL WHERE id = ?", [$id]);
        notify((int)$hostel['owner_id'], $hostel['name'] . ' is visible to students again.', 'owner/hostels.php');
        flash('success', $hostel['name'] . ' is visible again.');
    } else {
        flash('success', 'Checklist saved.');
    }
    redirect($self);
}

$photos  = db_all('SELECT p.*, d.name AS duplicate_name FROM hostel_photos p LEFT JOIN hostels d ON d.id = p.duplicate_of
                    WHERE p.hostel_id = ? ORDER BY FIELD(p.label, "front_gate","room","washroom","kitchen","facility","other"), p.id', [$id]);
$rooms   = db_all('SELECT * FROM rooms WHERE hostel_id = ? ORDER BY rent', [$id]);
$facs    = array_column(hostel_facilities($id), 'name');
$reports = db_all("SELECT r.*, u.name AS student_name FROM reports r JOIN users u ON u.id = r.student_id
                    WHERE r.hostel_id = ? ORDER BY r.status = 'open' DESC, r.created_at DESC", [$id]);
$plan    = owner_plan((int)$hostel['owner_id']);
$labels  = photo_labels();
$missing = missing_photo_labels($id);

$page_title = 'Verify ' . $hostel['name'];
$use_map    = true;
$mapLinks   = map_links($hostel);
$navActive  = $hostel['status'] === 'pending' ? 'admin/hostels.php?status=pending' : 'admin/hostels.php?status=all';
require __DIR__ . '/../includes/header.php';
?>
<a href="<?= url('admin/hostels.php') ?>" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> All hostels</a>
<div class="d-flex flex-wrap justify-content-between align-items-start mt-1 mb-3">
  <div>
    <h1 class="h4 mb-1"><?= e($hostel['name']) ?> <?= status_badge($hostel['status']) ?></h1>
    <div class="text-muted small"><?= e($hostel['address']) ?> &middot; <?= e($hostel['area'] . ', ' . $hostel['city']) ?> &middot; <?= e($hostel['distance_km']) ?> km from <?= e($hostel['uni_name'] ?? 'university') ?> &middot; <?= e(ucfirst($hostel['type'])) ?></div>
    <?php if ($hostel['admin_note']): ?><div class="small text-danger">Note to owner: <?= e($hostel['admin_note']) ?></div><?php endif; ?>
  </div>
  <a href="<?= url('hostel.php?id=' . $id) ?>" target="_blank" class="btn btn-sm btn-outline-secondary mt-2 mt-md-0"><i class="bi bi-eye"></i> Preview page</a>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <!-- Photos with warnings -->
    <div class="hh-panel mb-4">
      <h2 class="h5 mb-1">Photos (<?= count($photos) ?>)</h2>
      <?php if ($missing): ?><div class="small text-danger mb-2">Missing required: <?= e(implode(', ', array_map(fn($l) => $labels[$l], $missing))) ?></div><?php endif; ?>
      <p class="small text-muted">A red border means the system found the same or a look-alike photo in another hostel.</p>
      <div class="row g-2">
        <?php foreach ($photos as $p): ?>
          <div class="col-6 col-md-4">
            <div class="hh-photo <?= $p['flagged'] ? 'hh-photo-flagged' : '' ?>">
              <a href="<?= photo_url($p['filename']) ?>" target="_blank"><img src="<?= photo_url($p['filename']) ?>" alt=""></a>
              <div class="p-2 small">
                <strong><?= e($labels[$p['label']]) ?></strong><?= $p['caption'] ? ' &middot; ' . e($p['caption']) : '' ?>
                <?php if ($p['flagged']): ?>
                  <div class="text-danger"><i class="bi bi-exclamation-triangle"></i> Also used by
                    <a href="<?= url('admin/hostel_review.php?id=' . (int)$p['duplicate_of']) ?>"><?= e($p['duplicate_name'] ?? 'another hostel') ?></a></div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="hh-panel mb-4">
      <h2 class="h5">Details</h2>
      <p class="small" style="white-space: pre-line"><?= e($hostel['description']) ?></p>
      <?php if ($hostel['rules']): ?><p class="small text-muted" style="white-space: pre-line"><strong>Rules:</strong> <?= e($hostel['rules']) ?></p><?php endif; ?>
      <h3 class="h6 mt-3 mb-2">Facilities the owner says the hostel has (<?= count($facs) ?>)</h3>
      <div class="mb-3"><?= facility_grid(hostel_facilities($id)) ?></div>
      <h3 class="h6 mb-2">Rooms</h3>
      <table class="table table-sm small mb-0">
        <thead><tr><th>Room</th><th>Rent</th><th>Seats</th></tr></thead>
        <tbody><?php foreach ($rooms as $r): ?><tr><td><?= e($r['room_type']) ?></td><td><?= rs($r['rent']) ?></td><td><?= (int)$r['available_seats'] ?> / <?= (int)$r['total_seats'] ?></td></tr><?php endforeach; ?></tbody>
      </table>
    </div>

    <!-- Location: does the pin match the address? (check 2 of the checklist) -->
    <div class="hh-panel mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h2 class="h5 mb-0">Location</h2>
        <a href="<?= e($mapLinks[0]) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="bi bi-map"></i> Open in Google Maps</a>
      </div>
      <p class="small mb-2"><i class="bi bi-geo-alt-fill text-danger"></i> <?= e(full_address($hostel)) ?></p>
      <?php if ($hostel['latitude'] !== null): ?>
        <div class="hh-map" data-map data-lat="<?= e($hostel['latitude']) ?>" data-lng="<?= e($hostel['longitude']) ?>" data-title="<?= e($hostel['name']) ?>"></div>
        <div class="small text-muted mt-2">Check that the pin is on the address above and about <?= e($hostel['distance_km']) ?> km from <?= e($hostel['uni_name'] ?? 'the university') ?>.</div>
      <?php else: ?>
        <div class="hh-map-off"><i class="bi bi-exclamation-triangle"></i> No map pin. Ask the owner to pin the hostel (owners must pin it before sending).</div>
      <?php endif; ?>
    </div>

    <?php if ($reports): ?>
      <div class="hh-panel">
        <h2 class="h5">Reports from students</h2>
        <?php foreach ($reports as $rp): ?>
          <div class="border-top pt-2 mt-2 small">
            <?= status_badge($rp['status']) ?> <strong><?= e(report_reasons()[$rp['reason']]) ?></strong> &middot; <?= e($rp['student_name']) ?>, <?= e(date('d M Y', strtotime($rp['created_at']))) ?>
            <div><?= e($rp['details']) ?></div>
          </div>
        <?php endforeach; ?>
        <a href="<?= url('admin/reports.php') ?>" class="btn btn-sm btn-outline-primary mt-2">Handle reports</a>
      </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-5">
    <div class="hh-panel mb-4">
      <h2 class="h5">Owner</h2>
      <div><?= e($hostel['owner_name']) ?> <?= status_badge($hostel['owner_status']) ?></div>
      <div class="small text-muted"><?= e($hostel['owner_email']) ?> &middot; <?= e($hostel['owner_phone'] ?: '-') ?></div>
      <div class="small text-muted">Member since <?= e(date('d M Y', strtotime($hostel['owner_since']))) ?></div>
      <div class="small mt-1">Hostel phone: <strong><?= e($hostel['contact_phone']) ?></strong></div>
      <div class="small">Plan: <?= $plan ? e($plan['name']) . ($plan['is_active'] ? ' (active until ' . e(date('d M Y', strtotime($plan['end_date']))) . ')' : ' (expired)') : 'none' ?></div>
    </div>

    <!-- The verification checklist -->
    <form method="post" class="hh-panel hh-sticky">
      <?= csrf_field() ?>
      <h2 class="h5 mb-1">Verification checklist</h2>
      <p class="small text-muted">All 4 must be ticked to give the <strong>Verified</strong> badge.</p>
      <?php foreach ($checkNames as $k => $text): ?>
        <div class="form-check mb-2">
          <input class="form-check-input" type="checkbox" name="<?= $k ?>" id="<?= $k ?>" <?= $checks[$k] ? 'checked' : '' ?>>
          <label class="form-check-label small" for="<?= $k ?>"><?= e($text) ?></label>
        </div>
      <?php endforeach; ?>
      <div class="mb-2">
        <label class="form-label small" for="notes">Private notes</label>
        <input type="text" id="notes" name="notes" class="form-control form-control-sm" maxlength="255" value="<?= e($checks['notes']) ?>" placeholder="e.g. visited on 12 Dec, owner showed property papers">
      </div>
      <div class="mb-3">
        <label class="form-label small" for="reason">Reason for the owner <span class="text-muted">(needed to reject or suspend)</span></label>
        <input type="text" id="reason" name="reason" class="form-control form-control-sm" maxlength="255" placeholder="e.g. Washroom photo is from the internet">
      </div>
      <div class="d-flex flex-wrap gap-2">
        <button name="action" value="save" class="btn btn-sm btn-outline-primary">Save checklist</button>
        <?php if (in_array($hostel['status'], ['pending', 'rejected'], true)): ?>
          <button name="action" value="approve" class="btn btn-sm btn-primary"><i class="bi bi-patch-check"></i> Approve and verify</button>
          <?php if ($hostel['status'] === 'pending'): ?>
            <button name="action" value="reject" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i> Reject</button>
          <?php endif; ?>
        <?php elseif ($hostel['status'] === 'approved'): ?>
          <button name="action" value="suspend" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hide this hostel from students?');"><i class="bi bi-pause-circle"></i> Suspend</button>
        <?php elseif ($hostel['status'] === 'suspended'): ?>
          <button name="action" value="reactivate" class="btn btn-sm btn-primary">Make visible again</button>
        <?php endif; ?>
      </div>
      <?php if ($checks['checked_at']): ?><div class="small text-muted mt-2">Last checked <?= e(date('d M Y H:i', strtotime($checks['checked_at']))) ?></div><?php endif; ?>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
