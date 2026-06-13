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
    if ($action==='save') {
        $id   = (int)($_POST['id']??0);
        $name = input('name');
        $desc = input('description');
        $ord  = (int)($_POST['sort_order']??0);
        if (!$name) { flash_set('error','Nom requis.'); redirect(APP_URL.'/admin/categories.php'); }
        $slug = slugify($name);
        if ($id) {
            db_execute('UPDATE categories SET name=?,slug=?,description=?,sort_order=? WHERE id=?',[$name,$slug,$desc,$ord,$id]);
            flash_set('success','Catégorie mise à jour.');
        } else {
            db_insert('INSERT INTO categories (name,slug,description,sort_order) VALUES (?,?,?,?)',[$name,$slug,$desc,$ord]);
            flash_set('success',"Catégorie \"$name\" créée.");
        }
    } elseif ($action==='delete') {
        $id = (int)$_POST['id'];
        $count = db_fetch_one('SELECT COUNT(*) AS c FROM products WHERE category_id=? AND is_active=1',[$id])['c'];
        if ($count>0) { flash_set('error',"Impossible : $count produit(s) dans cette catégorie."); }
        else { db_execute('UPDATE categories SET is_active=0 WHERE id=?',[$id]); flash_set('success','Catégorie supprimée.'); }
    }
    redirect(APP_URL.'/admin/categories.php');
}

$edit_id  = (int)($_GET['edit']??0);
$editing  = $edit_id ? db_fetch_one('SELECT * FROM categories WHERE id=? LIMIT 1',[$edit_id]) : null;
$cats     = db_fetch_all('SELECT c.*,COUNT(p.id) AS prod_count FROM categories c LEFT JOIN products p ON p.category_id=c.id AND p.is_active=1 WHERE c.is_active=1 GROUP BY c.id ORDER BY c.sort_order');
?>
<!DOCTYPE html><html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Catégories · Admin Yomi</title>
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
.layout{display:grid;grid-template-columns:320px 1fr;gap:20px;align-items:start;}
.card{background:var(--card);border-radius:16px;padding:20px;box-shadow:0 2px 12px rgba(0,0,0,.05);}
.card h2{font-family:"Cormorant Garamond",serif;font-size:20px;font-weight:700;margin-bottom:16px;}
.form-group{display:flex;flex-direction:column;gap:6px;margin-bottom:14px;}
.form-group label{font-size:13px;font-weight:500;}
.form-group input,.form-group textarea{padding:10px 14px;border:1.5px solid var(--border);border-radius:10px;font-family:"DM Sans",sans-serif;font-size:14px;background:#fefdf9;outline:none;}
.form-group input:focus,.form-group textarea:focus{border-color:var(--crimson);}
.btn{padding:9px 16px;border-radius:9px;font-family:"DM Sans",sans-serif;font-size:13px;font-weight:500;cursor:pointer;border:none;display:inline-flex;align-items:center;gap:6px;text-decoration:none;}
.btn-primary{background:var(--crimson);color:#fff;}
.btn-sm{padding:5px 10px;font-size:11px;}
.admin-table{width:100%;border-collapse:collapse;}
.admin-table th{font-size:11px;letter-spacing:.07em;text-transform:uppercase;color:var(--text-light);font-weight:500;padding:0 0 10px;border-bottom:2px solid var(--border);text-align:left;}
.admin-table td{padding:12px 0;border-bottom:1px solid var(--border);font-size:14px;vertical-align:middle;}
.admin-table tr:last-child td{border-bottom:none;}
@media(max-width:800px){.layout{grid-template-columns:1fr;}}
</style>
</head><body>
<aside class="admin-sidebar">
  <div class="sidebar-logo">♛ Yomi Admin</div>
  <a class="sidebar-link" href="index.php"><i class="fa-solid fa-gauge"></i> Tableau de bord</a>
  <a class="sidebar-link" href="orders.php"><i class="fa-solid fa-bag-shopping"></i> Commandes</a>
  <a class="sidebar-link" href="products.php"><i class="fa-solid fa-boxes-stacked"></i> Produits</a>
  <a class="sidebar-link active" href="categories.php"><i class="fa-solid fa-tags"></i> Catégories</a>
  <a class="sidebar-link" href="customers.php"><i class="fa-solid fa-users"></i> Clients</a>
  <a class="sidebar-link" href="coupons.php"><i class="fa-solid fa-ticket"></i> Codes Promo</a>
  <a class="sidebar-link" href="reviews.php"><i class="fa-solid fa-star"></i> Avis Clients</a>
    <a class="sidebar-link" href="messages.php"><i class="fa-solid fa-message"></i> Messages</a>
  <a class="sidebar-link" href="<?= APP_URL ?>/public/index.php"><i class="fa-solid fa-store"></i> Voir le site</a>
</aside>
<main class="admin-main">
  <h1 style="font-family:'Cormorant Garamond',serif;font-size:26px;font-weight:700;margin-bottom:24px;">Catégories</h1>
  <div class="layout">
    <div class="card">
      <h2><?= $editing?'Modifier':'Nouvelle catégorie' ?></h2>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <?php if ($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>"><?php endif; ?>
        <div class="form-group"><label>Nom *</label><input type="text" name="name" required value="<?= e($editing['name']??'') ?>"></div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="3"><?= e($editing['description']??'') ?></textarea></div>
        <div class="form-group"><label>Ordre d'affichage</label><input type="number" name="sort_order" min="0" value="<?= e($editing['sort_order']??0) ?>"></div>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> <?= $editing?'Mettre à jour':'Créer' ?></button>
        <?php if ($editing): ?><a href="categories.php" class="btn" style="margin-left:8px;border:1.5px solid var(--border);">Annuler</a><?php endif; ?>
      </form>
    </div>
    <div class="card">
      <h2>Toutes les catégories</h2>
      <table class="admin-table">
        <thead><tr><th>Nom</th><th>Slug</th><th>Produits</th><th>Ordre</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($cats as $c): ?>
        <tr>
          <td style="font-weight:500;"><?= e($c['name']) ?></td>
          <td style="color:var(--text-light);font-size:12px;"><?= e($c['slug']) ?></td>
          <td><?= $c['prod_count'] ?></td>
          <td><?= $c['sort_order'] ?></td>
          <td style="display:flex;gap:6px;">
            <a href="?edit=<?= $c['id'] ?>" class="btn btn-sm" style="background:#dbeafe;color:#1d4ed8;"><i class="fa-solid fa-pen"></i></a>
            <form method="POST" onsubmit="return confirm('Supprimer ?');">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>">
              <button type="submit" class="btn btn-sm" style="background:#fef2f2;color:#b91c1c;"><i class="fa-solid fa-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</body></html>
