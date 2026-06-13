<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

session_start_secure();

$errors = [];
$user   = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $first   = input('first_name');
    $last    = input('last_name');
    $email   = input('email');
    $phone   = input('phone');
    $subject = input('subject');
    $message = input('message');

    if (!$first)              $errors[] = 'Prénom requis.';
    if (!$last)               $errors[] = 'Nom requis.';
    if (!valid_email($email)) $errors[] = 'Email invalide.';
    if (strlen($message) < 10) $errors[] = 'Message trop court (minimum 10 caractères).';

    if (empty($errors)) {
        db_insert(
            'INSERT INTO contact_messages (first_name,last_name,email,phone,subject,message)
             VALUES (?,?,?,?,?,?)',
            [$first, $last, $email, $phone ?: null, $subject ?: null, $message]
        );
        flash_set('success', 'Votre message a bien été envoyé. Nous vous répondrons sous 24h.');
        redirect(APP_URL . '/public/contact.php');
    }
}

$page_title = 'Contact';
$active_nav = 'contact';
include __DIR__ . '/../includes/header.php';
?>
<style>
.contact-page{max-width:900px;margin:0 auto;padding:48px 24px;}
.contact-page h1{font-family:"Cormorant Garamond",serif;font-size:38px;font-weight:700;margin-bottom:8px;}
.contact-layout{display:grid;grid-template-columns:1fr 1.4fr;gap:40px;margin-top:36px;}
.contact-info h3{font-family:"Cormorant Garamond",serif;font-size:22px;font-weight:600;margin-bottom:16px;}
.contact-item{display:flex;align-items:flex-start;gap:14px;margin-bottom:20px;}
.contact-item-icon{width:42px;height:42px;border-radius:12px;background:var(--cream);
  display:flex;align-items:center;justify-content:center;font-size:16px;color:var(--crimson);flex-shrink:0;}
.contact-item-label{font-size:12px;text-transform:uppercase;letter-spacing:.07em;color:var(--text-light);margin-bottom:3px;}
.contact-item-value{font-size:14px;font-weight:500;color:var(--text-dark);}
.contact-form-card{background:#fff;border:1.5px solid var(--border-light);border-radius:20px;padding:28px;}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
.form-grid .full{grid-column:1/-1;}
.form-group{display:flex;flex-direction:column;gap:6px;}
.form-group label{font-size:13px;font-weight:500;color:var(--text-dark);}
.form-group input,.form-group select,.form-group textarea{
  padding:11px 14px;border:1.5px solid var(--border-light);border-radius:10px;
  font-family:"DM Sans",sans-serif;font-size:14px;background:#fefdf9;outline:none;transition:border-color .2s;}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--crimson);}
.form-group textarea{resize:vertical;min-height:120px;}
.btn-send{padding:13px 28px;background:var(--crimson);color:#fff;border:none;border-radius:12px;
  font-family:"DM Sans",sans-serif;font-size:15px;font-weight:500;cursor:pointer;transition:background .2s;
  display:inline-flex;align-items:center;gap:8px;}
.btn-send:hover{background:var(--crimson-dark);}
.error-list{background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:12px 16px;
  list-style:none;margin-bottom:16px;}
.error-list li{color:#b91c1c;font-size:13px;display:flex;align-items:center;gap:6px;}
@media(max-width:700px){.contact-layout{grid-template-columns:1fr;}.form-grid{grid-template-columns:1fr;}}
</style>

<main class="contact-page">
  <h1>Contactez-Nous</h1>
  <p style="color:var(--text-mid);font-size:15px;">Notre équipe est disponible du lundi au vendredi, de 9h à 18h.</p>

  <div class="contact-layout">
    <!-- Info -->
    <div class="contact-info">
      <h3>Parlons Beauté</h3>
      <div class="contact-item">
        <div class="contact-item-icon"><i class="fa-solid fa-location-dot"></i></div>
        <div><div class="contact-item-label">Adresse</div><div class="contact-item-value">22 Beauty Lane, Casablanca, Maroc</div></div>
      </div>
      <div class="contact-item">
        <div class="contact-item-icon"><i class="fa-solid fa-phone"></i></div>
        <div><div class="contact-item-label">Téléphone</div><div class="contact-item-value">+212 5 22 45 67 89</div></div>
      </div>
      <div class="contact-item">
        <div class="contact-item-icon"><i class="fa-regular fa-envelope"></i></div>
        <div><div class="contact-item-label">Email</div><div class="contact-item-value">hello@yomicosmetics.com</div></div>
      </div>
      <div class="contact-item">
        <div class="contact-item-icon"><i class="fa-solid fa-clock"></i></div>
        <div><div class="contact-item-label">Horaires</div><div class="contact-item-value">Lun–Ven : 9h–18h<br>Sam : 10h–14h</div></div>
      </div>
    </div>

    <!-- Form -->
    <div class="contact-form-card">
      <h3 style="font-family:'Cormorant Garamond',serif;font-size:20px;font-weight:600;margin-bottom:20px;">Envoyez-nous un message</h3>
      <?php if (!empty($errors)): ?>
      <ul class="error-list"><?php foreach ($errors as $err): ?>
        <li><i class="fa-solid fa-circle-exclamation"></i> <?= e($err) ?></li>
      <?php endforeach; ?></ul>
      <?php endif; ?>
      <form method="POST" action="">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="form-group">
            <label>Prénom *</label>
            <input type="text" name="first_name" value="<?= e($_POST['first_name']??$user['first_name']??'') ?>" required>
          </div>
          <div class="form-group">
            <label>Nom *</label>
            <input type="text" name="last_name"  value="<?= e($_POST['last_name']??$user['last_name']??'') ?>" required>
          </div>
          <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" value="<?= e($_POST['email']??$user['email']??'') ?>" required>
          </div>
          <div class="form-group">
            <label>Téléphone</label>
            <input type="tel" name="phone" value="<?= e($_POST['phone']??'') ?>">
          </div>
          <div class="form-group full">
            <label>Sujet</label>
            <select name="subject">
              <option value="">Sélectionner…</option>
              <option value="Commande" <?= ($_POST['subject']??'')==='Commande'?'selected':'' ?>>Ma commande</option>
              <option value="Produit"  <?= ($_POST['subject']??'')==='Produit'?'selected':'' ?>>Question produit</option>
              <option value="Retour"   <?= ($_POST['subject']??'')==='Retour'?'selected':'' ?>>Retour / Remboursement</option>
              <option value="Autre"    <?= ($_POST['subject']??'')==='Autre'?'selected':'' ?>>Autre</option>
            </select>
          </div>
          <div class="form-group full">
            <label>Message *</label>
            <textarea name="message" required><?= e($_POST['message']??'') ?></textarea>
          </div>
        </div>
        <button type="submit" class="btn-send">
          <i class="fa-solid fa-paper-plane"></i> Envoyer le message
        </button>
      </form>
    </div>
  </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
