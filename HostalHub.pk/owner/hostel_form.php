<?php
// owner/hostel_form.php - add a new hostel, or edit one (owner/hostel_form.php?id=5).
// A new hostel starts as a "draft". The owner then adds rooms and photos and sends it for verification.
require_once __DIR__ . '/../includes/init.php';

$user    = require_role('owner');
$ownerId = $user['id'];
$plan    = owner_plan($ownerId);

// Editing? Then the hostel must belong to this owner.
$hostelId = (int)($_GET['id'] ?? 0);
$hostel   = null;
if ($hostelId) {
    $hostel = find_owner_hostel($hostelId, $ownerId);
    if (!$hostel) { flash('danger', 'Hostel not found.'); redirect('owner/hostels.php'); }
}

// Adding a new hostel needs an active plan with room for one more hostel.
if (!$hostel) {
    $count = (int)db_val('SELECT COUNT(*) FROM hostels WHERE owner_id = ?', [$ownerId]);
    if (!$plan || !$plan['is_active']) {
        flash('warning', 'You need an active plan to add a hostel.');
        redirect('owner/plan.php');
    }
    if ($count >= (int)$plan['max_hostels']) {
        flash('warning', 'Your ' . $plan['name'] . ' plan allows ' . hostel_limit_text((int)$plan['max_hostels']) . '. Upgrade your plan to add more.');
        redirect('owner/plan.php');
    }
}

$errors     = [];
$facilities = all_facilities();
$universities = all_universities();
$checked    = $hostel ? array_column(hostel_facilities($hostel['id']), 'id') : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    $f = [
        'name'          => trim($_POST['name'] ?? ''),
        'city'          => trim($_POST['city'] ?? ''),
        'area'          => trim($_POST['area'] ?? ''),
        'address'       => trim($_POST['address'] ?? ''),
        'distance_km'   => trim($_POST['distance_km'] ?? ''),
        'university_id' => (int)($_POST['university_id'] ?? 0),
        'type'          => $_POST['type'] ?? '',
        'contact_phone' => trim($_POST['contact_phone'] ?? ''),
        'description'   => trim($_POST['description'] ?? ''),
        'rules'         => trim($_POST['rules'] ?? ''),
        'security_deposit' => trim($_POST['security_deposit'] ?? '0'),
        'meals'         => $_POST['meals'] ?? '',
        'bills_included'=> $_POST['bills_included'] ?? '',
        'gate_closing'  => trim($_POST['gate_closing'] ?? ''),     // empty = open 24 hours
        'latitude'      => trim($_POST['latitude'] ?? ''),         // map pin (step 2); may be empty in a draft
        'longitude'     => trim($_POST['longitude'] ?? ''),
    ];
    $checked = array_map('intval', (array)($_POST['facilities'] ?? []));

    if ($f['name'] === '' || mb_strlen($f['name']) > 150)  $errors[] = 'Enter the hostel name.';
    if ($f['city'] === '' || mb_strlen($f['city']) > 80)   $errors[] = 'Enter the city.';
    if ($f['area'] === '' || mb_strlen($f['area']) > 100)  $errors[] = 'Enter the area (for example University Town).';
    if ($f['address'] === '' || mb_strlen($f['address']) > 255) $errors[] = 'Enter the full address, so the admin can verify it.';
    if (!is_numeric($f['distance_km']) || $f['distance_km'] < 0 || $f['distance_km'] > 99) $errors[] = 'Distance from the university must be a number of km (0 to 99).';
    if (!in_array($f['type'], ['boys', 'girls'], true))   $errors[] = 'Choose boys or girls hostel.';
    if (!in_array($f['university_id'], array_map('intval', array_column($universities, 'id')), true)) $errors[] = 'Choose the nearest university.';
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $f['contact_phone'])) $errors[] = 'Enter a contact phone number.';
    if (mb_strlen($f['description']) < 20)                $errors[] = 'Write a short description (at least 20 characters).';
    if (!ctype_digit((string)$f['security_deposit']) || $f['security_deposit'] > 500000) $errors[] = 'Security deposit must be a number of rupees (0 if none).';
    if (!array_key_exists($f['meals'], meal_options()))  $errors[] = 'Tell students about meals.';
    if (!in_array($f['bills_included'], ['0', '1'], true)) $errors[] = 'Tell students if electricity and gas bills are inside the rent.';
    if ($f['gate_closing'] !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', substr($f['gate_closing'], 0, 5))) $errors[] = 'Gate closing time is not valid.';
    $gate = $f['gate_closing'] === '' ? null : substr($f['gate_closing'], 0, 5);
    // The pin must be inside Pakistan. Both numbers, or none (a draft can be saved before pinning).
    $lat = $lng = null;
    if ($f['latitude'] !== '' || $f['longitude'] !== '') {
        if (is_numeric($f['latitude']) && is_numeric($f['longitude'])
            && $f['latitude'] >= 23.5 && $f['latitude'] <= 37.2 && $f['longitude'] >= 60.8 && $f['longitude'] <= 77.9) {
            $lat = round((float)$f['latitude'], 6);
            $lng = round((float)$f['longitude'], 6);
        } else {
            $errors[] = 'The map pin is not inside Pakistan. Click on your hostel on the map again.';
        }
    }

    // Only real facility ids are kept.
    $validIds = array_column($facilities, 'id');
    $checked  = array_values(array_intersect($checked, $validIds));

    if (!$errors) {
        $pdo->beginTransaction();
        try {
            if ($hostel) {
                db_run('UPDATE hostels SET name = ?, city = ?, area = ?, address = ?, university_id = ?, distance_km = ?, type = ?,
                               contact_phone = ?, description = ?, rules = ?, security_deposit = ?, meals = ?, bills_included = ?, gate_closing = ?,
                               latitude = ?, longitude = ?
                         WHERE id = ?',
                    [$f['name'], $f['city'], $f['area'], $f['address'], $f['university_id'], $f['distance_km'], $f['type'],
                     $f['contact_phone'], $f['description'], $f['rules'], (int)$f['security_deposit'], $f['meals'], (int)$f['bills_included'], $gate,
                     $lat, $lng, $hostel['id']]);
                $id = $hostel['id'];
            } else {
                db_run("INSERT INTO hostels (owner_id, name, city, area, address, university_id, distance_km, type, contact_phone, description, rules,
                                             security_deposit, meals, bills_included, gate_closing, latitude, longitude, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')",
                    [$ownerId, $f['name'], $f['city'], $f['area'], $f['address'], $f['university_id'], $f['distance_km'], $f['type'],
                     $f['contact_phone'], $f['description'], $f['rules'], (int)$f['security_deposit'], $f['meals'], (int)$f['bills_included'], $gate, $lat, $lng]);
                $id = (int)$pdo->lastInsertId();
            }

            // Facilities: delete the old ticks and save the new ones.
            db_run('DELETE FROM hostel_facilities WHERE hostel_id = ?', [$id]);
            foreach ($checked as $fid) {
                db_run('INSERT INTO hostel_facilities (hostel_id, facility_id) VALUES (?, ?)', [$id, $fid]);
            }

            // A verified hostel whose details change must be checked again (stops "approve, then change everything").
            $reverify = $hostel && $hostel['status'] === 'approved';
            if ($reverify) {
                db_run("UPDATE hostels SET status = 'pending', verified_at = NULL WHERE id = ?", [$id]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        if (!$hostel) {
            flash('success', 'Steps 1 to 3 saved. Now step 4: add the rooms of your hostel.');
            redirect('owner/rooms.php?hostel=' . $id);
        }
        flash($reverify ? 'warning' : 'success', $reverify
            ? 'Changes saved. Because the details changed, the admin will verify the hostel again before it is shown.'
            : 'Saved.');
        // Back to the stepper; if something is still missing it shows the next step
        redirect('owner/hostel_form.php?id=' . $id);
    }
} else {
    $f = $hostel ?: ['name' => '', 'city' => 'Peshawar', 'area' => '', 'address' => '', 'distance_km' => '', 'university_id' => 0,
                     'type' => 'boys', 'contact_phone' => '', 'description' => '', 'rules' => '',
                     'security_deposit' => '0', 'meals' => '', 'bills_included' => '', 'gate_closing' => '', 'latitude' => null, 'longitude' => null];
}

$page_title = $hostel ? 'Edit hostel' : 'Add a hostel';
$navActive  = $hostel ? 'owner/hostels.php' : 'owner/hostel_form.php';
$use_map    = true;                                   // step 2 has a map
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-9">
    <?php require __DIR__ . '/../includes/owner_hostel_tabs.php'; ?>

    <div class="hh-panel">
      <h1 class="h4 mb-1"><?= $hostel ? 'Edit ' . e($hostel['name']) : 'Add a hostel' ?></h1>
      <p class="text-muted small">
        <?= $hostel && $hostel['status'] === 'approved'
            ? 'This hostel is verified. If you change these details, the admin will check it again.'
            : 'Fill in steps 1 to 3 on this page and save. Then add rooms (step 4) and photos (step 5), and send it to the admin (step 6).' ?>
      </p>

      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger py-2"><?= e($err) ?></div>
      <?php endforeach; ?>

      <form method="post" class="needs-check" novalidate>
        <?= csrf_field() ?>

        <!-- STEP 1: details -->
        <div class="hh-form-part" id="part-details"><span class="hh-part-num">1</span> Hostel details</div>
        <div class="row">
          <div class="col-md-8 mb-3">
            <label class="form-label" for="name">Hostel name</label>
            <input type="text" id="name" name="name" class="form-control" maxlength="150" required value="<?= e($f['name']) ?>">
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label">Hostel for</label>
            <div class="btn-group w-100" role="group">
              <input type="radio" class="btn-check" name="type" id="typeBoys" value="boys" <?= $f['type'] !== 'girls' ? 'checked' : '' ?>>
              <label class="btn btn-outline-primary" for="typeBoys">Boys</label>
              <input type="radio" class="btn-check" name="type" id="typeGirls" value="girls" <?= $f['type'] === 'girls' ? 'checked' : '' ?>>
              <label class="btn btn-outline-primary" for="typeGirls">Girls</label>
            </div>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="contact_phone">Contact phone</label>
          <input type="text" id="contact_phone" name="contact_phone" class="form-control" required pattern="[0-9+\-\s]{7,20}" value="<?= e($f['contact_phone']) ?>" placeholder="03xx xxxxxxx">
          <div class="form-text">Students call this number. The admin also calls it to verify the hostel.</div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label" for="meals">Meals</label>
            <select id="meals" name="meals" class="form-select" required>
              <option value="">Choose...</option>
              <?php foreach (meal_options() as $key => $text): ?>
                <option value="<?= e($key) ?>" <?= $f['meals'] === $key ? 'selected' : '' ?>><?= e($text) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label" for="bills_included">Electricity and gas bills</label>
            <select id="bills_included" name="bills_included" class="form-select" required>
              <option value="">Choose...</option>
              <option value="1" <?= (string)$f['bills_included'] === '1' ? 'selected' : '' ?>>Included in rent</option>
              <option value="0" <?= (string)$f['bills_included'] === '0' ? 'selected' : '' ?>>Paid separately</option>
            </select>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label" for="security_deposit">Security deposit (refundable)</label>
            <div class="input-group">
              <span class="input-group-text">Rs</span>
              <input type="number" id="security_deposit" name="security_deposit" class="form-control" min="0" max="500000" step="500" required value="<?= e($f['security_deposit']) ?>">
            </div>
            <div class="form-text">Write 0 if there is no deposit.</div>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label" for="gate_closing">Gate closes at</label>
            <input type="time" id="gate_closing" name="gate_closing" class="form-control" value="<?= e($f['gate_closing'] ? substr($f['gate_closing'], 0, 5) : '') ?>">
            <div class="form-text">Leave empty if the gate is open 24 hours.</div>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="description">Description</label>
          <textarea id="description" name="description" class="form-control" rows="3" minlength="20" required><?= e($f['description']) ?></textarea>
        </div>
        <div class="mb-4">
          <label class="form-label" for="rules">Rules <span class="text-muted small">(timings, guests, food, fees ...)</span></label>
          <textarea id="rules" name="rules" class="form-control" rows="3"><?= e($f['rules']) ?></textarea>
        </div>

        <!-- STEP 2: location -->
        <div class="hh-form-part" id="part-location"><span class="hh-part-num">2</span> Location</div>
        <div class="row">
          <div class="col-md-4 mb-3">
            <label class="form-label" for="city">City</label>
            <input type="text" id="city" name="city" class="form-control" maxlength="80" required value="<?= e($f['city']) ?>" list="cityList">
            <datalist id="cityList"><?php foreach (array_keys(city_centres()) as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
          </div>
          <div class="col-md-8 mb-3">
            <label class="form-label" for="area">Area</label>
            <input type="text" id="area" name="area" class="form-control" maxlength="100" required value="<?= e($f['area']) ?>" placeholder="e.g. University Town">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="address">Full address</label>
          <input type="text" id="address" name="address" class="form-control" maxlength="255" required value="<?= e($f['address']) ?>" placeholder="House, street, sector">
        </div>
        <div class="row">
          <div class="col-md-8 mb-3">
            <label class="form-label" for="university_id">Nearest university</label>
            <select id="university_id" name="university_id" class="form-select" required>
              <option value="">Choose...</option>
              <?php foreach ($universities as $uni): ?>
                <option value="<?= (int)$uni['id'] ?>" <?= (int)$f['university_id'] === (int)$uni['id'] ? 'selected' : '' ?>><?= e($uni['name'] . ' (' . $uni['short_name'] . ')') ?></option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Students search "hostels near my university", so choose the closest one.</div>
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label" for="distance_km">Distance from it</label>
            <div class="input-group">
              <input type="number" id="distance_km" name="distance_km" class="form-control" min="0" max="99" step="0.1" required value="<?= e($f['distance_km']) ?>">
              <span class="input-group-text">km</span>
            </div>
          </div>
        </div>
        <label class="form-label mb-1">Pin your hostel on the map</label>
        <p class="small text-muted mb-2">Search your area, then <strong>click on your hostel</strong> to drop the pin. Students use it to find you and get directions.</p>
        <div class="input-group mb-2">
          <input type="search" id="pinSearch" class="form-control" placeholder="Search area, e.g. University Town Peshawar">
          <button type="button" class="btn btn-outline-primary" id="pinFind"><i class="bi bi-search"></i> Find</button>
          <button type="button" class="btn btn-outline-secondary" id="pinHere" title="Use this when you are at the hostel"><i class="bi bi-crosshair"></i> My location</button>
        </div>
        <div class="hh-map hh-map-picker mb-2" data-map-picker data-centres="<?= e(json_encode(city_centres())) ?>"></div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
          <span id="pinStatus" class="small <?= $f['latitude'] !== null && $f['latitude'] !== '' ? 'text-success' : 'text-warning' ?>">
            <?= $f['latitude'] !== null && $f['latitude'] !== '' ? '<i class="bi bi-check-circle-fill"></i> Pinned. Drag the pin to adjust it.' : '<i class="bi bi-exclamation-circle"></i> Not pinned yet (needed before step 6).' ?>
          </span>
          <span class="ms-auto small text-muted">or type:</span>
          <input type="text" id="latitude" name="latitude" class="form-control form-control-sm" style="width: 120px" placeholder="Latitude" inputmode="decimal" value="<?= e((string)$f['latitude']) ?>">
          <input type="text" id="longitude" name="longitude" class="form-control form-control-sm" style="width: 120px" placeholder="Longitude" inputmode="decimal" value="<?= e((string)$f['longitude']) ?>">
        </div>

        <!-- STEP 3: facilities -->
        <div class="hh-form-part" id="part-facilities"><span class="hh-part-num">3</span> Facilities</div>
        <p class="small text-muted mb-2">Tick only what you really have. Students rate whether the facilities matched the listing.</p>
        <div class="hh-fac-pick mb-4">
          <?php foreach ($facilities as $fac): ?>
            <input type="checkbox" class="btn-check" name="facilities[]" id="fac<?= (int)$fac['id'] ?>"
                   value="<?= (int)$fac['id'] ?>" <?= in_array((int)$fac['id'], array_map('intval', $checked), true) ? 'checked' : '' ?>>
            <label class="hh-fac-option" for="fac<?= (int)$fac['id'] ?>"><i class="bi <?= facility_icon($fac['name']) ?>"></i> <?= e($fac['name']) ?></label>
          <?php endforeach; ?>
        </div>

        <button class="btn btn-primary btn-lg"><?= $hostel ? 'Save steps 1 to 3' : 'Save and go to step 4: rooms' ?> <i class="bi bi-arrow-right"></i></button>
        <a href="<?= url('owner/hostels.php') ?>" class="btn btn-link">Cancel</a>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
