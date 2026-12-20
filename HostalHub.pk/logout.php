<?php
// logout.php - ends the session and returns to the home page.
require_once __DIR__ . '/includes/init.php';

$_SESSION = [];                 // forget everything about the user
session_destroy();              // end the session
session_start();                // start a clean one so we can show a message
flash('info', 'You have been logged out.');
redirect('index.php');
