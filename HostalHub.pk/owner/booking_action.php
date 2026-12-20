<?php
// owner/booking_action.php - the owner approves or rejects a booking request.
// Approve: the room's free seats go down by one IN THE SAME TRANSACTION.
// "What if two students want the last seat?" The UPDATE only works while available_seats > 0,
// so the second approval fails safely and the seats can never go below zero.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('owner');
require_post();
$back = safe_back($_POST['back'] ?? '', 'owner/bookings.php');   // the dashboard sends its own address

$bookingId = (int)($_POST['booking_id'] ?? 0);
$action    = $_POST['action'] ?? '';

// The booking must belong to one of THIS owner's hostels.
$booking = db_one(
    "SELECT b.*, r.id AS room_id, r.room_type, h.name AS hostel_name, h.contact_phone, s.name AS student_name
       FROM bookings b
       JOIN rooms r   ON r.id = b.room_id
       JOIN hostels h ON h.id = r.hostel_id
       JOIN users s   ON s.id = b.student_id
      WHERE b.id = ? AND h.owner_id = ?",
    [$bookingId, $user['id']]
);

if (!$booking || $booking['status'] !== 'pending') {
    flash('warning', 'This request was not found or has already been answered.');
    redirect($back);
}

if ($action === 'approve') {
    $pdo->beginTransaction();
    try {
        $taken = db_run('UPDATE rooms SET available_seats = available_seats - 1 WHERE id = ? AND available_seats > 0',
                        [$booking['room_id']]);
        if ($taken === 0) {
            $pdo->rollBack();
            flash('danger', 'This room has no free seats left, so the request cannot be approved.');
            redirect($back);
        }
        db_run("UPDATE bookings SET status = 'approved', decided_at = NOW() WHERE id = ? AND status = 'pending'", [$bookingId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    notify((int)$booking['student_id'], 'Good news! Your request for a ' . $booking['room_type'] . ' at ' . $booking['hostel_name']
        . ' was approved. Call the owner: ' . $booking['contact_phone'] . '.', 'student/bookings.php?status=approved');
    flash('success', 'Approved ' . $booking['student_name'] . '. One seat less is now shown to students.');
} elseif ($action === 'reject') {
    db_run("UPDATE bookings SET status = 'rejected', decided_at = NOW() WHERE id = ?", [$bookingId]);
    notify((int)$booking['student_id'], 'Your request for a ' . $booking['room_type'] . ' at ' . $booking['hostel_name'] . ' was not accepted. Try another room or hostel.', 'student/bookings.php?status=rejected');
    flash('info', 'Request from ' . $booking['student_name'] . ' rejected.');
} else {
    flash('danger', 'Unknown action.');
}
redirect($back);
