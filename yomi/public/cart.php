<?php
/* =============================================
   YOMI COSMETICS - CART PAGE
   ============================================= */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

session_start_secure();

// ── Enrich cart items with product data ────────
$cart_keys = array_keys(cart_items());
$cart_raw  = cart_items();
$enriched  = [];

if (!empty($cart_raw)) {
    $ids = array_unique(array_column(array_values($cart_raw), 'product_id'));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $products_db  = db_fetch_all(
        "SELECT id, name, slug, price, sale_price, stock, image_path, sku
         FROM products WHERE id IN ($placeholders) AND is_active = 1",
        $ids
    );
    $prod_map = [];
    foreach ($products_db as $p) $prod_map[$p['id']] = $p;

    foreach ($cart_raw as $key => $item) {
        $p = $prod_map[$item['product_id']] ?? null;
        if (!$p) { cart_remove($key); continue; }
        $unit = $p['sale_price'] > 0 ? $p['sale_price'] : $p['price'];
        $enriched[] = [
            'key'      => $key,
            'product'  => $p,
            'qty'      => $item['qty'],
            'unit'     => $unit,
            'line'     => round($unit * $item['qty'], 2),
            'img_url'  => product_image_url($p['image_path']),
        ];
    }
}

// ── Coupon from session ─────────────────────────
$coupon   = $_SESSION['coupon'] ?? null;
$subtotal = (float) array_sum(array_column($enriched, 'line'));
$discount = 0.0;
if ($coupon) {
    $discount = $coupon['type'] === 'percent'
        ? round($subtotal * $coupon['value'] / 100, 2)
        : min((float)$coupon['value'], $subtotal);
}
$after_discount = max(0, $subtotal - $discount);
$shipping       = cart_shipping($after_discount);
$total          = $after_discount + $shipping + cart_tax($after_discount);

$page_title = 'Mon Panier';
$active_nav = 'cart';
include __DIR__ . '/../includes/header.php';
?>

<style>
.cart-page { max-width:1100px; margin:0 auto; padding:32px 24px; }
.cart-page h1 { font-family:"Cormorant Garamond",serif; font-size:34px; font-weight:700; margin-bottom:28px; }

.cart-layout { display:grid; grid-template-columns:1fr 340px; gap:28px; align-items:start; }

/* Cart table */
.cart-table { width:100%; border-collapse:collapse; }
.cart-table th {
  font-size:12px; letter-spacing:.07em; text-transform:uppercase;
  color:var(--text-light); font-weight:500; padding:0 0 12px;
  border-bottom:2px solid var(--border-light); text-align:left;
}
.cart-table th:last-child { text-align:right; }
.cart-row { border-bottom:1px solid var(--border-light); }
.cart-row td { padding:18px 0; vertical-align:middle; }

.cart-product { display:flex; align-items:center; gap:16px; }
.cart-thumb {
  width:80px; height:80px; border-radius:12px; overflow:hidden;
  background:#f9f7f2; flex-shrink:0;
}
.cart-thumb img { width:100%; height:100%; object-fit:cover; }
.cart-prod-name { font-size:14px; font-weight:500; color:var(--text-dark); margin-bottom:4px; }
.cart-prod-sku { font-size:12px; color:var(--text-light); }
.cart-remove {
  background:none; border:none; cursor:pointer; color:var(--text-light);
  font-size:13px; padding:4px; transition:color .2s; display:flex; align-items:center; gap:4px;
  margin-top:6px;
}
.cart-remove:hover { color:var(--crimson); }

.cart-price { font-size:15px; font-weight:500; color:var(--text-dark); }
.cart-price .was { font-size:12px; color:var(--text-light); text-decoration:line-through; display:block; }

/* Qty stepper in cart */
.cart-qty { display:flex; align-items:center; border:1.5px solid var(--border-light);
  border-radius:8px; overflow:hidden; width:fit-content; }
.cart-qty button {
  width:32px; height:32px; border:none; background:none; cursor:pointer;
  font-size:15px; color:var(--text-dark); transition:background .2s;
}
.cart-qty button:hover { background:var(--cream); }
.cart-qty input {
  width:40px; height:32px; border:none; text-align:center;
  font-size:14px; font-weight:500; background:none; outline:none;
}
.cart-line { font-size:15px; font-weight:600; text-align:right; }

.empty-cart { text-align:center; padding:80px 24px; }
.empty-cart i { font-size:56px; color:var(--border-light); margin-bottom:20px; display:block; }
.empty-cart h2 { font-family:"Cormorant Garamond",serif; font-size:26px; margin-bottom:8px; }
.empty-cart p { color:var(--text-mid); margin-bottom:24px; font-size:15px; }

/* Order summary */
.order-summary {
  background:#fff; border:1.5px solid var(--border-light); border-radius:20px;
  padding:24px; position:sticky; top:90px;
}
.order-summary h3 {
  font-family:"Cormorant Garamond",serif; font-size:22px; font-weight:600;
  margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid var(--border-light);
}
.summary-row {
  display:flex; justify-content:space-between; align-items:center;
  font-size:14px; margin-bottom:12px; color:var(--text-mid);
}
.summary-row.total {
  font-size:17px; font-weight:700; color:var(--text-dark);
  padding-top:14px; margin-top:6px; border-top:2px solid var(--border-light);
}
.summary-row .label { display:flex; align-items:center; gap:6px; }
.summary-row .discount-val { color:#16a34a; font-weight:600; }
.free-ship { color:#16a34a; font-weight:500; }

/* Coupon form */
.coupon-form { display:flex; gap:8px; margin:16px 0; }
.coupon-form input {
  flex:1; padding:10px 14px; border:1.5px solid var(--border-light);
  border-radius:10px; font-family:"DM Sans",sans-serif; font-size:13px;
  outline:none; transition:border-color .2s;
}
.coupon-form input:focus { border-color:var(--crimson); }
.coupon-form button {
  padding:10px 16px; background:var(--crimson); color:#fff; border:none;
  border-radius:10px; font-family:"DM Sans",sans-serif; font-size:13px;
  font-weight:500; cursor:pointer; transition:background .2s; white-space:nowrap;
}
.coupon-form button:hover { background:var(--crimson-dark); }
.coupon-applied {
  display:flex; align-items:center; justify-content:space-between;
  background:#dcfce7; border-radius:10px; padding:8px 14px;
  font-size:13px; color:#15803d; margin:12px 0;
}
.coupon-applied button {
  background:none; border:none; cursor:pointer; color:#b91c1c; font-size:16px;
}

.btn-checkout {
  width:100%; padding:15px; background:var(--crimson); color:#fff; border:none;
  border-radius:12px; font-family:"DM Sans",sans-serif; font-size:15px; font-weight:600;
  cursor:pointer; transition:all .2s; margin-top:16px;
  display:flex; align-items:center; justify-content:center; gap:8px;
}
.btn-checkout:hover { background:var(--crimson-dark); transform:translateY(-1px); }
.btn-continue {
  display:flex; align-items:center; justify-content:center; gap:6px;
  width:100%; padding:11px; background:none;
  border:1.5px solid var(--border-light); border-radius:12px;
  font-family:"DM Sans",sans-serif; font-size:14px; color:var(--text-mid);
  text-decoration:none; margin-top:10px; transition:all .2s;
}
.btn-continue:hover { border-color:var(--crimson); color:var(--crimson); }

/* Trust badges */
.trust-badges { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:18px; }
.trust-badge {
  display:flex; align-items:center; gap:8px; font-size:12px; color:var(--text-mid);
  background:#fafaf8; border-radius:10px; padding:8px 10px;
}
.trust-badge i { color:var(--crimson); font-size:14px; }

@media (max-width:768px) {
  .cart-layout { grid-template-columns:1fr; }
  .order-summary { position:static; }
  .cart-table th:nth-child(2),
  .cart-table td:nth-child(2) { display:none; }
}
@media (max-width:500px) {
  .cart-thumb { width:60px; height:60px; }
  .cart-prod-name { font-size:13px; }
}
</style>

<main class="cart-page">
  <h1><i class="fa-solid fa-bag-shopping" style="font-size:28px;margin-right:10px;color:var(--crimson);"></i>Mon Panier <?php if (!empty($enriched)): ?><span style="font-size:18px;font-weight:400;color:var(--text-light);">(<?= count($enriched) ?> article<?= count($enriched) > 1 ? 's' : '' ?>)</span><?php endif; ?></h1>

  <?php if (empty($enriched)): ?>
  <!-- ── EMPTY STATE ── -->
  <div class="empty-cart">
    <i class="fa-solid fa-bag-shopping"></i>
    <h2>Votre panier est vide</h2>
    <p>Ajoutez des produits depuis notre boutique pour commencer votre commande.</p>
    <a href="<?= APP_URL ?>/public/shop.php" class="btn-checkout" style="display:inline-flex;width:auto;padding:14px 32px;text-decoration:none;">
      <i class="fa-solid fa-arrow-left"></i> Découvrir la Boutique
    </a>
  </div>

  <?php else: ?>
  <div class="cart-layout">

    <!-- ── CART ITEMS ────────────────────────── -->
    <div>
      <table class="cart-table">
        <thead>
          <tr>
            <th>Produit</th>
            <th>Prix unitaire</th>
            <th>Quantité</th>
            <th>Total</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($enriched as $item): $p = $item['product']; ?>
          <tr class="cart-row" id="row-<?= e($item['key']) ?>">

            <!-- Product -->
            <td>
              <div class="cart-product">
                <div class="cart-thumb">
                  <img src="<?= e($item['img_url']) ?>" alt="<?= e($p['name']) ?>" loading="lazy" />
                </div>
                <div>
                  <div class="cart-prod-name">
                    <a href="<?= APP_URL ?>/public/product.php?slug=<?= e($p['slug']) ?>"
                       style="text-decoration:none;color:inherit;"><?= e($p['name']) ?></a>
                  </div>
                  <?php if ($p['sku']): ?>
                  <div class="cart-prod-sku">SKU: <?= e($p['sku']) ?></div>
                  <?php endif; ?>
                  <form method="POST" action="<?= APP_URL ?>/public/cart-action.php" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="key"    value="<?= e($item['key']) ?>">
                    <button type="submit" class="cart-remove">
                      <i class="fa-solid fa-trash-can"></i> Supprimer
                    </button>
                  </form>
                </div>
              </div>
            </td>

            <!-- Unit price -->
            <td class="cart-price">
              <?php if ($p['sale_price'] > 0): ?>
              <span class="was"><?= format_price($p['price']) ?></span>
              <?php endif; ?>
              <?= format_price($item['unit']) ?>
            </td>

            <!-- Qty stepper (updates via form POST) -->
            <td>
              <form method="POST" action="<?= APP_URL ?>/public/cart-action.php"
                    class="qty-update-form" data-key="<?= e($item['key']) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="key"    value="<?= e($item['key']) ?>">
                <div class="cart-qty">
                  <button type="button" onclick="cartQty(this,-1)">−</button>
                  <input type="number" name="qty" value="<?= $item['qty'] ?>"
                         min="0" max="<?= min($p['stock'], 10) ?>"
                         class="cart-qty-input"
                         onchange="this.form.submit()"/>
                  <button type="button" onclick="cartQty(this,1)">+</button>
                </div>
              </form>
            </td>

            <!-- Line total -->
            <td class="cart-line"><?= format_price($item['line']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <!-- Clear cart -->
      <form method="POST" action="<?= APP_URL ?>/public/cart-action.php"
            style="margin-top:16px;"
            onsubmit="return confirm('Vider tout le panier ?');">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="clear">
        <button type="submit" style="background:none;border:none;cursor:pointer;font-size:13px;color:var(--text-light);display:flex;align-items:center;gap:6px;">
          <i class="fa-solid fa-trash"></i> Vider le panier
        </button>
      </form>
    </div><!-- /cart items -->

    <!-- ── ORDER SUMMARY ────────────────────── -->
    <aside class="order-summary">
      <h3>Récapitulatif</h3>

      <div class="summary-row">
        <span class="label">Sous-total</span>
        <span><?= format_price($subtotal) ?></span>
      </div>

      <?php if ($discount > 0): ?>
      <div class="summary-row">
        <span class="label"><i class="fa-solid fa-tag"></i> Remise (<?= e($coupon['code']) ?>)</span>
        <span class="discount-val">−<?= format_price($discount) ?></span>
      </div>
      <?php endif; ?>

      <div class="summary-row">
        <span class="label"><i class="fa-solid fa-truck"></i> Livraison</span>
        <span class="<?= $shipping === 0.0 ? 'free-ship' : '' ?>">
          <?= $shipping === 0.0 ? 'Gratuite' : format_price($shipping) ?>
        </span>
      </div>

      <?php if ($after_discount < FREE_SHIP_MIN && $shipping > 0): ?>
      <div style="background:var(--cream);border-radius:10px;padding:10px 14px;font-size:12px;color:var(--text-mid);margin-bottom:10px;">
        <i class="fa-solid fa-circle-info" style="color:var(--gold);"></i>
        Plus que <strong><?= format_price(FREE_SHIP_MIN - $after_discount) ?></strong> pour la livraison gratuite !
      </div>
      <?php endif; ?>

      <!-- Coupon -->
      <?php if ($coupon): ?>
      <div class="coupon-applied">
        <span><i class="fa-solid fa-tag"></i> <?= e($coupon['code']) ?> appliqué</span>
        <form method="POST" action="<?= APP_URL ?>/public/cart-action.php" style="display:inline;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="remove_coupon">
          <button type="button" onclick="removeCoupon()" title="Retirer le code promo">&times;</button>
        </form>
      </div>
      <?php else: ?>
      <form method="POST" action="<?= APP_URL ?>/public/cart-action.php" class="coupon-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="coupon">
        <input type="text" name="coupon_code" placeholder="Code promo" />
        <button type="submit">Appliquer</button>
      </form>
      <?php endif; ?>

      <div class="summary-row total">
        <span class="label">Total</span>
        <span><?= format_price($total) ?></span>
      </div>

      <a href="<?= APP_URL ?>/public/checkout.php" class="btn-checkout">
        <i class="fa-solid fa-lock"></i> Passer la Commande
      </a>
      <a href="<?= APP_URL ?>/public/shop.php" class="btn-continue">
        <i class="fa-solid fa-arrow-left"></i> Continuer mes achats
      </a>

      <!-- Trust badges -->
      <div class="trust-badges">
        <div class="trust-badge"><i class="fa-solid fa-lock"></i> Paiement sécurisé</div>
        <div class="trust-badge"><i class="fa-solid fa-rotate-left"></i> Retour 30 jours</div>
        <div class="trust-badge"><i class="fa-solid fa-truck"></i> Livraison rapide</div>
        <div class="trust-badge"><i class="fa-solid fa-headset"></i> Support 7j/7</div>
      </div>
    </aside>

  </div><!-- /.cart-layout -->
  <?php endif; ?>
</main>

<script>
function cartQty(btn, delta) {
  const form  = btn.closest('form');
  const input = form.querySelector('.cart-qty-input');
  const max   = parseInt(input.max) || 10;
  const next  = Math.max(0, Math.min(max, parseInt(input.value || 1) + delta));
  input.value = next;
  form.submit();
}

function removeCoupon() {
  // POST remove_coupon action
  const f = document.createElement('form');
  f.method = 'POST';
  f.action = '<?= APP_URL ?>/public/cart-action.php';
  f.innerHTML = `<?= csrf_field() ?><input name="action" value="remove_coupon">`;
  document.body.appendChild(f);
  f.submit();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
