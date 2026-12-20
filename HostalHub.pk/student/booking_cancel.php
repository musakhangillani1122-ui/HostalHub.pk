<?php
// student/booking_cancel.php - a student cancels his own request while it is still pending.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('student');
require_post();

$bookingId = (int)($_POST['booking_id'] ?? 0);
$info = db_one("SELECT h.owner_id, h.name AS hostel_name FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN hostels h ON h.id = r.hostel_id
                 WHERE b.id = ? AND b.student_id = ?", [$bookingId, $user['id']]);
$done = db_run("UPDATE bookings SET status = 'cancelled', decided_at = NOW()
                 WHERE id = ? AND student_id = ? AND status = 'pending'", [$bookingId, $user['id']]);
if ($done && $info) notify((int)$info['owner_id'], $user['name'] . ' cancelled the booking request for ' . $info['hostel_name'] . '.', 'owner/bookings.php?status=all');
flash($done ? 'info' : 'warning', $done ? 'Request cancelled.' : 'Only a request that is still waiting can be cancelled.');
redirect('student/bookings.php');
