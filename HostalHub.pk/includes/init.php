<?php
// includes/init.php - the first thing every page loads.
// It starts the session, loads the settings, connects to the database and loads the helper functions.

session_start();                                  // lets us remember the logged-in user later

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/billing.php';      // plans, payments and subscriptions
require_once __DIR__ . '/hostels.php';      // hostels, rooms, photos, reviews
