<?php
/* =============================================
   YOMI COSMETICS - HELPER FUNCTIONS
   ============================================= */

// ─── Output & Sanitization ─────────────────────


/* ── Multilingual product content ─────────────── */

/**
 * Return translated product field for current lang,
 * falling back to the master (FR) column.
 */
function product_field(array $product, string $field, string $lang): string {
    // Try translation row (already JOINed as t_name, t_description, t_ingredients)
    $tkey = 't_' . $field;
    if (!empty($product[$tkey])) {
        return $product[$tkey];
    }
    // Fallback to master column
    return $product[$field] ?? '';
}

/**
 * Return current language from session/cookie.
 */
function current_lang(): string {
    $allowed = ['fr','en','ar'];
    $lang = $_COOKIE['yomi_lang'] ?? $_SESSION['yomi_lang'] ?? 'fr';
    return in_array($lang, $allowed) ? $lang : 'fr';
}

/**
 * Build the LEFT JOIN + SELECT fragment for product translations.
 */
function translation_join(string $lang): string {
    // product_translations table is optional — return empty string if not used
    return '';
}

function translation_select(): string {
    // Fall back to the base columns so queries don't break without the translations table
    return "'' AS t_name,
            '' AS t_description,
            '' AS t_ingredients";
}

/** Escape HTML output safely */
function e(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Format price with currency */
function format_price(float $amount): string {
    return number_format($amount, 0, ',', ' ') . ' ' . CURRENCY_SYMBOL;
}

/** Redirect to a URL */
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

/** Get clean GET/POST input */
function input(string $key, string $source = 'post', string $default = ''): string {
    $data = ($source === 'get') ? $_GET : $_POST;
    return trim($data[$key] ?? $default);
}

/** Validate email */
function valid_email(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** Generate a slug from a string */
function slugify(?string $str): string {
    $str = $str ?? '';
    $str = mb_strtolower(trim($str));
    $str = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $str);
    $str = preg_replace('/[\s_]+/', '-', $str);
    $str = preg_replace('/-+/', '-', $str);
    return trim($str, '-');
}

/** Truncate text to a max length */
function truncate(?string $str, int $max = 100, string $suffix = '…'): string {
    $str = $str ?? '';
    if (mb_strlen($str) <= $max) return $str;
    return mb_substr($str, 0, $max) . $suffix;
}

// ─── Product helpers ───────────────────────────

/** Return the product image URL (fallback to placeholder) */
function product_image_url(?string $image_path): string {
    if ($image_path && file_exists(UPLOAD_PATH . $image_path)) {
        return APP_URL . '/uploads/products/' . urlencode($image_path);
    }
    // Fallback placeholder when no image is uploaded
    return 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?auto=format&fit=crop&w=600&q=80';
}

/** Render star rating HTML */
function stars_html(float $rating, int $max = 5): string {
    $html = '<span class="stars" aria-label="' . $rating . ' étoiles sur ' . $max . '">';
    for ($i = 1; $i <= $max; $i++) {
        if ($rating >= $i) {
            $html .= '<i class="fa-solid fa-star"></i>';
        } elseif ($rating >= $i - 0.5) {
            $html .= '<i class="fa-solid fa-star-half-stroke"></i>';
        } else {
            $html .= '<i class="fa-regular fa-star"></i>';
        }
    }
    $html .= '</span>';
    return $html;
}

// ─── Cart helpers ──────────────────────────────

function cart_count(): int {
    return array_sum(array_column($_SESSION['cart'] ?? [], 'qty'));
}

function cart_items(): array {
    return $_SESSION['cart'] ?? [];
}

function cart_add(int $product_id, int $qty = 1, array $options = []): void {
    $key = $product_id . '_' . md5(serialize($options));
    if (isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$key] = [
            'product_id' => $product_id,
            'qty'        => $qty,
            'options'    => $options,
        ];
    }
}

function cart_update(string $key, int $qty): void {
    if ($qty <= 0) {
        unset($_SESSION['cart'][$key]);
    } else {
        $_SESSION['cart'][$key]['qty'] = $qty;
    }
}

function cart_remove(string $key): void {
    unset($_SESSION['cart'][$key]);
}

function cart_clear(): void {
    $_SESSION['cart'] = [];
}

function cart_subtotal(): float {
    $items = cart_items();
    if (empty($items)) return 0.0;

    // Pull all product IDs
    $ids = array_unique(array_column($items, 'product_id'));
    if (empty($ids)) return 0.0;

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $products = db_fetch_all(
        "SELECT id, price, sale_price FROM products WHERE id IN ($placeholders) AND is_active = 1",
        $ids
    );
    $price_map = [];
    foreach ($products as $p) {
        $price_map[$p['id']] = $p['sale_price'] > 0 ? $p['sale_price'] : $p['price'];
    }

    $total = 0.0;
    foreach ($items as $item) {
        $p   = $price_map[$item['product_id']] ?? 0;
        $total += $p * $item['qty'];
    }
    return $total;
}

function cart_shipping(float $subtotal): float {
    return ($subtotal >= FREE_SHIP_MIN) ? 0.0 : 49.0;
}

function cart_tax(float $subtotal): float {
    return round($subtotal * TAX_RATE, 2);
}

function cart_total(): float {
    $sub = cart_subtotal();
    return $sub + cart_shipping($sub) + cart_tax($sub);
}

// ─── Pagination helper ─────────────────────────

function paginate(int $total, int $per_page, int $current_page): array {
    $total_pages = max(1, (int) ceil($total / $per_page));
    $current_page = max(1, min($current_page, $total_pages));
    $offset = ($current_page - 1) * $per_page;
    return [
        'total'       => $total,
        'per_page'    => $per_page,
        'current'     => $current_page,
        'total_pages' => $total_pages,
        'offset'      => $offset,
        'has_prev'    => $current_page > 1,
        'has_next'    => $current_page < $total_pages,
    ];
}
