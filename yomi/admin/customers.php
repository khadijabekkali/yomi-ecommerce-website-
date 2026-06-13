<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';
session_start_secure();
require_admin();

$customers = db_fetch_all(
    "SELECT u.*, COUNT(o.id) AS order_count, COALESCE(SUM(o.total),0) AS total_spent
     FROM users u LEFT JOIN orders o ON o.user_id=u.id AND o.status NOT IN('cancelled','refunded')
     WHERE u.role='customer'
     GROUP BY u.id ORDER BY u.created_at DESC LIMIT 100"
);
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Clients · Admin Yomi</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Cormorant+Garamond:wght@600;700&family=Noto+Naskh+Arabic:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="admin.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{--crimson:#8b5a2b;--sidebar-bg:#1a1612;--sidebar-width:240px;--text:#1a1612;--text-light:#6b6560;--border:#e8e3d7;--bg:#f8f5ef;--card:#fff;}
body{font-family:"DM Sans",sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh;}
.admin-sidebar{width:var(--sidebar-width);background:var(--sidebar-bg);position:fixed;top:0;left:0;height:100vh;overflow-y:auto;z-index:100;}
.sidebar-logo{padding:24px 20px;font-family:"Cormorant Garamond",serif;font-size:22px;font-weight:700;color:#fff;border-bottom:1px solid rgba(255,255,255,.08);}
.sidebar-link{display:flex;align-items:center;gap:10px;padding:10px 16px;color:rgba(255,255,255,.65);text-decoration:none;font-size:14px;border-radius:8px;margin:2px 8px;transition:all .2s;}
.sidebar-link:hover,.sidebar-link.active{background:rgba(200,169,106,.15);color:#fff;}
.sidebar-link i{width:18px;text-align:center;}
.admin-main{margin-left:var(--sidebar-width);flex:1;padding:28px;}
.page-header{margin-bottom:24px;}
.page-header h1{font-family:"Cormorant Garamond",serif;font-size:26px;font-weight:700;}
.card{background:var(--card);border-radius:16px;padding:20px;box-shadow:0 2px 12px rgba(0,0,0,.05);}
.admin-table{width:100%;border-collapse:collapse;}
.admin-table th{font-size:11px;letter-spacing:.07em;text-transform:uppercase;color:var(--text-light);font-weight:500;padding:0 0 10px;border-bottom:2px solid var(--border);text-align:left;}
.admin-table td{padding:12px 0;border-bottom:1px solid var(--border);font-size:13px;vertical-align:middle;}
.admin-table tr:last-child td{border-bottom:none;}
.cust-avatar{width:36px;height:36px;border-radius:50%;background:var(--crimson);color:#fff;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:600;}
</style>
</head><body>
<aside class="admin-sidebar">
  <div class="sidebar-logo">♛ Yomi Admin</div>
  <a class="sidebar-link" href="index.php"><i class="fa-solid fa-gauge"></i> Tableau de bord</a>
  <a class="sidebar-link" href="orders.php"><i class="fa-solid fa-bag-shopping"></i> Commandes</a>
  <a class="sidebar-link" href="products.php"><i class="fa-solid fa-boxes-stacked"></i> Produits</a>
  <a class="sidebar-link" href="categories.php"><i class="fa-solid fa-tags"></i> Catégories</a>
  <a class="sidebar-link active" href="customers.php"><i class="fa-solid fa-users"></i> Clients</a>
  <a class="sidebar-link" href="coupons.php"><i class="fa-solid fa-ticket"></i> Codes Promo</a>
  <a class="sidebar-link" href="reviews.php"><i class="fa-solid fa-star"></i> Avis Clients</a>
    <a class="sidebar-link" href="messages.php"><i class="fa-solid fa-message"></i> Messages</a>
  <a class="sidebar-link" href="<?= APP_URL ?>/public/index.php"><i class="fa-solid fa-store"></i> Voir le site</a>
</aside>
<main class="admin-main">
  <div class="page-header"><h1>Clients (<?= count($customers) ?>)</h1></div>
  <div class="card"><div style="overflow-x:auto;">
    <table class="admin-table">
      <thead><tr><th></th><th>Nom</th><th>Email</th><th>Téléphone</th><th>Commandes</th><th>Total dépensé</th><th>Inscrit le</th></tr></thead>
      <tbody>
      <?php foreach ($customers as $c): ?>
      <tr>
        <td><div class="cust-avatar"><?= strtoupper(substr($c['first_name'],0,1)) ?></div></td>
        <td style="font-weight:500;"><?= e($c['first_name'].' '.$c['last_name']) ?></td>
        <td style="color:var(--text-light);"><?= e($c['email']) ?></td>
        <td style="color:var(--text-light);"><?= e($c['phone']??'—') ?></td>
        <td><?= $c['order_count'] ?></td>
        <td style="font-weight:600;"><?= format_price($c['total_spent']) ?></td>
        <td style="color:var(--text-light);font-size:12px;"><?= date('d/m/Y',strtotime($c['created_at'])) ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div></div>
</main>
</body></html>
