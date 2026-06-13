<?php
/* =============================================
   YOMI COSMETICS - CART ACTION HANDLER
   Handles: add, update, remove, clear
   Accepts both AJAX (JSON) and regular POST (redirect)
   ============================================= */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

session_start_secure();

// Detect AJAX request
$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Helper: send JSON response
function json_response(bool $ok, string $message, array $extra = []): void {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra));
    exit;
}

// ─── CSRF check ────────────────────────────────
if (!csrf_verify()) {
    if ($is_ajax) json_response(false, 'Jeton de sécurité invalide.');
    flash_set('error', 'Jeton de sécurité invalide.');
    redirect(APP_URL . '/public/cart.php');
}

$action     = input('action');          // add | update | remove | clear | coupon
$product_id = (int)($_POST['product_id'] ?? 0);
$key        = input('key');             // cart key for update/remove
$qty        = max(0, (int)($_POST['qty'] ?? 1));

switch ($action) {

    // ── ADD ──────────────────────────────────────
    case 'add':
        if (!$product_id) {
            if ($is_ajax) json_response(false, 'Produit invalide.');
            flash_set('error', 'Produit invalide.');
            redirect(APP_URL . '/public/shop.php');
        }

        // Verify product exists and is in stock
        $product = db_fetch_one(
            'SELECT id, name, price, sale_price, stock FROM products
             WHERE id = ? AND is_active = 1 LIMIT 1',
            [$product_id]
        );

        if (!$product) {
            if ($is_ajax) json_response(false, 'Produit introuvable.');
            flash_set('error', 'Produit introuvable.');
            redirect(APP_URL . '/public/shop.php');
        }

        if ($product['stock'] <= 0) {
            if ($is_ajax) json_response(false, 'Ce produit est en rupture de stock.');
            flash_set('error', 'Ce produit est en rupture de stock.');
            redirect($_SERVER['HTTP_REFERER'] ?? APP_URL . '/public/shop.php');
        }

        $add_qty = max(1, min(10, $qty ?: 1));
        cart_add($product_id, $add_qty);

        $msg = '✓ ' . $product['name'] . ' ajouté au panier !';
        if ($is_ajax) {
            json_response(true, $msg, ['cart_count' => cart_count()]);
        }
        flash_set('success', $msg);
        redirect($_SERVER['HTTP_REFERER'] ?? APP_URL . '/public/cart.php');

    // ── UPDATE ────────────────────────────────────
    case 'update':
        if (!$key) {
            if ($is_ajax) json_response(false, 'Clé invalide.');
            redirect(APP_URL . '/public/cart.php');
        }
        cart_update($key, $qty);
        $msg = $qty > 0 ? 'Panier mis à jour.' : 'Article supprimé.';
        if ($is_ajax) {
            json_response(true, $msg, [
                'cart_count'  => cart_count(),
                'line_total'  => '', // recalculated on frontend via full page or reload
            ]);
        }
        flash_set('success', $msg);
        redirect(APP_URL . '/public/cart.php');

    // ── REMOVE ────────────────────────────────────
    case 'remove':
        if (!$key) {
            if ($is_ajax) json_response(false, 'Clé invalide.');
            redirect(APP_URL . '/public/cart.php');
        }
        cart_remove($key);
        if ($is_ajax) {
            json_response(true, 'Article supprimé.', ['cart_count' => cart_count()]);
        }
        flash_set('success', 'Article retiré du panier.');
        redirect(APP_URL . '/public/cart.php');

    // ── CLEAR ─────────────────────────────────────
    case 'clear':
        cart_clear();
        if ($is_ajax) json_response(true, 'Panier vidé.', ['cart_count' => 0]);
        flash_set('success', 'Votre panier a été vidé.');
        redirect(APP_URL . '/public/cart.php');

    // ── APPLY COUPON ──────────────────────────────
    case 'coupon':
        $code = strtoupper(trim(input('coupon_code')));
        if (!$code) {
            if ($is_ajax) json_response(false, 'Veuillez saisir un code promo.');
            flash_set('error', 'Veuillez saisir un code promo.');
            redirect(APP_URL . '/public/cart.php');
        }

        $coupon = db_fetch_one(
            'SELECT * FROM coupons
             WHERE code = ? AND is_active = 1
             AND (expires_at IS NULL OR expires_at > NOW())
             AND (max_uses IS NULL OR uses_count < max_uses)
             LIMIT 1',
            [$code]
        );

        if (!$coupon) {
            if ($is_ajax) json_response(false, 'Code promo invalide ou expiré.');
            flash_set('error', 'Code promo invalide ou expiré.');
            redirect(APP_URL . '/public/cart.php');
        }

        $subtotal = cart_subtotal();
        if ($subtotal < $coupon['min_order']) {
            $msg = 'Commande minimale de ' . format_price($coupon['min_order']) . ' requise.';
            if ($is_ajax) json_response(false, $msg);
            flash_set('error', $msg);
            redirect(APP_URL . '/public/cart.php');
        }

        // Store coupon in session
        $_SESSION['coupon'] = [
            'id'    => $coupon['id'],
            'code'  => $coupon['code'],
            'type'  => $coupon['type'],
            'value' => $coupon['value'],
        ];

        $discount = $coupon['type'] === 'percent'
            ? round($subtotal * $coupon['value'] / 100, 2)
            : min($coupon['value'], $subtotal);

        $msg = 'Code "' . $coupon['code'] . '" appliqué ! Remise : ' . format_price($discount);
        if ($is_ajax) json_response(true, $msg, ['discount' => $discount, 'cart_count' => cart_count()]);
        flash_set('success', $msg);
        redirect(APP_URL . '/public/cart.php');


    // ── REMOVE COUPON ─────────────────────────────
    case 'remove_coupon':
        unset($_SESSION['coupon']);
        if ($is_ajax) json_response(true, 'Code promo retiré.', ['cart_count' => cart_count()]);
        flash_set('success', 'Code promo retiré.');
        redirect(APP_URL . '/public/cart.php');

    default:
        if ($is_ajax) json_response(false, 'Action inconnue.');
        redirect(APP_URL . '/public/cart.php');
}
