<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';
session_start_secure();
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id     = (int)$_POST['id'];
    $action = $_POST['action'] ?? '';

    if ($action === 'approve') {
        db_execute('UPDATE reviews SET is_approved=1 WHERE id=?', [$id]);
    } elseif ($action === 'reject') {
        db_execute('UPDATE reviews SET is_approved=0 WHERE id=?', [$id]);
    } elseif ($action === 'delete') {
        db_execute('DELETE FROM reviews WHERE id=?', [$id]);
    }
    redirect(APP_URL . '/admin/reviews.php?tab=' . ($_POST['tab'] ?? 'pending'));
}

$tab = $_GET['tab'] ?? 'pending';

$pending  = db_fetch_all("SELECT r.*, u.first_name, u.last_name, p.name AS product_name
    FROM reviews r
    JOIN users u ON u.id = r.user_id
    JOIN products p ON p.id = r.product_id
    WHERE r.is_approved = 0 ORDER BY r.created_at DESC");

$approved = db_fetch_all("SELECT r.*, u.first_name, u.last_name, p.name AS product_name
    FROM reviews r
    JOIN users u ON u.id = r.user_id
    JOIN products p ON p.id = r.product_id
    WHERE r.is_approved = 1 ORDER BY r.created_at DESC LIMIT 50");
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Avis Clients · Admin Yomi</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Cormorant+Garamond:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="admin.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{--gold:#c8a96a;--sidebar-bg:#1a1612;--sidebar-width:240px;--text:#1a1612;--text-light:#6b6560;--border:#e8e3d7;--bg:#f8f5ef;--card:#fff;}
body{font-family:"DM Sans",sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh;}
.admin-sidebar{width:var(--sidebar-width);background:var(--sidebar-bg);position:fixed;top:0;left:0;height:100vh;overflow-y:auto;z-index:100;}
.sidebar-logo{padding:24px 20px;font-family:"Cormorant Garamond",serif;font-size:22px;font-weight:700;color:#fff;border-bottom:1px solid rgba(255,255,255,.08);}
.sidebar-link{display:flex;align-items:center;gap:10px;padding:10px 16px;color:rgba(255,255,255,.65);text-decoration:none;font-size:14px;border-radius:8px;margin:2px 8px;transition:all .2s;}
.sidebar-link:hover,.sidebar-link.active{background:rgba(200,169,106,.15);color:#fff;}
.sidebar-link i{width:18px;text-align:center;}
.admin-main{margin-left:var(--sidebar-width);flex:1;padding:32px;}
.page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;}
.page-title{font-family:"Cormorant Garamond",serif;font-size:26px;font-weight:700;}
.tabs{display:flex;gap:8px;margin-bottom:24px;}
.tab-btn{padding:8px 20px;border-radius:8px;border:1.5px solid var(--border);background:#fff;cursor:pointer;font-size:14px;font-weight:500;color:var(--text-light);transition:all .2s;}
.tab-btn.active{background:var(--gold);border-color:var(--gold);color:#fff;}
.badge{display:inline-flex;align-items:center;justify-content:center;min-width:20px;height:20px;border-radius:10px;background:#e74c3c;color:#fff;font-size:11px;font-weight:700;padding:0 5px;margin-left:6px;}
.review-card{background:var(--card);border:1px solid var(--border);border-radius:12px;padding:20px 24px;margin-bottom:14px;display:flex;gap:20px;align-items:flex-start;}
.review-meta{flex:1;}
.review-top{display:flex;align-items:center;gap:10px;margin-bottom:6px;flex-wrap:wrap;}
.review-author{font-weight:600;font-size:15px;}
.review-product{font-size:12px;color:var(--text-light);background:#f0ede5;padding:3px 10px;border-radius:20px;}
.review-date{font-size:12px;color:var(--text-light);margin-left:auto;}
.review-stars{color:#f4a623;font-size:13px;margin-bottom:8px;}
.review-title{font-weight:600;margin-bottom:4px;font-size:14px;}
.review-body{font-size:14px;color:#444;line-height:1.6;}
.review-actions{display:flex;gap:8px;flex-shrink:0;align-items:flex-start;}
.btn{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:8px;border:none;cursor:pointer;font-size:13px;font-weight:500;transition:all .2s;}
.btn-approve{background:#27ae60;color:#fff;}
.btn-approve:hover{background:#219a52;}
.btn-reject{background:#fff;color:var(--text-light);border:1.5px solid var(--border);}
.btn-reject:hover{border-color:#e74c3c;color:#e74c3c;}
.btn-delete{background:#fff;color:#e74c3c;border:1.5px solid #ffd5d5;}
.btn-delete:hover{background:#fff0f0;}
.empty{text-align:center;padding:48px;color:var(--text-light);background:var(--card);border-radius:12px;border:1px solid var(--border);}
.empty i{font-size:32px;display:block;margin-bottom:12px;opacity:.3;}
.status-approved{display:inline-flex;align-items:center;gap:4px;font-size:12px;color:#27ae60;background:#eafaf1;padding:3px 10px;border-radius:20px;}
</style>
</head><body>

<aside class="admin-sidebar">
  <div class="sidebar-logo">♛ Yomi Admin</div>
  <nav style="padding:16px 0;">
    <a class="sidebar-link" href="index.php"><i class="fa-solid fa-gauge"></i> Tableau de bord</a>
    <a class="sidebar-link" href="orders.php"><i class="fa-solid fa-bag-shopping"></i> Commandes</a>
    <a class="sidebar-link" href="products.php"><i class="fa-solid fa-boxes-stacked"></i> Produits</a>
    <a class="sidebar-link" href="categories.php"><i class="fa-solid fa-tags"></i> Catégories</a>
    <a class="sidebar-link" href="customers.php"><i class="fa-solid fa-users"></i> Clients</a>
    <a class="sidebar-link" href="coupons.php"><i class="fa-solid fa-ticket"></i> Codes Promo</a>
    <a class="sidebar-link active" href="reviews.php"><i class="fa-solid fa-star"></i> Avis Clients</a>
    <a class="sidebar-link" href="messages.php"><i class="fa-solid fa-message"></i> Messages</a>
    <a class="sidebar-link" href="<?= APP_URL ?>/public/index.php"><i class="fa-solid fa-store"></i> Voir le site</a>
  </nav>
</aside>

<main class="admin-main">
  <div class="page-header">
    <h1 class="page-title">Avis Clients</h1>
  </div>

  <div class="tabs">
    <button class="tab-btn <?= $tab==='pending'?'active':'' ?>" onclick="switchTab('pending')">
      En attente <?php if(count($pending)): ?><span class="badge"><?= count($pending) ?></span><?php endif; ?>
    </button>
    <button class="tab-btn <?= $tab==='approved'?'active':'' ?>" onclick="switchTab('approved')">
      Approuvés <span style="font-size:12px;color:inherit;opacity:.7">(<?= count($approved) ?>)</span>
    </button>
  </div>

  <!-- PENDING TAB -->
  <div id="tab-pending" style="display:<?= $tab==='pending'?'block':'none' ?>">
    <?php if (empty($pending)): ?>
    <div class="empty"><i class="fa-regular fa-circle-check"></i> Aucun avis en attente — tout est à jour !</div>
    <?php else: ?>
    <?php foreach ($pending as $r): ?>
    <div class="review-card">
      <div class="review-meta">
        <div class="review-top">
          <span class="review-author"><?= e($r['first_name'].' '.$r['last_name']) ?></span>
          <span class="review-product"><i class="fa-solid fa-box fa-xs"></i> <?= e($r['product_name']) ?></span>
          <span class="review-date"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></span>
        </div>
        <div class="review-stars">
          <?php for($s=1;$s<=5;$s++): ?><i class="fa-<?= $s<=$r['rating']?'solid':'regular' ?> fa-star"></i><?php endfor; ?>
          <span style="font-size:12px;color:#888;margin-left:4px;"><?= $r['rating'] ?>/5</span>
        </div>
        <?php if ($r['title']): ?><div class="review-title"><?= e($r['title']) ?></div><?php endif; ?>
        <div class="review-body"><?= e($r['body']) ?></div>
      </div>
      <div class="review-actions">
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $r['id'] ?>">
          <input type="hidden" name="tab" value="pending">
          <input type="hidden" name="action" value="approve">
          <button class="btn btn-approve" type="submit"><i class="fa-solid fa-check"></i> Approuver</button>
        </form>
        <form method="POST" onsubmit="return confirm('Supprimer cet avis définitivement ?')">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $r['id'] ?>">
          <input type="hidden" name="tab" value="pending">
          <input type="hidden" name="action" value="delete">
          <button class="btn btn-delete" type="submit"><i class="fa-solid fa-trash"></i></button>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- APPROVED TAB -->
  <div id="tab-approved" style="display:<?= $tab==='approved'?'block':'none' ?>">
    <?php if (empty($approved)): ?>
    <div class="empty"><i class="fa-regular fa-star"></i> Aucun avis approuvé pour le moment.</div>
    <?php else: ?>
    <?php foreach ($approved as $r): ?>
    <div class="review-card">
      <div class="review-meta">
        <div class="review-top">
          <span class="review-author"><?= e($r['first_name'].' '.$r['last_name']) ?></span>
          <span class="review-product"><i class="fa-solid fa-box fa-xs"></i> <?= e($r['product_name']) ?></span>
          <span class="status-approved"><i class="fa-solid fa-circle-check fa-xs"></i> Publié</span>
          <span class="review-date"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></span>
        </div>
        <div class="review-stars">
          <?php for($s=1;$s<=5;$s++): ?><i class="fa-<?= $s<=$r['rating']?'solid':'regular' ?> fa-star"></i><?php endfor; ?>
          <span style="font-size:12px;color:#888;margin-left:4px;"><?= $r['rating'] ?>/5</span>
        </div>
        <?php if ($r['title']): ?><div class="review-title"><?= e($r['title']) ?></div><?php endif; ?>
        <div class="review-body"><?= e($r['body']) ?></div>
      </div>
      <div class="review-actions">
        <form method="POST" onsubmit="return confirm('Retirer cet avis du site ?')">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $r['id'] ?>">
          <input type="hidden" name="tab" value="approved">
          <input type="hidden" name="action" value="reject">
          <button class="btn btn-reject" type="submit"><i class="fa-solid fa-eye-slash"></i> Masquer</button>
        </form>
        <form method="POST" onsubmit="return confirm('Supprimer cet avis définitivement ?')">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $r['id'] ?>">
          <input type="hidden" name="tab" value="approved">
          <input type="hidden" name="action" value="delete">
          <button class="btn btn-delete" type="submit"><i class="fa-solid fa-trash"></i></button>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</main>

<script>
function switchTab(name) {
  document.getElementById('tab-pending').style.display  = name==='pending'  ? 'block' : 'none';
  document.getElementById('tab-approved').style.display = name==='approved' ? 'block' : 'none';
  document.querySelectorAll('.tab-btn').forEach((b,i)=>b.classList.toggle('active', ['pending','approved'][i]===name));
  history.replaceState(null,'','?tab='+name);
}
</script>
</body></html>
