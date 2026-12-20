<?php
// includes/config.php - settings of the website. Change them here only.

// Database (default XAMPP values)
define('DB_HOST', 'localhost');
define('DB_NAME', 'hostelhub');   // the database we imported from hostelhub.sql
define('DB_USER', 'root');
define('DB_PASS', '');            // XAMPP has no password by default

// Website
define('APP_NAME', 'HostelHub.pk');
define('BASE_URL', '/HostalHub.pk');   // the folder name inside htdocs (used to build links)

// Money: students use the site free; owners pay. (Fees and payment accounts are in the settings table,
// so the admin can change them on the Settings page.)
define('PLAN_DAYS', 30);               // one "month" of a plan = 30 days


// Payment receipts are saved here. The folder is locked: only admin/receipt.php can show them.
define('RECEIPT_DIR', dirname(__DIR__) . '/uploads/receipts');

// Hostels (Step 7)
define('PHOTO_MAX_MB', 4);             // biggest hostel photo allowed
define('PHOTO_DIR', dirname(__DIR__) . '/uploads/hostels');   // where hostel photos are saved
define('PHOTO_URL', 'uploads/hostels');                        // the same folder as a web address
define('COMPARE_MAX', 3);              // students can compare up to 3 hostels
