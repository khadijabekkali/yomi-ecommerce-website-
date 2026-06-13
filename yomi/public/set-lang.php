<?php
/* =============================================
   YOMI COSMETICS — Set Language Cookie
   Called by JS on every language switch.
   POST: lang=fr|en|ar
   ============================================= */
$allowed = ['fr','en','ar'];
$lang    = $_POST['lang'] ?? $_GET['lang'] ?? 'fr';
if (!in_array($lang, $allowed)) $lang = 'fr';

// Set cookie for 30 days — read by PHP on product/shop pages
setcookie('yomi_lang', $lang, [
    'expires'  => time() + 30 * 86400,
    'path'     => '/',
    'httponly' => false,   // JS also reads it for consistency
    'samesite' => 'Lax',
]);

// Also store in session for non-cookie environments
session_name('yomi_session');
session_start();
$_SESSION['yomi_lang'] = $lang;

// Return JSON for AJAX callers
header('Content-Type: application/json');
echo json_encode(['ok' => true, 'lang' => $lang]);
