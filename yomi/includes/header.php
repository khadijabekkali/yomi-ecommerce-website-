<?php
/* =============================================
   YOMI COSMETICS - SHARED HEADER PARTIAL
   ============================================= */
$active_nav = $active_nav ?? '';
$page_title = $page_title ?? 'Yomi Cosmetics';
$user       = current_user();
$cart_qty   = cart_count();

$t_fr = ["topbarLeft"=>"خدمة العملاء: 89 67 45 22 5 212+","topbarRight"=>"توصيل مجاني فوق 500 درهم · إرجاع خلال 30 يوم","home"=>"Accueil","shop"=>"Boutique","about"=>"À propos","contact"=>"Contact","account"=>"Mon Compte","cart"=>"Panier","searchPlaceholder"=>"Rechercher un produit…","addedText"=>"✓ Ajouté au panier !","subscribeAlert"=>"Merci pour votre abonnement !","footerAbout"=>"Fabriqué avec les meilleurs ingrédients naturels, Yomi propose des cosmétiques purs et sans cruauté.","footerExplore"=>"Explorer","footerNewArrivals"=>"Nouveautés","footerBestsellers"=>"Meilleures Ventes","footerIngredients"=>"Ingrédients Naturels","footerGiftSets"=>"Coffrets Cadeaux","footerBlog"=>"Blog","footerSupport"=>"Support","footerMyAccount"=>"Mon Compte","footerShipping"=>"Livraison & Retours","footerFAQs"=>"FAQ","footerContactUs"=>"Contactez-Nous","footerPrivacy"=>"Politique de Confidentialité","footerGetInTouch"=>"Contact","footerAddress"=>"22 Beauty Lane, Casablanca, Maroc","footerPhone"=>"+212 5 22 45 67 89","footerEmail"=>"hello@yomicosmetics.com","footerNewsletter"=>"Newsletter","footerNewsletterText"=>"Inscrivez-vous pour des offres exclusives.","newsletterPlaceholder"=>"Votre adresse email","subscribe"=>"S'abonner","footerCopyright"=>"© 2026 Yomi Cosmétiques · Tous droits réservés.","termsOfService"=>"Conditions Générales","privacy"=>"Confidentialité","cookies"=>"Cookies"];
$t_en = ["topbarLeft"=>"Customer Care: +212 5 22 45 67 89","topbarRight"=>"Free Shipping over 500 MAD · 30-Day Returns","home"=>"Home","shop"=>"Shop","about"=>"About","contact"=>"Contact","account"=>"My Account","cart"=>"Cart","searchPlaceholder"=>"Search a product…","addedText"=>"✓ Added to cart!","subscribeAlert"=>"Thank you for subscribing!","footerAbout"=>"Crafted with nature's finest ingredients, Yomi delivers pure, cruelty-free cosmetics.","footerExplore"=>"Explore","footerNewArrivals"=>"New Arrivals","footerBestsellers"=>"Bestsellers","footerIngredients"=>"Natural Ingredients","footerGiftSets"=>"Gift Sets","footerBlog"=>"Blog","footerSupport"=>"Support","footerMyAccount"=>"My Account","footerShipping"=>"Shipping & Returns","footerFAQs"=>"FAQs","footerContactUs"=>"Contact Us","footerPrivacy"=>"Privacy Policy","footerGetInTouch"=>"Get In Touch","footerAddress"=>"22 Beauty Lane, Casablanca, Morocco","footerPhone"=>"+212 5 22 45 67 89","footerEmail"=>"hello@yomicosmetics.com","footerNewsletter"=>"Newsletter","footerNewsletterText"=>"Subscribe for exclusive offers.","newsletterPlaceholder"=>"Your email address","subscribe"=>"Subscribe","footerCopyright"=>"© 2026 Yomi Cosmetics · All rights reserved.","termsOfService"=>"Terms of Service","privacy"=>"Privacy","cookies"=>"Cookies"];
$t_ar = ["topbarLeft"=>"خدمة العملاء: 89 67 45 22 5 212+","topbarRight"=>"توصيل مجاني فوق 500 درهم · إرجاع خلال 30 يوم","home"=>"الرئيسية","shop"=>"المتجر","about"=>"من نحن","contact"=>"اتصل بنا","account"=>"حسابي","cart"=>"السلة","searchPlaceholder"=>"ابحث عن منتج…","addedText"=>"✓ تمت الإضافة!","subscribeAlert"=>"شكراً لاشتراكك!","footerAbout"=>"مصنوعة من أرقى المكونات الطبيعية، تقدم يومي مستحضرات تجميل نقية وخالية من القسوة.","footerExplore"=>"استكشف","footerNewArrivals"=>"وصل حديثاً","footerBestsellers"=>"الأكثر مبيعاً","footerIngredients"=>"مكونات طبيعية","footerGiftSets"=>"مجموعات هدايا","footerBlog"=>"المدونة","footerSupport"=>"الدعم","footerMyAccount"=>"حسابي","footerShipping"=>"الشحن والإرجاع","footerFAQs"=>"الأسئلة الشائعة","footerContactUs"=>"اتصل بنا","footerPrivacy"=>"سياسة الخصوصية","footerGetInTouch"=>"تواصل معنا","footerAddress"=>"22 بيوتي لين، الدار البيضاء، المغرب","footerPhone"=>"89 67 45 22 5 212+","footerEmail"=>"hello@yomicosmetics.com","footerNewsletter"=>"النشرة البريدية","footerNewsletterText"=>"اشترك للحصول على عروض حصرية.","newsletterPlaceholder"=>"بريدك الإلكتروني","subscribe"=>"اشتراك","footerCopyright"=>"© 2026 يومي لمستحضرات التجميل · جميع الحقوق محفوظة.","termsOfService"=>"شروط الخدمة","privacy"=>"الخصوصية","cookies"=>"ملفات تعريف الارتباط"];
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr" id="htmlRoot">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0,viewport-fit=cover"/>
  <meta name="description" content="<?= e($meta_desc ?? 'Yomi Cosmétiques – Produits de beauté naturels, purs et sans cruauté.') ?>"/>
  <meta name="app-url" content="<?= APP_URL ?>">
  <title><?= e($page_title) ?> · Yomi Cosmetics</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;0,700;1,400;1,600&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&family=Noto+Naskh+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/styles.css"/>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/php-extras.css"/>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/navbar.css"/>
  <?php if (isset($extra_head)) echo $extra_head; ?>
</head>
<body>

<div id="lang-data" style="display:none;"
  data-fr='<?= json_encode($t_fr, JSON_UNESCAPED_UNICODE) ?>'
  data-en='<?= json_encode($t_en, JSON_UNESCAPED_UNICODE) ?>'
  data-ar='<?= json_encode($t_ar, JSON_UNESCAPED_UNICODE) ?>'
></div>

<?php $flashes = flash_get(); ?>
<?php if (!empty($flashes)): ?>
<div class="flash-container" id="flashContainer">
  <?php foreach ($flashes as $f): ?>
  <div class="flash flash--<?= e($f['type']) ?>">
    <i class="fa-solid <?= $f['type']==='success'?'fa-circle-check':($f['type']==='error'?'fa-circle-xmark':'fa-circle-info') ?>"></i>
    <?= e($f['message']) ?>
    <button class="flash-close" onclick="this.parentElement.remove()" aria-label="Fermer">&times;</button>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ══ TOPBAR ══════════════════════════════════ -->
<div class="y-topbar" id="yTopbar">
  <div class="y-topbar-inner">
    <span class="y-topbar-left" id="topbarLeft">
      <i class="fa-solid fa-headset"></i>
      خدمة العملاء: 89 67 45 22 5 212+
    </span>
    <span class="y-topbar-sep"></span>
    <span class="y-topbar-right" id="topbarRight">
      <i class="fa-solid fa-truck"></i>
      توصيل مجاني فوق 500 درهم &nbsp;·&nbsp; إرجاع خلال 30 يوم
    </span>
  </div>
</div>

<!-- ══ HEADER ══════════════════════════════════ -->
<header class="y-header" id="yHeader">
  <div class="y-header-inner">

    <!-- LEFT: Hamburger (mobile only) -->
    <button class="y-hamburger" id="hamburgerBtn" aria-label="Ouvrir le menu" aria-expanded="false">
      <span class="hb-bar"></span>
      <span class="hb-bar"></span>
      <span class="hb-bar"></span>
    </button>

    <!-- CENTER: Logo -->
    <a href="<?= APP_URL ?>/public/index.php" class="y-logo" aria-label="Yomi Cosmetics">
      <svg class="y-logo-svg" viewBox="0 0 168 46" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M12 23 C9 15,3 10,1 3 C7 5,13 12,12 23Z" fill="#c8a96a" opacity=".9"/>
        <path d="M12 23 C6 19,1 20,0 15 C4 15,9 17,12 23Z" fill="#c8a96a" opacity=".55"/>
        <line x1="12" y1="23" x2="7" y2="5" stroke="#c8a96a" stroke-width=".8" opacity=".45"/>
        <text x="24" y="31" font-family="Cormorant Garamond,serif" font-size="27" font-weight="600" fill="#ffffff" letter-spacing="4">YOMI</text>
        <path d="M156 23 C159 15,165 10,167 3 C161 5,155 12,156 23Z" fill="#c8a96a" opacity=".9"/>
        <path d="M156 23 C162 19,167 20,168 15 C164 15,159 17,156 23Z" fill="#c8a96a" opacity=".55"/>
        <line x1="156" y1="23" x2="161" y2="5" stroke="#c8a96a" stroke-width=".8" opacity=".45"/>
        <line x1="24" y1="38" x2="144" y2="38" stroke="#c8a96a" stroke-width=".5" opacity=".35"/>
        <text x="84" y="44" font-family="DM Sans,sans-serif" font-size="6.5" fill="#c8a96a" opacity=".75" text-anchor="middle" letter-spacing="5">COSMÉTIQUES</text>
      </svg>
    </a>

    <!-- CENTER: Search (desktop only) -->
    <div class="y-search" id="ySearch">
      <form action="<?= APP_URL ?>/public/shop.php" method="GET" role="search">
        <div class="y-search-inner">
          <i class="fa-solid fa-magnifying-glass y-si"></i>
          <input type="search" name="q"
                 value="<?= e($_GET['q'] ?? '') ?>"
                 placeholder="Rechercher un produit…"
                 data-key-placeholder="searchPlaceholder"
                 autocomplete="off" spellcheck="false"
                 aria-label="Rechercher"/>
          <button type="submit" class="y-search-btn" aria-label="Rechercher">
            <i class="fa-solid fa-arrow-right"></i>
          </button>
        </div>
      </form>
    </div>

    <!-- RIGHT: Icons -->
    <div class="y-icons">
      <!-- Account icon only (no label) -->
      <a href="<?= APP_URL ?>/public/<?= is_logged_in()?'account.php':'auth.php' ?>"
         class="y-icon-btn <?= $active_nav==='account'?'is-active':'' ?>"
         aria-label="<?= is_logged_in()?e($user['first_name']):'Mon compte' ?>">
        <?php if (is_logged_in()): ?>
          <span class="y-av"><?= strtoupper(substr(e($user['first_name']),0,1)) ?></span>
        <?php else: ?>
          <i class="fa-regular fa-user"></i>
        <?php endif; ?>
      </a>

      <!-- Cart icon -->
      <a href="<?= APP_URL ?>/public/cart.php"
         class="y-icon-btn <?= $active_nav==='cart'?'is-active':'' ?>"
         aria-label="Panier">
        <i class="fa-solid fa-bag-shopping"></i>
        <span class="y-badge <?= $cart_qty>0?'visible':'' ?>" id="cartCount"><?= $cart_qty ?></span>
      </a>

      <?php if (is_admin()): ?>
      <a href="<?= APP_URL ?>/admin/index.php" class="y-icon-btn y-admin-icon" aria-label="Administration">
        <i class="fa-solid fa-screwdriver-wrench"></i>
      </a>
      <?php endif; ?>
    </div>

  </div><!-- /.y-header-inner -->
</header>

<!-- ══ DESKTOP NAV BAR ════════════════════════ -->
<nav class="y-nav" id="desktopNav" aria-label="Navigation principale">
  <div class="y-nav-inner">

    <!-- Language switcher — BEFORE nav links -->
    <div class="y-lang-desktop y-lang-first" id="yLangDesktop">
      <button class="y-lang-btn" id="langBtn" aria-haspopup="listbox" aria-expanded="false">
        <span id="langFlag">🇫🇷</span>
        <span id="langCode">FR</span>
        <i class="fa-solid fa-chevron-down y-lc"></i>
      </button>
      <div class="y-lang-drop" id="langDropdown" role="listbox">
        <button class="y-lo active" data-lang="fr" role="option" aria-selected="true">
          <span>🇫🇷</span><span>Français</span><i class="fa-solid fa-check"></i>
        </button>
        <button class="y-lo" data-lang="en" role="option" aria-selected="false">
          <span>🇬🇧</span><span>English</span><i class="fa-solid fa-check"></i>
        </button>
        <button class="y-lo" data-lang="ar" role="option" aria-selected="false">
          <span>🇲🇦</span><span>العربية</span><i class="fa-solid fa-check"></i>
        </button>
      </div>
    </div>

    <div class="y-nav-sep"></div>

    <a href="<?= APP_URL ?>/public/index.php"   class="y-nl <?= $active_nav==='home'?'active':'' ?>"    data-key="home">Accueil</a>
    <a href="<?= APP_URL ?>/public/shop.php"    class="y-nl <?= $active_nav==='shop'?'active':'' ?>"    data-key="shop">Boutique</a>
    <a href="<?= APP_URL ?>/public/about.php"   class="y-nl <?= $active_nav==='about'?'active':'' ?>"   data-key="about">À propos</a>
    <a href="<?= APP_URL ?>/public/contact.php" class="y-nl <?= $active_nav==='contact'?'active':'' ?>" data-key="contact">Contact</a>
  </div>
</nav>

<!-- ══ MOBILE DRAWER ══════════════════════════ -->
<div class="y-drawer-overlay" id="drawerOverlay"></div>
<nav class="y-drawer" id="mainNav" aria-label="Menu mobile" aria-hidden="true">

  <!-- Drawer header -->
  <div class="y-drawer-head">
    <svg class="y-drawer-logo" viewBox="0 0 168 46" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M12 23 C9 15,3 10,1 3 C7 5,13 12,12 23Z" fill="#c8a96a" opacity=".9"/>
      <path d="M12 23 C6 19,1 20,0 15 C4 15,9 17,12 23Z" fill="#c8a96a" opacity=".55"/>
      <text x="24" y="31" font-family="Cormorant Garamond,serif" font-size="27" font-weight="600" fill="#ffffff" letter-spacing="4">YOMI</text>
      <path d="M156 23 C159 15,165 10,167 3 C161 5,155 12,156 23Z" fill="#c8a96a" opacity=".9"/>
      <line x1="24" y1="38" x2="144" y2="38" stroke="#c8a96a" stroke-width=".5" opacity=".35"/>
      <text x="84" y="44" font-family="DM Sans,sans-serif" font-size="6.5" fill="#c8a96a" opacity=".75" text-anchor="middle" letter-spacing="5">COSMÉTIQUES</text>
    </svg>
    <button class="y-drawer-close" id="drawerClose" aria-label="Fermer le menu">
      <i class="fa-solid fa-xmark"></i>
    </button>
  </div>

  <!-- Nav links -->
  <div class="y-drawer-links">
    <a href="<?= APP_URL ?>/public/index.php"   class="y-dl <?= $active_nav==='home'?'active':'' ?>"    data-key="home"><i class="fa-solid fa-house"></i>Accueil</a>
    <a href="<?= APP_URL ?>/public/shop.php"    class="y-dl <?= $active_nav==='shop'?'active':'' ?>"    data-key="shop"><i class="fa-solid fa-bag-shopping"></i>Boutique</a>
    <a href="<?= APP_URL ?>/public/about.php"   class="y-dl <?= $active_nav==='about'?'active':'' ?>"   data-key="about"><i class="fa-solid fa-leaf"></i>À propos</a>
    <a href="<?= APP_URL ?>/public/contact.php" class="y-dl <?= $active_nav==='contact'?'active':'' ?>" data-key="contact"><i class="fa-solid fa-envelope"></i>Contact</a>
    <a href="<?= APP_URL ?>/public/<?= is_logged_in()?'account.php':'auth.php' ?>"
       class="y-dl <?= $active_nav==='account'?'active':'' ?>" data-key="account">
      <i class="fa-regular fa-user"></i><?= is_logged_in()?e($user['first_name']):'Mon Compte' ?>
    </a>
    <a href="<?= APP_URL ?>/public/cart.php" class="y-dl <?= $active_nav==='cart'?'active':'' ?>" data-key="cart">
      <i class="fa-solid fa-bag-shopping"></i>Panier
      <?php if ($cart_qty > 0): ?><span class="y-drawer-badge"><?= $cart_qty ?></span><?php endif; ?>
    </a>
  </div>

  <!-- Language inside drawer -->
  <div class="y-drawer-lang">
    <div class="y-drawer-lang-title">Langue · Language · اللغة</div>
    <div class="y-drawer-lang-opts">
      <button class="y-dlo active" data-lang="fr"><span>🇫🇷</span>Français</button>
      <button class="y-dlo" data-lang="en"><span>🇬🇧</span>English</button>
      <button class="y-dlo" data-lang="ar"><span>🇲🇦</span>العربية</button>
    </div>
  </div>

  <?php if (is_admin()): ?>
  <div style="padding:0 20px 16px;">
    <a href="<?= APP_URL ?>/admin/index.php" class="y-dl" style="border-top:1px solid rgba(200,169,106,.1);margin-top:4px;color:var(--nav-accent);">
      <i class="fa-solid fa-screwdriver-wrench"></i>Administration
    </a>
  </div>
  <?php endif; ?>

</nav>
