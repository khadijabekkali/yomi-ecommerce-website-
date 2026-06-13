<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';
session_start_secure();
require_admin();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $action = input('action');
    if ($action==='add') {
        $code      = strtoupper(trim(input('code')));
        $type      = input('type')==='fixed'?'fixed':'percent';
        $value     = (float)$_POST['value'];
        $min_order = (float)($_POST['min_order']??0);
        $max_uses  = $_POST['max_uses']!==''?(int)$_POST['max_uses']:null;
        $expires   = input('expires_at')?:null;
        if ($code && $value>0) {
            db_insert('INSERT INTO coupons (code,type,value,min_order,max_uses,expires_at) VALUES (?,?,?,?,?,?)',
                [$code,$type,$value,$min_order,$max_uses,$expires]);
            flash_set('success',"Code \"$code\" créé.");
        }
    } elseif ($action==='toggle') {
        $id = (int)$_POST['id'];
        db_execute('UPDATE coupons SET is_active=NOT is_active WHERE id=?',[$id]);
    } elseif ($action==='delete') {
        db_execute('DELETE FROM coupons WHERE id=?',[(int)$_POST['id']]);
        flash_set('success','Code supprimé.');
    }
    redirect(APP_URL.'/admin/coupons.php');
}

$coupons = db_fetch_all('SELECT * FROM coupons ORDER BY created_at DESC');
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Codes Promo · Admin Yomi</title>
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
.card{background:var(--card);border-radius:16px;padding:20px;box-shadow:0 2px 12px rgba(0,0,0,.05);margin-bottom:20px;}
.form-row{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;}
.form-group{display:flex;flex-direction:column;gap:6px;min-width:120px;}
.form-group label{font-size:12px;font-weight:500;color:var(--text);}
.form-group input,.form-group select{padding:9px 12px;border:1.5px solid var(--border);border-radius:9px;font-family:"DM Sans",sans-serif;font-size:13px;background:#fefdf9;outline:none;}
.form-group input:focus,.form-group select:focus{border-color:var(--crimson);}
.btn{padding:9px 16px;border-radius:9px;font-family:"DM Sans",sans-serif;font-size:13px;font-weight:500;cursor:pointer;border:none;display:inline-flex;align-items:center;gap:6px;}
.btn-primary{background:var(--crimson);color:#fff;}
.btn-outline{background:#fff;border:1.5px solid var(--border);color:var(--text);}
.btn-sm{padding:5px 10px;font-size:11px;}
.admin-table{width:100%;border-collapse:collapse;}
.admin-table th{font-size:11px;letter-spacing:.07em;text-transform:uppercase;color:var(--text-light);font-weight:500;padding:0 0 10px;border-bottom:2px solid var(--border);text-align:left;}
.admin-table td{padding:11px 0;border-bottom:1px solid var(--border);font-size:13px;vertical-align:middle;}
.admin-table tr:last-child td{border-bottom:none;}
.toggle-btn{background:none;border:none;cursor:pointer;font-size:18px;}
</style>
</head><body>
<aside class="admin-sidebar">
  <div class="sidebar-logo">♛ Yomi Admin</div>
  <a class="sidebar-link" href="index.php"><i class="fa-solid fa-gauge"></i> Tableau de bord</a>
  <a class="sidebar-link" href="orders.php"><i class="fa-solid fa-bag-shopping"></i> Commandes</a>
  <a class="sidebar-link" href="products.php"><i class="fa-solid fa-boxes-stacked"></i> Produits</a>
  <a class="sidebar-link" href="categories.php"><i class="fa-solid fa-tags"></i> Catégories</a>
  <a class="sidebar-link" href="customers.php"><i class="fa-solid fa-users"></i> Clients</a>
  <a class="sidebar-link active" href="coupons.php"><i class="fa-solid fa-ticket"></i> Codes Promo</a>
  <a class="sidebar-link" href="reviews.php"><i class="fa-solid fa-star"></i> Avis Clients</a>
    <a class="sidebar-link" href="messages.php"><i class="fa-solid fa-message"></i> Messages</a>
  <a class="sidebar-link" href="<?= APP_URL ?>/public/index.php"><i class="fa-solid fa-store"></i> Voir le site</a>
</aside>
<main class="admin-main">
  <div class="page-header"><h1>Codes Promo</h1></div>
  <!-- Add form -->
  <div class="card">
    <h3 style="font-size:15px;font-weight:600;margin-bottom:16px;">Créer un code promo</h3>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <div class="form-row">
        <div class="form-group"><label>Code *</label><input type="text" name="code" placeholder="EX: YOMI20" required style="text-transform:uppercase;"></div>
        <div class="form-group"><label>Type</label><select name="type"><option value="percent">% Pourcentage</option><option value="fixed">Fixe (MAD)</option></select></div>
        <div class="form-group"><label>Valeur *</label><input type="number" name="value" step="0.01" min="0.01" placeholder="10" required></div>
        <div class="form-group"><label>Commande min. (MAD)</label><input type="number" name="min_order" step="0.01" min="0" value="0"></div>
        <div class="form-group"><label>Max utilisations</label><input type="number" name="max_uses" min="1" placeholder="illimité"></div>
        <div class="form-group"><label>Expire le</label><input type="date" name="expires_at"></div>
        <div class="form-group"><label>&nbsp;</label><button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Créer</button></div>
      </div>
    </form>
  </div>
  <!-- Table -->
  <div class="card"><div style="overflow-x:auto;">
    <table class="admin-table">
      <thead><tr><th>Code</th><th>Type</th><th>Valeur</th><th>Min. commande</th><th>Utilisations</th><th>Expire</th><th>Actif</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($coupons as $c): ?>
      <tr style="opacity:<?= $c['is_active']?1:.5 ?>;">
        <td style="font-weight:700;letter-spacing:.05em;"><?= e($c['code']) ?></td>
        <td><?= $c['type']==='percent'?'%':'MAD fixe' ?></td>
        <td style="font-weight:600;"><?= $c['type']==='percent'?$c['value'].'%':format_price($c['value']) ?></td>
        <td><?= $c['min_order']>0?format_price($c['min_order']):'—' ?></td>
        <td><?= $c['uses_count'] ?><?= $c['max_uses']?' / '.$c['max_uses']:'' ?></td>
        <td style="font-size:12px;color:var(--text-light);"><?= $c['expires_at']?date('d/m/Y',strtotime($c['expires_at'])):'—' ?></td>
        <td>
          <form method="POST" style="display:inline;">
            <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $c['id'] ?>">
            <button type="submit" class="toggle-btn"><?= $c['is_active']?'🟢':'🔴' ?></button>
          </form>
        </td>
        <td>
          <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer ce code ?');">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>">
            <button type="submit" class="btn btn-sm" style="background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;"><i class="fa-solid fa-trash"></i></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div></div>
</main>
</body></html>
