<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

session_start_secure();
csrf_check();

$email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);

if ($email) {
    $exists = db_fetch_one('SELECT id FROM newsletter_subscribers WHERE email=? LIMIT 1', [$email]);
    if (!$exists) {
        db_insert('INSERT INTO newsletter_subscribers (email) VALUES (?)', [$email]);
        flash_set('success', 'Merci ! Vous êtes maintenant abonné(e) à notre newsletter.');
    } else {
        flash_set('success', 'Vous êtes déjà abonné(e) à notre newsletter !');
    }
} else {
    flash_set('error', 'Adresse email invalide.');
}

redirect($_SERVER['HTTP_REFERER'] ?? APP_URL . '/public/index.php');
