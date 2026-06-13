<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';
session_start_secure();
$page_title = 'Livraison & Retours';
$active_nav = '';
include __DIR__ . '/../includes/header.php';
?>
<style>
.policy-page{max-width:820px;margin:0 auto;padding:48px 24px;}
.policy-page h1{font-family:"Cormorant Garamond",serif;font-size:42px;font-weight:700;margin-bottom:8px;}
.policy-section{margin:36px 0;}
.policy-section h2{font-family:"Cormorant Garamond",serif;font-size:26px;font-weight:700;
  margin-bottom:16px;padding-bottom:10px;border-bottom:2px solid var(--border-light);}
.policy-section p,.policy-section li{font-size:15px;color:var(--text-mid);line-height:1.8;margin-bottom:10px;}
.policy-section ul{padding-left:20px;}
.info-box{background:var(--cream);border-left:4px solid var(--crimson);border-radius:0 12px 12px 0;
  padding:16px 20px;margin:20px 0;}
.info-box p{margin:0;font-size:14px;}
.delivery-table{width:100%;border-collapse:collapse;margin:16px 0;}
.delivery-table th{background:var(--cream);padding:12px 16px;text-align:left;
  font-size:13px;font-weight:600;border-bottom:2px solid var(--border-light);}
.delivery-table td{padding:12px 16px;border-bottom:1px solid var(--border-light);font-size:14px;color:var(--text-mid);}
.delivery-table tr:last-child td{border-bottom:none;}
</style>
<main class="policy-page">
  <h1>Livraison & Retours</h1>
  <p style="color:var(--text-mid);font-size:15px;">Dernière mise à jour : <?= date('d/m/Y') ?></p>

  <div class="policy-section">
    <h2>Zones de Livraison</h2>
    <p>Nous livrons actuellement au Maroc, en France, en Belgique et au Canada. D'autres pays seront ajoutés prochainement.</p>
  </div>

  <div class="policy-section">
    <h2>Délais & Tarifs</h2>
    <table class="delivery-table">
      <thead><tr><th>Destination</th><th>Délai</th><th>Tarif</th></tr></thead>
      <tbody>
        <tr><td>Maroc (standard)</td><td>3–7 jours ouvrés</td><td>49 MAD (Gratuit dès <?= format_price(FREE_SHIP_MIN) ?>)</td></tr>
        <tr><td>Maroc (express)</td><td>1–2 jours ouvrés</td><td>99 MAD</td></tr>
        <tr><td>France / Belgique</td><td>7–14 jours ouvrés</td><td>150 MAD</td></tr>
        <tr><td>Canada</td><td>14–21 jours ouvrés</td><td>250 MAD</td></tr>
      </tbody>
    </table>
    <div class="info-box">
      <p><strong>🎉 Livraison gratuite</strong> pour toutes les commandes supérieures à <?= format_price(FREE_SHIP_MIN) ?> au Maroc.</p>
    </div>
  </div>

  <div class="policy-section">
    <h2>Politique de Retour</h2>
    <p>Votre satisfaction est notre priorité. Si vous n'êtes pas entièrement satisfait(e) de votre achat, vous disposez de <strong>30 jours</strong> après réception pour nous retourner le produit.</p>
    <h3 style="font-size:17px;font-weight:600;margin:16px 0 8px;">Conditions de retour :</h3>
    <ul>
      <li>Le produit doit être <strong>non utilisé</strong> et dans son <strong>emballage d'origine</strong>.</li>
      <li>Les produits ouverts ne sont pas acceptés pour des raisons d'hygiène, sauf en cas de défaut.</li>
      <li>Le bon de commande ou la preuve d'achat doit être joint au colis.</li>
      <li>Les frais de retour sont à la charge du client, sauf en cas de produit défectueux.</li>
    </ul>
  </div>

  <div class="policy-section">
    <h2>Procédure de Retour</h2>
    <ol style="padding-left:20px;">
      <li style="font-size:15px;color:var(--text-mid);margin-bottom:10px;line-height:1.8;">Contactez notre service client à <strong>retours@yomicosmetics.com</strong> avec votre numéro de commande et la raison du retour.</li>
      <li style="font-size:15px;color:var(--text-mid);margin-bottom:10px;line-height:1.8;">Notre équipe vous répondra sous 48h avec les instructions et l'adresse de retour.</li>
      <li style="font-size:15px;color:var(--text-mid);margin-bottom:10px;line-height:1.8;">Emballez soigneusement le produit et expédiez-le à l'adresse fournie.</li>
      <li style="font-size:15px;color:var(--text-mid);margin-bottom:10px;line-height:1.8;">Dès réception et vérification, le remboursement sera traité sous 5 à 10 jours ouvrés.</li>
    </ol>
  </div>

  <div class="policy-section">
    <h2>Remboursements</h2>
    <p>Le remboursement est effectué via le même moyen de paiement utilisé lors de l'achat. En cas de paiement à la livraison, un virement bancaire sera effectué.</p>
    <div class="info-box">
      <p><strong>⚠️ Note :</strong> Les frais de livraison initiaux ne sont pas remboursables, sauf en cas de produit défectueux ou d'erreur de notre part.</p>
    </div>
  </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
