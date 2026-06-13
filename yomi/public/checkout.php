<?php
/* =============================================
   YOMI COSMETICS - CHECKOUT PAGE
   ============================================= */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

session_start_secure();

// Redirect if cart empty
if (empty(cart_items())) {
    flash_set('error', 'Votre panier est vide.');
    redirect(APP_URL . '/public/cart.php');
}

$user   = current_user();
$errors = [];

// ── Enrich cart ────────────────────────────────
$cart_raw = cart_items();
$enriched = [];
if (!empty($cart_raw)) {
    $ids = array_unique(array_column(array_values($cart_raw), 'product_id'));
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $prods = db_fetch_all("SELECT id,name,price,sale_price,stock,sku FROM products WHERE id IN ($ph) AND is_active=1", $ids);
    $pm = [];
    foreach ($prods as $p) $pm[$p['id']] = $p;
    foreach ($cart_raw as $key => $item) {
        $p = $pm[$item['product_id']] ?? null;
        if (!$p) continue;
        $unit = $p['sale_price'] > 0 ? $p['sale_price'] : $p['price'];
        $enriched[] = ['key'=>$key,'product'=>$p,'qty'=>$item['qty'],'unit'=>$unit,'line'=>round($unit*$item['qty'],2)];
    }
}

$coupon   = $_SESSION['coupon'] ?? null;
$subtotal = array_sum(array_column($enriched, 'line'));
$discount = 0.0;
if ($coupon) {
    $discount = $coupon['type'] === 'percent'
        ? round($subtotal * $coupon['value'] / 100, 2)
        : min((float)$coupon['value'], $subtotal);
}
$after_disc = max(0, $subtotal - $discount);
$shipping   = cart_shipping($after_disc);
$total      = $after_disc + $shipping;

// ── Saved address (if logged in) ───────────────
$saved_address = null;
if ($user) {
    $saved_address = db_fetch_one(
        'SELECT * FROM addresses WHERE user_id = ? AND is_default = 1 LIMIT 1',
        [$user['id']]
    );
}

// ── Handle ORDER SUBMIT ────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $first   = input('first_name');
    $last    = input('last_name');
    $email   = input('email');
    $phone   = input('phone');
    $address = input('address');
    $city    = input('city');
    $postal  = input('postal_code');
    $country = input('country') ?: 'Maroc';
    $payment = input('payment_method') ?: 'cash_on_delivery';
    $notes   = input('notes');

    // ── Validation ─────────────────────────────
    if (!$first)   $errors[] = 'Prénom requis.';
    if (!$last)    $errors[] = 'Nom requis.';
    if (!valid_email($email)) $errors[] = 'Email invalide.';
    if (!$address) $errors[] = 'Adresse requise.';
    if (!$city)    $errors[] = 'Ville requise.';

    if (empty($errors)) {
        // Stock check
        foreach ($enriched as $item) {
            if ($item['product']['stock'] < $item['qty']) {
                $errors[] = '"' . $item['product']['name'] . '" n\'est plus disponible en quantité suffisante.';
            }
        }
    }

    if (empty($errors)) {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            // Generate unique order number
            do {
                $order_num = 'YOM-' . strtoupper(substr(md5(uniqid()), 0, 8));
                $exists = db_fetch_one('SELECT id FROM orders WHERE order_number = ? LIMIT 1', [$order_num]);
            } while ($exists);

            // Insert order
            $order_id = db_insert(
                'INSERT INTO orders
                 (user_id, order_number, status,
                  ship_first_name, ship_last_name, ship_address, ship_city,
                  ship_postal, ship_country, ship_phone, ship_email,
                  subtotal, shipping_cost, tax, discount, total,
                  payment_method, payment_status, notes)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [
                    $user['id'] ?? null, $order_num, 'pending',
                    $first, $last, $address, $city,
                    $postal ?: null, $country, $phone ?: null, $email,
                    $subtotal, $shipping, 0.00, $discount, $total,
                    $payment, 'pending', $notes ?: null,
                ]
            );

            // Insert order items & decrement stock
            foreach ($enriched as $item) {
                db_execute(
                    'INSERT INTO order_items (order_id,product_id,product_name,product_sku,unit_price,qty,line_total)
                     VALUES (?,?,?,?,?,?,?)',
                    [
                        $order_id, $item['product']['id'], $item['product']['name'],
                        $item['product']['sku'] ?? null, $item['unit'],
                        $item['qty'], $item['line'],
                    ]
                );
                db_execute(
                    'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?',
                    [$item['qty'], $item['product']['id'], $item['qty']]
                );
            }

            // Increment coupon uses
            if ($coupon) {
                db_execute('UPDATE coupons SET uses_count = uses_count + 1 WHERE id = ?', [$coupon['id']]);
                unset($_SESSION['coupon']);
            }

            // Save address if checkbox ticked and user logged in
            if ($user && !empty($_POST['save_address'])) {
                // Remove old default
                db_execute('UPDATE addresses SET is_default=0 WHERE user_id=?', [$user['id']]);
                db_insert(
                    'INSERT INTO addresses (user_id,first_name,last_name,address_line,city,postal_code,country,phone,is_default)
                     VALUES (?,?,?,?,?,?,?,?,1)',
                    [$user['id'], $first, $last, $address, $city, $postal, $country, $phone]
                );
            }

            $pdo->commit();
            cart_clear();

            // Store order number for confirmation page
            $_SESSION['last_order_number'] = $order_num;
            $_SESSION['last_order_id']     = $order_id;

            redirect(APP_URL . '/public/order-confirmation.php');

        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Order placement error: ' . $e->getMessage());
            $errors[] = 'Une erreur est survenue. Veuillez réessayer.';
        }
    }
}

$page_title = 'Commande';
$active_nav = 'cart';
include __DIR__ . '/../includes/header.php';
?>

<style>
.checkout-page { max-width:1100px; margin:0 auto; padding:32px 24px; }
.checkout-page h1 { font-family:"Cormorant Garamond",serif; font-size:34px; font-weight:700; margin-bottom:8px; }
.checkout-steps { display:flex; gap:0; margin-bottom:36px; }
.checkout-step {
  display:flex; align-items:center; gap:8px; font-size:13px;
  color:var(--text-light); padding:10px 16px; border-bottom:2px solid var(--border-light);
}
.checkout-step.done { color:var(--crimson); border-bottom-color:var(--crimson); }
.checkout-step i { font-size:14px; }

.checkout-layout { display:grid; grid-template-columns:1fr 360px; gap:28px; align-items:start; }

.checkout-section {
  background:#fff; border:1.5px solid var(--border-light); border-radius:20px;
  padding:24px; margin-bottom:20px;
}
.checkout-section h2 {
  font-family:"Cormorant Garamond",serif; font-size:20px; font-weight:600;
  margin-bottom:20px; display:flex; align-items:center; gap:10px;
}
.checkout-section h2 i { color:var(--crimson); font-size:16px; }

.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
.form-grid .full { grid-column:1/-1; }

.form-group { display:flex; flex-direction:column; gap:6px; }
.form-group label { font-size:13px; font-weight:500; color:var(--text-dark); }
.form-group input, .form-group select, .form-group textarea {
  padding:11px 14px; border:1.5px solid var(--border-light); border-radius:10px;
  font-family:"DM Sans",sans-serif; font-size:14px; color:var(--text-dark);
  background:#fefdf9; transition:border-color .2s; outline:none;
}
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color:var(--crimson); }
.form-group textarea { resize:vertical; min-height:80px; }

/* Payment methods */
.payment-options { display:grid; gap:12px; }
.payment-option {
  display:flex; align-items:center; gap:14px;
  padding:14px 18px; border:1.5px solid var(--border-light); border-radius:12px;
  cursor:pointer; transition:border-color .2s, background .2s;
}
.payment-option:has(input:checked) { border-color:var(--crimson); background:#fef9f5; }
.payment-option input[type="radio"] { accent-color:var(--crimson); width:18px; height:18px; }
.payment-option .pay-icon { font-size:22px; color:var(--text-mid); }
.payment-option .pay-label { font-size:14px; font-weight:500; }
.payment-option .pay-sub { font-size:12px; color:var(--text-light); }

/* Order summary sidebar */
.checkout-summary {
  background:#fff; border:1.5px solid var(--border-light); border-radius:20px;
  padding:24px; position:sticky; top:90px;
}
.checkout-summary h3 {
  font-family:"Cormorant Garamond",serif; font-size:20px; font-weight:600;
  margin-bottom:16px; padding-bottom:14px; border-bottom:1px solid var(--border-light);
}
.chk-item { display:flex; align-items:center; gap:12px; margin-bottom:14px; }
.chk-item-qty {
  background:var(--crimson); color:#fff; border-radius:50%;
  width:20px; height:20px; font-size:11px; font-weight:700;
  display:flex; align-items:center; justify-content:center; flex-shrink:0;
}
.chk-item-name { font-size:13px; color:var(--text-dark); flex:1; line-height:1.4; }
.chk-item-price { font-size:13px; font-weight:500; color:var(--text-dark); }

.chk-row { display:flex; justify-content:space-between; font-size:14px; margin-top:10px; color:var(--text-mid); }
.chk-row.total { font-size:17px; font-weight:700; color:var(--text-dark); padding-top:12px; border-top:2px solid var(--border-light); margin-top:14px; }
.chk-row .discount-val { color:#16a34a; font-weight:600; }

.btn-place-order {
  width:100%; padding:16px; background:var(--crimson); color:#fff; border:none;
  border-radius:12px; font-family:"DM Sans",sans-serif; font-size:16px; font-weight:600;
  cursor:pointer; transition:all .2s; margin-top:18px;
  display:flex; align-items:center; justify-content:center; gap:8px;
}
.btn-place-order:hover { background:var(--crimson-dark); transform:translateY(-1px); }

.secure-note {
  text-align:center; font-size:12px; color:var(--text-light);
  margin-top:12px; display:flex; align-items:center; justify-content:center; gap:6px;
}

.checkout-errors {
  background:#fef2f2; border:1px solid #fecaca; border-radius:12px;
  padding:14px 18px; margin-bottom:20px;
}
.checkout-errors li { color:#b91c1c; font-size:14px; list-style:none; display:flex; align-items:center; gap:6px; }
.checkout-errors li+li { margin-top:6px; }

.save-addr-wrap { display:flex; align-items:center; gap:8px; font-size:13px; color:var(--text-mid); margin-top:8px; }
.save-addr-wrap input { accent-color:var(--crimson); width:16px; height:16px; }

@media (max-width:900px) {
  .checkout-layout { grid-template-columns:1fr; }
  .checkout-summary { position:static; }
}
@media (max-width:600px) { .form-grid { grid-template-columns:1fr; } }
</style>

<main class="checkout-page">
  <h1>Commande</h1>
  <div class="checkout-steps">
    <div class="checkout-step done"><i class="fa-solid fa-bag-shopping"></i> Panier</div>
    <div class="checkout-step done"><i class="fa-solid fa-chevron-right"></i></div>
    <div class="checkout-step done"><i class="fa-solid fa-address-card"></i> Livraison</div>
    <div class="checkout-step done"><i class="fa-solid fa-chevron-right"></i></div>
    <div class="checkout-step"><i class="fa-solid fa-circle-check"></i> Confirmation</div>
  </div>

  <?php if (!empty($errors)): ?>
  <ul class="checkout-errors">
    <?php foreach ($errors as $err): ?>
    <li><i class="fa-solid fa-circle-exclamation"></i> <?= e($err) ?></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>

  <form method="POST" action="">
    <?= csrf_field() ?>
    <div class="checkout-layout">

      <!-- ── LEFT: FORMS ─────────────────────── -->
      <div>
        <!-- Shipping Address -->
        <div class="checkout-section">
          <h2><i class="fa-solid fa-location-dot"></i> Adresse de Livraison</h2>
          <div class="form-grid">
            <div class="form-group">
              <label>Prénom *</label>
              <input type="text" name="first_name" required
                     value="<?= e($_POST['first_name'] ?? $saved_address['first_name'] ?? $user['first_name'] ?? '') ?>" />
            </div>
            <div class="form-group">
              <label>Nom *</label>
              <input type="text" name="last_name" required
                     value="<?= e($_POST['last_name'] ?? $saved_address['last_name'] ?? $user['last_name'] ?? '') ?>" />
            </div>
            <div class="form-group full">
              <label>Email *</label>
              <input type="email" name="email" required
                     value="<?= e($_POST['email'] ?? $user['email'] ?? '') ?>" />
            </div>
            <div class="form-group">
              <label>Téléphone</label>
              <input type="tel" name="phone"
                     value="<?= e($_POST['phone'] ?? $saved_address['phone'] ?? '') ?>"
                     placeholder="+212 6 12 34 56 78" />
            </div>
            <div class="form-group">
              <label>Pays</label>
              <select name="country">
                <option value="Maroc" <?= ($_POST['country'] ?? 'Maroc') === 'Maroc' ? 'selected' : '' ?>>Maroc</option>
                <option value="France" <?= ($_POST['country'] ?? '') === 'France' ? 'selected' : '' ?>>France</option>
                <option value="Belgique" <?= ($_POST['country'] ?? '') === 'Belgique' ? 'selected' : '' ?>>Belgique</option>
                <option value="Canada" <?= ($_POST['country'] ?? '') === 'Canada' ? 'selected' : '' ?>>Canada</option>
              </select>
            </div>
            <div class="form-group full">
              <label>Adresse *</label>
              <input type="text" name="address" required
                     placeholder="Numéro, rue, appartement…"
                     value="<?= e($_POST['address'] ?? $saved_address['address_line'] ?? '') ?>" />
            </div>
            <div class="form-group">
              <label>Ville *</label>
              <input type="text" name="city" required
                     value="<?= e($_POST['city'] ?? $saved_address['city'] ?? '') ?>" />
            </div>
            <div class="form-group">
              <label>Code postal</label>
              <input type="text" name="postal_code"
                     value="<?= e($_POST['postal_code'] ?? $saved_address['postal_code'] ?? '') ?>" />
            </div>
            <?php if ($user): ?>
            <div class="save-addr-wrap full">
              <input type="checkbox" name="save_address" id="saveAddr" value="1"
                     <?= empty($saved_address) ? 'checked' : '' ?>>
              <label for="saveAddr">Sauvegarder cette adresse pour mes prochaines commandes</label>
            </div>
            <?php endif; ?>
            <div class="form-group full">
              <label>Notes de commande (optionnel)</label>
              <textarea name="notes" placeholder="Instructions spéciales, créneau de livraison…"><?= e($_POST['notes'] ?? '') ?></textarea>
            </div>
          </div>
        </div>

        <!-- Payment -->
        <div class="checkout-section">
          <h2><i class="fa-solid fa-credit-card"></i> Mode de Paiement</h2>
          <div class="payment-options">
            <label class="payment-option">
              <input type="radio" name="payment_method" value="cash_on_delivery"
                     <?= ($_POST['payment_method'] ?? 'cash_on_delivery') === 'cash_on_delivery' ? 'checked' : '' ?>>
              <i class="fa-solid fa-money-bill-wave pay-icon" style="color:#16a34a;"></i>
              <div>
                <div class="pay-label">Paiement à la livraison</div>
                <div class="pay-sub">Payez en espèces à la réception de votre colis</div>
              </div>
            </label>
            <label class="payment-option">
              <input type="radio" name="payment_method" value="bank_transfer"
                     <?= ($_POST['payment_method'] ?? '') === 'bank_transfer' ? 'checked' : '' ?>>
              <i class="fa-solid fa-building-columns pay-icon" style="color:#2563eb;"></i>
              <div>
                <div class="pay-label">Virement bancaire</div>
                <div class="pay-sub">Détails envoyés par email après confirmation</div>
              </div>
            </label>
            <label class="payment-option">
              <input type="radio" name="payment_method" value="card"
                     <?= ($_POST['payment_method'] ?? '') === 'card' ? 'checked' : '' ?>>
              <i class="fa-brands fa-cc-visa pay-icon" style="color:#1a1f71;"></i>
              <div>
                <div class="pay-label">Carte bancaire</div>
                <div class="pay-sub">Visa, Mastercard (intégration Stripe à configurer)</div>
              </div>
            </label>
          </div>
        </div>
      </div><!-- /left -->

      <!-- ── RIGHT: SUMMARY ─────────────────── -->
      <aside class="checkout-summary">
        <h3>Votre Commande</h3>

        <?php foreach ($enriched as $item): ?>
        <div class="chk-item">
          <span class="chk-item-qty"><?= $item['qty'] ?></span>
          <span class="chk-item-name"><?= e($item['product']['name']) ?></span>
          <span class="chk-item-price"><?= format_price($item['line']) ?></span>
        </div>
        <?php endforeach; ?>

        <div style="border-top:1px solid var(--border-light);padding-top:14px;margin-top:6px;">
          <div class="chk-row"><span>Sous-total</span><span><?= format_price($subtotal) ?></span></div>
          <?php if ($discount > 0): ?>
          <div class="chk-row"><span>Remise (<?= e($coupon['code']) ?>)</span><span class="discount-val">−<?= format_price($discount) ?></span></div>
          <?php endif; ?>
          <div class="chk-row">
            <span>Livraison</span>
            <span><?= $shipping === 0.0 ? '<span style="color:#16a34a;">Gratuite</span>' : format_price($shipping) ?></span>
          </div>
          <div class="chk-row total"><span>Total</span><span><?= format_price($total) ?></span></div>
        </div>

        <button type="submit" class="btn-place-order">
          <i class="fa-solid fa-lock"></i> Confirmer la Commande
        </button>
        <div class="secure-note">
          <i class="fa-solid fa-shield-halved"></i>
          Paiement sécurisé · Données cryptées SSL
        </div>
      </aside>

    </div><!-- /.checkout-layout -->
  </form>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
