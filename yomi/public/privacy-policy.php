<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';
session_start_secure();
$page_title = 'Politique de Confidentialité';
$active_nav = '';
include __DIR__ . '/../includes/header.php';
?>
<style>
.policy-page{max-width:820px;margin:0 auto;padding:48px 24px;}
.policy-page h1{font-family:"Cormorant Garamond",serif;font-size:42px;font-weight:700;margin-bottom:8px;}
.policy-section{margin:32px 0;}
.policy-section h2{font-family:"Cormorant Garamond",serif;font-size:24px;font-weight:700;
  margin-bottom:14px;padding-bottom:8px;border-bottom:2px solid var(--border-light);}
.policy-section p,.policy-section li{font-size:15px;color:var(--text-mid);line-height:1.8;margin-bottom:10px;}
.policy-section ul{padding-left:20px;}
</style>
<main class="policy-page">
  <h1>Politique de Confidentialité</h1>
  <p style="color:var(--text-mid);font-size:15px;">Dernière mise à jour : <?= date('d/m/Y') ?></p>

  <div class="policy-section">
    <h2>1. Collecte des Données</h2>
    <p>Yomi Cosmétiques collecte les données suivantes lorsque vous utilisez notre site :</p>
    <ul>
      <li>Informations d'identification (prénom, nom, email, téléphone)</li>
      <li>Adresse de livraison</li>
      <li>Données de navigation (cookies, adresse IP)</li>
      <li>Historique des commandes</li>
    </ul>
  </div>

  <div class="policy-section">
    <h2>2. Utilisation des Données</h2>
    <p>Vos données sont utilisées exclusivement pour :</p>
    <ul>
      <li>Traiter et livrer vos commandes</li>
      <li>Gérer votre compte client</li>
      <li>Vous envoyer des confirmations et mises à jour de commande</li>
      <li>Améliorer notre service client</li>
      <li>Vous envoyer notre newsletter (avec votre consentement)</li>
    </ul>
  </div>

  <div class="policy-section">
    <h2>3. Protection des Données</h2>
    <p>Toutes les données transmises sur notre site sont chiffrées via SSL/TLS. Vos mots de passe sont hashés avec bcrypt et ne sont jamais stockés en clair. Nous n'avons pas accès à vos informations de carte bancaire.</p>
  </div>

  <div class="policy-section">
    <h2>4. Partage des Données</h2>
    <p>Nous ne vendons, ne louons et ne partageons jamais vos données personnelles avec des tiers à des fins commerciales. Vos informations peuvent être partagées uniquement avec nos partenaires logistiques dans le strict cadre de la livraison de votre commande.</p>
  </div>

  <div class="policy-section">
    <h2>5. Vos Droits</h2>
    <p>Conformément à la loi, vous disposez des droits suivants :</p>
    <ul>
      <li><strong>Droit d'accès :</strong> consulter les données que nous détenons sur vous</li>
      <li><strong>Droit de rectification :</strong> corriger des données inexactes</li>
      <li><strong>Droit à l'effacement :</strong> demander la suppression de votre compte et données</li>
      <li><strong>Droit d'opposition :</strong> vous opposer à certains traitements</li>
    </ul>
    <p>Pour exercer ces droits, contactez-nous à <strong>privacy@yomicosmetics.com</strong>.</p>
  </div>

  <div class="policy-section">
    <h2>6. Cookies</h2>
    <p>Notre site utilise des cookies de session nécessaires au fonctionnement du panier et de l'authentification. Aucun cookie de tracking publicitaire tiers n'est utilisé.</p>
  </div>

  <div class="policy-section">
    <h2>7. Contact</h2>
    <p>Pour toute question relative à votre vie privée : <strong>privacy@yomicosmetics.com</strong><br>
    Yomi Cosmétiques, 22 Beauty Lane, Casablanca, Maroc.</p>
  </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
