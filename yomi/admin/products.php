<?php
/* =============================================
   YOMI COSMETICS — Admin: Products (multilingual)
   ============================================= */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

session_start_secure();
require_admin();

$action = input('action', 'get');
$errors = [];

/* ── DELETE ─────────────────────────────── */
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    db_execute('UPDATE products SET is_active=0 WHERE id=?', [(int)$_POST['id']]);
    flash_set('success', 'Produit désactivé.');
    redirect(APP_URL . '/admin/products.php');
}

/* ── SAVE ───────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['add','edit'])) {
    csrf_check();
    $id         = (int)($_POST['id'] ?? 0);
    $cat_id     = (int)($_POST['category_id'] ?? 0);
    $price      = (float)($_POST['price'] ?? 0);
    $sale_price = (float)($_POST['sale_price'] ?? 0);
    $stock      = (int)($_POST['stock'] ?? 0);
    $sku        = input('sku');
    $featured   = isset($_POST['is_featured'])   ? 1 : 0;
    $bestseller = isset($_POST['is_bestseller']) ? 1 : 0;
    $is_new     = isset($_POST['is_new'])        ? 1 : 0;

    $langs = ['fr','en','ar'];
    $trans = [];
    foreach ($langs as $lang) {
        $trans[$lang] = [
            'name'        => trim($_POST["name_$lang"]        ?? ''),
            'description' => trim($_POST["description_$lang"] ?? ''),
            'ingredients' => trim($_POST["ingredients_$lang"] ?? ''),
        ];
    }

    if (!$trans['fr']['name']) $errors[] = 'Le nom en Français est requis.';
    if (!$cat_id)              $errors[] = 'Catégorie requise.';
    if ($price <= 0)           $errors[] = 'Prix invalide (doit être > 0).';

    $image_path = input('existing_image', 'post');
    if (!empty($_FILES['image']['name'])) {
        $file = $_FILES['image'];
        if (!in_array($file['type'], ALLOWED_IMG_TYPES)) {
            $errors[] = 'Format image non supporté (JPG, PNG, WEBP).';
        } elseif ($file['size'] > MAX_UPLOAD_SIZE) {
            $errors[] = 'Image trop volumineuse (max 5 MB).';
        } else {
            $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $filename = uniqid('prod_') . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], UPLOAD_PATH . $filename)) {
                $image_path = $filename;
            } else {
                $errors[] = 'Erreur upload — vérifiez les permissions de uploads/products/.';
            }
        }
    }

    if (empty($errors)) {
        $slug = slugify($trans['fr']['name']);
        $base = $slug; $i = 2;
        while (db_fetch_one('SELECT id FROM products WHERE slug=? AND id!=? LIMIT 1', [$slug, $id]))
            $slug = $base . '-' . $i++;

        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            if ($action === 'add') {
                $id = db_insert(
                    'INSERT INTO products (category_id,name,slug,description,ingredients,price,sale_price,stock,sku,image_path,is_featured,is_bestseller,is_new) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    [$cat_id,$trans['fr']['name'],$slug,$trans['fr']['description'],$trans['fr']['ingredients'],$price,$sale_price,$stock,$sku?:null,$image_path?:null,$featured,$bestseller,$is_new]
                );
            } else {
                db_execute(
                    'UPDATE products SET category_id=?,name=?,slug=?,description=?,ingredients=?,price=?,sale_price=?,stock=?,sku=?,image_path=?,is_featured=?,is_bestseller=?,is_new=? WHERE id=?',
                    [$cat_id,$trans['fr']['name'],$slug,$trans['fr']['description'],$trans['fr']['ingredients'],$price,$sale_price,$stock,$sku?:null,$image_path?:null,$featured,$bestseller,$is_new,$id]
                );
            }
            foreach ($langs as $lang) {
                $t = $trans[$lang];
                db_execute(
                    'INSERT INTO product_translations (product_id,lang,name,description,ingredients) VALUES (?,?,?,?,?)
                     ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),ingredients=VALUES(ingredients)',
                    [$id,$lang,$t['name']?:$trans['fr']['name'],$t['description'],$t['ingredients']]
                );
            }
            $pdo->commit();
            flash_set('success', '✓ Produit "'.e($trans['fr']['name']).'" enregistré en FR / EN / AR.');
            redirect(APP_URL . '/admin/products.php');
        } catch (Exception $ex) {
            $pdo->rollBack();
            $errors[] = 'Erreur base de données : ' . $ex->getMessage();
        }
    }
}

/* ── Fetch for edit ─────────────────────── */
$editing    = null;
$edit_trans = [];
if ($action === 'edit') {
    $editing = db_fetch_one('SELECT * FROM products WHERE id=? LIMIT 1', [(int)($_GET['id'] ?? 0)]);
    if (!$editing) { flash_set('error','Produit introuvable.'); redirect(APP_URL.'/admin/products.php'); }
    foreach (db_fetch_all('SELECT * FROM product_translations WHERE product_id=?', [$editing['id']]) as $r)
        $edit_trans[$r['lang']] = $r;
}

function fv(string $field, string $lang, ?array $editing, array $edit_trans): string {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') return e($_POST["{$field}_{$lang}"] ?? '');
    if (!empty($edit_trans[$lang][$field]))      return e($edit_trans[$lang][$field]);
    if ($lang === 'fr' && $editing && isset($editing[$field])) return e($editing[$field]);
    return '';
}

/* ── Product list ───────────────────────── */
$filter   = input('filter','get');
$search   = input('q','get');
$where    = ['p.is_active=1'];
$params   = [];
if ($search)               { $where[] = 'p.name LIKE ?'; $params[] = "%$search%"; }
if ($filter==='low_stock') { $where[] = 'p.stock<=5'; }
$wh       = 'WHERE '.implode(' AND ',$where);
$products = db_fetch_all("SELECT p.*,c.name AS cat FROM products p LEFT JOIN categories c ON p.category_id=c.id $wh ORDER BY p.created_at DESC", $params);
$cats     = db_fetch_all('SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order');
$is_form  = in_array($action,['add','edit']);

// Inline CSRF token helper (for forms inside this page without header.php)
$csrf_tok = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $is_form?($action==='add'?'Nouveau produit':'Modifier'):'Produits' ?> · Admin Yomi</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=DM+Sans:wght@400;500;600&family=Noto+Naskh+Arabic:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="admin.css">
<style>
.prod-thumb{width:46px;height:46px;border-radius:10px;object-fit:cover;background:#f3efe5;}
.stock-ok {background:#dcfce7;color:#15803d;padding:3px 9px;border-radius:20px;font-size:11.5px;font-weight:600;}
.stock-low{background:#fef9c3;color:#854d0e;padding:3px 9px;border-radius:20px;font-size:11.5px;font-weight:600;}
.stock-out{background:#fee2e2;color:#b91c1c;padding:3px 9px;border-radius:20px;font-size:11.5px;font-weight:600;}
.form-section{border:1.5px solid var(--border);border-radius:var(--radius);padding:22px 24px;margin-bottom:20px;background:#fefdf9;animation:cardIn .3s var(--ease) both;}
.form-section-title{font-size:11.5px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--text-mid);margin-bottom:18px;display:flex;align-items:center;gap:8px;}
.form-section-title i{color:var(--crimson);}
.dropzone{border:2px dashed var(--border);border-radius:12px;padding:24px 16px;text-align:center;cursor:pointer;transition:border-color .2s,background .2s;position:relative;}
.dropzone:hover{border-color:var(--gold);background:#fefae8;}
.dropzone input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;}
.dropzone-icon{font-size:26px;color:var(--border);margin-bottom:8px;}
.dropzone-text{font-size:12.5px;color:var(--text-light);line-height:1.5;}
.dropzone-text strong{color:var(--crimson);}
#imgPreview{width:96px;height:96px;object-fit:cover;border-radius:12px;border:2px solid var(--border);display:none;margin:0 auto 12px;transition:border-color .2s;}
#imgPreview.visible{display:block;}

/* Lang tabs */
.lang-tabs{display:flex;gap:0;border-bottom:2px solid var(--border);margin-bottom:22px;}
.lang-tab{display:inline-flex;align-items:center;gap:8px;padding:11px 22px;font-size:13px;font-weight:600;color:var(--text-light);cursor:pointer;border:none;background:none;border-bottom:2px solid transparent;margin-bottom:-2px;transition:color .2s,border-color .22s;letter-spacing:.02em;white-space:nowrap;}
.lang-tab:hover{color:var(--text);}
.lang-tab.active{color:var(--crimson);border-bottom-color:var(--crimson);}
.lang-tab .flag{font-size:17px;}
.lang-tab .dot{width:7px;height:7px;border-radius:50%;background:var(--border);flex-shrink:0;transition:background .25s;}
.lang-tab.filled .dot{background:#16a34a;}

.lang-pane{display:none;animation:paneIn .25s var(--ease) both;}
.lang-pane.active{display:block;}
@keyframes paneIn{from{opacity:0;transform:translateY(5px)}to{opacity:1;transform:translateY(0)}}

.lang-pane[data-lang="ar"] input,
.lang-pane[data-lang="ar"] textarea{direction:rtl;text-align:right;font-family:"Noto Naskh Arabic","DM Sans",sans-serif;}

.lang-hint{margin-top:14px;padding:11px 15px;background:#f0f9ff;border:1px solid #bae6fd;border-radius:10px;font-size:12px;color:#0369a1;display:flex;gap:8px;align-items:flex-start;line-height:1.5;}
.lang-hint i{flex-shrink:0;margin-top:1px;}

/* translation completeness badges in list */
.t-badge{display:inline-block;font-size:10px;font-weight:700;padding:2px 7px;border-radius:20px;border:1px solid;}
.t-ok  {background:#dcfce7;color:#15803d;border-color:#86efac;}
.t-miss{background:#f3f4f6;color:#9ca3af;border-color:#e5e7eb;}
</style>
</head>
<body>

<aside class="admin-sidebar">
  <div class="sidebar-logo"><i class="fa-solid fa-crown"></i> Yomi Admin</div>
  <div class="sidebar-section">Principal</div>
  <a class="sidebar-link" href="index.php"><i class="fa-solid fa-gauge"></i> Tableau de bord</a>
  <a class="sidebar-link" href="orders.php"><i class="fa-solid fa-bag-shopping"></i> Commandes</a>
  <a class="sidebar-link active" href="products.php"><i class="fa-solid fa-boxes-stacked"></i> Produits</a>
  <a class="sidebar-link" href="categories.php"><i class="fa-solid fa-tags"></i> Catégories</a>
  <a class="sidebar-link" href="customers.php"><i class="fa-solid fa-users"></i> Clients</a>
  <div class="sidebar-section">Marketing</div>
  <a class="sidebar-link" href="coupons.php"><i class="fa-solid fa-ticket"></i> Codes Promo</a>
  <a class="sidebar-link" href="reviews.php"><i class="fa-solid fa-star"></i> Avis Clients</a>
    <a class="sidebar-link" href="messages.php"><i class="fa-solid fa-message"></i> Messages</a>
  <div class="sidebar-footer">
    <a href="<?= APP_URL ?>/public/index.php" class="sidebar-link" style="margin:0 0 6px;">
      <i class="fa-solid fa-store"></i> Voir le site
    </a>
    <form method="POST" action="<?= APP_URL ?>/public/logout.php">
      <input type="hidden" name="csrf_token" value="<?= e($csrf_tok) ?>">
      <button type="submit" class="sidebar-link" style="width:100%;border:none;cursor:pointer;text-align:left;background:none;">
        <i class="fa-solid fa-right-from-bracket"></i> Déconnexion
      </button>
    </form>
  </div>
</aside>

<main class="admin-main">

<?php if (!empty($errors)): ?>
<div class="alert alert-error" id="formErrors">
  <i class="fa-solid fa-circle-exclamation"></i>
  <ul><?php foreach($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<?php if ($is_form): ?>
<!-- ══════════════ PRODUCT FORM ══════════════ -->
<div class="page-header">
  <div>
    <h1><?= $action==='add'?'Nouveau produit':'Modifier le produit' ?></h1>
    <div class="breadcrumb"><a href="products.php">Produits</a> › <?= $action==='add'?'Nouveau':'Modifier' ?></div>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <?php if ($action==='edit'&&$editing): ?>
    <a href="<?= APP_URL ?>/public/product.php?slug=<?= e($editing['slug']) ?>" target="_blank" class="btn btn-outline btn-sm">
      <i class="fa-solid fa-eye"></i> Voir la fiche
    </a>
    <?php endif; ?>
    <a href="products.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Retour</a>
  </div>
</div>

<form method="POST" action="?action=<?= $action ?>" enctype="multipart/form-data" id="productForm">
  <input type="hidden" name="csrf_token" value="<?= e($csrf_tok) ?>">
  <?php if ($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>"><?php endif; ?>

  <div style="display:grid;grid-template-columns:1fr 310px;gap:22px;align-items:start;">

    <!-- ── LEFT COLUMN ── -->
    <div>

      <!-- ❶ MULTILINGUAL CONTENT -->
      <div class="form-section">
        <div class="form-section-title"><i class="fa-solid fa-language"></i> Contenu multilingue</div>

        <div class="lang-tabs" role="tablist">
          <button type="button" class="lang-tab active" data-pane="lang-fr" role="tab">
            <span class="flag">🇫🇷</span> Français <span class="dot" id="dot-fr"></span>
          </button>
          <button type="button" class="lang-tab" data-pane="lang-en" role="tab">
            <span class="flag">🇬🇧</span> English <span class="dot" id="dot-en"></span>
          </button>
          <button type="button" class="lang-tab" data-pane="lang-ar" role="tab">
            <span class="flag">🇲🇦</span> العربية <span class="dot" id="dot-ar"></span>
          </button>
        </div>

        <?php
        $lcfg = [
          'fr'=>['nom'=>'Nom du produit','desc'=>'Description','ing'=>'Ingrédients','ph_n'=>'Ex : Crème Éclat au Safran','ph_d'=>'Décrivez le produit en français…','ph_i'=>'Aqua, Glycerin, Shea Butter…','req'=>true],
          'en'=>['nom'=>'Product Name','desc'=>'Description','ing'=>'Ingredients','ph_n'=>'e.g. Saffron Glow Cream','ph_d'=>'Describe the product in English…','ph_i'=>'Aqua, Glycerin, Shea Butter…','req'=>false],
          'ar'=>['nom'=>'اسم المنتج','desc'=>'الوصف','ing'=>'المكونات','ph_n'=>'مثال: كريم التوهج بالزعفران','ph_d'=>'اكتب وصف المنتج بالعربية…','ph_i'=>'ماء، غليسرين، زبدة الشيا…','req'=>false],
        ];
        foreach ($lcfg as $lang => $c):
        ?>
        <div class="lang-pane <?= $lang==='fr'?'active':'' ?>" id="lang-<?= $lang ?>" data-lang="<?= $lang ?>" role="tabpanel">
          <div class="form-grid">

            <div class="form-group full">
              <label><?= $c['nom'] ?><?= $c['req']?' <span style="color:#b91c1c">*</span>':' <span style="font-weight:400;color:var(--text-light)">(optionnel)</span>' ?></label>
              <input type="text" name="name_<?= $lang ?>" id="name_<?= $lang ?>"
                     value="<?= fv('name',$lang,$editing,$edit_trans) ?>"
                     placeholder="<?= $c['ph_n'] ?>"
                     <?= $c['req']?'required':'' ?>
                     <?= $lang==='ar'?'dir="rtl"':'' ?>
                     oninput="markFilled('<?= $lang ?>')">
            </div>

            <div class="form-group full">
              <label><?= $c['desc'] ?></label>
              <textarea name="description_<?= $lang ?>" id="desc_<?= $lang ?>" rows="5"
                        placeholder="<?= $c['ph_d'] ?>"
                        <?= $lang==='ar'?'dir="rtl"':'' ?>
                        oninput="markFilled('<?= $lang ?>')"><?= fv('description',$lang,$editing,$edit_trans) ?></textarea>
            </div>

            <div class="form-group full">
              <label><?= $c['ing'] ?></label>
              <textarea name="ingredients_<?= $lang ?>" rows="3"
                        placeholder="<?= $c['ph_i'] ?>"
                        <?= $lang==='ar'?'dir="rtl"':'' ?>><?= fv('ingredients',$lang,$editing,$edit_trans) ?></textarea>
              <span class="hint"><?php
                if ($lang==='fr') echo 'Séparez les ingrédients par des virgules (nomenclature INCI).';
                elseif ($lang==='en') echo 'Separate with commas. Use INCI nomenclature.';
                else echo 'افصل المكونات بفواصل.';
              ?></span>
            </div>

          </div>
        </div>
        <?php endforeach; ?>

        <div class="lang-hint">
          <i class="fa-solid fa-circle-info"></i>
          <span>Le <strong>Français</strong> est obligatoire. Les langues EN et AR sont optionnelles — si elles sont vides, le contenu français s'affichera automatiquement sur le site.</span>
        </div>
      </div><!-- /multilingual section -->

      <!-- ❷ IMAGE -->
      <div class="form-section">
        <div class="form-section-title"><i class="fa-solid fa-image"></i> Image principale</div>
        <img id="imgPreview" class="<?= !empty($editing['image_path'])?'visible':'' ?>"
             src="<?= !empty($editing['image_path'])?e(product_image_url($editing['image_path'])):'' ?>" alt="">
        <?php if (!empty($editing['image_path'])): ?>
        <input type="hidden" name="existing_image" value="<?= e($editing['image_path']) ?>">
        <?php endif; ?>
        <div class="dropzone" id="dropzone">
          <input type="file" name="image" id="imageInput" accept="image/jpeg,image/png,image/webp" onchange="previewImage(this)">
          <div class="dropzone-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
          <div class="dropzone-text">
            <strong>Cliquez ou glissez</strong> une image ici<br>
            JPG · PNG · WEBP &nbsp;·&nbsp; max 5 MB &nbsp;·&nbsp; recommandé 800×800 px
          </div>
        </div>
      </div>

    </div><!-- /left -->

    <!-- ── RIGHT COLUMN ── -->
    <div>

      <!-- ❸ PRICING & STOCK -->
      <div class="form-section">
        <div class="form-section-title"><i class="fa-solid fa-tag"></i> Prix & Stock</div>
        <div style="display:flex;flex-direction:column;gap:14px;">
          <div class="form-group">
            <label>Prix (MAD) *</label>
            <input type="number" name="price" step="0.01" min="0.01" required
                   value="<?= e($editing['price']??$_POST['price']??'') ?>" placeholder="0.00">
          </div>
          <div class="form-group">
            <label>Prix soldé <span style="font-weight:400;color:var(--text-light)">(0 = aucun)</span></label>
            <input type="number" name="sale_price" step="0.01" min="0"
                   value="<?= e($editing['sale_price']??$_POST['sale_price']??0) ?>" placeholder="0.00">
          </div>
          <div class="form-group">
            <label>Stock (unités)</label>
            <input type="number" name="stock" min="0"
                   value="<?= e($editing['stock']??$_POST['stock']??0) ?>">
          </div>
          <div class="form-group">
            <label>SKU / Référence</label>
            <input type="text" name="sku"
                   value="<?= e($editing['sku']??$_POST['sku']??'') ?>" placeholder="YOM-SKN-001">
          </div>
        </div>
      </div>

      <!-- ❹ CATEGORY -->
      <div class="form-section">
        <div class="form-section-title"><i class="fa-solid fa-folder"></i> Catégorie</div>
        <div class="form-group">
          <label>Catégorie *</label>
          <select name="category_id" required>
            <option value="">Sélectionner…</option>
            <?php foreach ($cats as $c): ?>
            <option value="<?= $c['id'] ?>" <?= ($editing['category_id']??$_POST['category_id']??'')==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- ❺ FLAGS -->
      <div class="form-section">
        <div class="form-section-title"><i class="fa-solid fa-star"></i> Mise en avant</div>
        <div style="display:flex;flex-direction:column;gap:10px;">
          <label class="checkbox-row">
            <input type="checkbox" name="is_featured" value="1" <?= ($editing['is_featured']??0)?'checked':'' ?>>
            <i class="fa-solid fa-fire" style="color:#f59e0b;"></i> En vedette (page d'accueil)
          </label>
          <label class="checkbox-row">
            <input type="checkbox" name="is_bestseller" value="1" <?= ($editing['is_bestseller']??0)?'checked':'' ?>>
            <i class="fa-solid fa-medal" style="color:#16a34a;"></i> Meilleure vente
          </label>
          <label class="checkbox-row">
            <input type="checkbox" name="is_new" value="1" <?= ($editing['is_new']??1)?'checked':'' ?>>
            <i class="fa-solid fa-sparkles" style="color:#7c3aed;"></i> Nouveauté
          </label>
        </div>
      </div>

      <!-- ❻ SAVE -->
      <div style="display:flex;flex-direction:column;gap:10px;">
        <button type="submit" class="btn btn-gold" style="width:100%;justify-content:center;padding:14px;font-size:15px;">
          <i class="fa-solid fa-floppy-disk"></i>
          <?= $action==='add'?'Créer le produit':'Enregistrer les modifications' ?>
        </button>
        <a href="products.php" class="btn btn-outline" style="width:100%;justify-content:center;">Annuler</a>
      </div>

    </div><!-- /right -->
  </div><!-- /grid -->
</form>

<?php else: ?>
<!-- ══════════════ PRODUCT LIST ══════════════ -->
<div class="page-header">
  <div>
    <h1>Produits</h1>
    <div class="breadcrumb"><?= count($products) ?> produit<?= count($products)!==1?'s':'' ?></div>
  </div>
  <a href="?action=add" class="btn btn-gold"><i class="fa-solid fa-plus"></i> Nouveau produit</a>
</div>

<div class="card">
  <form method="GET" class="toolbar">
    <input type="text" name="q" placeholder="Rechercher…" value="<?= e($search) ?>" style="flex:1;max-width:300px;">
    <select name="filter" onchange="this.form.submit()">
      <option value="">Tous les produits</option>
      <option value="low_stock" <?= $filter==='low_stock'?'selected':'' ?>>Stock faible (≤ 5)</option>
    </select>
    <button type="submit" class="btn btn-outline btn-sm"><i class="fa-solid fa-magnifying-glass"></i></button>
    <?php if ($search||$filter): ?>
    <a href="products.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-xmark"></i> Effacer</a>
    <?php endif; ?>
  </form>

  <div style="overflow-x:auto;">
    <table class="admin-table">
      <thead>
        <tr>
          <th></th>
          <th>Nom / SKU</th>
          <th>Catégorie</th>
          <th>Prix</th>
          <th>Stock</th>
          <th>Traductions</th>
          <th>Badges</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($products as $p):
        $dp  = $p['sale_price']>0 ? $p['sale_price'] : $p['price'];
        $sc  = $p['stock']==0?'stock-out':($p['stock']<=5?'stock-low':'stock-ok');
        $trs = db_fetch_all('SELECT lang FROM product_translations WHERE product_id=? AND name!=""',[$p['id']]);
        $trl = array_column($trs,'lang');
      ?>
      <tr>
        <td><img src="<?= e(product_image_url($p['image_path'])) ?>" class="prod-thumb" alt=""></td>
        <td>
          <div style="font-weight:600;"><?= e($p['name']) ?></div>
          <div style="font-size:11px;color:var(--text-light);margin-top:2px;">SKU: <?= e($p['sku']??'—') ?></div>
        </td>
        <td style="color:var(--text-mid);"><?= e($p['cat']??'—') ?></td>
        <td>
          <div style="font-weight:700;"><?= format_price($dp) ?></div>
          <?php if ($p['sale_price']>0): ?><div style="font-size:11px;text-decoration:line-through;color:var(--text-light);"><?= format_price($p['price']) ?></div><?php endif; ?>
        </td>
        <td><span class="<?= $sc ?>"><?= $p['stock'] ?></span></td>
        <td>
          <div style="display:flex;gap:4px;">
            <?php foreach (['fr','en','ar'] as $l): ?>
            <span class="t-badge <?= in_array($l,$trl)?'t-ok':'t-miss' ?>"><?= strtoupper($l) ?></span>
            <?php endforeach; ?>
          </div>
        </td>
        <td style="font-size:12px;">
          <?php if ($p['is_featured']): ?><div>⭐ Vedette</div><?php endif; ?>
          <?php if ($p['is_bestseller']): ?><div>🏆 Best</div><?php endif; ?>
          <?php if ($p['is_new']): ?><div>✨ Nouveau</div><?php endif; ?>
        </td>
        <td>
          <div style="display:flex;gap:6px;justify-content:flex-end;">
            <a href="?action=edit&id=<?= $p['id'] ?>" class="btn btn-outline btn-icon" title="Modifier"><i class="fa-solid fa-pen"></i></a>
            <a href="<?= APP_URL ?>/public/product.php?slug=<?= e($p['slug']) ?>" target="_blank" class="btn btn-outline btn-icon" title="Voir sur le site"><i class="fa-solid fa-eye"></i></a>
            <form method="POST" action="?action=delete" onsubmit="return confirm('Désactiver ce produit ?');">
              <input type="hidden" name="csrf_token" value="<?= e($csrf_tok) ?>">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <button type="submit" class="btn btn-danger btn-icon" title="Désactiver"><i class="fa-solid fa-trash"></i></button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($products)): ?>
      <tr><td colspan="8" style="text-align:center;padding:48px;color:var(--text-light);">
        <i class="fa-solid fa-box-open" style="font-size:32px;display:block;margin-bottom:12px;"></i>
        Aucun produit trouvé.
        <?php if ($search||$filter): ?><a href="products.php" style="color:var(--crimson);">Effacer les filtres</a><?php endif; ?>
      </td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
</main>

<script>
/* ── Lang tab switching ── */
document.querySelectorAll('.lang-tab').forEach(tab=>{
  tab.addEventListener('click',()=>{
    const pane=tab.getAttribute('data-pane');
    document.querySelectorAll('.lang-tab').forEach(t=>{t.classList.remove('active');t.setAttribute('aria-selected','false');});
    document.querySelectorAll('.lang-pane').forEach(p=>p.classList.remove('active'));
    tab.classList.add('active');
    tab.setAttribute('aria-selected','true');
    const el=document.getElementById(pane);
    if(el) el.classList.add('active');
  });
});

/* ── Green dot when lang has content ── */
function markFilled(lang){
  const n=(document.getElementById('name_'+lang)?.value||'').trim();
  const d=(document.getElementById('desc_'+lang)?.value||'').trim();
  const dot=document.getElementById('dot-'+lang);
  if(!dot) return;
  const filled=n.length>0||d.length>0;
  dot.closest('.lang-tab').classList.toggle('filled',filled);
}
/* Init on load (edit mode) */
['fr','en','ar'].forEach(markFilled);

/* ── Image preview ── */
function previewImage(input){
  if(!input.files||!input.files[0]) return;
  const prev=document.getElementById('imgPreview');
  const reader=new FileReader();
  reader.onload=e=>{prev.src=e.target.result;prev.classList.add('visible');};
  reader.readAsDataURL(input.files[0]);
}

/* ── Drag-and-drop on dropzone ── */
const dz=document.getElementById('dropzone');
const fi=document.getElementById('imageInput');
if(dz&&fi){
  dz.addEventListener('dragover',e=>{e.preventDefault();dz.style.borderColor='var(--gold)';dz.style.background='#fefae8';});
  dz.addEventListener('dragleave',()=>{dz.style.borderColor='';dz.style.background='';});
  dz.addEventListener('drop',e=>{
    e.preventDefault();dz.style.borderColor='';dz.style.background='';
    if(e.dataTransfer.files.length){fi.files=e.dataTransfer.files;previewImage(fi);}
  });
}

/* ── Smooth scroll to error on validation fail ── */
const errBox=document.getElementById('formErrors');
if(errBox) setTimeout(()=>errBox.scrollIntoView({behavior:'smooth',block:'center'}),120);
</script>
</body>
</html>
