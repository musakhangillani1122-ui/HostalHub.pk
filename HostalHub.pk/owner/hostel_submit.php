<?php
// owner/hostel_submit.php - "Send for verification". Checks the hostel is complete, then sets it to 'pending'
// so it appears in the admin's verification list.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('owner');
require_post();

$hostel = find_owner_hostel((int)($_POST['hostel_id'] ?? 0), $user['id']);
if (!$hostel) { flash('danger', 'Hostel not found.'); redirect('owner/hostels.php'); }
$back = 'owner/photos.php?hostel=' . $hostel['id'];

$plan    = owner_plan($user['id']);
$rooms   = (int)db_val('SELECT COUNT(*) FROM rooms WHERE hostel_id = ?', [$hostel['id']]);
$missing = missing_photo_labels((int)$hostel['id']);

if (!in_array($hostel['status'], ['draft', 'rejected'], true)) {
    flash('info', 'This hostel has already been sent.');
} elseif (!$plan || !$plan['is_active']) {
    flash('warning', 'You need an active plan before your hostel can be verified.');
    redirect('owner/plan.php');
} elseif ($hostel['latitude'] === null || $hostel['longitude'] === null) {
    flash('warning', 'Pin your hostel on the map first (step 2: Location).');
    redirect('owner/hostel_form.php?id=' . $hostel['id'] . '#part-location');
} elseif (!$rooms) {
    flash('warning', 'Add at least one room first.');
} elseif ($missing) {
    flash('warning', 'Upload the required photos first.');
} else {
    db_run("UPDATE hostels SET status = 'pending', admin_note = NULL WHERE id = ?", [$hostel['id']]);
    // Start a fresh, empty checklist for the admin.
    db_run('INSERT INTO hostel_checks (hostel_id) VALUES (?)
            ON DUPLICATE KEY UPDATE photos_ok = 0, address_ok = 0, phone_ok = 0, owner_ok = 0, notes = NULL, admin_id = NULL, checked_at = NULL',
        [$hostel['id']]);
    notify_admins($hostel['name'] . ' was sent for verification by ' . $user['name'] . '.', 'admin/hostel_review.php?id=' . $hostel['id']);
    flash('success', 'Sent! The admin will check the photos, address, phone and your identity, then verify the hostel.');
    redirect('owner/hostels.php');
}
redirect($back);
