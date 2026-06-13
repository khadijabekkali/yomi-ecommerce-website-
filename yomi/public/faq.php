<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';
session_start_secure();
$page_title = 'FAQ';
$active_nav = '';
include __DIR__ . '/../includes/header.php';

$faqs = [
  'Commandes & Livraison' => [
    ['Quels sont les délais de livraison ?', 'La livraison standard au Maroc prend 3 à 7 jours ouvrés après confirmation de commande. Pour la France et la Belgique, comptez 7 à 14 jours ouvrés.'],
    ['La livraison est-elle gratuite ?', 'Oui ! La livraison est offerte pour toute commande dépassant '.format_price(FREE_SHIP_MIN).'. En dessous de ce montant, des frais de livraison de 49 MAD s\'appliquent.'],
    ['Puis-je modifier ou annuler ma commande ?', 'Vous pouvez modifier ou annuler votre commande dans les 2 heures suivant sa validation en nous contactant par email ou téléphone.'],
    ['Comment suivre ma commande ?', 'Dès l\'expédition de votre commande, vous recevrez un email avec votre numéro de suivi. Vous pouvez aussi consulter l\'état de votre commande dans votre espace compte.'],
  ],
  'Produits' => [
    ['Vos produits sont-ils naturels ?', 'Oui, tous nos produits sont formulés avec des ingrédients naturels d\'origine éthique. Nous n\'utilisons pas de parabènes, sulfates agressifs ou colorants artificiels.'],
    ['Vos produits sont-ils testés sur les animaux ?', 'Absolument pas. Yomi est une marque 100% cruelty-free. Aucun de nos produits ou ingrédients n\'est testé sur les animaux.'],
    ['Les produits conviennent-ils aux peaux sensibles ?', 'La majorité de nos produits sont formulés pour convenir aux peaux sensibles. Consultez la fiche produit pour les informations détaillées, et testez toujours une petite zone avant utilisation complète.'],
    ['Quelle est la durée de conservation de vos produits ?', 'Nos produits ont une durée de conservation de 12 à 24 mois non ouverts. Après ouverture, reportez-vous au symbole PAO (Période après ouverture) indiqué sur l\'emballage.'],
  ],
  'Retours & Remboursements' => [
    ['Quelle est votre politique de retour ?', 'Vous disposez de 30 jours après réception pour retourner un produit non utilisé dans son emballage d\'origine. Les produits ouverts ne sont pas acceptés en retour pour des raisons d\'hygiène.'],
    ['Comment effectuer un retour ?', 'Contactez notre service client par email avec votre numéro de commande. Nous vous enverrons les instructions et une étiquette de retour prépayée.'],
    ['Quand serai-je remboursé(e) ?', 'Le remboursement est effectué sous 5 à 10 jours ouvrés après réception et vérification du colis retourné, via le même moyen de paiement utilisé lors de l\'achat.'],
  ],
  'Compte & Paiement' => [
    ['Comment créer un compte ?', 'Cliquez sur "Compte" dans le menu principal, puis "Inscription". Remplissez le formulaire avec vos informations. L\'inscription est gratuite et vous permet de suivre vos commandes.'],
    ['Quels moyens de paiement acceptez-vous ?', 'Nous acceptons le paiement à la livraison (espèces), le virement bancaire, et les cartes bancaires (Visa, Mastercard) via notre système sécurisé.'],
    ['Mes données sont-elles sécurisées ?', 'Absolument. Toutes vos données sont chiffrées via SSL et nous ne partageons jamais vos informations personnelles avec des tiers. Consultez notre politique de confidentialité pour en savoir plus.'],
  ],
];
?>
<style>
.faq-page{max-width:780px;margin:0 auto;padding:48px 24px;}
.faq-page h1{font-family:"Cormorant Garamond",serif;font-size:42px;font-weight:700;margin-bottom:8px;}
.faq-page>p{color:var(--text-mid);font-size:15px;margin-bottom:40px;}
.faq-section{margin-bottom:36px;}
.faq-section-title{font-family:"Cormorant Garamond",serif;font-size:22px;font-weight:700;
  color:var(--text-dark);margin-bottom:14px;display:flex;align-items:center;gap:10px;}
.faq-section-title::before{content:'';display:block;width:4px;height:22px;
  background:var(--crimson);border-radius:2px;}
.faq-item{border:1.5px solid var(--border-light);border-radius:14px;
  margin-bottom:10px;overflow:hidden;transition:border-color .2s;}
.faq-item:hover{border-color:var(--crimson);}
.faq-q{display:flex;justify-content:space-between;align-items:center;
  padding:16px 20px;cursor:pointer;font-size:15px;font-weight:500;
  color:var(--text-dark);background:#fff;gap:12px;user-select:none;}
.faq-q i{font-size:13px;color:var(--text-light);transition:transform .3s;flex-shrink:0;}
.faq-item.open .faq-q i{transform:rotate(180deg);color:var(--crimson);}
.faq-item.open .faq-q{color:var(--crimson);}
.faq-a{display:none;padding:0 20px 18px;font-size:14px;color:var(--text-mid);
  line-height:1.8;background:#fefdf9;border-top:1px solid var(--border-light);}
.faq-a p{padding-top:14px;}
.search-faq{display:flex;gap:0;border:1.5px solid var(--border-light);border-radius:12px;
  overflow:hidden;margin-bottom:36px;background:#fff;}
.search-faq input{flex:1;padding:13px 18px;border:none;font-family:"DM Sans",sans-serif;
  font-size:14px;outline:none;background:transparent;}
.search-faq button{padding:12px 20px;background:var(--crimson);border:none;
  color:#fff;cursor:pointer;font-size:15px;}
</style>

<main class="faq-page">
  <h1>Questions Fréquentes</h1>
  <p>Trouvez rapidement les réponses à vos questions. Vous ne trouvez pas ce que vous cherchez ? <a href="<?= APP_URL ?>/public/contact.php" style="color:var(--crimson);">Contactez-nous</a>.</p>

  <div class="search-faq">
    <input type="text" id="faqSearch" placeholder="Rechercher une question…" oninput="filterFaq(this.value)">
    <button><i class="fa-solid fa-magnifying-glass"></i></button>
  </div>

  <?php foreach ($faqs as $section => $items): ?>
  <div class="faq-section" data-section>
    <div class="faq-section-title"><?= e($section) ?></div>
    <?php foreach ($items as [$q, $a]): ?>
    <div class="faq-item" data-faq>
      <div class="faq-q" onclick="toggleFaq(this.parentElement)">
        <span><?= e($q) ?></span>
        <i class="fa-solid fa-chevron-down"></i>
      </div>
      <div class="faq-a"><p><?= e($a) ?></p></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>

  <div style="text-align:center;background:var(--cream);border-radius:20px;padding:36px;margin-top:48px;">
    <i class="fa-solid fa-headset" style="font-size:32px;color:var(--crimson);margin-bottom:12px;display:block;"></i>
    <h3 style="font-family:'Cormorant Garamond',serif;font-size:24px;font-weight:700;margin-bottom:8px;">Vous avez encore des questions ?</h3>
    <p style="color:var(--text-mid);margin-bottom:20px;">Notre équipe est disponible du lundi au vendredi, de 9h à 18h.</p>
    <a href="<?= APP_URL ?>/public/contact.php" style="padding:12px 28px;background:var(--crimson);color:#fff;border-radius:12px;text-decoration:none;font-family:'DM Sans',sans-serif;font-weight:500;">
      Nous contacter
    </a>
  </div>
</main>

<script>
function toggleFaq(item) {
  const isOpen = item.classList.contains('open');
  document.querySelectorAll('.faq-item.open').forEach(el => {
    el.classList.remove('open');
    el.querySelector('.faq-a').style.display = 'none';
  });
  if (!isOpen) {
    item.classList.add('open');
    item.querySelector('.faq-a').style.display = 'block';
  }
}
function filterFaq(q) {
  const term = q.toLowerCase().trim();
  document.querySelectorAll('[data-section]').forEach(section => {
    let anyVisible = false;
    section.querySelectorAll('[data-faq]').forEach(item => {
      const text = item.textContent.toLowerCase();
      const show = !term || text.includes(term);
      item.style.display = show ? '' : 'none';
      if (show) anyVisible = true;
    });
    section.style.display = anyVisible ? '' : 'none';
  });
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
