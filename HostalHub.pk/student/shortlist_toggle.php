<?php
// student/shortlist_toggle.php - the heart button: save a hostel to the shortlist, or remove it.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('student');
require_post();

$id = (int)($_POST['hostel_id'] ?? 0);

if (db_val('SELECT id FROM shortlist WHERE student_id = ? AND hostel_id = ?', [$user['id'], $id])) {
    db_run('DELETE FROM shortlist WHERE student_id = ? AND hostel_id = ?', [$user['id'], $id]);
    flash('info', 'Removed from your shortlist.');
} elseif (find_visible_hostel($id)) {
    db_run('INSERT INTO shortlist (student_id, hostel_id) VALUES (?, ?)', [$user['id'], $id]);
    flash('success', 'Saved to your shortlist.');
}
redirect(safe_back($_POST['back'] ?? '', 'student/shortlist.php'));
