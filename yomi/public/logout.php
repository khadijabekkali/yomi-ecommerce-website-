<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

session_start_secure();
csrf_check();      // POST-only: form must send CSRF token
logout_user();
flash_set('success', 'Vous avez été déconnecté avec succès.');
redirect(APP_URL . '/public/auth.php');
