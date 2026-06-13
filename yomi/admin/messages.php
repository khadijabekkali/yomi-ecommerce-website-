<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';
session_start_secure();
require_admin();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $id = (int)$_POST['id'];
    db_execute('UPDATE contact_messages SET is_read=1 WHERE id=?', [$id]);
    redirect(APP_URL.'/admin/messages.php');
}

$messages = db_fetch_all('SELECT * FROM contact_messages ORDER BY is_read ASC, created_at DESC LIMIT 50');
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Messages · Admin Yomi</title>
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
.page-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;}
.page-header h1{font-family:"Cormorant Garamond",serif;font-size:26px;font-weight:700;}
.msg-card{background:var(--card);border:1.5px solid var(--border);border-radius:16px;padding:20px;margin-bottom:14px;transition:border-color .2s;}
.msg-card.unread{border-color:var(--crimson);background:#fef9f5;}
.msg-header{display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;margin-bottom:12px;}
.msg-from{font-weight:600;font-size:15px;}
.msg-email{font-size:13px;color:var(--text-light);}
.msg-date{font-size:12px;color:var(--text-light);}
.msg-subject{font-size:13px;font-weight:500;color:var(--crimson);margin-bottom:8px;}
.msg-body{font-size:14px;color:var(--text-light);line-height:1.7;}
.btn{padding:7px 14px;border-radius:8px;font-family:"DM Sans",sans-serif;font-size:12px;font-weight:500;cursor:pointer;border:none;text-decoration:none;display:inline-flex;align-items:center;gap:6px;}
.btn-outline{background:#fff;border:1.5px solid var(--border);color:var(--text);}
.btn-outline:hover{border-color:var(--crimson);color:var(--crimson);}
.unread-badge{background:var(--crimson);color:#fff;font-size:11px;font-weight:600;padding:2px 8px;border-radius:20px;margin-left:6px;}
</style>
</head><body>
<aside class="admin-sidebar">
  <div class="sidebar-logo">♛ Yomi Admin</div>
  <a class="sidebar-link" href="index.php"><i class="fa-solid fa-gauge"></i> Tableau de bord</a>
  <a class="sidebar-link" href="orders.php"><i class="fa-solid fa-bag-shopping"></i> Commandes</a>
  <a class="sidebar-link" href="products.php"><i class="fa-solid fa-boxes-stacked"></i> Produits</a>
  <a class="sidebar-link" href="categories.php"><i class="fa-solid fa-tags"></i> Catégories</a>
  <a class="sidebar-link" href="customers.php"><i class="fa-solid fa-users"></i> Clients</a>
  <a class="sidebar-link" href="coupons.php"><i class="fa-solid fa-ticket"></i> Codes Promo</a>
  <a class="sidebar-link active" href="messages.php"><i class="fa-solid fa-message"></i> Messages</a>
  <a class="sidebar-link" href="<?= APP_URL ?>/public/index.php"><i class="fa-solid fa-store"></i> Voir le site</a>
</aside>
<main class="admin-main">
  <div class="page-header">
    <h1>Messages <span class="unread-badge"><?= count(array_filter($messages,fn($m)=>!$m['is_read'])) ?> non lus</span></h1>
  </div>
  <?php if (empty($messages)): ?>
  <p style="color:var(--text-light);text-align:center;padding:48px;">Aucun message pour le moment.</p>
  <?php endif; ?>
  <?php foreach ($messages as $m): ?>
  <div class="msg-card <?= !$m['is_read']?'unread':'' ?>">
    <div class="msg-header">
      <div>
        <div class="msg-from"><?= e($m['first_name'].' '.$m['last_name']) ?>
          <?php if (!$m['is_read']): ?><span class="unread-badge">Nouveau</span><?php endif; ?>
        </div>
        <div class="msg-email"><?= e($m['email']) ?><?= $m['phone']?' · '.e($m['phone']):'' ?></div>
      </div>
      <div class="msg-date"><?= date('d/m/Y H:i',strtotime($m['created_at'])) ?></div>
    </div>
    <?php if ($m['subject']): ?><div class="msg-subject"><i class="fa-solid fa-tag"></i> <?= e($m['subject']) ?></div><?php endif; ?>
    <div class="msg-body"><?= nl2br(e($m['message'])) ?></div>
    <?php if (!$m['is_read']): ?>
    <form method="POST" style="margin-top:12px;">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $m['id'] ?>">
      <button type="submit" class="btn btn-outline"><i class="fa-solid fa-check"></i> Marquer comme lu</button>
    </form>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</main>
</body></html>
