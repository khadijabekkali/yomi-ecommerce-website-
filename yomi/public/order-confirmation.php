<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

session_start_secure();

$order_number = $_SESSION['last_order_number'] ?? null;
$order_id     = $_SESSION['last_order_id']     ?? null;

if (!$order_number) {
    redirect(APP_URL . '/public/index.php');
}

// Clear so refresh doesn't re-show
unset($_SESSION['last_order_number'], $_SESSION['last_order_id']);

$order = db_fetch_one('SELECT * FROM orders WHERE order_number = ? LIMIT 1', [$order_number]);
$items = db_fetch_all('SELECT * FROM order_items WHERE order_id = ?', [$order['id']]);

$page_title = 'Commande Confirmée';
$active_nav = '';
include __DIR__ . '/../includes/header.php';
?>
<style>
.confirm-page{max-width:680px;margin:0 auto;padding:48px 24px;text-align:center;}
.confirm-icon{width:80px;height:80px;background:#dcfce7;border-radius:50%;display:flex;
  align-items:center;justify-content:center;margin:0 auto 24px;font-size:36px;color:#16a34a;}
.confirm-page h1{font-family:"Cormorant Garamond",serif;font-size:36px;font-weight:700;margin-bottom:8px;}
.confirm-page p{color:var(--text-mid);font-size:15px;margin-bottom:24px;line-height:1.7;}
.order-number-badge{
  display:inline-block;background:var(--cream);border:1.5px solid var(--border-light);
  border-radius:12px;padding:10px 24px;font-size:18px;font-weight:700;
  letter-spacing:.05em;color:var(--text-dark);margin-bottom:28px;
}
.confirm-card{background:#fff;border:1.5px solid var(--border-light);border-radius:20px;
  padding:24px;text-align:left;margin-bottom:20px;}
.confirm-card h3{font-family:"Cormorant Garamond",serif;font-size:18px;font-weight:600;
  margin-bottom:16px;display:flex;align-items:center;gap:8px;}
.confirm-card h3 i{color:var(--crimson);font-size:15px;}
.item-row{display:flex;justify-content:space-between;align-items:center;
  padding:10px 0;border-bottom:1px solid var(--border-light);font-size:14px;}
.item-row:last-child{border-bottom:none;}
.item-row .name{color:var(--text-dark);font-weight:500;}
.item-row .qty{color:var(--text-light);font-size:12px;margin-left:4px;}
.item-row .price{font-weight:600;}
.total-row{display:flex;justify-content:space-between;font-size:15px;
  padding:6px 0;color:var(--text-mid);}
.total-row.grand{font-size:17px;font-weight:700;color:var(--text-dark);
  border-top:2px solid var(--border-light);padding-top:12px;margin-top:6px;}
.address-block{font-size:14px;color:var(--text-mid);line-height:1.8;}
.status-pill{display:inline-flex;align-items:center;gap:6px;background:#fef9c3;
  color:#854d0e;padding:5px 14px;border-radius:20px;font-size:13px;font-weight:500;}
.btn-shop{display:inline-flex;align-items:center;gap:8px;padding:14px 32px;
  background:var(--crimson);color:#fff;border-radius:12px;text-decoration:none;
  font-family:"DM Sans",sans-serif;font-size:15px;font-weight:500;
  transition:background .2s;margin-top:8px;}
.btn-shop:hover{background:var(--crimson-dark);}
.btn-account{display:inline-flex;align-items:center;gap:8px;padding:14px 32px;
  background:none;color:var(--text-dark);border:1.5px solid var(--border-light);
  border-radius:12px;text-decoration:none;font-family:"DM Sans",sans-serif;
  font-size:15px;font-weight:500;transition:all .2s;margin-top:8px;margin-left:12px;}
.btn-account:hover{border-color:var(--crimson);color:var(--crimson);}
</style>

<main class="confirm-page">
  <div class="confirm-icon"><i class="fa-solid fa-circle-check"></i></div>
  <h1>Commande Confirmée !</h1>
  <p>Merci pour votre commande, <strong><?= e($order['ship_first_name']) ?></strong> !<br>
  Un email de confirmation a été envoyé à <strong><?= e($order['ship_email']) ?></strong>.</p>

  <div class="order-number-badge">
    <i class="fa-solid fa-hashtag" style="font-size:14px;color:var(--text-light);"></i>
    <?= e($order['order_number']) ?>
  </div>

  <!-- Order items -->
  <div class="confirm-card">
    <h3><i class="fa-solid fa-bag-shopping"></i> Articles commandés</h3>
    <?php foreach ($items as $item): ?>
    <div class="item-row">
      <span class="name"><?= e($item['product_name']) ?> <span class="qty">× <?= $item['qty'] ?></span></span>
      <span class="price"><?= format_price($item['line_total']) ?></span>
    </div>
    <?php endforeach; ?>
    <div style="margin-top:12px;">
      <div class="total-row"><span>Sous-total</span><span><?= format_price($order['subtotal']) ?></span></div>
      <?php if ($order['discount'] > 0): ?>
      <div class="total-row"><span>Remise</span><span style="color:#16a34a;">−<?= format_price($order['discount']) ?></span></div>
      <?php endif; ?>
      <div class="total-row"><span>Livraison</span><span><?= $order['shipping_cost'] == 0 ? '<span style="color:#16a34a;">Gratuite</span>' : format_price($order['shipping_cost']) ?></span></div>
      <div class="total-row grand"><span>Total</span><span><?= format_price($order['total']) ?></span></div>
    </div>
  </div>

  <!-- Shipping address -->
  <div class="confirm-card">
    <h3><i class="fa-solid fa-location-dot"></i> Livraison à</h3>
    <div class="address-block">
      <?= e($order['ship_first_name']) ?> <?= e($order['ship_last_name']) ?><br>
      <?= e($order['ship_address']) ?><br>
      <?= e($order['ship_city']) ?><?= $order['ship_postal'] ? ', ' . e($order['ship_postal']) : '' ?><br>
      <?= e($order['ship_country']) ?>
      <?php if ($order['ship_phone']): ?><br><?= e($order['ship_phone']) ?><?php endif; ?>
    </div>
  </div>

  <!-- Status + payment -->
  <div class="confirm-card">
    <h3><i class="fa-solid fa-circle-info"></i> Statut de la commande</h3>
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
      <span class="status-pill"><i class="fa-solid fa-clock"></i> En attente de traitement</span>
      <span style="font-size:13px;color:var(--text-light);">
        Paiement : <?= e($order['payment_method'] === 'cash_on_delivery' ? 'À la livraison' : ($order['payment_method'] === 'bank_transfer' ? 'Virement bancaire' : 'Carte bancaire')) ?>
      </span>
    </div>
  </div>

  <div>
    <a href="<?= APP_URL ?>/public/shop.php" class="btn-shop">
      <i class="fa-solid fa-bag-shopping"></i> Continuer mes achats
    </a>
    <?php if (is_logged_in()): ?>
    <a href="<?= APP_URL ?>/public/account.php?tab=orders" class="btn-account">
      <i class="fa-solid fa-list"></i> Mes commandes
    </a>
    <?php endif; ?>
  </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
