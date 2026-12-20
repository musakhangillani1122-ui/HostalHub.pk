<?php
// includes/hostels.php - helpers for hostels, rooms, photos and reviews.

/* ---------- Fixed lists ---------- */

// Room sizes: seats in one room => the name students see.
function room_sizes(): array {
    return [1 => 'Single room', 2 => '2-seater room', 3 => '3-seater room', 4 => '4-seater room',
            5 => '5-seater room', 6 => '6-seater room', 8 => 'Dormitory (8 seats)'];
}

// Short name for buttons: Single, 2-seater ... Dormitory
function room_short_label(int $n): string {
    return $n === 1 ? 'Single' : ($n === 8 ? 'Dormitory' : $n . '-seater');
}

// What each room of a kind has (the owner ticks these per room kind).
function room_features(): array {
    return ['attached_bath' => 'Attached washroom', 'ac' => 'Air conditioner', 'fan' => 'Ceiling fan', 'heater' => 'Heater',
            'cupboard' => 'Cupboard for each student', 'study_table' => 'Study table for each student',
            'balcony' => 'Balcony', 'mattress' => 'Bed with mattress'];
}

// "AC, Attached washroom" from the database value "ac,attached_bath"
function room_feature_names(?string $set): array {
    $all = room_features();
    return array_values(array_filter(array_map(fn($k) => $all[$k] ?? null, array_filter(explode(',', (string)$set)))));
}

// "6 rooms x 2 seats = 12 seats"
function room_size_text(array $r): string {
    return (int)$r['room_count'] . ' room' . ($r['room_count'] > 1 ? 's' : '') . ' &times; ' . (int)$r['seats_per_room']
         . ' seat' . ($r['seats_per_room'] > 1 ? 's' : '') . ' = ' . (int)$r['total_seats'] . ' seats';
}

// Photo labels. The first four are REQUIRED before a hostel can be sent for verification.
function photo_labels(): array {
    return ['front_gate' => 'Front gate', 'room' => 'Room', 'washroom' => 'Washroom',
            'kitchen' => 'Kitchen / mess', 'facility' => 'Facility', 'other' => 'Other'];
}
// An icon for each facility (Bootstrap Icons). Unknown names get a plain tick.
function facility_icon(string $name): string {
    $icons = ['Wi-Fi' => 'bi-wifi', 'Meals' => 'bi-egg-fried', 'Laundry' => 'bi-basket2', 'Generator / UPS' => 'bi-lightning-charge',
              'Hot water' => 'bi-thermometer-sun', 'Study room' => 'bi-book', 'Air conditioning' => 'bi-snow', 'Parking' => 'bi-p-square',
              'CCTV security' => 'bi-camera-video', 'Water filter' => 'bi-droplet-half'];
    return $icons[$name] ?? 'bi-check2-circle';
}

// Facilities grid used on the hostel page and the admin check: every facility, with a tick if the hostel has it.
// $have = facility rows of this hostel (hostel_facilities()).
function facility_grid(array $have): string {
    $haveNames = array_column($have, 'name');
    $html = '<div class="hh-fac-grid">';
    foreach (all_facilities() as $fac) {
        $yes = in_array($fac['name'], $haveNames, true);
        $html .= '<div class="hh-fac ' . ($yes ? 'yes' : 'no') . '"><i class="bi ' . facility_icon($fac['name']) . '"></i>'
               . '<span>' . e($fac['name']) . '<small>' . ($yes ? 'Available' : 'Not available') . '</small></span>'
               . '<i class="bi ' . ($yes ? 'bi-check-circle-fill' : 'bi-x-circle') . ' hh-fac-mark"></i></div>';
    }
    return $html . '</div>';
}

// "House 12, Street 4, University Town, Peshawar": address, then area and city only if the address does not already say them.
function full_address(array $h): string {
    $parts = [trim((string)($h['address'] ?? ''))];
    foreach (['area', 'city'] as $k) {
        $v = trim((string)($h[$k] ?? ''));
        if ($v !== '' && stripos(implode(', ', $parts), $v) === false) $parts[] = $v;
    }
    return implode(', ', array_filter($parts));
}

/* ---------- Map (OpenStreetMap + Leaflet) ---------- */
// Links that open the hostel in Google Maps: the place itself, and directions to it.
function map_links(array $hostel): array {
    if ($hostel['latitude'] !== null && $hostel['longitude'] !== null) {
        $at = $hostel['latitude'] . ',' . $hostel['longitude'];
        return ['https://www.google.com/maps/search/?api=1&query=' . $at, 'https://www.google.com/maps/dir/?api=1&destination=' . $at];
    }
    $q = rawurlencode(($hostel['address'] ?? '') . ', ' . ($hostel['area'] ?? '') . ', ' . ($hostel['city'] ?? ''));
    return ['https://www.google.com/maps/search/?api=1&query=' . $q, 'https://www.google.com/maps/dir/?api=1&destination=' . $q];
}

// Middle of each city, where the owner's map starts before a pin is placed.
function city_centres(): array {
    return ['Peshawar' => [34.0151, 71.5249], 'Islamabad' => [33.6844, 73.0479], 'Lahore' => [31.5204, 74.3587],
            'Rawalpindi' => [33.5651, 73.0169], 'Karachi' => [24.8607, 67.0011]];
}

function required_photo_labels(): array {
    return ['front_gate', 'room', 'washroom', 'kitchen'];
}

// Meals options, as students read them.
function meal_options(): array {
    return ['included' => 'Meals included in rent', 'paid' => 'Mess available (paid extra)', 'none' => 'No mess / self cooking'];
}

// "11:00 pm" or "Open 24 hours"
function gate_text(?string $time): string {
    return $time ? date('g:i a', strtotime($time)) : 'Open 24 hours';
}

// Reasons a student can report a hostel.
function report_reasons(): array {
    return ['fake_photos' => 'Photos are fake or not of this hostel', 'wrong_info' => 'Rent, address or details are wrong',
            'wrong_facilities' => 'Facilities do not match', 'other' => 'Something else'];
}

// Universities for "hostels near my university" (location search).
function all_universities(): array {
    return db_all('SELECT id, name, short_name FROM universities ORDER BY name');
}

// "1.2 km from UOP"  (or just "1.2 km" if the hostel has no university)
function distance_text($km, ?string $uniShort): string {
    return e($km) . ' km' . ($uniShort ? ' from ' . e($uniShort) : '');
}

function all_facilities(): array {
    return db_all('SELECT id, name FROM facilities ORDER BY name');
}

// Facility names of one hostel.
function hostel_facilities(int $hostelId): array {
    return db_all('SELECT f.id, f.name FROM hostel_facilities hf JOIN facilities f ON f.id = hf.facility_id
                    WHERE hf.hostel_id = ? ORDER BY f.name', [$hostelId]);
}

/* ---------- Who can see a hostel ---------- */

// The SQL rule for "students can see this hostel". h = hostels, u = the owner (users).
// 1. The admin approved it.  2. The owner is not blocked.  3. The owner's plan is active today.
// 4. Fewer students than the report limit (Settings, default 3) have open reports about it.
function visible_hostel_sql(): string {
    return "h.status = 'approved' AND u.status = 'active'
        AND EXISTS (SELECT 1 FROM subscriptions s
                     WHERE s.owner_id = h.owner_id AND s.start_date <= CURDATE() AND s.end_date >= CURDATE())
        AND (SELECT COUNT(DISTINCT rp.student_id) FROM reports rp
              WHERE rp.hostel_id = h.id AND rp.status = 'open') < " . (int)setting('report_hide_limit', '3');
}

// One hostel that students can see, or null.
function find_visible_hostel(int $id): ?array {
    return db_one("SELECT h.*, u.name AS owner_name, un.name AS uni_name, un.short_name AS uni_short
                     FROM hostels h JOIN users u ON u.id = h.owner_id
                     LEFT JOIN universities un ON un.id = h.university_id
                    WHERE h.id = ? AND " . visible_hostel_sql(), [$id]);
}

// A hostel that belongs to this owner, or null (stops owners editing other owners' hostels).
function find_owner_hostel(int $hostelId, int $ownerId): ?array {
    return db_one('SELECT * FROM hostels WHERE id = ? AND owner_id = ?', [$hostelId, $ownerId]);
}

/* ---------- Ratings ---------- */

// ['avg' => 4.3, 'count' => 7, 'matched' => 86]   matched = % of reviews saying facilities matched the listing
function hostel_rating(int $hostelId): array {
    $r = db_one('SELECT AVG(rating) AS avg, COUNT(*) AS cnt, AVG(facilities_matched) AS matched
                   FROM reviews WHERE hostel_id = ?', [$hostelId]);
    return ['avg' => $r['cnt'] ? round((float)$r['avg'], 1) : 0, 'count' => (int)$r['cnt'],
            'matched' => $r['cnt'] ? (int)round($r['matched'] * 100) : 0];
}

// Five stars as icons: stars(3.5)
function stars(float $rating): string {
    $html = '<span class="hh-stars" title="' . e($rating) . ' out of 5">';
    for ($i = 1; $i <= 5; $i++) {
        $icon = $rating >= $i ? 'bi-star-fill' : ($rating >= $i - 0.5 ? 'bi-star-half' : 'bi-star');
        $html .= '<i class="bi ' . $icon . '"></i>';
    }
    return $html . '</span>';
}

/* ---------- Photos ---------- */

// Web address of a hostel photo.
function photo_url(string $filename): string {
    return url(PHOTO_URL . '/' . basename($filename));
}

// The cover photo of a hostel (front gate first), or null.
function cover_photo(int $hostelId): ?string {
    return db_val("SELECT filename FROM hostel_photos WHERE hostel_id = ?
                    ORDER BY label = 'front_gate' DESC, id ASC LIMIT 1", [$hostelId]) ?: null;
}

// "Average hash": a 64-bit fingerprint of what a picture LOOKS like.
// The picture is shrunk to 8x8 grey pixels; each bit says "is this pixel brighter than the average?".
// Two copies of the same photo (even resized or re-saved) give almost the same 64 bits.
// Returns 16 hex characters, or null if PHP's GD image library is not switched on.
function average_hash(string $path): ?string {
    if (!function_exists('imagecreatefromstring')) return null;
    $img = @imagecreatefromstring(file_get_contents($path));
    if (!$img) return null;

    $small = imagecreatetruecolor(8, 8);
    imagecopyresampled($small, $img, 0, 0, 0, 0, 8, 8, imagesx($img), imagesy($img));

    $grey = [];
    for ($y = 0; $y < 8; $y++) {
        for ($x = 0; $x < 8; $x++) {
            $rgb = imagecolorat($small, $x, $y);
            $grey[] = (($rgb >> 16) & 255) * 0.299 + (($rgb >> 8) & 255) * 0.587 + ($rgb & 255) * 0.114;
        }
    }
    $avg = array_sum($grey) / 64;
    $bits = '';
    foreach ($grey as $g) $bits .= ($g >= $avg) ? '1' : '0';

    $hex = '';
    foreach (str_split($bits, 4) as $nibble) $hex .= dechex(bindec($nibble));
    return $hex;
}

// How many of the 64 bits are different between two fingerprints (0 = same picture).
function hash_distance(string $a, string $b): int {
    $diff = 0;
    for ($i = 0; $i < 16; $i++) {
        $x = hexdec($a[$i]) ^ hexdec($b[$i]);
        $diff += substr_count(decbin($x), '1');
    }
    return $diff;
}

// Saves one uploaded hostel photo with its label.
// Duplicate check: if the same or a very similar photo is already used by ANOTHER hostel,
// the photo is saved but flagged, and the admin sees a warning during verification.
// Returns [true, message] or [false, error].
function save_hostel_photo(array $file, int $hostelId, string $label, string $caption): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [false, 'Choose a photo to upload.'];
    if ($file['error'] !== UPLOAD_ERR_OK)                              return [false, 'The photo could not be uploaded. Try again.'];
    if ($file['size'] > PHOTO_MAX_MB * 1024 * 1024)                    return [false, 'The photo must be smaller than ' . PHOTO_MAX_MB . ' MB.'];
    if (!array_key_exists($label, photo_labels()))                    return [false, 'Choose what the photo shows.'];

    // Check the real content: only JPG, PNG or WEBP pictures.
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !isset($allowed[$info['mime']])) return [false, 'The photo must be a JPG, PNG or WEBP picture.'];

    // Fingerprints: exact copy (SHA-256 of the bytes) and look-alike (average hash).
    $fileHash = hash_file('sha256', $file['tmp_name']);
    $phash    = average_hash($file['tmp_name']);

    // The same hostel should not upload the same file twice.
    if (db_val('SELECT id FROM hostel_photos WHERE hostel_id = ? AND file_hash = ?', [$hostelId, $fileHash])) {
        return [false, 'You already uploaded this exact photo for this hostel.'];
    }

    // Is it already used by another hostel?
    $duplicateOf = db_val('SELECT hostel_id FROM hostel_photos WHERE file_hash = ? AND hostel_id <> ? LIMIT 1',
                          [$fileHash, $hostelId]);
    if (!$duplicateOf && $phash) {
        foreach (db_all('SELECT hostel_id, phash FROM hostel_photos WHERE hostel_id <> ? AND phash IS NOT NULL', [$hostelId]) as $other) {
            if (hash_distance($phash, $other['phash']) <= 5) {   // 5 of 64 bits or fewer = looks the same
                $duplicateOf = $other['hostel_id'];
                break;
            }
        }
    }

    if (!is_dir(PHOTO_DIR)) mkdir(PHOTO_DIR, 0755, true);
    $name = 'h' . $hostelId . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], PHOTO_DIR . '/' . $name)) return [false, 'The photo could not be saved.'];

    db_run('INSERT INTO hostel_photos (hostel_id, filename, label, caption, file_hash, phash, flagged, duplicate_of)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$hostelId, $name, $label, mb_substr($caption, 0, 120), $fileHash, $phash, $duplicateOf ? 1 : 0, $duplicateOf ?: null]);

    return [true, $duplicateOf
        ? 'Photo uploaded, but it looks like a photo already used by another hostel. The admin will check it.'
        : 'Photo uploaded.'];
}

// Which required photo labels are still missing for a hostel.
function missing_photo_labels(int $hostelId): array {
    $have = array_column(db_all('SELECT DISTINCT label FROM hostel_photos WHERE hostel_id = ?', [$hostelId]), 'label');
    return array_values(array_diff(required_photo_labels(), $have));
}

/* ---------- Status of a hostel, as text for owners ---------- */

function hostel_status_text(string $status): string {
    return [
        'draft'     => 'Draft: add rooms and photos, then send it for verification.',
        'pending'   => 'Waiting for the admin to verify it.',
        'approved'  => 'Verified and visible to students.',
        'rejected'  => 'Rejected by the admin. Fix it and send it again.',
        'suspended' => 'Suspended by the admin.',
    ][$status] ?? $status;
}
