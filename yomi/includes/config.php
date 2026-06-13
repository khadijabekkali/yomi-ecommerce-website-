<?php
/* =============================================
   YOMI COSMETICS - CONFIGURATION
   ============================================= */

// ─── Environment ───────────────────────────────
define('APP_NAME',    'Yomi Cosmetics');
define('APP_URL',     'http://localhost/yomi');  // Change to your domain
define('APP_ENV',     'development');             // 'production' on live
define('DEBUG_MODE',  APP_ENV === 'development');

// ─── Database ──────────────────────────────────
define('DB_HOST',     'localhost');
define('DB_NAME',     'yomi_cosmetics');
define('DB_USER',     'root');           // Change in production
define('DB_PASS',     '');               // Change in production
define('DB_CHARSET',  'utf8mb4');

// ─── Session & Security ────────────────────────
define('SESSION_NAME',      'yomi_session');
define('SESSION_LIFETIME',  7200);          // 2 hours in seconds
define('CSRF_TOKEN_NAME',   'yomi_csrf_token');
define('HASH_ALGO',         PASSWORD_BCRYPT);
define('HASH_COST',         12);

// ─── Upload limits ─────────────────────────────
define('MAX_UPLOAD_SIZE',   5 * 1024 * 1024);   // 5 MB
define('ALLOWED_IMG_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
define('UPLOAD_PATH',       __DIR__ . '/../uploads/products/');

// ─── Currency ──────────────────────────────────
define('CURRENCY',        'MAD');
define('CURRENCY_SYMBOL', 'MAD');
define('FREE_SHIP_MIN',   500);     // Free shipping threshold in MAD
define('TAX_RATE',        0.00);    // Tax rate (0 = no tax)

// ─── Pagination ────────────────────────────────
define('PRODUCTS_PER_PAGE', 12);
define('ORDERS_PER_PAGE',   15);

// ─── Error reporting ───────────────────────────
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
}

// ─── Timezone ──────────────────────────────────
date_default_timezone_set('Africa/Casablanca');
