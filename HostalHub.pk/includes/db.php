<?php
// includes/db.php - connects PHP to MySQL using PDO.
// Every page will include this file to talk to the database.

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // show real errors instead of hiding them
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // rows come back like ['name' => 'Ali']
            PDO::ATTR_EMULATE_PREPARES   => false,                   // use real prepared statements (safer)
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('<h3>Could not connect to the database.</h3>'
       . '<p>Start MySQL in XAMPP and import hostelhub.sql in phpMyAdmin.</p>'
       . '<p><small>' . htmlspecialchars($e->getMessage()) . '</small></p>');
}
