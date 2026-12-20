<?php
// admin/receipt.php - shows the receipt picture of one payment, only to the admin.
// The uploads/receipts folder is locked (.htaccess), so this page is the only way to see a receipt.
require_once __DIR__ . '/../includes/init.php';

require_role('admin');

$file = db_val('SELECT receipt_file FROM payments WHERE id = ?', [(int)($_GET['id'] ?? 0)]);
$path = $file ? RECEIPT_DIR . '/' . basename($file) : '';   // basename: never leave the receipts folder

if (!$file || !is_file($path)) {
    http_response_code(404);
    exit('Receipt not found.');
}

$info = getimagesize($path);
header('Content-Type: ' . ($info['mime'] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
