<?php
/* =============================================
   YOMI COSMETICS - PRODUCT DETAIL PAGE
   ============================================= */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

session_start_secure();

// Resolve product by slug or id
$slug = input('slug', 'get');
$id   = (int)($_GET['id'] ?? 0);

if ($slug) {
    $lang    = current_lang();
    $product = db_fetch_one(
        'SELECT p.*, c.name AS category_name, c.slug AS cat_slug,
                ' . translation_select() . '
         FROM products p
         LEFT JOIN categories c ON p.category_id = c.id
         ' . translation_join($lang) . '
         WHERE p.slug = ? AND p.is_active = 1 LIMIT 1',
        [$slug]
    );
} elseif ($id) {
    $lang    = current_lang();
    $product = db_fetch_one(
        'SELECT p.*, c.name AS category_name, c.slug AS cat_slug,
                ' . translation_select() . '
         FROM products p
         LEFT JOIN categories c ON p.category_id = c.id
         ' . translation_join($lang) . '
         WHERE p.id = ? AND p.is_active = 1 LIMIT 1',
        [$id]
    );
} else {
    redirect(APP_URL . '/public/shop.php');
}

if (!$product) {
    http_response_code(404);
    flash_set('error', 'Produit introuvable.');
    redirect(APP_URL . '/public/shop.php');
}

// Gallery images
$gallery = db_fetch_all(
    'SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order',
    [$product['id']]
);

// Reviews (approved only)
$reviews = db_fetch_all(
    'SELECT r.*, u.first_name, u.last_name
     FROM reviews r JOIN users u ON r.user_id = u.id
     WHERE r.product_id = ? AND r.is_approved = 1
     ORDER BY r.created_at DESC LIMIT 10',
    [$product['id']]
);

// Related products (same category)
$related = db_fetch_all(
    'SELECT * FROM products
     WHERE category_id = ? AND id != ? AND is_active = 1
     ORDER BY is_featured DESC, rating DESC
     LIMIT 4',
    [$product['category_id'], $product['id']]
);

$display_price = $product['sale_price'] > 0 ? $product['sale_price'] : $product['price'];
$has_sale      = $product['sale_price'] > 0;
$discount_pct  = $has_sale ? round((1 - $product['sale_price'] / $product['price']) * 100) : 0;
$img_url       = product_image_url($product['image_path']);
$in_stock      = $product['stock'] > 0;

$page_title = product_field($product,'name',$lang)?:$product['name'];
$meta_desc  = truncate(strip_tags($product['description'] ?? ''), 160);
$active_nav = 'shop';

include __DIR__ . '/../includes/header.php';
?>

<style>
.product-page { max-width:1200px; margin:0 auto; padding:32px 24px; }

/* Breadcrumb */
.breadcrumb { display:flex; align-items:center; gap:8px; font-size:13px;
  color:var(--text-light); margin-bottom:28px; flex-wrap:wrap; }
.breadcrumb a { color:var(--text-light); text-decoration:none; }
.breadcrumb a:hover { color:var(--crimson); }
.breadcrumb i { font-size:9px; }

/* Product layout */
.product-detail { display:grid; grid-template-columns:1fr 1fr; gap:48px; margin-bottom:60px; }

/* Gallery */
.gallery-main {
  aspect-ratio:1; border-radius:20px; overflow:hidden;
  background:#f9f7f2; position:relative;
}
.gallery-main img { width:100%; height:100%; object-fit:cover; }
.gallery-thumbs { display:flex; gap:10px; margin-top:12px; flex-wrap:wrap; }
.gallery-thumbs img {
  width:72px; height:72px; object-fit:cover; border-radius:10px;
  cursor:pointer; border:2px solid transparent; transition:border-color .2s;
}
.gallery-thumbs img.active, .gallery-thumbs img:hover { border-color:var(--crimson); }
.sale-overlay {
  position:absolute; top:16px; left:16px;
  background:var(--crimson); color:#fff; font-size:13px; font-weight:600;
  padding:5px 12px; border-radius:20px;
}

/* Info panel */
.product-detail-info { display:flex; flex-direction:column; gap:16px; }
.product-tag {
  display:inline-flex; align-items:center; gap:6px;
  background:var(--cream); color:var(--text-mid);
  font-size:12px; padding:4px 12px; border-radius:20px; width:fit-content;
}
.product-detail-name {
  font-family:"Cormorant Garamond",serif;
  font-size:34px; font-weight:700; line-height:1.2; color:var(--text-dark);
}
.product-detail-rating { display:flex; align-items:center; gap:10px; font-size:14px; }
.product-detail-rating .stars { color:var(--star-color); font-size:16px; letter-spacing:1px; }
.review-count { color:var(--text-light); font-size:13px; }

.price-block { display:flex; align-items:baseline; gap:12px; }
.price-main { font-size:32px; font-weight:700; color:var(--text-dark); }
.price-main.sale { color:var(--crimson); }
.price-old { font-size:18px; color:var(--text-light); text-decoration:line-through; }
.price-save { background:#dcfce7; color:#16a34a; font-size:12px; font-weight:600; padding:3px 10px; border-radius:20px; }

.divider { height:1px; background:var(--border-light); }

.features { list-style:none; }
.features li { display:flex; align-items:center; gap:10px; padding:6px 0; font-size:14px; color:var(--text-mid); }
.features li i { color:var(--crimson); font-size:13px; width:16px; }

.stock-badge {
  display:inline-flex; align-items:center; gap:6px; font-size:13px;
  padding:5px 12px; border-radius:20px;
}
.stock-badge.in-stock { background:#dcfce7; color:#15803d; }
.stock-badge.out-stock { background:#fee2e2; color:#b91c1c; }

/* Quantity control */
.qty-control { display:flex; align-items:center; gap:0; border:1.5px solid var(--border-light); border-radius:10px; overflow:hidden; width:fit-content; }
.qty-btn {
  width:40px; height:40px; background:none; border:none;
  cursor:pointer; font-size:16px; color:var(--text-dark);
  transition:background .2s; display:flex; align-items:center; justify-content:center;
}
.qty-btn:hover { background:var(--cream); }
.qty-input {
  width:48px; height:40px; border:none; text-align:center;
  font-family:"DM Sans",sans-serif; font-size:15px; font-weight:500;
  background:none; outline:none;
}

/* Action buttons */
.action-row { display:flex; gap:12px; flex-wrap:wrap; }
.btn-addcart {
  flex:1; padding:14px; background:var(--crimson); color:#fff;
  border:none; border-radius:12px; font-family:"DM Sans",sans-serif;
  font-size:15px; font-weight:500; cursor:pointer; transition:background .2s, transform .2s;
  display:flex; align-items:center; justify-content:center; gap:8px; min-width:180px;
}
.btn-addcart:hover { background:var(--crimson-dark); transform:translateY(-1px); }
.btn-addcart:disabled { opacity:.5; cursor:not-allowed; transform:none; }
.btn-wish {
  width:52px; height:52px; border:1.5px solid var(--border-light);
  border-radius:12px; background:#fff; cursor:pointer; font-size:18px;
  color:var(--text-light); transition:all .2s;
  display:flex; align-items:center; justify-content:center;
}
.btn-wish:hover { border-color:var(--crimson); color:var(--crimson); }
.btn-wish.is-wishlisted { background:#fef2f2; border-color:#fca5a5; color:#c0392b; }

/* Accordion tabs (shipping, ingredients) */
.product-tabs { border:1.5px solid var(--border-light); border-radius:16px; overflow:hidden; margin-top:8px; }
.product-tab-item { border-bottom:1px solid var(--border-light); }
.product-tab-item:last-child { border-bottom:none; }
.product-tab-header {
  display:flex; justify-content:space-between; align-items:center;
  padding:14px 20px; cursor:pointer; font-weight:500; font-size:15px;
  background:#fff; transition:background .2s;
}
.product-tab-header:hover { background:#fafaf8; }
.product-tab-header i { transition:transform .3s; font-size:13px; color:var(--text-light); }
.product-tab-header.open i { transform:rotate(180deg); }
.product-tab-body { display:none; padding:14px 20px; font-size:14px; color:var(--text-mid); line-height:1.7; background:#fefdf9; }

/* Reviews */
.reviews-section { margin-top:48px; }
.reviews-section h2 { font-family:"Cormorant Garamond",serif; font-size:28px; margin-bottom:24px; }
.review-card { background:#fff; border-radius:16px; padding:20px 24px;
  box-shadow:var(--card-shadow); margin-bottom:16px; }
.review-header { display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:8px; }
.reviewer-name { font-weight:600; font-size:15px; }
.review-date { font-size:12px; color:var(--text-light); }
.review-stars { color:var(--star-color); font-size:14px; margin:6px 0; }
.review-title { font-weight:500; margin-bottom:4px; }
.review-body { font-size:14px; color:var(--text-mid); line-height:1.7; }

/* Related products */
.related-section { margin-top:48px; }
.related-section h2 { font-family:"Cormorant Garamond",serif; font-size:28px; margin-bottom:24px; }
.related-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; }

@media (max-width:900px) {
  .product-detail { grid-template-columns:1fr; gap:28px; }
  .related-grid { grid-template-columns:repeat(2,1fr); }
}
@media (max-width:500px) {
  .product-detail-name { font-size:26px; }
  .related-grid { grid-template-columns:1fr; }
}
</style>

<main class="product-page">

  <!-- Breadcrumb -->
  <nav class="breadcrumb">
    <a href="<?= APP_URL ?>/public/index.php">Accueil</a>
    <i class="fa-solid fa-chevron-right"></i>
    <a href="<?= APP_URL ?>/public/shop.php">Boutique</a>
    <?php if ($product['category_name']): ?>
    <i class="fa-solid fa-chevron-right"></i>
    <a href="<?= APP_URL ?>/public/shop.php?category=<?= e($product['cat_slug']) ?>">
      <?= e($product['category_name']) ?>
    </a>
    <?php endif; ?>
    <i class="fa-solid fa-chevron-right"></i>
    <span><?= e(product_field($product,'name',$lang)?:$product['name']) ?></span>
  </nav>

  <!-- ── PRODUCT DETAIL ─────────────────────── -->
  <div class="product-detail">

    <!-- Gallery -->
    <div>
      <div class="gallery-main" id="galleryMain">
        <?php if ($has_sale): ?>
        <span class="sale-overlay">-<?= $discount_pct ?>%</span>
        <?php endif; ?>
        <img id="mainImg" src="<?= e($img_url) ?>" alt="<?= e(product_field($product,'name',$lang)?:$product['name']) ?>" />
      </div>
      <?php if (!empty($gallery)): ?>
      <div class="gallery-thumbs">
        <img src="<?= e($img_url) ?>" alt="principal" class="active"
             onclick="setMain(this, '<?= e($img_url) ?>')" />
        <?php foreach ($gallery as $gi): ?>
        <?php $gi_url = product_image_url($gi['image_path']); ?>
        <img src="<?= e($gi_url) ?>"
             alt="<?= e($gi['alt_text'] ?? $product['name']) ?>"
             onclick="setMain(this, '<?= e($gi_url) ?>')" />
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Info panel -->
    <div class="product-detail-info">
      <span class="product-tag">
        <i class="fa-solid fa-tag"></i> <?= e($product['category_name'] ?? 'Cosmétiques') ?>
      </span>

      <h1 class="product-detail-name"><?= e(product_field($product,'name',$lang)?:$product['name']) ?></h1>

      <?php if ($product['review_count'] > 0): ?>
      <div class="product-detail-rating">
        <span class="stars">
          <?= str_repeat('★', round($product['rating'])) . str_repeat('☆', 5 - round($product['rating'])) ?>
        </span>
        <span><?= number_format($product['rating'], 1) ?></span>
        <span class="review-count">(<?= $product['review_count'] ?> avis)</span>
      </div>
      <?php endif; ?>

      <!-- Price -->
      <div class="price-block">
        <span class="price-main <?= $has_sale ? 'sale' : '' ?>"><?= format_price($display_price) ?></span>
        <?php if ($has_sale): ?>
        <span class="price-old"><?= format_price($product['price']) ?></span>
        <span class="price-save">Économisez <?= $discount_pct ?>%</span>
        <?php endif; ?>
      </div>

      <div class="divider"></div>

      <!-- Description -->
      <?php if ($product['description']): ?>
      <p style="font-size:14px;color:var(--text-mid);line-height:1.7;">
        <?= nl2br(e(product_field($product,'description',$lang)?:$product['description']?:'')) ?>
      </p>
      <?php endif; ?>

      <!-- Features -->
      <ul class="features">
        <li><i class="fa-solid fa-leaf"></i> Ingrédients naturels d'origine éthique</li>
        <li><i class="fa-solid fa-heart"></i> Sans cruauté — jamais testé sur les animaux</li>
        <li><i class="fa-solid fa-ban"></i> Sans parabènes ni sulfates</li>
        <li><i class="fa-solid fa-shield-halved"></i> Testé dermatologiquement</li>
      </ul>

      <!-- Stock status -->
      <div>
        <span class="stock-badge <?= $in_stock ? 'in-stock' : 'out-stock' ?>">
          <i class="fa-solid <?= $in_stock ? 'fa-circle-check' : 'fa-circle-xmark' ?>"></i>
          <?= $in_stock ? 'En stock (' . $product['stock'] . ' disponibles)' : 'Rupture de stock' ?>
        </span>
      </div>

      <!-- Quantity + Add to Cart -->
      <form method="POST" action="<?= APP_URL ?>/public/cart-action.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action"     value="add">
        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">

        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
          <label style="font-size:14px;font-weight:500;">Quantité :</label>
          <div class="qty-control">
            <button type="button" class="qty-btn" onclick="changeQty(-1)">−</button>
            <input type="number" class="qty-input" id="qtyInput" name="qty"
                   value="1" min="1" max="<?= min($product['stock'], 10) ?>" />
            <button type="button" class="qty-btn" onclick="changeQty(1)">+</button>
          </div>
        </div>

        <div class="action-row" style="margin-top:16px;">
          <button type="submit" class="btn-addcart"
                  <?= !$in_stock ? 'disabled' : '' ?>>
            <i class="fa-solid fa-bag-shopping"></i>
            <?= $in_stock ? 'Ajouter au Panier' : 'Rupture de stock' ?>
          </button>
          <button type="button" class="btn-wish" data-action="wishlist"
                  data-product-id="<?= $product['id'] ?>" aria-label="Favoris">
            <i class="fa-regular fa-heart"></i>
          </button>
        </div>
      </form>

      <!-- Accordion tabs -->
      <div class="product-tabs">
        <div class="product-tab-item">
          <div class="product-tab-header" onclick="toggleTab(this)">
            <span><i class="fa-solid fa-truck" style="margin-right:8px;color:var(--crimson);"></i> Livraison & Retours</span>
            <i class="fa-solid fa-chevron-down"></i>
          </div>
          <div class="product-tab-body">
            Livraison gratuite pour toute commande supérieure à <?= format_price(FREE_SHIP_MIN) ?>.
            Délai : 3–7 jours ouvrés. Retours acceptés sous 30 jours après réception.
          </div>
        </div>
        <?php if (product_field($product,'ingredients',$lang) || $product['ingredients']): ?>
        <div class="product-tab-item">
          <div class="product-tab-header" onclick="toggleTab(this)">
            <span><i class="fa-solid fa-flask" style="margin-right:8px;color:var(--crimson);"></i> Ingrédients</span>
            <i class="fa-solid fa-chevron-down"></i>
          </div>
          <div class="product-tab-body"><?= nl2br(e(product_field($product,'ingredients',$lang)?:$product['ingredients']?:'')) ?></div>
        </div>
        <?php endif; ?>
        <div class="product-tab-item">
          <div class="product-tab-header" onclick="toggleTab(this)">
            <span><i class="fa-solid fa-award" style="margin-right:8px;color:var(--crimson);"></i> Garantie Qualité</span>
            <i class="fa-solid fa-chevron-down"></i>
          </div>
          <div class="product-tab-body">
            Tous nos produits sont formulés sans cruauté, sans parabènes et testés dermatologiquement.
            Satisfaction garantie ou remboursement sous 30 jours.
          </div>
        </div>
      </div>
    </div><!-- /info -->
  </div><!-- /product-detail -->

  <!-- ── REVIEWS ────────────────────────────── -->
  <?php if (!empty($reviews)): ?>
  <section class="reviews-section">
    <h2>Avis clients (<?= count($reviews) ?>)</h2>
    <?php foreach ($reviews as $r): ?>
    <div class="review-card">
      <div class="review-header">
        <div>
          <div class="reviewer-name"><?= e($r['first_name']) ?> <?= e(substr($r['last_name'], 0, 1)) ?>.</div>
          <div class="review-stars"><?= str_repeat('★', $r['rating']) . str_repeat('☆', 5 - $r['rating']) ?></div>
        </div>
        <div class="review-date"><?= date('d/m/Y', strtotime($r['created_at'])) ?></div>
      </div>
      <?php if ($r['title']): ?><div class="review-title"><?= e($r['title']) ?></div><?php endif; ?>
      <?php if ($r['body']): ?><div class="review-body"><?= nl2br(e($r['body'])) ?></div><?php endif; ?>
    </div>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <!-- ── RELATED PRODUCTS ───────────────────── -->
  <?php if (!empty($related)): ?>
  <section class="related-section">
    <h2>Vous Pourriez Aussi Aimer</h2>
    <div class="related-grid">
      <?php foreach ($related as $rp):
        $rp_price = $rp['sale_price'] > 0 ? $rp['sale_price'] : $rp['price'];
        $rp_img   = product_image_url($rp['image_path']);
      ?>
      <div class="product-card">
        <?php if ($rp['is_new']): ?><span class="discount-badge new-badge">Nouveau</span><?php endif; ?>
        <a href="<?= APP_URL ?>/public/product.php?slug=<?= e($rp['slug']) ?>">
          <div class="product-img">
            <img src="<?= e($rp_img) ?>" alt="<?= e($rp['name']) ?>" loading="lazy" />
          </div>
        </a>
        <div class="product-info">
          <div class="product-name"><?= e($rp['name']) ?></div>
          <div class="product-price"><?= format_price($rp_price) ?></div>
        </div>
        <button class="add-btn" data-action="add-to-cart" data-product-id="<?= $rp['id'] ?>">
          + Ajouter au Panier
        </button>
      </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

</main>

<script>
function setMain(thumb, src) {
  document.getElementById('mainImg').src = src;
  document.querySelectorAll('.gallery-thumbs img').forEach(t => t.classList.remove('active'));
  thumb.classList.add('active');
}

function changeQty(delta) {
  const inp = document.getElementById('qtyInput');
  const max = parseInt(inp.max) || 10;
  inp.value = Math.max(1, Math.min(max, parseInt(inp.value || 1) + delta));
}

function toggleTab(header) {
  const body = header.nextElementSibling;
  const isOpen = body.style.display === 'block';
  // Close all
  document.querySelectorAll('.product-tab-body').forEach(b => b.style.display = 'none');
  document.querySelectorAll('.product-tab-header').forEach(h => h.classList.remove('open'));
  // Toggle this
  if (!isOpen) {
    body.style.display = 'block';
    header.classList.add('open');
  }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
