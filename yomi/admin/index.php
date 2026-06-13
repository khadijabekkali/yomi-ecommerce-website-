<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

session_start_secure();
require_admin();

// ── Stats ──────────────────────────────────────
$stats = [
    'revenue'       => db_fetch_one("SELECT COALESCE(SUM(total),0) AS v FROM orders WHERE status NOT IN ('cancelled','refunded') AND MONTH(created_at)=MONTH(NOW())")['v'],
    'orders_today'  => db_fetch_one("SELECT COUNT(*) AS v FROM orders WHERE DATE(created_at)=CURDATE()")['v'],
    'orders_total'  => db_fetch_one("SELECT COUNT(*) AS v FROM orders")['v'],
    'customers'     => db_fetch_one("SELECT COUNT(*) AS v FROM users WHERE role='customer'")['v'],
    'products'      => db_fetch_one("SELECT COUNT(*) AS v FROM products WHERE is_active=1")['v'],
    'low_stock'     => db_fetch_one("SELECT COUNT(*) AS v FROM products WHERE stock<=5 AND is_active=1")['v'],
    'pending'       => db_fetch_one("SELECT COUNT(*) AS v FROM orders WHERE status='pending'")['v'],
    'unread_msgs'   => db_fetch_one("SELECT COUNT(*) AS v FROM contact_messages WHERE is_read=0")['v'],
];

$recent_orders = db_fetch_all(
    "SELECT o.*, CONCAT(o.ship_first_name,' ',o.ship_last_name) AS customer
     FROM orders o ORDER BY o.created_at DESC LIMIT 8"
);

$low_stock_products = db_fetch_all(
    "SELECT p.*,c.name AS cat FROM products p
     LEFT JOIN categories c ON p.category_id=c.id
     WHERE p.stock<=5 AND p.is_active=1 ORDER BY p.stock ASC LIMIT 6"
);

$page_title = 'Administration';
$active_nav = '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin · Yomi Cosmetics</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Cormorant+Garamond:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="admin.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
  --crimson:#8b5a2b;--gold:#c8a96a;--sidebar-bg:#1a1612;--sidebar-width:240px;
  --text:#1a1612;--text-light:#6b6560;--border:#e8e3d7;--bg:#f8f5ef;
  --card:#fff;--danger:#c0392b;--success:#16a34a;--warning:#d97706;--info:#2563eb;
}
body{font-family:"DM Sans",sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh;}

/* Sidebar */
.admin-sidebar{
  width:var(--sidebar-width);background:var(--sidebar-bg);color:#e8e3d7;
  display:flex;flex-direction:column;position:fixed;top:0;left:0;
  height:100vh;overflow-y:auto;z-index:100;
}
.sidebar-logo{
  padding:24px 20px;font-family:"Cormorant Garamond",serif;
  font-size:22px;font-weight:700;color:#fff;
  border-bottom:1px solid rgba(255,255,255,.08);display:flex;align-items:center;gap:8px;
}
.sidebar-logo i{color:var(--gold);}
.sidebar-section{padding:16px 12px 4px;font-size:10px;letter-spacing:.1em;
  text-transform:uppercase;color:rgba(255,255,255,.3);}
.sidebar-link{display:flex;align-items:center;gap:10px;padding:10px 16px;
  color:rgba(255,255,255,.65);text-decoration:none;font-size:14px;border-radius:8px;
  margin:2px 8px;transition:all .2s;}
.sidebar-link:hover,.sidebar-link.active{background:rgba(200,169,106,.15);color:#fff;}
.sidebar-link i{width:18px;text-align:center;font-size:14px;}
.sidebar-link .badge{margin-left:auto;background:var(--danger);color:#fff;
  font-size:11px;padding:1px 7px;border-radius:20px;}
.sidebar-footer{margin-top:auto;padding:16px;border-top:1px solid rgba(255,255,255,.08);}
.sidebar-user{display:flex;align-items:center;gap:10px;}
.sidebar-avatar{width:36px;height:36px;border-radius:50%;background:var(--crimson);
  display:flex;align-items:center;justify-content:center;font-weight:600;font-size:14px;color:#fff;}

/* Main content */
.admin-main{margin-left:var(--sidebar-width);flex:1;padding:28px;min-height:100vh;}
.admin-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:28px;}
.admin-header h1{font-family:"Cormorant Garamond",serif;font-size:28px;font-weight:700;}
.header-actions{display:flex;gap:10px;}
.btn{padding:9px 18px;border-radius:10px;font-family:"DM Sans",sans-serif;
  font-size:13px;font-weight:500;cursor:pointer;border:none;text-decoration:none;
  display:inline-flex;align-items:center;gap:6px;transition:all .2s;}
.btn-primary{background:var(--crimson);color:#fff;}
.btn-primary:hover{background:#7a4f26;}
.btn-outline{background:#fff;border:1.5px solid var(--border);color:var(--text);}
.btn-outline:hover{border-color:var(--crimson);color:var(--crimson);}

/* Stat cards */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px;}
.stat-card{background:var(--card);border-radius:16px;padding:20px;
  box-shadow:0 2px 12px rgba(0,0,0,.05);position:relative;overflow:hidden;}
.stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--accent,var(--crimson));}
.stat-icon{width:44px;height:44px;border-radius:12px;background:var(--icon-bg,#fef9f5);
  display:flex;align-items:center;justify-content:center;margin-bottom:14px;font-size:18px;}
.stat-value{font-size:26px;font-weight:700;line-height:1;margin-bottom:4px;}
.stat-label{font-size:13px;color:var(--text-light);}
.stat-sub{font-size:12px;color:var(--text-light);margin-top:6px;}
.stat-sub .up{color:var(--success);} .stat-sub .down{color:var(--danger);}

/* Two-column content */
.content-grid{display:grid;grid-template-columns:1fr 340px;gap:20px;}

/* Table card */
.table-card{background:var(--card);border-radius:16px;padding:20px;box-shadow:0 2px 12px rgba(0,0,0,.05);}
.table-card-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;}
.table-card-header h2{font-size:16px;font-weight:600;}
.admin-table{width:100%;border-collapse:collapse;}
.admin-table th{font-size:11px;letter-spacing:.07em;text-transform:uppercase;
  color:var(--text-light);font-weight:500;padding:0 0 10px;border-bottom:2px solid var(--border);text-align:left;}
.admin-table td{padding:12px 0;border-bottom:1px solid var(--border);font-size:13px;vertical-align:middle;}
.admin-table tr:last-child td{border-bottom:none;}

/* Status pills */
.pill{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:500;}
.pill-pending{background:#fef9c3;color:#854d0e;}
.pill-processing{background:#dbeafe;color:#1d4ed8;}
.pill-shipped{background:#ccfbf1;color:#0f766e;}
.pill-delivered{background:#dcfce7;color:#15803d;}
.pill-cancelled{background:#fee2e2;color:#b91c1c;}

/* Alert box */
.alert-card{background:var(--card);border-radius:16px;padding:20px;box-shadow:0 2px 12px rgba(0,0,0,.05);}
.alert-item{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border);}
.alert-item:last-child{border-bottom:none;}
.alert-icon{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;
  justify-content:center;font-size:15px;flex-shrink:0;}
.alert-icon.warn{background:#fef9c3;color:#d97706;}
.alert-icon.danger{background:#fee2e2;color:#b91c1c;}
.alert-icon.info{background:#dbeafe;color:#2563eb;}

@media(max-width:1100px){.stats-grid{grid-template-columns:repeat(2,1fr);}
  .content-grid{grid-template-columns:1fr;}}
@media(max-width:768px){
  .admin-sidebar{transform:translateX(-100%);transition:transform .3s;}
  .admin-sidebar.open{transform:translateX(0);}
  .admin-main{margin-left:0;}
  .stats-grid{grid-template-columns:1fr 1fr;}
}
</style>
</head>
<body>

<!-- ── SIDEBAR ─── -->
<aside class="admin-sidebar" id="adminSidebar">
  <div class="sidebar-logo"><i class="fa-solid fa-crown"></i> Yomi Admin</div>

  <div class="sidebar-section">Principal</div>
  <a class="sidebar-link active" href="index.php"><i class="fa-solid fa-gauge"></i> Tableau de bord</a>
  <a class="sidebar-link" href="orders.php"><i class="fa-solid fa-bag-shopping"></i> Commandes
    <?php if ($stats['pending']>0): ?><span class="badge"><?= $stats['pending'] ?></span><?php endif; ?>
  </a>
  <a class="sidebar-link" href="products.php"><i class="fa-solid fa-boxes-stacked"></i> Produits</a>
  <a class="sidebar-link" href="categories.php"><i class="fa-solid fa-tags"></i> Catégories</a>
  <a class="sidebar-link" href="customers.php"><i class="fa-solid fa-users"></i> Clients</a>

  <div class="sidebar-section">Marketing</div>
  <a class="sidebar-link" href="coupons.php"><i class="fa-solid fa-ticket"></i> Codes Promo</a>
  <a class="sidebar-link" href="newsletter.php"><i class="fa-solid fa-envelope"></i> Newsletter</a>
  <a class="sidebar-link" href="reviews.php"><i class="fa-solid fa-star"></i> Avis Clients</a>
    <a class="sidebar-link" href="messages.php"><i class="fa-solid fa-message"></i> Messages
    <?php if ($stats['unread_msgs']>0): ?><span class="badge"><?= $stats['unread_msgs'] ?></span><?php endif; ?>
  </a>

  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="sidebar-avatar"><?= strtoupper(substr(current_user()['first_name'],0,1)) ?></div>
      <div>
        <div style="font-size:13px;font-weight:500;color:#fff;"><?= e(current_user()['first_name']) ?></div>
        <div style="font-size:11px;color:rgba(255,255,255,.4);">Administrateur</div>
      </div>
    </div>
    <div style="display:flex;gap:8px;margin-top:12px;">
      <a href="<?= APP_URL ?>/public/index.php" class="sidebar-link" style="margin:0;flex:1;justify-content:center;padding:8px;">
        <i class="fa-solid fa-store"></i></a>
      <form method="POST" action="<?= APP_URL ?>/public/logout.php" style="flex:1;">
        <?= csrf_field() ?>
        <button class="sidebar-link" style="margin:0;width:100%;border:none;cursor:pointer;justify-content:center;padding:8px;" type="submit">
          <i class="fa-solid fa-right-from-bracket"></i></button>
      </form>
    </div>
  </div>
</aside>

<!-- ── MAIN ─── -->
<main class="admin-main">
  <div class="admin-header">
    <h1>Tableau de bord</h1>
    <div class="header-actions">
      <a href="products.php?action=add" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Nouveau produit</a>
      <a href="orders.php" class="btn btn-outline"><i class="fa-solid fa-bag-shopping"></i> Commandes</a>
    </div>
  </div>

  <!-- Stats -->
  <div class="stats-grid">
    <div class="stat-card" style="--accent:#16a34a;--icon-bg:#dcfce7;">
      <div class="stat-icon" style="color:#16a34a;"><i class="fa-solid fa-chart-line"></i></div>
      <div class="stat-value"><?= format_price($stats['revenue']) ?></div>
      <div class="stat-label">Chiffre d'affaires (mois)</div>
    </div>
    <div class="stat-card" style="--accent:#2563eb;--icon-bg:#dbeafe;">
      <div class="stat-icon" style="color:#2563eb;"><i class="fa-solid fa-bag-shopping"></i></div>
      <div class="stat-value"><?= $stats['orders_total'] ?></div>
      <div class="stat-label">Total commandes</div>
      <div class="stat-sub"><span class="up">+<?= $stats['orders_today'] ?> aujourd'hui</span></div>
    </div>
    <div class="stat-card" style="--accent:var(--crimson);--icon-bg:#fef9f5;">
      <div class="stat-icon" style="color:var(--crimson);"><i class="fa-solid fa-users"></i></div>
      <div class="stat-value"><?= $stats['customers'] ?></div>
      <div class="stat-label">Clients inscrits</div>
    </div>
    <div class="stat-card" style="--accent:var(--gold);--icon-bg:#fefce8;">
      <div class="stat-icon" style="color:var(--gold);"><i class="fa-solid fa-boxes-stacked"></i></div>
      <div class="stat-value"><?= $stats['products'] ?></div>
      <div class="stat-label">Produits actifs</div>
      <?php if ($stats['low_stock']>0): ?>
      <div class="stat-sub"><span class="down"><?= $stats['low_stock'] ?> en rupture imminente</span></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="content-grid">
    <!-- Recent orders -->
    <div class="table-card">
      <div class="table-card-header">
        <h2>Commandes Récentes</h2>
        <a href="orders.php" class="btn btn-outline" style="font-size:12px;padding:6px 14px;">Voir tout</a>
      </div>
      <table class="admin-table">
        <thead><tr><th>Commande</th><th>Client</th><th>Total</th><th>Statut</th><th>Date</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($recent_orders as $o): ?>
          <tr>
            <td style="font-weight:600;"><?= e($o['order_number']) ?></td>
            <td><?= e($o['customer']) ?></td>
            <td style="font-weight:500;"><?= format_price($o['total']) ?></td>
            <td><span class="pill pill-<?= e($o['status']) ?>"><?= e($o['status']) ?></span></td>
            <td style="color:var(--text-light);"><?= date('d/m/Y', strtotime($o['created_at'])) ?></td>
            <td><a href="orders.php?id=<?= $o['id'] ?>" class="btn btn-outline" style="font-size:11px;padding:5px 10px;">Voir</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Alerts -->
    <div class="alert-card">
      <div class="table-card-header"><h2>Alertes</h2></div>

      <?php if ($stats['pending']>0): ?>
      <div class="alert-item">
        <div class="alert-icon warn"><i class="fa-solid fa-clock"></i></div>
        <div>
          <div style="font-size:13px;font-weight:500;"><?= $stats['pending'] ?> commande(s) en attente</div>
          <a href="orders.php?status=pending" style="font-size:12px;color:var(--crimson);text-decoration:none;">Traiter →</a>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($stats['low_stock']>0): ?>
      <div class="alert-item">
        <div class="alert-icon danger"><i class="fa-solid fa-triangle-exclamation"></i></div>
        <div>
          <div style="font-size:13px;font-weight:500;"><?= $stats['low_stock'] ?> produit(s) stock faible</div>
          <?php foreach ($low_stock_products as $lp): ?>
          <div style="font-size:12px;color:var(--text-light);"><?= e($lp['name']) ?> — <?= $lp['stock'] ?> restants</div>
          <?php endforeach; ?>
          <a href="products.php?filter=low_stock" style="font-size:12px;color:var(--crimson);text-decoration:none;">Gérer →</a>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($stats['unread_msgs']>0): ?>
      <div class="alert-item">
        <div class="alert-icon info"><i class="fa-solid fa-envelope"></i></div>
        <div>
          <div style="font-size:13px;font-weight:500;"><?= $stats['unread_msgs'] ?> message(s) non lu(s)</div>
          <a href="messages.php" style="font-size:12px;color:var(--crimson);text-decoration:none;">Lire →</a>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($stats['pending']==0 && $stats['low_stock']==0 && $stats['unread_msgs']==0): ?>
      <div style="text-align:center;padding:24px;color:var(--text-light);font-size:14px;">
        <i class="fa-solid fa-circle-check" style="font-size:28px;color:#16a34a;display:block;margin-bottom:10px;"></i>
        Tout est en ordre !
      </div>
      <?php endif; ?>
    </div>
  </div>
</main>
</body>
</html>
