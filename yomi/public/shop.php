<?php
/* =============================================
   YOMI COSMETICS - SHOP PAGE
   Dynamic products from DB with search/filter/sort
   ============================================= */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

session_start_secure();

$lang = current_lang();

// ─── Input sanitisation ────────────────────────
$q          = input('q',          'get');   // search query
$cat_slug   = input('category',   'get');   // category slug
$filter     = input('filter',     'get');   // new | bestseller | featured
$sort       = input('sort',       'get');   // price_asc | price_desc | rating | newest
$page       = max(1, (int)($_GET['page'] ?? 1));

// ─── Build WHERE clause dynamically ───────────
$where  = ['p.is_active = 1'];
$params = [];

if ($q) {
    $where[]  = '(p.name LIKE ? OR p.description LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}

if ($cat_slug) {
    $cat = db_fetch_one('SELECT id, name FROM categories WHERE slug = ? LIMIT 1', [$cat_slug]);
    if ($cat) {
        $where[]  = 'p.category_id = ?';
        $params[] = $cat['id'];
    }
}

if ($filter === 'new')        { $where[] = 'p.is_new = 1'; }
if ($filter === 'bestseller') { $where[] = 'p.is_bestseller = 1'; }
if ($filter === 'featured')   { $where[] = 'p.is_featured = 1'; }

// ─── Sort ──────────────────────────────────────
$order = match($sort) {
    'price_asc'  => 'COALESCE(NULLIF(p.sale_price,0), p.price) ASC',
    'price_desc' => 'COALESCE(NULLIF(p.sale_price,0), p.price) DESC',
    'rating'     => 'p.rating DESC, p.review_count DESC',
    'newest'     => 'p.created_at DESC',
    default      => 'p.is_featured DESC, p.is_bestseller DESC, p.created_at DESC',
};

$where_sql = 'WHERE ' . implode(' AND ', $where);

// ─── Count total ───────────────────────────────
$total = (int) db_fetch_one(
    "SELECT COUNT(*) AS cnt FROM products p $where_sql",
    $params
)['cnt'];

$pag = paginate($total, PRODUCTS_PER_PAGE, $page);

// ─── Fetch page of products ────────────────────
$tj = translation_join($lang);
$ts = translation_select();
$products = db_fetch_all(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
            $ts
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     $tj
     $where_sql
     ORDER BY $order
     LIMIT ? OFFSET ?",
    [...$params, PRODUCTS_PER_PAGE, $pag['offset']]
);

// ─── Fetch all categories for sidebar ─────────
$categories = db_fetch_all(
    'SELECT c.*, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
     WHERE c.is_active = 1
     GROUP BY c.id
     ORDER BY c.sort_order'
);

// ─── Page meta ────────────────────────────────
$page_title = $q ? "Recherche : $q" : 'Boutique';
$active_nav = 'shop';

// ─── Build pagination URL helper ──────────────
function shop_url(array $overrides = []): string {
    $params = array_filter([
        'q'        => input('q', 'get'),
        'category' => input('category', 'get'),
        'filter'   => input('filter', 'get'),
        'sort'     => input('sort', 'get'),
        'page'     => (string)(max(1, (int)($_GET['page'] ?? 1))),
    ]);
    $params = array_merge($params, $overrides);
    $params = array_filter($params);
    return APP_URL . '/public/shop.php?' . http_build_query($params);
}

include __DIR__ . '/../includes/header.php';
?>

<style>
/* ── Shop page additions ── */
.shop-layout { display:grid; grid-template-columns:240px 1fr; gap:32px;
               max-width:1200px; margin:0 auto; padding:32px 24px; }

.filter-sidebar { position:sticky; top:80px; align-self:start; }
.filter-sidebar h3 {
  font-family:"Cormorant Garamond",serif; font-size:20px;
  margin-bottom:16px; color:var(--text-dark);
}
.filter-group { margin-bottom:24px; }
.filter-group h4 { font-size:12px; letter-spacing:.08em; text-transform:uppercase;
  color:var(--text-light); margin-bottom:10px; }

.filter-cat-list { list-style:none; }
.filter-cat-list li a {
  display:flex; justify-content:space-between; align-items:center;
  padding:6px 0; font-size:14px; color:var(--text-mid);
  text-decoration:none; border-bottom:1px solid #f0ede5; transition:color .2s;
}
.filter-cat-list li a:hover, .filter-cat-list li a.active { color:var(--crimson); font-weight:500; }
.filter-cat-list .count {
  background:var(--cream); color:var(--text-light); font-size:11px;
  padding:1px 7px; border-radius:20px;
}

.filter-chip-row { display:flex; flex-wrap:wrap; gap:8px; }
.filter-chip {
  padding:6px 14px; border:1.5px solid var(--border-light); border-radius:20px;
  font-size:13px; color:var(--text-mid); text-decoration:none;
  transition:all .2s; white-space:nowrap;
}
.filter-chip:hover, .filter-chip.active {
  background:var(--crimson); color:#fff; border-color:var(--crimson);
}

.shop-main { min-width:0; }
.shop-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:12px; }
.shop-results { font-size:14px; color:var(--text-mid); }
.sort-select {
  padding:8px 14px; border:1.5px solid var(--border-light); border-radius:8px;
  font-family:"DM Sans",sans-serif; font-size:13px; background:#fff; cursor:pointer;
}

/* Product cards */
.products-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:20px; }
.product-card {
  background:#fff; border-radius:16px; overflow:hidden;
  box-shadow:var(--card-shadow); transition:transform .25s, box-shadow .25s;
  position:relative; display:flex; flex-direction:column;
}
.product-card:hover { transform:translateY(-4px); box-shadow:0 16px 40px rgba(0,0,0,.1); }

.product-img { position:relative; aspect-ratio:1; overflow:hidden; background:#f9f7f2; }
.product-img img { width:100%; height:100%; object-fit:cover; transition:transform .4s; }
.product-card:hover .product-img img { transform:scale(1.05); }

.discount-badge {
  position:absolute; top:10px; left:10px;
  background:var(--crimson); color:#fff; font-size:11px; font-weight:600;
  padding:3px 9px; border-radius:20px; z-index:2;
}
.new-badge { background:var(--gold); }

.wishlist-btn {
  position:absolute; top:10px; right:10px; z-index:2;
  background:#fff; border:none; border-radius:50%; width:32px; height:32px;
  display:flex; align-items:center; justify-content:center;
  box-shadow:0 2px 8px rgba(0,0,0,.12); cursor:pointer; transition:all .2s;
}
.wishlist-btn:hover { transform:scale(1.1); }
.wishlist-btn i { font-size:14px; color:var(--text-light); transition:color .2s; }
.wishlist-btn.is-wishlisted i { color:#c0392b; }

.product-info { padding:14px 16px; flex:1; }
.product-category { font-size:11px; text-transform:uppercase; letter-spacing:.07em;
  color:var(--text-light); margin-bottom:4px; }
.product-name { font-size:14px; font-weight:500; color:var(--text-dark);
  margin-bottom:6px; line-height:1.4; }
.product-rating { display:flex; align-items:center; gap:6px; margin-bottom:8px; font-size:12px; color:var(--text-light); }
.product-rating .stars { color:var(--star-color); font-size:11px; }
.product-price { font-size:16px; font-weight:600; color:var(--text-dark); }
.product-price .old { font-size:13px; font-weight:400; color:var(--text-light); text-decoration:line-through; margin-left:6px; }
.product-price .sale { color:var(--crimson); }

.add-btn {
  margin:0 16px 16px; padding:10px; background:var(--crimson); color:#fff;
  border:none; border-radius:10px; font-family:"DM Sans",sans-serif;
  font-size:13px; font-weight:500; cursor:pointer; transition:background .2s;
  width:calc(100% - 32px);
}
.add-btn:hover { background:var(--crimson-dark); }

/* Empty state */
.empty-state { grid-column:1/-1; text-align:center; padding:60px 24px; color:var(--text-mid); }
.empty-state i { font-size:48px; color:var(--border-light); margin-bottom:16px; }
.empty-state h3 { font-size:20px; margin-bottom:8px; }

/* Pagination */
.pagination { display:flex; justify-content:center; align-items:center; gap:8px; margin-top:40px; flex-wrap:wrap; }
.pagination a, .pagination span {
  padding:8px 14px; border:1.5px solid var(--border-light);
  border-radius:8px; font-size:14px; text-decoration:none; color:var(--text-mid);
  transition:all .2s;
}
.pagination a:hover { border-color:var(--crimson); color:var(--crimson); }
.pagination .active { background:var(--crimson); color:#fff; border-color:var(--crimson); }
.pagination .disabled { opacity:.4; pointer-events:none; }

@media (max-width:900px) { .shop-layout { grid-template-columns:1fr; } .filter-sidebar { position:static; } }
@media (max-width:640px) { .products-grid { grid-template-columns:repeat(2,1fr); gap:14px; } }
@media (max-width:400px) { .products-grid { grid-template-columns:1fr; } }
</style>

<main>
  <!-- Search bar banner (when active) -->
  <?php if ($q): ?>
  <div style="background:var(--cream);padding:16px 24px;text-align:center;border-bottom:1px solid var(--border-light);">
    <span style="font-size:14px;color:var(--text-mid);">
      <i class="fa-solid fa-magnifying-glass" style="margin-right:6px;"></i>
      Résultats pour <strong>"<?= e($q) ?>"</strong> — <?= $total ?> produit<?= $total !== 1 ? 's' : '' ?>
      &nbsp;·&nbsp; <a href="<?= APP_URL ?>/public/shop.php" style="color:var(--crimson);">Effacer</a>
    </span>
  </div>
  <?php endif; ?>

  <div class="shop-layout">

    <!-- ── SIDEBAR ────────────────────────────── -->
    <aside class="filter-sidebar">
      <h3>Filtres</h3>

      <!-- Categories -->
      <div class="filter-group">
        <h4>Catégories</h4>
        <ul class="filter-cat-list">
          <li>
            <a href="<?= shop_url(['category' => '', 'page' => '1']) ?>"
               class="<?= !$cat_slug ? 'active' : '' ?>">
              Tous les produits
              <span class="count"><?= $total ?></span>
            </a>
          </li>
          <?php foreach ($categories as $c): ?>
          <li>
            <a href="<?= shop_url(['category' => e($c['slug']), 'page' => '1']) ?>"
               class="<?= $cat_slug === $c['slug'] ? 'active' : '' ?>">
              <?= e($c['name']) ?>
              <span class="count"><?= $c['product_count'] ?></span>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <!-- Filter chips -->
      <div class="filter-group">
        <h4>Affiner</h4>
        <div class="filter-chip-row">
          <a class="filter-chip <?= $filter === '' ? 'active' : '' ?>"
             href="<?= shop_url(['filter' => '', 'page' => '1']) ?>">Tous</a>
          <a class="filter-chip <?= $filter === 'new' ? 'active' : '' ?>"
             href="<?= shop_url(['filter' => 'new', 'page' => '1']) ?>">Nouveautés</a>
          <a class="filter-chip <?= $filter === 'bestseller' ? 'active' : '' ?>"
             href="<?= shop_url(['filter' => 'bestseller', 'page' => '1']) ?>">Meilleures Ventes</a>
          <a class="filter-chip <?= $filter === 'featured' ? 'active' : '' ?>"
             href="<?= shop_url(['filter' => 'featured', 'page' => '1']) ?>">En Vedette</a>
        </div>
      </div>
    </aside>

    <!-- ── MAIN GRID ───────────────────────────── -->
    <div class="shop-main">
      <div class="shop-header">
        <p class="shop-results">
          <?= $total ?> produit<?= $total !== 1 ? 's' : '' ?>
          <?= $pag['total_pages'] > 1 ? ' — Page ' . $pag['current'] . ' sur ' . $pag['total_pages'] : '' ?>
        </p>
        <form method="GET" action="">
          <?php foreach (['q','category','filter'] as $k): ?>
            <?php if (!empty($_GET[$k])): ?>
            <input type="hidden" name="<?= $k ?>" value="<?= e($_GET[$k]) ?>">
            <?php endif; ?>
          <?php endforeach; ?>
          <select name="sort" class="sort-select" onchange="this.form.submit()">
            <option value=""        <?= !$sort ? 'selected' : '' ?>>En Vedette</option>
            <option value="newest"  <?= $sort==='newest'     ? 'selected' : '' ?>>Plus Récents</option>
            <option value="price_asc"  <?= $sort==='price_asc'  ? 'selected' : '' ?>>Prix : Croissant</option>
            <option value="price_desc" <?= $sort==='price_desc' ? 'selected' : '' ?>>Prix : Décroissant</option>
            <option value="rating"  <?= $sort==='rating'     ? 'selected' : '' ?>>Meilleures Notes</option>
          </select>
        </form>
      </div>

      <div class="products-grid">
        <?php if (empty($products)): ?>
        <div class="empty-state">
          <i class="fa-solid fa-box-open"></i>
          <h3>Aucun produit trouvé</h3>
          <p>Essayez un autre terme de recherche ou <a href="<?= APP_URL ?>/public/shop.php" style="color:var(--crimson);">effacez les filtres</a>.</p>
        </div>
        <?php else: ?>
        <?php foreach ($products as $p):
          $display_price = $p['sale_price'] > 0 ? $p['sale_price'] : $p['price'];
          $has_sale      = $p['sale_price'] > 0;
          $discount_pct  = $has_sale ? round((1 - $p['sale_price'] / $p['price']) * 100) : 0;
          $img_url       = product_image_url($p['image_path']);
        ?>
        <div class="product-card">
          <?php if ($has_sale): ?>
          <span class="discount-badge">-<?= $discount_pct ?>%</span>
          <?php elseif ($p['is_new']): ?>
          <span class="discount-badge new-badge">Nouveau</span>
          <?php endif; ?>

          <button class="wishlist-btn" data-action="wishlist"
                  data-product-id="<?= $p['id'] ?>" aria-label="Favoris">
            <i class="fa-regular fa-heart"></i>
          </button>

          <a href="<?= APP_URL ?>/public/product.php?slug=<?= e($p['slug']) ?>">
            <div class="product-img">
              <img src="<?= e($img_url) ?>" alt="<?= e(product_field($p,'name',$lang)?:$p['name']) ?>" loading="lazy" />
            </div>
          </a>

          <div class="product-info">
            <div class="product-category"><?= e($p['category_name']) ?></div>
            <div class="product-name">
              <a href="<?= APP_URL ?>/public/product.php?slug=<?= e($p['slug']) ?>"
                 style="text-decoration:none;color:inherit;">
                <?= e(product_field($p,'name',$lang)?:$p['name']) ?>
              </a>
            </div>
            <?php if ($p['review_count'] > 0): ?>
            <div class="product-rating">
              <span class="stars"><?= str_repeat('★', round($p['rating'])) . str_repeat('☆', 5 - round($p['rating'])) ?></span>
              <span>(<?= $p['review_count'] ?>)</span>
            </div>
            <?php endif; ?>
            <div class="product-price">
              <?php if ($has_sale): ?>
                <span class="sale"><?= format_price($p['sale_price']) ?></span>
                <span class="old"><?= format_price($p['price']) ?></span>
              <?php else: ?>
                <?= format_price($p['price']) ?>
              <?php endif; ?>
            </div>
          </div>

          <button class="add-btn"
                  data-action="add-to-cart"
                  data-product-id="<?= $p['id'] ?>"
                  <?= $p['stock'] <= 0 ? 'disabled style="opacity:.5;cursor:not-allowed;"' : '' ?>>
            <?= $p['stock'] <= 0 ? 'Rupture de stock' : '+ Ajouter au Panier' ?>
          </button>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div><!-- /.products-grid -->

      <!-- ── PAGINATION ───────────────────────── -->
      <?php if ($pag['total_pages'] > 1): ?>
      <div class="pagination">
        <?php if ($pag['has_prev']): ?>
        <a href="<?= shop_url(['page' => (string)($pag['current'] - 1)]) ?>">
          <i class="fa-solid fa-chevron-left"></i>
        </a>
        <?php else: ?>
        <span class="disabled"><i class="fa-solid fa-chevron-left"></i></span>
        <?php endif; ?>

        <?php for ($i = max(1, $pag['current'] - 2); $i <= min($pag['total_pages'], $pag['current'] + 2); $i++): ?>
        <?php if ($i === $pag['current']): ?>
        <span class="active"><?= $i ?></span>
        <?php else: ?>
        <a href="<?= shop_url(['page' => (string)$i]) ?>"><?= $i ?></a>
        <?php endif; ?>
        <?php endfor; ?>

        <?php if ($pag['has_next']): ?>
        <a href="<?= shop_url(['page' => (string)($pag['current'] + 1)]) ?>">
          <i class="fa-solid fa-chevron-right"></i>
        </a>
        <?php else: ?>
        <span class="disabled"><i class="fa-solid fa-chevron-right"></i></span>
        <?php endif; ?>
      </div>
      <?php endif; ?>

    </div><!-- /.shop-main -->
  </div><!-- /.shop-layout -->
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
