<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

session_start_secure();
require_admin();

// ── Update status ───────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $id     = (int)$_POST['id'];
    $status = input('status');
    $track  = input('tracking_number');
    $allowed = ['pending','processing','shipped','delivered','cancelled','refunded'];
    if (in_array($status,$allowed)) {
        db_execute('UPDATE orders SET status=?,tracking_number=? WHERE id=?', [$status,$track?:null,$id]);
        flash_set('success','Commande mise à jour.');
    }
    redirect(APP_URL.'/admin/orders.php?id='.$id);
}

// ── Single order view ──────────────────────────
$view_id = (int)($_GET['id']??0);
$order   = $view_id ? db_fetch_one('SELECT * FROM orders WHERE id=? LIMIT 1',[$view_id]) : null;
$items   = $order   ? db_fetch_all('SELECT * FROM order_items WHERE order_id=?',[$order['id']]) : [];

// ── Order list ─────────────────────────────────
$status_filter = input('status','get');
$where  = $status_filter ? 'WHERE o.status=?' : '';
$params = $status_filter ? [$status_filter] : [];
$orders = db_fetch_all("SELECT o.*,CONCAT(o.ship_first_name,' ',o.ship_last_name) AS customer,
  COUNT(oi.id) AS item_count FROM orders o
  LEFT JOIN order_items oi ON oi.order_id=o.id
  $where GROUP BY o.id ORDER BY o.created_at DESC LIMIT 50",$params);

$status_labels=['pending'=>['label'=>'En attente','cls'=>'pill-pending'],
  'processing'=>['label'=>'En cours','cls'=>'pill-processing'],
  'shipped'=>['label'=>'Expédiée','cls'=>'pill-shipped'],
  'delivered'=>['label'=>'Livrée','cls'=>'pill-delivered'],
  'cancelled'=>['label'=>'Annulée','cls'=>'pill-cancelled'],
  'refunded'=>['label'=>'Remboursée','cls'=>'pill-refunded']];
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Commandes · Admin Yomi</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Cormorant+Garamond:wght@600;700&family=Noto+Naskh+Arabic:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="admin.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{--crimson:#8b5a2b;--sidebar-bg:#1a1612;--sidebar-width:240px;
  --text:#1a1612;--text-light:#6b6560;--border:#e8e3d7;--bg:#f8f5ef;--card:#fff;}
body{font-family:"DM Sans",sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh;}
.admin-sidebar{width:var(--sidebar-width);background:var(--sidebar-bg);color:#e8e3d7;
  position:fixed;top:0;left:0;height:100vh;overflow-y:auto;z-index:100;}
.sidebar-logo{padding:24px 20px;font-family:"Cormorant Garamond",serif;font-size:22px;font-weight:700;color:#fff;border-bottom:1px solid rgba(255,255,255,.08);}
.sidebar-link{display:flex;align-items:center;gap:10px;padding:10px 16px;color:rgba(255,255,255,.65);text-decoration:none;font-size:14px;border-radius:8px;margin:2px 8px;transition:all .2s;}
.sidebar-link:hover,.sidebar-link.active{background:rgba(200,169,106,.15);color:#fff;}
.sidebar-link i{width:18px;text-align:center;}
.admin-main{margin-left:var(--sidebar-width);flex:1;padding:28px;}
.page-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;}
.page-header h1{font-family:"Cormorant Garamond",serif;font-size:26px;font-weight:700;}
.btn{padding:9px 18px;border-radius:10px;font-family:"DM Sans",sans-serif;font-size:13px;font-weight:500;cursor:pointer;border:none;text-decoration:none;display:inline-flex;align-items:center;gap:6px;transition:all .2s;}
.btn-primary{background:var(--crimson);color:#fff;}
.btn-outline{background:#fff;border:1.5px solid var(--border);color:var(--text);}
.btn-outline:hover{border-color:var(--crimson);color:var(--crimson);}
.card{background:var(--card);border-radius:16px;padding:20px;box-shadow:0 2px 12px rgba(0,0,0,.05);margin-bottom:20px;}
.filter-tabs{display:flex;gap:6px;margin-bottom:18px;flex-wrap:wrap;}
.filter-tab{padding:7px 16px;border-radius:20px;font-size:13px;text-decoration:none;color:var(--text-light);border:1.5px solid var(--border);transition:all .2s;}
.filter-tab:hover,.filter-tab.active{background:var(--crimson);color:#fff;border-color:var(--crimson);}
.admin-table{width:100%;border-collapse:collapse;}
.admin-table th{font-size:11px;letter-spacing:.07em;text-transform:uppercase;color:var(--text-light);font-weight:500;padding:0 0 10px;border-bottom:2px solid var(--border);text-align:left;}
.admin-table td{padding:12px 0;border-bottom:1px solid var(--border);font-size:13px;vertical-align:middle;}
.admin-table tr:last-child td{border-bottom:none;}
.pill{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:500;}
.pill-pending{background:#fef9c3;color:#854d0e;}.pill-processing{background:#dbeafe;color:#1d4ed8;}
.pill-shipped{background:#ccfbf1;color:#0f766e;}.pill-delivered{background:#dcfce7;color:#15803d;}
.pill-cancelled{background:#fee2e2;color:#b91c1c;}.pill-refunded{background:#ede9fe;color:#7c3aed;}
.order-detail-grid{display:grid;grid-template-columns:1fr 320px;gap:20px;}
.section-title{font-family:"Cormorant Garamond",serif;font-size:18px;font-weight:600;margin-bottom:14px;display:flex;align-items:center;gap:8px;}
.section-title i{color:var(--crimson);font-size:15px;}
.detail-row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);font-size:14px;}
.detail-row:last-child{border-bottom:none;}
.detail-label{color:var(--text-light);}
.form-group{display:flex;flex-direction:column;gap:6px;margin-bottom:14px;}
.form-group label{font-size:13px;font-weight:500;}
.form-group select,.form-group input{padding:10px 14px;border:1.5px solid var(--border);border-radius:10px;font-family:"DM Sans",sans-serif;font-size:14px;background:#fefdf9;outline:none;}
.form-group select:focus,.form-group input:focus{border-color:var(--crimson);}
@media(max-width:900px){.order-detail-grid{grid-template-columns:1fr;}}
</style></head><body>
<aside class="admin-sidebar">
  <div class="sidebar-logo">♛ Yomi Admin</div>
  <a class="sidebar-link" href="index.php"><i class="fa-solid fa-gauge"></i> Tableau de bord</a>
  <a class="sidebar-link active" href="orders.php"><i class="fa-solid fa-bag-shopping"></i> Commandes</a>
  <a class="sidebar-link" href="products.php"><i class="fa-solid fa-boxes-stacked"></i> Produits</a>
  <a class="sidebar-link" href="categories.php"><i class="fa-solid fa-tags"></i> Catégories</a>
  <a class="sidebar-link" href="customers.php"><i class="fa-solid fa-users"></i> Clients</a>
  <a class="sidebar-link" href="coupons.php"><i class="fa-solid fa-ticket"></i> Codes Promo</a>
  <a class="sidebar-link" href="reviews.php"><i class="fa-solid fa-star"></i> Avis Clients</a>
    <a class="sidebar-link" href="messages.php"><i class="fa-solid fa-message"></i> Messages</a>
  <a class="sidebar-link" href="<?= APP_URL ?>/public/index.php"><i class="fa-solid fa-store"></i> Voir le site</a>
</aside>

<main class="admin-main">
<?php if ($order): ?>
  <!-- ── SINGLE ORDER ── -->
  <div class="page-header">
    <h1>Commande <?= e($order['order_number']) ?></h1>
    <a href="orders.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Retour</a>
  </div>
  <div class="order-detail-grid">
    <div>
      <!-- Items -->
      <div class="card">
        <div class="section-title"><i class="fa-solid fa-bag-shopping"></i> Articles</div>
        <table class="admin-table">
          <thead><tr><th>Produit</th><th>SKU</th><th>Qté</th><th>Prix unit.</th><th>Total ligne</th></tr></thead>
          <tbody>
          <?php foreach ($items as $item): ?>
          <tr>
            <td style="font-weight:500;"><?= e($item['product_name']) ?></td>
            <td style="color:var(--text-light);"><?= e($item['product_sku']??'—') ?></td>
            <td><?= $item['qty'] ?></td>
            <td><?= format_price($item['unit_price']) ?></td>
            <td style="font-weight:600;"><?= format_price($item['line_total']) ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <div style="margin-top:14px;padding-top:14px;border-top:2px solid var(--border);">
          <div class="detail-row"><span class="detail-label">Sous-total</span><span><?= format_price($order['subtotal']) ?></span></div>
          <?php if ($order['discount']>0): ?>
          <div class="detail-row"><span class="detail-label">Remise</span><span style="color:#16a34a;">−<?= format_price($order['discount']) ?></span></div>
          <?php endif; ?>
          <div class="detail-row"><span class="detail-label">Livraison</span><span><?= $order['shipping_cost']==0?'Gratuite':format_price($order['shipping_cost']) ?></span></div>
          <div class="detail-row" style="font-weight:700;font-size:15px;"><span>Total</span><span><?= format_price($order['total']) ?></span></div>
        </div>
      </div>
      <!-- Customer + address -->
      <div class="card">
        <div class="section-title"><i class="fa-solid fa-location-dot"></i> Adresse de livraison</div>
        <div style="font-size:14px;line-height:1.8;color:var(--text-light);">
          <strong style="color:var(--text);"><?= e($order['ship_first_name'].' '.$order['ship_last_name']) ?></strong><br>
          <?= e($order['ship_address']) ?><br>
          <?= e($order['ship_city']) ?><?= $order['ship_postal']?', '.e($order['ship_postal']):'' ?><br>
          <?= e($order['ship_country']) ?><br>
          <i class="fa-solid fa-phone"></i> <?= e($order['ship_phone']??'—') ?><br>
          <i class="fa-regular fa-envelope"></i> <?= e($order['ship_email']) ?>
        </div>
        <?php if ($order['notes']): ?>
        <div style="margin-top:12px;padding:10px 14px;background:#fafaf8;border-radius:10px;font-size:13px;color:var(--text-light);">
          <strong>Notes :</strong> <?= e($order['notes']) ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <!-- Update panel -->
    <div>
      <div class="card">
        <div class="section-title"><i class="fa-solid fa-circle-info"></i> Statut & Suivi</div>
        <div style="margin-bottom:16px;">
          <div class="detail-row"><span class="detail-label">Date</span><span><?= date('d/m/Y H:i',strtotime($order['created_at'])) ?></span></div>
          <div class="detail-row"><span class="detail-label">Paiement</span><span><?= e($order['payment_method']) ?></span></div>
          <div class="detail-row"><span class="detail-label">Statut paiement</span><span><?= e($order['payment_status']) ?></span></div>
        </div>
        <form method="POST" action="">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $order['id'] ?>">
          <div class="form-group">
            <label>Statut commande</label>
            <select name="status">
              <?php foreach ($status_labels as $val=>$sl): ?>
              <option value="<?= $val ?>" <?= $order['status']===$val?'selected':'' ?>><?= $sl['label'] ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Numéro de suivi</label>
            <input type="text" name="tracking_number" value="<?= e($order['tracking_number']??'') ?>" placeholder="Ex: MA123456789MA">
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
            <i class="fa-solid fa-floppy-disk"></i> Mettre à jour
          </button>
        </form>
      </div>
    </div>
  </div>

<?php else: ?>
  <!-- ── ORDER LIST ── -->
  <div class="page-header"><h1>Commandes</h1></div>
  <div class="filter-tabs">
    <a href="orders.php" class="filter-tab <?= !$status_filter?'active':'' ?>">Toutes</a>
    <?php foreach ($status_labels as $val=>$sl): ?>
    <a href="?status=<?= $val ?>" class="filter-tab <?= $status_filter===$val?'active':'' ?>"><?= $sl['label'] ?></a>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <div style="overflow-x:auto;">
      <table class="admin-table">
        <thead><tr><th>N° Commande</th><th>Client</th><th>Articles</th><th>Total</th><th>Paiement</th><th>Statut</th><th>Date</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): $sl=$status_labels[$o['status']]??['label'=>$o['status'],'cls'=>'']; ?>
        <tr>
          <td style="font-weight:600;"><?= e($o['order_number']) ?></td>
          <td><?= e($o['customer']) ?><br><span style="font-size:11px;color:var(--text-light);"><?= e($o['ship_email']) ?></span></td>
          <td><?= $o['item_count'] ?></td>
          <td style="font-weight:600;"><?= format_price($o['total']) ?></td>
          <td style="font-size:12px;color:var(--text-light);"><?= e($o['payment_method']) ?></td>
          <td><span class="pill <?= $sl['cls'] ?>"><?= $sl['label'] ?></span></td>
          <td style="color:var(--text-light);font-size:12px;"><?= date('d/m/Y',strtotime($o['created_at'])) ?></td>
          <td><a href="?id=<?= $o['id'] ?>" class="btn btn-outline" style="font-size:11px;padding:5px 10px;">Voir</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
</main>
</body></html>
