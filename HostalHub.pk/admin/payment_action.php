<?php
// admin/payment_action.php - runs when the admin approves or rejects a payment on the Payments page.
// It has no page of its own: it changes the database and goes back.
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');
require_post();

$paymentId = (int)($_POST['payment_id'] ?? 0);
$action    = $_POST['action'] ?? '';

if ($action === 'approve') {
    [$ok, $msg] = approve_payment($paymentId, $admin['id']);
    flash($ok ? 'success' : 'warning', $msg);
} elseif ($action === 'reject') {
    [$ok, $msg] = reject_payment($paymentId, $admin['id'], $_POST['note'] ?? '');
    flash($ok ? 'info' : 'warning', $msg);
} else {
    flash('danger', 'Unknown action.');
}

// Go back to the list the admin came from (only our own pages are allowed here).
$back = $_POST['back'] ?? '';
redirect(in_array($back, ['admin/payments.php', 'admin/dashboard.php'], true) ? $back : 'admin/payments.php');
