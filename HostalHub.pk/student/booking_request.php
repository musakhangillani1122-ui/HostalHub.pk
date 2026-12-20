<?php
// student/booking_request.php - a student sends a booking request for one room of a hostel.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('student');
require_post();

$roomId  = (int)($_POST['room_id'] ?? 0);
$moveIn  = $_POST['move_in_date'] ?? '';
$message = mb_substr(trim($_POST['message'] ?? ''), 0, 255);

// The room must belong to a hostel students can see.
$room = db_one('SELECT r.*, h.id AS hostel_id, h.name AS hostel_name, h.owner_id
                  FROM rooms r JOIN hostels h ON h.id = r.hostel_id JOIN users u ON u.id = h.owner_id
                 WHERE r.id = ? AND ' . visible_hostel_sql(), [$roomId]);
if (!$room) { flash('danger', 'This room is not available.'); redirect('hostels.php'); }
$back = 'hostel.php?id=' . $room['hostel_id'];

// Check the move-in date: a real date, from today up to 6 months ahead.
$date = DateTime::createFromFormat('Y-m-d', $moveIn);
if (!$date || $date->format('Y-m-d') !== $moveIn || $moveIn < date('Y-m-d') || $moveIn > date('Y-m-d', strtotime('+6 months'))) {
    flash('danger', 'Choose a move-in date between today and 6 months from now.');
    redirect($back);
}
if ((int)$room['available_seats'] <= 0) {
    flash('danger', 'Sorry, this room just became full.');
    redirect($back);
}
// One open request per hostel, so owners do not get the same student many times.
$open = db_val("SELECT b.id FROM bookings b JOIN rooms r ON r.id = b.room_id
                 WHERE b.student_id = ? AND r.hostel_id = ? AND b.status IN ('pending','approved')", [$user['id'], $room['hostel_id']]);
if ($open) {
    flash('warning', 'You already have a request for this hostel.');
    redirect($back);
}

db_run('INSERT INTO bookings (student_id, room_id, move_in_date, message) VALUES (?, ?, ?, ?)',
    [$user['id'], $roomId, $moveIn, $message]);
notify((int)$room['owner_id'], 'New booking request from ' . $user['name'] . ' for a ' . $room['room_type'] . ' at ' . $room['hostel_name'] . '.', 'owner/bookings.php');
flash('success', 'Request sent to ' . $room['hostel_name'] . '. You will see the owner\'s answer on your dashboard.');
redirect('student/bookings.php');
