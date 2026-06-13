<?php
/* =============================================
   YOMI COSMETICS - SHARED FOOTER PARTIAL
   ============================================= */
?>
<footer class="professional-footer">
  <div class="footer-grid">

    <!-- Brand column -->
    <div class="footer-col footer-about">
      <a href="<?= APP_URL ?>/public/index.php" class="footer-logo-link" aria-label="Yomi Cosmetics — Accueil">
        <svg class="footer-logo-svg" viewBox="0 0 168 46" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
          <path d="M12 23 C9 15,3 10,1 3 C7 5,13 12,12 23Z" fill="#c8a96a" opacity=".9"/>
          <path d="M12 23 C6 19,1 20,0 15 C4 15,9 17,12 23Z" fill="#c8a96a" opacity=".55"/>
          <line x1="12" y1="23" x2="7" y2="5" stroke="#c8a96a" stroke-width=".8" opacity=".45"/>
          <text x="24" y="31" font-family="Cormorant Garamond,serif" font-size="27" font-weight="600" fill="#2d2a24" letter-spacing="4">YOMI</text>
          <path d="M156 23 C159 15,165 10,167 3 C161 5,155 12,156 23Z" fill="#c8a96a" opacity=".9"/>
          <path d="M156 23 C162 19,167 20,168 15 C164 15,159 17,156 23Z" fill="#c8a96a" opacity=".55"/>
          <line x1="156" y1="23" x2="161" y2="5" stroke="#c8a96a" stroke-width=".8" opacity=".45"/>
          <line x1="24" y1="38" x2="144" y2="38" stroke="#c8a96a" stroke-width=".5" opacity=".35"/>
          <text x="84" y="44" font-family="DM Sans,sans-serif" font-size="6.5" fill="#c8a96a" opacity=".75" text-anchor="middle" letter-spacing="5">COSMÉTIQUES</text>
        </svg>
      </a>
      <p data-key="footerAbout">Fabriqué avec les meilleurs ingrédients naturels, Yomi propose des cosmétiques purs et sans cruauté qui célèbrent votre beauté naturelle.</p>
      <div class="footer-social">
        <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
        <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
        <a href="#" aria-label="Pinterest"><i class="fa-brands fa-pinterest-p"></i></a>
        <a href="#" aria-label="Twitter"><i class="fa-brands fa-x-twitter"></i></a>
      </div>
    </div>

    <!-- Explore column -->
    <div class="footer-col">
      <h4 data-key="footerExplore">Explorer</h4>
      <ul class="footer-links">
        <li><a href="<?= APP_URL ?>/public/shop.php?filter=new"><span class="fl-dot"></span><span data-key="footerNewArrivals">Nouveautés</span></a></li>
        <li><a href="<?= APP_URL ?>/public/shop.php?filter=bestseller"><span class="fl-dot"></span><span data-key="footerBestsellers">Meilleures Ventes</span></a></li>
        <li><a href="<?= APP_URL ?>/public/about.php"><span class="fl-dot"></span><span data-key="footerIngredients">Ingrédients Naturels</span></a></li>
        <li><a href="<?= APP_URL ?>/public/shop.php?category=gift"><span class="fl-dot"></span><span data-key="footerGiftSets">Coffrets Cadeaux</span></a></li>
        <li><a href="#"><span class="fl-dot"></span><span data-key="footerBlog">Blog</span></a></li>
      </ul>
    </div>

    <!-- Support column -->
    <div class="footer-col">
      <h4 data-key="footerSupport">Support</h4>
      <ul class="footer-links">
        <li><a href="<?= APP_URL ?>/public/account.php"><span class="fl-dot"></span><span data-key="footerMyAccount">Mon Compte</span></a></li>
        <li><a href="<?= APP_URL ?>/public/shipping-returns.php"><span class="fl-dot"></span><span data-key="footerShipping">Livraison & Retours</span></a></li>
        <li><a href="<?= APP_URL ?>/public/faq.php"><span class="fl-dot"></span><span data-key="footerFAQs">FAQ</span></a></li>
        <li><a href="<?= APP_URL ?>/public/contact.php"><span class="fl-dot"></span><span data-key="footerContactUs">Contactez-Nous</span></a></li>
        <li><a href="<?= APP_URL ?>/public/privacy-policy.php"><span class="fl-dot"></span><span data-key="footerPrivacy">Politique de Confidentialité</span></a></li>
      </ul>
    </div>

    <!-- Contact + Newsletter column -->
    <div class="footer-col">
      <h4 data-key="footerGetInTouch">Contact</h4>
      <div class="footer-contact-item">
        <i class="fa-regular fa-map"></i>
        <span data-key="footerAddress">22 Beauty Lane, Casablanca, Maroc</span>
      </div>
      <div class="footer-contact-item">
        <i class="fa-regular fa-phone"></i>
        <span data-key="footerPhone">+212 5 22 45 67 89</span>
      </div>
      <div class="footer-contact-item">
        <i class="fa-regular fa-envelope"></i>
        <span data-key="footerEmail">hello@yomicosmetics.com</span>
      </div>

      <h4 style="margin-top:22px;" data-key="footerNewsletter">Newsletter</h4>
      <p style="font-size:13px;margin-bottom:4px;" data-key="footerNewsletterText">Inscrivez-vous pour des offres exclusives.</p>

      <!-- Newsletter form posts to newsletter-subscribe.php -->
      <form class="newsletter-form"
            action="<?= APP_URL ?>/public/newsletter-subscribe.php"
            method="POST">
        <?= csrf_field() ?>
        <input type="email" name="email"
               data-key-placeholder="newsletterPlaceholder"
               placeholder="Votre adresse email" required />
        <button type="submit" data-key="subscribe">S'abonner</button>
      </form>
    </div>

  </div><!-- /.footer-grid -->

  <div class="footer-bottom">
    <span data-key="footerCopyright">© <?= date('Y') ?> Yomi Cosmétiques · Tous droits réservés.</span>
    <div class="footer-bottom-links">
      <a href="<?= APP_URL ?>/public/shipping-returns.php" data-key="termsOfService">Conditions Générales</a>
      <a href="<?= APP_URL ?>/public/privacy-policy.php" data-key="privacy">Confidentialité</a>
      <a href="#" data-key="cookies">Cookies</a>
    </div>
    <div class="payment-icons">
      <i class="fa-brands fa-cc-visa"></i>
      <i class="fa-brands fa-cc-mastercard"></i>
      <i class="fa-brands fa-cc-amex"></i>
      <i class="fa-brands fa-cc-paypal"></i>
      <i class="fa-brands fa-apple-pay"></i>
    </div>
  </div>
</footer>

<!-- Main JS (original, preserved) -->
<script src="<?= APP_URL ?>/assets/js/main.js"></script>

<!-- PHP extras: flash auto-dismiss, cart AJAX, etc. -->
<script src="<?= APP_URL ?>/assets/js/php-extras.js"></script>

<?php if (isset($extra_scripts)) echo $extra_scripts; ?>
</body>
</html>
