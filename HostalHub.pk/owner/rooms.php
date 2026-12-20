<?php
// owner/rooms.php?hostel=5 - the rooms of one hostel, by KIND of room.
// One kind = "how many seats in a room" x "how many such rooms", with its rent per seat, free seats and room facilities.
// Example: 6 rooms x 2 seats = 12 seats, Rs 12,000 per seat, 3 free, AC + attached washroom.
// The owner can also press "Student moved in" / "Student left" for students who came directly (not online).
require_once __DIR__ . '/../includes/init.php';

$user   = require_role('owner');
$hostel = find_owner_hostel((int)($_GET['hostel'] ?? 0), $user['id']);
if (!$hostel) { flash('danger', 'Hostel not found.'); redirect('owner/hostels.php'); }
$self = 'owner/rooms.php?hostel=' . $hostel['id'];

$errors = [];
$editId = (int)($_GET['edit'] ?? 0);
$room   = $editId ? db_one('SELECT * FROM rooms WHERE id = ? AND hostel_id = ?', [$editId, $hostel['id']]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $action = $_POST['action'] ?? '';
    $roomId = (int)($_POST['room_id'] ?? 0);
    $mine   = $roomId ? db_one('SELECT * FROM rooms WHERE id = ? AND hostel_id = ?', [$roomId, $hostel['id']]) : null;

    // Quick buttons: a student moved in (one free seat less) or left (one free seat more)
    if ($action === 'moved_in' && $mine) {
        $ok = db_run('UPDATE rooms SET available_seats = available_seats - 1 WHERE id = ? AND available_seats > 0', [$roomId]);
        flash($ok ? 'success' : 'warning', $ok ? $mine['room_type'] . ': one seat taken.' : 'No free seats left in these rooms.');
        redirect($self);
    }
    if ($action === 'left' && $mine) {
        $ok = db_run('UPDATE rooms SET available_seats = available_seats + 1 WHERE id = ? AND available_seats < total_seats', [$roomId]);
        flash($ok ? 'success' : 'warning', $ok ? $mine['room_type'] . ': one seat is free again.' : 'All seats are already free.');
        redirect($self);
    }

    if ($action === 'delete' && $mine) {
        // A room with booking requests is kept, so students' history does not disappear.
        if (db_val('SELECT COUNT(*) FROM bookings WHERE room_id = ?', [$roomId])) {
            flash('warning', 'These rooms have booking requests, so they cannot be deleted. Set their free seats to 0 instead.');
        } else {
            db_run('DELETE FROM rooms WHERE id = ?', [$roomId]);
            flash('info', $mine['room_type'] . ' deleted.');
        }
        redirect($self);
    }

    // Save (add or edit)
    $size     = (int)($_POST['seats_per_room'] ?? 0);
    $count    = (int)($_POST['room_count'] ?? 0);
    $rent     = (int)($_POST['rent'] ?? 0);
    $free     = (int)($_POST['available_seats'] ?? -1);
    $features = array_values(array_intersect((array)($_POST['features'] ?? []), array_keys(room_features())));
    $total    = $size * $count;

    if (!isset(room_sizes()[$size]))         $errors[] = 'Choose how many seats are in one room.';
    if ($count < 1 || $count > 200)          $errors[] = 'Number of rooms must be between 1 and 200.';
    if ($rent < 1000 || $rent > 200000)      $errors[] = 'Monthly rent per seat must be between Rs 1,000 and Rs 200,000.';
    if ($free < 0 || $free > $total)         $errors[] = 'Free seats must be between 0 and ' . $total . ' (the total seats).';

    if (!$errors) {
        $label = room_sizes()[$size];
        $data  = [$label, $size, $count, $rent, $total, $free, implode(',', $features)];
        if ($mine) {
            db_run('UPDATE rooms SET room_type = ?, seats_per_room = ?, room_count = ?, rent = ?, total_seats = ?, available_seats = ?, features = ?
                     WHERE id = ?', array_merge($data, [$roomId]));
            flash('success', $label . ' updated.');
        } else {
            db_run('INSERT INTO rooms (room_type, seats_per_room, room_count, rent, total_seats, available_seats, features, hostel_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)', array_merge($data, [$hostel['id']]));
            flash('success', $label . ' added: ' . $count . ' room(s), ' . $total . ' seats.' . ($hostel['status'] === 'draft' ? ' Add other room sizes, or go to Photos.' : ''));
        }
        redirect($self);
    }
    $room = ['id' => $roomId, 'seats_per_room' => $size, 'room_count' => $count, 'rent' => $rent,
             'available_seats' => $free, 'features' => implode(',', $features)];
}

$rooms = db_all("SELECT r.*, (SELECT COUNT(*) FROM bookings b WHERE b.room_id = r.id AND b.status = 'pending') AS waiting
                   FROM rooms r WHERE r.hostel_id = ? ORDER BY r.seats_per_room, r.rent", [$hostel['id']]);
$sum = ['rooms' => 0, 'seats' => 0, 'free' => 0];
foreach ($rooms as $r) { $sum['rooms'] += $r['room_count']; $sum['seats'] += $r['total_seats']; $sum['free'] += $r['available_seats']; }
$checkedFeatures = array_filter(explode(',', (string)($room['features'] ?? '')));

$page_title   = 'Rooms - ' . $hostel['name'];
$navActive    = 'owner/manage_rooms.php';
$page_scripts = ['assets/js/room-form.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-xl-11">
    <?php require __DIR__ . '/../includes/owner_hostel_tabs.php'; ?>

    <!-- Totals for the whole hostel -->
    <div class="row g-3 mb-3">
      <div class="col-6 col-md-3"><div class="hh-stat"><div class="hh-stat-num"><?= $sum['rooms'] ?></div><div class="hh-stat-label">Rooms</div></div></div>
      <div class="col-6 col-md-3"><div class="hh-stat"><div class="hh-stat-num"><?= $sum['seats'] ?></div><div class="hh-stat-label">Seats in total</div></div></div>
      <div class="col-6 col-md-3"><div class="hh-stat"><div class="hh-stat-num"><?= $sum['seats'] - $sum['free'] ?></div><div class="hh-stat-label">Seats taken (students living)</div></div></div>
      <div class="col-6 col-md-3"><div class="hh-stat <?= $sum['free'] ? '' : 'hh-stat-alert' ?>"><div class="hh-stat-num"><?= $sum['free'] ?></div><div class="hh-stat-label">Free seats</div></div></div>
    </div>

    <div class="row g-3">
      <div class="col-lg-7">
        <div class="hh-panel h-100">
          <h1 class="h5 mb-1">Your rooms</h1>
          <p class="small text-muted">A student came directly to you? Press <strong>Moved in</strong>. A student left? Press <strong>Left</strong>.
            Online bookings change the seats automatically when you approve them.</p>

          <?php if (!$rooms): ?>
            <p class="text-muted mb-0">No rooms yet. Add each room size on the right, for example "6 rooms with 2 seats".</p>
          <?php endif; ?>

          <?php foreach ($rooms as $r):
            $taken = $r['total_seats'] - $r['available_seats'];
            $pct   = $r['total_seats'] ? round($taken * 100 / $r['total_seats']) : 0; ?>
            <div class="hh-roomkind">
              <div class="d-flex flex-wrap justify-content-between gap-2">
                <div>
                  <div class="fw-bold"><?= e($r['room_type']) ?> <span class="text-muted fw-normal">&middot; <?= rs($r['rent']) ?> per seat / month</span></div>
                  <div class="small text-muted"><?= room_size_text($r) ?></div>
                </div>
                <div class="text-end">
                  <?= (int)$r['available_seats'] > 0
                      ? '<span class="badge bg-success-subtle text-success-emphasis fs-6">' . (int)$r['available_seats'] . ' free</span>'
                      : '<span class="badge bg-danger fs-6">Full</span>' ?>
                  <div class="small text-muted"><?= $taken ?> taken of <?= (int)$r['total_seats'] ?></div>
                </div>
              </div>

              <!-- Seat bar: green part = seats taken -->
              <div class="progress my-2" style="height: 8px" title="<?= $taken ?> of <?= (int)$r['total_seats'] ?> seats taken">
                <div class="progress-bar" style="width: <?= $pct ?>%; background: var(--hh-teal)"></div>
              </div>

              <?php if ($names = room_feature_names($r['features'])): ?>
                <div class="small mb-2"><?php foreach ($names as $n): ?><span class="hh-chip"><i class="bi bi-check2"></i> <?= e($n) ?></span><?php endforeach; ?></div>
              <?php endif; ?>
              <?php if ($r['waiting']): ?><div class="small text-warning-emphasis mb-2"><i class="bi bi-hourglass-split"></i> <?= (int)$r['waiting'] ?> booking request(s) waiting. <a href="<?= url('owner/bookings.php') ?>">Answer them</a></div><?php endif; ?>

              <div class="d-flex flex-wrap gap-2">
                <form method="post" class="d-inline">
                  <?= csrf_field() ?><input type="hidden" name="room_id" value="<?= (int)$r['id'] ?>">
                  <button name="action" value="moved_in" class="btn btn-sm btn-outline-primary" <?= $r['available_seats'] > 0 ? '' : 'disabled' ?>><i class="bi bi-person-plus"></i> Student moved in</button>
                  <button name="action" value="left" class="btn btn-sm btn-outline-secondary" <?= $taken > 0 ? '' : 'disabled' ?>><i class="bi bi-person-dash"></i> Student left</button>
                </form>
                <a class="btn btn-sm btn-outline-primary ms-auto" href="<?= url($self . '&edit=' . (int)$r['id']) ?>"><i class="bi bi-pencil"></i> Edit</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Delete all <?= e($r['room_type']) ?>s?');">
                  <?= csrf_field() ?><input type="hidden" name="room_id" value="<?= (int)$r['id'] ?>">
                  <button name="action" value="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="hh-panel hh-sticky">
          <h2 class="h5 mb-3"><?= $room && $room['id'] ? 'Edit rooms' : 'Add a room size' ?></h2>
          <?php foreach ($errors as $err): ?>
            <div class="alert alert-danger py-2 small"><?= e($err) ?></div>
          <?php endforeach; ?>
          <form method="post" class="needs-check" novalidate id="roomForm">
            <?= csrf_field() ?>
            <input type="hidden" name="room_id" value="<?= (int)($room['id'] ?? 0) ?>">
            <div class="row">
              <div class="col-7 mb-3">
                <label class="form-label" for="seats_per_room">Seats in one room</label>
                <select id="seats_per_room" name="seats_per_room" class="form-select" required>
                  <?php foreach (room_sizes() as $n => $label): ?>
                    <option value="<?= $n ?>" <?= (int)($room['seats_per_room'] ?? 2) === $n ? 'selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-5 mb-3">
                <label class="form-label" for="room_count">How many rooms</label>
                <input type="number" id="room_count" name="room_count" class="form-control" min="1" max="200" required value="<?= e($room['room_count'] ?? '') ?>" placeholder="e.g. 6">
              </div>
            </div>
            <!-- JavaScript (assets/js/room-form.js) shows the total here as the owner types -->
            <div class="hh-total small mb-3" id="seatTotal">Total seats: <strong>-</strong></div>
            <div class="mb-3">
              <label class="form-label" for="rent">Monthly rent per seat</label>
              <div class="input-group">
                <span class="input-group-text">Rs</span>
                <input type="number" id="rent" name="rent" class="form-control" min="1000" max="200000" step="100" required value="<?= e($room['rent'] ?? '') ?>">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label" for="available_seats">Free seats right now</label>
              <input type="number" id="available_seats" name="available_seats" class="form-control" min="0" required value="<?= e($room['available_seats'] ?? '') ?>">
              <div class="form-text">Total seats minus the students already living in these rooms.</div>
            </div>
            <div class="mb-3">
              <label class="form-label d-block">What every room of this size has</label>
              <div class="row">
                <?php foreach (room_features() as $key => $text): ?>
                  <div class="col-6">
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" name="features[]" id="rf_<?= $key ?>" value="<?= $key ?>" <?= in_array($key, $checkedFeatures, true) ? 'checked' : '' ?>>
                      <label class="form-check-label small" for="rf_<?= $key ?>"><?= e($text) ?></label>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
            <button name="action" value="save" class="btn btn-primary w-100"><?= $room && $room['id'] ? 'Save rooms' : 'Add rooms' ?></button>
            <?php if ($room && $room['id']): ?>
              <a href="<?= url($self) ?>" class="btn btn-link w-100">Cancel</a>
            <?php endif; ?>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
