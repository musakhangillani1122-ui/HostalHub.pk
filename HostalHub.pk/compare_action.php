<?php
// compare_action.php - adds or removes a hostel from the compare list (kept in the session, up to 3).
// Anyone can compare, even without logging in.
require_once __DIR__ . '/includes/init.php';
website_only();          // owners and the admin use their own panel
require_post();

$id      = (int)($_POST['hostel_id'] ?? 0);
$action  = $_POST['action'] ?? '';
$compare = array_map('intval', $_SESSION['compare'] ?? []);

if ($action === 'add') {
    if (!find_visible_hostel($id)) {
        flash('warning', 'This hostel cannot be compared.');
    } elseif (in_array($id, $compare, true)) {
        // already there
    } elseif (count($compare) >= COMPARE_MAX) {
        flash('warning', 'You can compare up to ' . COMPARE_MAX . ' hostels. Remove one first.');
    } else {
        $compare[] = $id;
        flash('success', 'Added to compare (' . count($compare) . ' of ' . COMPARE_MAX . ').');
    }
} elseif ($action === 'remove') {
    $compare = array_values(array_diff($compare, [$id]));
} elseif ($action === 'clear') {
    $compare = [];
}

$_SESSION['compare'] = $compare;
redirect(safe_back($_POST['back'] ?? '', 'compare.php'));
