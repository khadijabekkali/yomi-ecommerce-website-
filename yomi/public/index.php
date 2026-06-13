<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

session_start_secure();

$featured   = db_fetch_all('SELECT p.*,c.name AS cat FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.is_featured=1 AND p.is_active=1 ORDER BY p.rating DESC LIMIT 8');
$bestseller = db_fetch_all('SELECT p.*,c.name AS cat FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.is_bestseller=1 AND p.is_active=1 ORDER BY p.review_count DESC LIMIT 4');
$categories = db_fetch_all('SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order LIMIT 6');

$page_title = 'Accueil';
$active_nav = 'home';
$extra_head = '<link rel="stylesheet" href="' . APP_URL . '/assets/css/home.css"/>';
include __DIR__ . '/../includes/header.php';
?>

<section class="hp-hero" id="hpHero">
  <div class="hp-hero-bg">
    <div class="hp-hero-orb hp-hero-orb--1"></div>
    <div class="hp-hero-orb hp-hero-orb--2"></div>
    <div class="hp-hero-orb hp-hero-orb--3"></div>
    <div class="hp-hero-grain"></div>
  </div>
  <div class="hp-hero-inner">
    <div class="hp-hero-content">
      <div class="hp-hero-badge" data-animate="fade-up" data-delay="0">
        <i class="fa-solid fa-leaf"></i>
        <span>Cosmétiques Naturels &amp; Éthiques</span>
      </div>
      <h1 class="hp-hero-title" data-animate="fade-up" data-delay="80">
        La Beauté<br>
        <em class="hp-hero-accent">Naturelle</em><br>
        Réinventée
      </h1>
      <p class="hp-hero-sub" data-animate="fade-up" data-delay="160">
        Des formules pures, sans cruauté et durables — pour révéler votre éclat naturel avec soin.
      </p>
      <div class="hp-hero-actions" data-animate="fade-up" data-delay="240">
        <a href="<?= APP_URL ?>/public/shop.php" class="hp-btn hp-btn--primary">
          <i class="fa-solid fa-bag-shopping"></i> Découvrir la Boutique
        </a>
        <a href="<?= APP_URL ?>/public/about.php" class="hp-btn hp-btn--ghost">
          Notre Histoire <i class="fa-solid fa-arrow-right hp-btn-arrow"></i>
        </a>
      </div>
      <div class="hp-hero-trust" data-animate="fade-up" data-delay="320">
        <div class="hp-trust-item"><span class="hp-trust-num">5k+</span><span class="hp-trust-lbl">Clientes</span></div>
        <div class="hp-trust-div"></div>
        <div class="hp-trust-item"><span class="hp-trust-num">100%</span><span class="hp-trust-lbl">Naturel</span></div>
        <div class="hp-trust-div"></div>
        <div class="hp-trust-item"><span class="hp-trust-num">4.9★</span><span class="hp-trust-lbl">Note Moy.</span></div>
      </div>
    </div>
    <div class="hp-hero-visual" data-animate="fade-left" data-delay="100">
      <div class="hp-hero-img-wrap">
        <div class="hp-hero-img-frame">
          <div class="hp-hero-img-placeholder"><i class="fa-solid fa-spa"></i><span>Yomi Cosmetics</span></div>
        </div>
        <div class="hp-hero-float hp-hero-float--1"><i class="fa-solid fa-star"></i><span>Top Rated</span></div>
        <div class="hp-hero-float hp-hero-float--2"><i class="fa-solid fa-leaf"></i><span>100% Bio</span></div>
        <div class="hp-hero-circles">
          <div class="hp-hc hp-hc--1"></div>
          <div class="hp-hc hp-hc--2"></div>
          <div class="hp-hc hp-hc--3"></div>
        </div>
      </div>
    </div>
  </div>
  <div class="hp-scroll-hint"><div class="hp-scroll-line"></div><span>Défiler</span></div>
</section>

<div class="hp-trustbar">
  <div class="hp-trustbar-inner">
    <?php foreach ([
      ['fa-leaf','Naturel','100% ingrédients naturels'],
      ['fa-ban','Sans Cruauté','Jamais testé sur animaux'],
      ['fa-truck-fast','Livraison Rapide','Gratuite dès '.format_price(FREE_SHIP_MIN)],
      ['fa-rotate-left','Retour Facile','30 jours pour changer d\'avis'],
      ['fa-shield-halved','Paiement Sécurisé','Transactions 100% sécurisées'],
    ] as $i => $vp): ?>
    <div class="hp-tb-item" style="animation-delay:<?= $i*60 ?>ms">
      <div class="hp-tb-icon"><i class="fa-solid fa-<?= $vp[0] ?>"></i></div>
      <div><div class="hp-tb-title"><?= $vp[1] ?></div><div class="hp-tb-sub"><?= $vp[2] ?></div></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<?php if (!empty($categories)): ?>
<section class="hp-section hp-cats" id="hpCats">
  <div class="hp-section-inner">
    <div class="hp-section-header" data-animate="fade-up">
      <span class="hp-eyebrow">Collections</span>
      <h2 class="hp-section-title">Nos Catégories</h2>
      <p class="hp-section-sub">Explorez notre gamme de soins naturels pour chaque besoin de beauté.</p>
    </div>
    <div class="hp-cats-grid">
      <?php $cat_icons=['fa-spa','fa-eye','fa-hand-sparkles','fa-droplet','fa-sun','fa-seedling'];
      $cat_colors=['#c8a96a','#8b8f63','#a07890','#6a9eb0','#c8a96a','#8b8f63'];
      foreach ($categories as $i => $cat): ?>
      <a href="<?= APP_URL ?>/public/shop.php?category=<?= e($cat['slug']) ?>" class="hp-cat-card" data-animate="fade-up" data-delay="<?= $i*60 ?>">
        <div class="hp-cat-icon" style="--cat-color:<?= $cat_colors[$i%count($cat_colors)] ?>">
          <i class="fa-solid <?= $cat_icons[$i%count($cat_icons)] ?>"></i>
        </div>
        <span class="hp-cat-name"><?= e($cat['name']) ?></span>
        <span class="hp-cat-arrow"><i class="fa-solid fa-arrow-right"></i></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (!empty($featured)): ?>
<section class="hp-section hp-products" id="hpFeatured">
  <div class="hp-section-inner">
    <div class="hp-section-header" data-animate="fade-up">
      <span class="hp-eyebrow">Sélection</span>
      <h2 class="hp-section-title">En Vedette</h2>
      <p class="hp-section-sub">Nos produits phares, choisis pour leur qualité et leur popularité.</p>
    </div>
    <div class="hp-prod-filter" data-animate="fade-up" data-delay="60">
      <a href="<?= APP_URL ?>/public/shop.php?filter=featured" class="hp-pf-btn hp-pf-btn--active">Tous</a>
      <?php foreach (array_slice($categories, 0, 4) as $cat): ?>
      <a href="<?= APP_URL ?>/public/shop.php?category=<?= e($cat['slug']) ?>" class="hp-pf-btn"><?= e($cat['name']) ?></a>
      <?php endforeach; ?>
    </div>
    <div class="hp-prod-grid">
      <?php foreach ($featured as $i => $p):
        $price=$p['sale_price']>0?$p['sale_price']:$p['price'];
        $has_sale=$p['sale_price']>0;
        $discount=$has_sale?round((1-$p['sale_price']/$p['price'])*100):0;
      ?>
      <div class="hp-prod-card" data-animate="fade-up" data-delay="<?= ($i%4)*60 ?>">
        <?php if($has_sale): ?><div class="hp-prod-badge hp-prod-badge--sale">-<?= $discount ?>%</div><?php endif; ?>
        <div class="hp-prod-actions">
          <button class="hp-prod-action" data-action="add-to-cart" data-product-id="<?= $p['id'] ?>" title="Ajouter au panier"><i class="fa-solid fa-bag-shopping"></i></button>
          <a class="hp-prod-action" href="<?= APP_URL ?>/public/product.php?slug=<?= e($p['slug']) ?>" title="Voir"><i class="fa-solid fa-eye"></i></a>
        </div>
        <a href="<?= APP_URL ?>/public/product.php?slug=<?= e($p['slug']) ?>" class="hp-prod-img-link">
          <div class="hp-prod-img">
            <img src="<?= e(product_image_url($p['image_path'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
          </div>
        </a>
        <div class="hp-prod-info">
          <div class="hp-prod-cat"><?= e($p['cat']??'') ?></div>
          <a href="<?= APP_URL ?>/public/product.php?slug=<?= e($p['slug']) ?>" class="hp-prod-name"><?= e($p['name']) ?></a>
          <?php if(!empty($p['rating'])): ?>
          <div class="hp-prod-stars">
            <?php for($s=1;$s<=5;$s++): ?><i class="fa-<?= $s<=round($p['rating'])?'solid':'regular' ?> fa-star"></i><?php endfor; ?>
            <?php if(!empty($p['review_count'])): ?><span>(<?= $p['review_count'] ?>)</span><?php endif; ?>
          </div>
          <?php endif; ?>
          <div class="hp-prod-price">
            <?php if($has_sale): ?>
            <span class="hp-price-sale"><?= format_price($p['sale_price']) ?></span>
            <span class="hp-price-old"><?= format_price($p['price']) ?></span>
            <?php else: ?>
            <span class="hp-price-reg"><?= format_price($p['price']) ?></span>
            <?php endif; ?>
          </div>
          <button class="hp-prod-cta" data-action="add-to-cart" data-product-id="<?= $p['id'] ?>">
            <i class="fa-solid fa-bag-shopping"></i> Ajouter au Panier
          </button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="hp-view-all" data-animate="fade-up">
      <a href="<?= APP_URL ?>/public/shop.php" class="hp-btn hp-btn--outline">Voir Toute la Collection <i class="fa-solid fa-arrow-right"></i></a>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (!empty($bestseller)): ?>
<section class="hp-section hp-best" id="hpBest">
  <div class="hp-section-inner">
    <div class="hp-section-header" data-animate="fade-up">
      <span class="hp-eyebrow">Populaires</span>
      <h2 class="hp-section-title">Meilleures Ventes</h2>
    </div>
    <div class="hp-best-grid">
      <?php foreach ($bestseller as $i => $p):
        $price=$p['sale_price']>0?$p['sale_price']:$p['price'];
        $has_sale=$p['sale_price']>0;
      ?>
      <div class="hp-best-card" data-animate="fade-up" data-delay="<?= $i*80 ?>">
        <a href="<?= APP_URL ?>/public/product.php?slug=<?= e($p['slug']) ?>" class="hp-best-img-link">
          <div class="hp-best-img"><img src="<?= e(product_image_url($p['image_path'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy"></div>
          <div class="hp-best-rank">#<?= $i+1 ?></div>
        </a>
        <div class="hp-best-info">
          <div class="hp-prod-cat"><?= e($p['cat']??'') ?></div>
          <a href="<?= APP_URL ?>/public/product.php?slug=<?= e($p['slug']) ?>" class="hp-prod-name"><?= e($p['name']) ?></a>
          <div class="hp-prod-price">
            <?php if($has_sale): ?>
            <span class="hp-price-sale"><?= format_price($p['sale_price']) ?></span>
            <span class="hp-price-old"><?= format_price($p['price']) ?></span>
            <?php else: ?><span class="hp-price-reg"><?= format_price($p['price']) ?></span><?php endif; ?>



          </div>
          <button class="hp-prod-cta" data-action="add-to-cart" data-product-id="<?= $p['id'] ?>"><i class="fa-solid fa-bag-shopping"></i> Ajouter</button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="text-align:center;margin-top:40px;" data-animate="fade-up">
      <a href="<?= APP_URL ?>/public/shop.php?filter=bestseller" class="hp-btn hp-btn--outline">
        Voir Toutes les Meilleures Ventes <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="hp-section hp-why" id="hpWhy">
  <div class="hp-section-inner">
    <div class="hp-why-grid">
      <div class="hp-why-visual" data-animate="fade-right">
        <div class="hp-why-img-wrap">
          <div class="hp-why-img-main"><i class="fa-solid fa-spa"></i></div>
          <div class="hp-why-img-accent"></div>
          <div class="hp-why-stat"><span class="hp-why-stat-num">98%</span><span class="hp-why-stat-lbl">Taux de Satisfaction</span></div>
        </div>
      </div>
      <div class="hp-why-content" data-animate="fade-left">
        <span class="hp-eyebrow">Notre Engagement</span>
        <h2 class="hp-section-title hp-section-title--left">Pourquoi Choisir Yomi?</h2>
        <p class="hp-why-lead">Nous croyons que la beauté ne devrait jamais compromettre votre santé ni l'environnement. Chaque produit Yomi est une promesse.</p>
        <div class="hp-why-features">
          <?php foreach ([
            ['fa-flask-vial','Formules Certifiées','Chaque formule est testée dermatologiquement et certifiée par des experts en cosmétique naturelle.'],
            ['fa-recycle','Emballages Éco-Conçus','Nos emballages sont 100% recyclables et fabriqués à partir de matériaux durables.'],
            ['fa-hand-holding-heart','Cruelty-Free','Aucun de nos produits n\'est jamais testé sur des animaux — jamais, nulle part.'],
            ['fa-shield-halved','Ingrédients Traçables','Nous connaissons l\'origine de chaque ingrédient. Transparence totale, aucun compromis.'],
          ] as $i => $f): ?>
          <div class="hp-why-feat" data-animate="fade-up" data-delay="<?= $i*80 ?>">
            <div class="hp-why-feat-icon"><i class="fa-solid fa-<?= $f[0] ?>"></i></div>
            <div><div class="hp-why-feat-title"><?= $f[1] ?></div><div class="hp-why-feat-desc"><?= $f[2] ?></div></div>
          </div>
          <?php endforeach; ?>
        </div>
        <a href="<?= APP_URL ?>/public/about.php" class="hp-btn hp-btn--primary" style="margin-top:32px;display:inline-flex;">En Savoir Plus <i class="fa-solid fa-arrow-right"></i></a>
      </div>
    </div>
  </div>
</section>


<section class="hp-section hp-testimonials" id="hpTestimonials">
  <div class="hp-section-inner">
    <div class="hp-section-header" data-animate="fade-up">
      <span class="hp-eyebrow">Témoignages</span>
      <h2 class="hp-section-title">Ce Que Disent Nos Clientes</h2>
      <p class="hp-section-sub">Des milliers de femmes font confiance à Yomi pour leur routine beauté quotidienne.</p>
    </div>
    <?php
      $testimonials = db_fetch_all(
        "SELECT r.rating, r.title, r.body, r.created_at,
                u.first_name, u.last_name,
                (SELECT a.city FROM addresses a WHERE a.user_id = u.id ORDER BY a.is_default DESC LIMIT 1) AS city
         FROM reviews r
         JOIN users u ON u.id = r.user_id
         WHERE r.is_approved = 1
         ORDER BY r.created_at DESC
         LIMIT 8"
      );
    ?>
    <?php if (!empty($testimonials)): ?>
    <div class="hp-testi-grid">
      <?php foreach ($testimonials as $i => $t): ?>
      <div class="hp-testi-card" data-animate="fade-up" data-delay="<?= $i*80 ?>">
        <div class="hp-testi-stars"><?php for($s=1;$s<=5;$s++): ?><i class="fa-<?= $s<=$t['rating']?'solid':'regular' ?> fa-star"></i><?php endfor; ?></div>
        <p class="hp-testi-text">"<?= e($t['body']) ?>"</p>
        <div class="hp-testi-author">
          <div class="hp-testi-avatar"><?= strtoupper(substr($t['first_name'],0,1)) ?></div>
          <div>
            <div class="hp-testi-name"><?= e($t['first_name'].' '.substr($t['last_name'],0,1).'.') ?></div>
            <?php if (!empty($t['city'])): ?>
            <div class="hp-testi-loc"><i class="fa-solid fa-location-dot"></i> <?= e($t['city']) ?></div>
            <?php endif; ?>
          </div>
        </div>
        <div class="hp-testi-deco"></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p style="text-align:center;color:var(--text-muted);padding:40px 0;">Aucun avis pour le moment. Soyez la première à partager votre expérience !</p>
    <?php endif; ?>
  </div>
</section>

<section class="hp-newsletter" id="hpNewsletter">
  <div class="hp-newsletter-bg">
    <div class="hp-nl-orb hp-nl-orb--1"></div>
    <div class="hp-nl-orb hp-nl-orb--2"></div>
  </div>
  <div class="hp-newsletter-inner">
    <div class="hp-nl-icon" data-animate="fade-up"><i class="fa-solid fa-envelope-open-text"></i></div>
    <h2 class="hp-nl-title" data-animate="fade-up" data-delay="60">Restez dans la Boucle Beauté</h2>
    <p class="hp-nl-sub" data-animate="fade-up" data-delay="120">Inscrivez-vous pour recevoir des offres exclusives, des conseils beauté et les dernières nouveautés.</p>
    <form class="hp-nl-form" action="<?= APP_URL ?>/public/newsletter-subscribe.php" method="POST" data-animate="fade-up" data-delay="180">
      <div class="hp-nl-field">
        <i class="fa-solid fa-envelope"></i>
        <input type="email" name="email" placeholder="Votre adresse email" required autocomplete="email">
        <button type="submit"><span>S'abonner</span><i class="fa-solid fa-arrow-right"></i></button>
      </div>
      <p class="hp-nl-note"><i class="fa-solid fa-lock"></i> Aucun spam. Désabonnement en un clic.</p>
    </form>
    <div class="hp-nl-perks" data-animate="fade-up" data-delay="240">
      <span><i class="fa-solid fa-gift"></i> -10% sur votre 1ère commande</span>
      <span><i class="fa-solid fa-bell"></i> Accès aux ventes privées</span>
      <span><i class="fa-solid fa-star"></i> Conseils beauté exclusifs</span>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
(function(){
  const els=document.querySelectorAll('[data-animate]');
  if(!els.length)return;
  const io=new IntersectionObserver(entries=>{
    entries.forEach(e=>{
      if(e.isIntersecting){
        const el=e.target,delay=el.dataset.delay||0;
        setTimeout(()=>el.classList.add('hp-animated'),+delay);
        io.unobserve(el);
      }
    });
  },{threshold:0.12,rootMargin:'0px 0px -40px 0px'});
  els.forEach(el=>io.observe(el));
})();
(function(){
  const hero=document.getElementById('hpHero');
  if(!hero||window.matchMedia('(prefers-reduced-motion:reduce)').matches)return;
  const orbs=hero.querySelectorAll('.hp-hero-orb');
  document.addEventListener('mousemove',e=>{
    const x=(e.clientX/window.innerWidth-.5)*24,y=(e.clientY/window.innerHeight-.5)*24;
    orbs.forEach((orb,i)=>{const f=(i+1)*.4;orb.style.transform=`translate(${x*f}px,${y*f}px)`;});
  });
})();
(function(){
  const floats=document.querySelectorAll('.hp-hero-float');
  floats.forEach((f,i)=>{
    let t=i*Math.PI;
    const a=()=>{t+=.018;f.style.transform=`translateY(${Math.sin(t)*7}px)`;requestAnimationFrame(a);};
    requestAnimationFrame(a);
  });
})();
</script>
