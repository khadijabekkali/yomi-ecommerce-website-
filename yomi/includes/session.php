<?php
/* =============================================
   YOMI COSMETICS - SESSION MANAGEMENT
   ============================================= */

/**
 * Start a secure, hardened session.
 * Call this at the top of every page BEFORE any output.
 */
function session_start_secure(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return; // Already started
    }

    $cookieParams = [
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'domain'   => '',          // current domain only
        'secure'   => isset($_SERVER['HTTPS']),
        'httponly' => true,        // no JS access to cookie
        'samesite' => 'Lax',
    ];

    session_name(SESSION_NAME);
    session_set_cookie_params($cookieParams);
    session_start();

    // Regenerate ID on first request after login (done in auth functions)
    // Guard: destroy session if user-agent changes (basic hijack protection)
    if (isset($_SESSION['_ua'])) {
        if ($_SESSION['_ua'] !== md5($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            session_destroy();
            session_start();
        }
    } else {
        $_SESSION['_ua'] = md5($_SERVER['HTTP_USER_AGENT'] ?? '');
    }
}

// ─── CSRF ──────────────────────────────────────

function csrf_token(): string {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function csrf_verify(): bool {
    $token   = $_POST['csrf_token'] ?? '';
    $session = $_SESSION[CSRF_TOKEN_NAME] ?? '';
    return $token && $session && hash_equals($session, $token);
}

function csrf_check(): void {
    if (!csrf_verify()) {
        http_response_code(403);
        die('CSRF token mismatch. Please go back and try again.');
    }
}

// ─── Flash messages ────────────────────────────

function flash_set(string $type, string $message): void {
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flash_get(): array {
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages;
}

// ─── Auth helpers ──────────────────────────────

function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

function is_admin(): bool {
    return is_logged_in() && ($_SESSION['user_role'] ?? '') === 'admin';
}

function current_user(): ?array {
    if (!is_logged_in()) return null;
    return [
        'id'         => $_SESSION['user_id'],
        'email'      => $_SESSION['user_email']     ?? '',
        'first_name' => $_SESSION['user_first_name'] ?? '',
        'last_name'  => $_SESSION['user_last_name']  ?? '',
        'role'       => $_SESSION['user_role']       ?? 'customer',
    ];
}

function require_login(string $redirect = ''): void {
    if (!is_logged_in()) {
        $back = $redirect ?: (APP_URL . '/public/auth.php');
        flash_set('error', 'Please login to continue.');
        header('Location: ' . $back);
        exit;
    }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        flash_set('error', 'Access denied.');
        header('Location: ' . APP_URL . '/public/index.php');
        exit;
    }
}

function login_user(array $user): void {
    session_regenerate_id(true);          // Prevent session fixation
    $_SESSION['user_id']         = $user['id'];
    $_SESSION['user_email']      = $user['email'];
    $_SESSION['user_first_name'] = $user['first_name'];
    $_SESSION['user_last_name']  = $user['last_name'];
    $_SESSION['user_role']       = $user['role'];
    $_SESSION['_ua']             = md5($_SERVER['HTTP_USER_AGENT'] ?? '');
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}
