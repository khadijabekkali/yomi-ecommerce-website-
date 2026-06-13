<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

session_start_secure();
require_login(APP_URL . '/public/auth.php');

$user    = current_user();
$tab     = input('tab', 'get') ?: 'overview';
$errors  = [];
$success = '';

// ── Handle profile update ───────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = input('action');

    if ($action === 'update_profile') {
        $first = input('first_name');
        $last  = input('last_name');
        $phone = input('phone');
        if (!$first || !$last) { $errors[] = 'Prénom et nom requis.'; }
        else {
            db_execute('UPDATE users SET first_name=?,last_name=?,phone=? WHERE id=?',
                [$first, $last, $phone, $user['id']]);
            $_SESSION['user_first_name'] = $first;
            $_SESSION['user_last_name']  = $last;
            flash_set('success', 'Profil mis à jour.');
            redirect(APP_URL . '/public/account.php?tab=profile');
        }
    }

    if ($action === 'change_password') {
        $current = input('current_password');
        $new     = input('new_password');
        $confirm = input('confirm_password');
        $dbuser  = db_fetch_one('SELECT password_hash FROM users WHERE id=? LIMIT 1', [$user['id']]);
        if (!password_verify($current, $dbuser['password_hash'])) {
            $errors[] = 'Mot de passe actuel incorrect.';
        } elseif (strlen($new) < 8) {
            $errors[] = 'Nouveau mot de passe trop court (minimum 8 caractères).';
        } elseif ($new !== $confirm) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        } else {
            db_execute('UPDATE users SET password_hash=? WHERE id=?',
                [password_hash($new, HASH_ALGO, ['cost'=>HASH_COST]), $user['id']]);
            flash_set('success', 'Mot de passe modifié.');
            redirect(APP_URL . '/public/account.php?tab=profile');
        }
        $tab = 'profile';
    }
}

// ── Fetch data per tab ─────────────────────────
$orders    = [];
$addresses = [];
$profile   = db_fetch_one('SELECT * FROM users WHERE id=? LIMIT 1', [$user['id']]);

if ($tab === 'orders' || $tab === 'overview') {
    $orders = db_fetch_all(
        'SELECT o.*, COUNT(oi.id) AS item_count
         FROM orders o LEFT JOIN order_items oi ON oi.order_id=o.id
         WHERE o.user_id=? GROUP BY o.id ORDER BY o.created_at DESC LIMIT 20',
        [$user['id']]
    );
}
if ($tab === 'addresses') {
    $addresses = db_fetch_all('SELECT * FROM addresses WHERE user_id=? ORDER BY is_default DESC', [$user['id']]);
}

$status_labels = [
    'pending'    => ['label'=>'En attente',  'color'=>'#854d0e','bg'=>'#fef9c3'],
    'processing' => ['label'=>'En cours',    'color'=>'#1d4ed8','bg'=>'#dbeafe'],
    'shipped'    => ['label'=>'Expédiée',    'color'=>'#0f766e','bg'=>'#ccfbf1'],
    'delivered'  => ['label'=>'Livrée',      'color'=>'#15803d','bg'=>'#dcfce7'],
    'cancelled'  => ['label'=>'Annulée',     'color'=>'#b91c1c','bg'=>'#fee2e2'],
    'refunded'   => ['label'=>'Remboursée',  'color'=>'#7c3aed','bg'=>'#ede9fe'],
];

$page_title = 'Mon Compte';
$active_nav = 'account';
include __DIR__ . '/../includes/header.php';
?>
<style>
.account-page{max-width:1050px;margin:0 auto;padding:32px 24px;}
.account-page h1{font-family:"Cormorant Garamond",serif;font-size:34px;font-weight:700;margin-bottom:28px;}
.account-layout{display:grid;grid-template-columns:220px 1fr;gap:28px;align-items:start;}

/* Sidebar nav */
.account-nav{background:#fff;border:1.5px solid var(--border-light);border-radius:20px;
  padding:20px;position:sticky;top:90px;}
.account-nav-header{display:flex;align-items:center;gap:12px;padding-bottom:16px;
  border-bottom:1px solid var(--border-light);margin-bottom:16px;}
.account-avatar{width:46px;height:46px;border-radius:50%;background:var(--crimson);
  color:#fff;display:flex;align-items:center;justify-content:center;
  font-size:18px;font-weight:600;flex-shrink:0;}
.account-nav-name{font-size:14px;font-weight:600;color:var(--text-dark);}
.account-nav-email{font-size:12px;color:var(--text-light);}
.nav-link{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;
  font-size:14px;color:var(--text-mid);text-decoration:none;transition:all .2s;margin-bottom:2px;}
.nav-link:hover,.nav-link.active{background:var(--cream);color:var(--crimson);font-weight:500;}
.nav-link i{font-size:14px;width:18px;text-align:center;}
.nav-divider{height:1px;background:var(--border-light);margin:10px 0;}
.nav-link.logout{color:#b91c1c;}
.nav-link.logout:hover{background:#fef2f2;}

/* Content area */
.account-content{min-width:0;}
.account-card{background:#fff;border:1.5px solid var(--border-light);border-radius:20px;
  padding:24px;margin-bottom:20px;}
.account-card h2{font-family:"Cormorant Garamond",serif;font-size:22px;font-weight:600;
  margin-bottom:20px;display:flex;align-items:center;gap:10px;}
.account-card h2 i{color:var(--crimson);font-size:16px;}

/* Overview stats */
.stat-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:24px;}
.stat-box{background:var(--cream);border-radius:14px;padding:18px;text-align:center;}
.stat-box .stat-num{font-family:"Cormorant Garamond",serif;font-size:30px;font-weight:700;color:var(--crimson);}
.stat-box .stat-label{font-size:12px;color:var(--text-light);margin-top:2px;}

/* Orders table */
.orders-table{width:100%;border-collapse:collapse;}
.orders-table th{font-size:12px;letter-spacing:.07em;text-transform:uppercase;
  color:var(--text-light);font-weight:500;padding:0 0 10px;border-bottom:2px solid var(--border-light);text-align:left;}
.orders-table td{padding:14px 0;border-bottom:1px solid var(--border-light);font-size:14px;vertical-align:middle;}
.orders-table tr:last-child td{border-bottom:none;}
.status-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:500;}
.view-order-btn{padding:6px 14px;background:none;border:1.5px solid var(--border-light);
  border-radius:8px;font-size:12px;font-weight:500;cursor:pointer;color:var(--text-mid);
  text-decoration:none;transition:all .2s;}
.view-order-btn:hover{border-color:var(--crimson);color:var(--crimson);}

/* Profile form */
.profile-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.profile-grid .full{grid-column:1/-1;}
.form-group{display:flex;flex-direction:column;gap:6px;margin-bottom:0;}
.form-group label{font-size:13px;font-weight:500;color:var(--text-dark);}
.form-group input{padding:11px 14px;border:1.5px solid var(--border-light);border-radius:10px;
  font-family:"DM Sans",sans-serif;font-size:14px;color:var(--text-dark);
  background:#fefdf9;transition:border-color .2s;outline:none;}
.form-group input:focus{border-color:var(--crimson);}
.btn-save{padding:12px 28px;background:var(--crimson);color:#fff;border:none;border-radius:10px;
  font-family:"DM Sans",sans-serif;font-size:14px;font-weight:500;cursor:pointer;
  transition:background .2s;margin-top:8px;}
.btn-save:hover{background:var(--crimson-dark);}

/* Address cards */
.address-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:16px;}
.address-card{border:1.5px solid var(--border-light);border-radius:14px;padding:18px;position:relative;}
.address-card.default-addr{border-color:var(--crimson);background:#fef9f5;}
.default-badge{position:absolute;top:12px;right:12px;background:var(--crimson);color:#fff;
  font-size:11px;font-weight:600;padding:2px 8px;border-radius:20px;}
.address-name{font-weight:600;font-size:15px;margin-bottom:6px;}
.address-lines{font-size:13px;color:var(--text-mid);line-height:1.7;}
.error-list{background:#fef2f2;border:1px solid #fecaca;border-radius:12px;
  padding:12px 16px;margin-bottom:18px;list-style:none;}
.error-list li{color:#b91c1c;font-size:13px;display:flex;align-items:center;gap:6px;}

@media(max-width:768px){
  .account-layout{grid-template-columns:1fr;}
  .account-nav{position:static;}
  .stat-grid{grid-template-columns:repeat(3,1fr);}
  .profile-grid,.address-grid{grid-template-columns:1fr;}
}
@media(max-width:480px){.stat-grid{grid-template-columns:1fr 1fr;}}
</style>

<main class="account-page">
  <h1>Mon Compte</h1>
  <div class="account-layout">

    <!-- ── SIDEBAR ─── -->
    <nav class="account-nav">
      <div class="account-nav-header">
        <div class="account-avatar"><?= strtoupper(substr($user['first_name'],0,1)) ?></div>
        <div>
          <div class="account-nav-name"><?= e($user['first_name'].' '.$user['last_name']) ?></div>
          <div class="account-nav-email"><?= e($user['email']) ?></div>
        </div>
      </div>
      <a class="nav-link <?= $tab==='overview'  ?'active':'' ?>" href="?tab=overview">
        <i class="fa-solid fa-gauge"></i> Tableau de bord</a>
      <a class="nav-link <?= $tab==='orders'    ?'active':'' ?>" href="?tab=orders">
        <i class="fa-solid fa-bag-shopping"></i> Mes commandes</a>
      <a class="nav-link <?= $tab==='addresses' ?'active':'' ?>" href="?tab=addresses">
        <i class="fa-solid fa-location-dot"></i> Mes adresses</a>
      <a class="nav-link <?= $tab==='profile'   ?'active':'' ?>" href="?tab=profile">
        <i class="fa-solid fa-user-pen"></i> Mon profil</a>
      <div class="nav-divider"></div>
      <?php if (is_admin()): ?>
      <a class="nav-link" href="<?= APP_URL ?>/admin/index.php">
        <i class="fa-solid fa-screwdriver-wrench"></i> Administration</a>
      <?php endif; ?>
      <form method="POST" action="<?= APP_URL ?>/public/logout.php">
        <?= csrf_field() ?>
        <button type="submit" class="nav-link logout" style="width:100%;border:none;background:none;cursor:pointer;text-align:left;">
          <i class="fa-solid fa-right-from-bracket"></i> Déconnexion</button>
      </form>
    </nav>

    <!-- ── CONTENT ─── -->
    <div class="account-content">
      <?php if (!empty($errors)): ?>
      <ul class="error-list">
        <?php foreach ($errors as $e_msg): ?>
        <li><i class="fa-solid fa-circle-exclamation"></i> <?= e($e_msg) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>

      <?php /* ═══ OVERVIEW ═══ */ if ($tab === 'overview'): ?>
      <div class="account-card">
        <h2><i class="fa-solid fa-gauge"></i> Tableau de bord</h2>
        <div class="stat-grid">
          <div class="stat-box">
            <div class="stat-num"><?= count($orders) ?></div>
            <div class="stat-label">Commandes</div>
          </div>
          <div class="stat-box">
            <div class="stat-num"><?= format_price(array_sum(array_column($orders,'total'))) ?></div>
            <div class="stat-label">Total dépensé</div>
          </div>
          <div class="stat-box">
            <div class="stat-num"><?= count(array_filter($orders, fn($o)=>$o['status']==='delivered')) ?></div>
            <div class="stat-label">Livrées</div>
          </div>
        </div>
        <?php if (!empty($orders)): ?>
        <h3 style="font-size:15px;font-weight:600;margin-bottom:14px;">Dernières commandes</h3>
        <?php foreach (array_slice($orders,0,3) as $o):
          $sl = $status_labels[$o['status']] ?? ['label'=>$o['status'],'color'=>'#333','bg'=>'#eee'];
        ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--border-light);">
          <div>
            <div style="font-weight:600;font-size:14px;"><?= e($o['order_number']) ?></div>
            <div style="font-size:12px;color:var(--text-light);"><?= date('d/m/Y',strtotime($o['created_at'])) ?> · <?= $o['item_count'] ?> article(s)</div>
          </div>
          <div style="display:flex;align-items:center;gap:12px;">
            <span class="status-pill" style="color:<?= $sl['color'] ?>;background:<?= $sl['bg'] ?>;"><?= $sl['label'] ?></span>
            <span style="font-weight:600;font-size:14px;"><?= format_price($o['total']) ?></span>
          </div>
        </div>
        <?php endforeach; ?>
        <a href="?tab=orders" style="display:inline-block;margin-top:14px;font-size:13px;color:var(--crimson);text-decoration:none;">
          Voir toutes mes commandes <i class="fa-solid fa-arrow-right"></i></a>
        <?php else: ?>
        <p style="color:var(--text-mid);font-size:14px;">Vous n'avez pas encore passé de commande.
          <a href="<?= APP_URL ?>/public/shop.php" style="color:var(--crimson);">Découvrir la boutique →</a></p>
        <?php endif; ?>
      </div>

      <?php /* ═══ ORDERS ═══ */ elseif ($tab === 'orders'): ?>
      <div class="account-card">
        <h2><i class="fa-solid fa-bag-shopping"></i> Mes Commandes</h2>
        <?php if (empty($orders)): ?>
        <p style="color:var(--text-mid);font-size:14px;text-align:center;padding:30px;">Aucune commande pour le moment.</p>
        <?php else: ?>
        <div style="overflow-x:auto;">
          <table class="orders-table">
            <thead><tr>
              <th>N° Commande</th><th>Date</th><th>Articles</th><th>Total</th><th>Statut</th><th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($orders as $o):
              $sl = $status_labels[$o['status']] ?? ['label'=>$o['status'],'color'=>'#333','bg'=>'#eee'];
            ?>
            <tr>
              <td style="font-weight:600;"><?= e($o['order_number']) ?></td>
              <td style="color:var(--text-mid);"><?= date('d/m/Y',strtotime($o['created_at'])) ?></td>
              <td style="color:var(--text-mid);"><?= $o['item_count'] ?> article<?= $o['item_count']>1?'s':'' ?></td>
              <td style="font-weight:600;"><?= format_price($o['total']) ?></td>
              <td><span class="status-pill" style="color:<?= $sl['color'] ?>;background:<?= $sl['bg'] ?>;"><?= $sl['label'] ?></span></td>
              <td><a href="?tab=order_detail&id=<?= $o['id'] ?>" class="view-order-btn">Détails</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>

      <?php /* ═══ ADDRESSES ═══ */ elseif ($tab === 'addresses'): ?>
      <div class="account-card">
        <h2><i class="fa-solid fa-location-dot"></i> Mes Adresses</h2>
        <?php if (empty($addresses)): ?>
        <p style="color:var(--text-mid);font-size:14px;">Aucune adresse sauvegardée. Passez une commande pour en ajouter une.</p>
        <?php else: ?>
        <div class="address-grid">
          <?php foreach ($addresses as $addr): ?>
          <div class="address-card <?= $addr['is_default']?'default-addr':'' ?>">
            <?php if ($addr['is_default']): ?><span class="default-badge">Par défaut</span><?php endif; ?>
            <div class="address-name"><?= e($addr['first_name'].' '.$addr['last_name']) ?></div>
            <div class="address-lines">
              <?= e($addr['address_line']) ?><br>
              <?= e($addr['city']) ?><?= $addr['postal_code']?', '.e($addr['postal_code']):'' ?><br>
              <?= e($addr['country']) ?>
              <?php if ($addr['phone']): ?><br><?= e($addr['phone']) ?><?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <?php /* ═══ PROFILE ═══ */ elseif ($tab === 'profile'): ?>
      <!-- Update profile -->
      <div class="account-card">
        <h2><i class="fa-solid fa-user-pen"></i> Modifier mon profil</h2>
        <form method="POST" action="">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_profile">
          <div class="profile-grid">
            <div class="form-group">
              <label>Prénom</label>
              <input type="text" name="first_name" value="<?= e($profile['first_name']) ?>" required>
            </div>
            <div class="form-group">
              <label>Nom</label>
              <input type="text" name="last_name" value="<?= e($profile['last_name']) ?>" required>
            </div>
            <div class="form-group">
              <label>Email</label>
              <input type="email" value="<?= e($profile['email']) ?>" disabled
                     style="opacity:.6;cursor:not-allowed;">
            </div>
            <div class="form-group">
              <label>Téléphone</label>
              <input type="tel" name="phone" value="<?= e($profile['phone'] ?? '') ?>">
            </div>
          </div>
          <button type="submit" class="btn-save">Enregistrer les modifications</button>
        </form>
      </div>
      <!-- Change password -->
      <div class="account-card">
        <h2><i class="fa-solid fa-lock"></i> Changer le mot de passe</h2>
        <form method="POST" action="">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="change_password">
          <div class="profile-grid">
            <div class="form-group full">
              <label>Mot de passe actuel</label>
              <input type="password" name="current_password" required>
            </div>
            <div class="form-group">
              <label>Nouveau mot de passe</label>
              <input type="password" name="new_password" required>
            </div>
            <div class="form-group">
              <label>Confirmer le nouveau mot de passe</label>
              <input type="password" name="confirm_password" required>
            </div>
          </div>
          <button type="submit" class="btn-save">Modifier le mot de passe</button>
        </form>
      </div>
      <?php endif; ?>

    </div><!-- /.account-content -->
  </div><!-- /.account-layout -->
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
