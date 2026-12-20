<?php
// admin/owner_action.php - runs when the admin clicks Approve or Reject on a new owner.
// If the owner sent a registration payment, the payment is approved or rejected at the same time:
//   Approve = owner can log in + his plan starts.
//   Reject  = owner is blocked + payment rejected with a reason.
// It has no page of its own: it changes the database and goes back to the dashboard.
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');     // only the admin
require_post();                     // only a real form from our site (checks the secret token)

$ownerId = (int)($_POST['owner_id'] ?? 0);
$action  = $_POST['action'] ?? '';
$note    = $_POST['note'] ?? '';

// Find the owner. He must exist, be an owner, and still be waiting.
$owner = db_one("SELECT id, name, status FROM users WHERE id = ? AND role = 'owner'", [$ownerId]);

if (!$owner || $owner['status'] !== 'pending') {
    // For example: the admin clicked twice, or another admin already decided.
    flash('warning', 'This owner was not found or has already been handled.');
    redirect('admin/dashboard.php');
}

// His registration payment that is waiting (owners who registered before Step 6 have none).
$paymentId = (int)db_val(
    "SELECT id FROM payments WHERE owner_id = ? AND purpose = 'registration' AND status = 'pending' LIMIT 1",
    [$ownerId]
);

if ($action === 'approve') {
    if ($paymentId) {
        [$ok, $msg] = approve_payment($paymentId, $admin['id']);     // also activates the owner
        flash($ok ? 'success' : 'warning', $msg);
    } else {
        db_run("UPDATE users SET status = 'active' WHERE id = ?", [$ownerId]);
        flash('success', $owner['name'] . ' is approved. He has no plan yet and must pay from "My plan" before listing hostels.');
    }
} elseif ($action === 'reject') {
    if ($paymentId) {
        [$ok, $msg] = reject_payment($paymentId, $admin['id'], $note);   // also blocks the owner
        flash($ok ? 'info' : 'warning', $msg);
    } else {
        db_run("UPDATE users SET status = 'blocked' WHERE id = ?", [$ownerId]);
        flash('info', $owner['name'] . ' was rejected.');
    }
} else {
    flash('danger', 'Unknown action.');
}

redirect('admin/dashboard.php');
