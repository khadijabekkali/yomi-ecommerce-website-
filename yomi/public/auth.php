<?php
/* =============================================
   YOMI COSMETICS - AUTH PAGE (Login / Register)
   ============================================= */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

session_start_secure();

// Already logged in → go to account
if (is_logged_in()) {
    redirect(APP_URL . '/public/account.php');
}

$errors   = [];
$success  = '';
$tab      = 'login'; // default tab

// ─── Handle POST ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $tab = input('tab') ?: 'login';

    // ── LOGIN ──────────────────────────────────
    if ($tab === 'login') {
        $email    = input('email');
        $password = input('password');

        if (!$email || !$password) {
            $errors[] = 'Veuillez remplir tous les champs.';
        } elseif (!valid_email($email)) {
            $errors[] = 'Adresse email invalide.';
        } else {
            $user = db_fetch_one(
                'SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1',
                [$email]
            );

            if ($user && password_verify($password, $user['password_hash'])) {
                login_user($user);
                flash_set('success', 'Bienvenue, ' . $user['first_name'] . ' !');
                redirect(APP_URL . '/public/account.php');
            } else {
                $errors[] = 'Email ou mot de passe incorrect.';
            }
        }
    }

    // ── REGISTER ───────────────────────────────
    if ($tab === 'register') {
        $first    = input('first_name');
        $last     = input('last_name');
        $email    = input('email');
        $phone    = input('phone');
        $pass     = input('password');
        $confirm  = input('password_confirm');

        if (!$first || !$last || !$email || !$pass || !$confirm) {
            $errors[] = 'Veuillez remplir tous les champs obligatoires.';
        } elseif (!valid_email($email)) {
            $errors[] = 'Adresse email invalide.';
        } elseif (strlen($pass) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif (!preg_match('/[A-Z]/', $pass) || !preg_match('/[0-9]/', $pass)) {
            $errors[] = 'Le mot de passe doit contenir au moins une majuscule et un chiffre.';
        } elseif ($pass !== $confirm) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        } else {
            // Check duplicate email
            $exists = db_fetch_one('SELECT id FROM users WHERE email = ? LIMIT 1', [$email]);
            if ($exists) {
                $errors[] = 'Cet email est déjà utilisé.';
            } else {
                $hash = password_hash($pass, HASH_ALGO, ['cost' => HASH_COST]);
                $id   = db_insert(
                    'INSERT INTO users (first_name, last_name, email, phone, password_hash)
                     VALUES (?, ?, ?, ?, ?)',
                    [$first, $last, $email, $phone ?: null, $hash]
                );

                // Auto-login after registration
                $new_user = db_fetch_one('SELECT * FROM users WHERE id = ? LIMIT 1', [$id]);
                login_user($new_user);
                flash_set('success', 'Bienvenue chez Yomi, ' . $first . ' ! Votre compte a été créé.');
                redirect(APP_URL . '/public/account.php');
            }
        }
    }
}

// ─── Page setup ────────────────────────────────
$page_title = 'Connexion & Inscription';
$active_nav = 'account';

include __DIR__ . '/../includes/header.php';
?>

<style>
/* ── Auth-page specific styles ── */
.auth-page {
  min-height: calc(100vh - 200px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 40px 24px;
  background: linear-gradient(135deg, #f3efe5 0%, #e9e3d5 100%);
}

.auth-container {
  background: #fff;
  border-radius: 24px;
  box-shadow: 0 20px 60px rgba(0,0,0,.1);
  max-width: 480px;
  width: 100%;
  padding: 40px 36px;
  position: relative;
  overflow: hidden;
}
.auth-container::before {
  content:'';
  position:absolute;
  top:0; left:0; right:0;
  height:4px;
  background: linear-gradient(90deg, var(--crimson), var(--gold), var(--crimson));
}

.auth-logo { text-align:center; margin-bottom:24px; }
.auth-logo a { display:inline-block; text-decoration:none; }
.auth-logo-img { width:140px; height:auto; display:block; }

.auth-tabs { display:flex; border-bottom:2px solid #f0ede5; margin-bottom:28px; }
.auth-tabs button {
  flex:1; padding:12px 0; background:none; border:none;
  font-family:"DM Sans",sans-serif; font-size:15px; font-weight:500;
  color:var(--text-light); cursor:pointer; transition:all .3s; position:relative;
}
.auth-tabs button.active { color:var(--crimson); }
.auth-tabs button.active::after {
  content:''; position:absolute; bottom:-2px; left:20%; right:20%;
  height:2px; background:var(--crimson);
}

.auth-form { display:none; }
.auth-form.active { display:block; animation:fadeIn .4s ease; }
@keyframes fadeIn { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:translateY(0); } }

.auth-form .form-group { margin-bottom:18px; }
.auth-form .form-group label {
  display:block; font-size:13px; font-weight:500; margin-bottom:6px; color:var(--text-dark);
}
.auth-form .form-group input {
  width:100%; border:1.5px solid #e8e3d7; border-radius:12px;
  padding:12px 16px; font-family:"DM Sans",sans-serif; font-size:14px;
  color:var(--text-dark); background:#fefdf9; transition:border-color .2s, box-shadow .2s;
  box-sizing:border-box;
}
.auth-form .form-group input:focus {
  outline:none; border-color:var(--crimson);
  box-shadow:0 0 0 3px rgba(139,143,99,.12);
}
.input-wrapper { position:relative; }
.input-wrapper i {
  position:absolute; right:16px; top:50%; transform:translateY(-50%);
  color:var(--text-light); cursor:pointer; transition:color .2s;
}
.input-wrapper i:hover { color:var(--crimson); }
.input-wrapper input { padding-right:44px !important; }

.form-options {
  display:flex; justify-content:space-between; align-items:center;
  margin:6px 0 20px; font-size:13px;
}
.form-options label { display:flex; align-items:center; gap:6px; cursor:pointer; color:var(--text-mid); }
.form-options label input[type="checkbox"] { accent-color:var(--crimson); width:16px; height:16px; }
.form-options a { color:var(--crimson); text-decoration:none; font-weight:500; }

.btn-auth {
  width:100%; padding:14px; background:var(--crimson); color:#fff;
  border:none; border-radius:12px; font-family:"DM Sans",sans-serif;
  font-size:15px; font-weight:500; cursor:pointer; transition:background .2s, transform .2s;
}
.btn-auth:hover { background:var(--crimson-dark); transform:translateY(-1px); }

.auth-divider {
  display:flex; align-items:center; gap:16px;
  margin:24px 0; color:var(--text-light); font-size:13px;
}
.auth-divider::before, .auth-divider::after {
  content:''; flex:1; height:1px; background:#e8e3d7;
}

.social-login { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.social-login button {
  padding:12px; border:1.5px solid #e8e3d7; border-radius:12px;
  background:#fff; cursor:pointer; font-family:"DM Sans",sans-serif;
  font-size:13px; font-weight:500; color:var(--text-dark);
  transition:all .2s; display:flex; align-items:center; justify-content:center; gap:8px;
}
.social-login button:hover { border-color:var(--crimson); background:#f9f7f2; }
.social-login button.google i  { color:#db4437; font-size:18px; }
.social-login button.facebook i { color:#4267b2; font-size:18px; }

.toggle-text { text-align:center; margin-top:20px; font-size:14px; color:var(--text-mid); }
.toggle-text a { color:var(--crimson); text-decoration:none; font-weight:500; cursor:pointer; }
.terms-text { text-align:center; font-size:12px; color:var(--text-light); margin-top:16px; line-height:1.5; }
.terms-text a { color:var(--crimson); text-decoration:none; }

.auth-errors {
  background:#fef2f2; border:1px solid #fecaca; border-radius:12px;
  padding:12px 16px; margin-bottom:20px;
}
.auth-errors li {
  color:#b91c1c; font-size:13px; margin:0; list-style:none;
  display:flex; align-items:center; gap:6px;
}
.auth-errors li + li { margin-top:6px; }

/* Password strength */
.strength-bar { display:flex; gap:4px; margin-top:5px; }
.strength-bar span { flex:1; height:3px; background:#e8e3d7; border-radius:2px; transition:background .3s; }
.strength-text { font-size:12px; color:var(--text-mid); margin-top:3px; }

@media (max-width:480px) {
  .auth-container { padding:30px 20px; }
  .social-login { grid-template-columns:1fr; }
}
</style>

<main class="auth-page">
  <div class="auth-container">
    <div class="auth-logo">
      <a href="<?= APP_URL ?>/public/index.php">
        <img src="<?= APP_URL ?>/assets/images/logo.png" alt="Yomi Cosmetics" class="auth-logo-img">
      </a>
    </div>

    <!-- Tab switcher -->
    <div class="auth-tabs">
      <button class="<?= $tab === 'login' ? 'active' : '' ?>"
              data-tab="login" onclick="switchTab('login')">Connexion</button>
      <button class="<?= $tab === 'register' ? 'active' : '' ?>"
              data-tab="register" onclick="switchTab('register')">Inscription</button>
    </div>

    <!-- ── ERROR DISPLAY ─────────────────────── -->
    <?php if (!empty($errors)): ?>
    <ul class="auth-errors">
      <?php foreach ($errors as $err): ?>
      <li><i class="fa-solid fa-circle-exclamation"></i> <?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <!-- ══ LOGIN FORM ═══════════════════════════ -->
    <div class="auth-form <?= $tab === 'login' ? 'active' : '' ?>" id="loginForm">
      <h3 style="font-family:'Cormorant Garamond',serif;font-size:24px;font-weight:600;text-align:center;margin-bottom:4px;">
        Bienvenue
      </h3>
      <p style="text-align:center;color:var(--text-mid);font-size:14px;margin-bottom:24px;">
        Connectez-vous à votre compte Yomi
      </p>

      <form method="POST" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="tab" value="login">

        <div class="form-group">
          <label for="loginEmail">Adresse email</label>
          <input id="loginEmail" name="email" type="email"
                 placeholder="votre.email@exemple.com"
                 value="<?= e($_POST['email'] ?? '') ?>" required />
        </div>

        <div class="form-group">
          <label for="loginPassword">Mot de passe</label>
          <div class="input-wrapper">
            <input id="loginPassword" name="password" type="password"
                   placeholder="Entrez votre mot de passe" required />
            <i class="fa-regular fa-eye" onclick="togglePwd('loginPassword',this)"></i>
          </div>
        </div>

        <div class="form-options">
          <label><input type="checkbox" name="remember" checked> Se souvenir de moi</label>
          <a href="#">Mot de passe oublié ?</a>
        </div>

        <button type="submit" class="btn-auth">
          <i class="fa-solid fa-arrow-right-to-bracket"></i> Se connecter
        </button>
      </form>

      <div class="auth-divider"><span>ou</span></div>
      <div class="social-login">
        <button class="google" onclick="alert('Connexion Google non encore configurée.')">
          <i class="fa-brands fa-google"></i> Google
        </button>
        <button class="facebook" onclick="alert('Connexion Facebook non encore configurée.')">
          <i class="fa-brands fa-facebook-f"></i> Facebook
        </button>
      </div>
      <div class="toggle-text">
        Pas encore de compte ? <a onclick="switchTab('register')">S'inscrire</a>
      </div>
    </div><!-- /#loginForm -->

    <!-- ══ REGISTER FORM ════════════════════════ -->
    <div class="auth-form <?= $tab === 'register' ? 'active' : '' ?>" id="registerForm">
      <h3 style="font-family:'Cormorant Garamond',serif;font-size:24px;font-weight:600;text-align:center;margin-bottom:4px;">
        Créer un compte
      </h3>
      <p style="text-align:center;color:var(--text-mid);font-size:14px;margin-bottom:24px;">
        Rejoignez Yomi pour des offres exclusives
      </p>

      <form method="POST" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="tab" value="register">

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div class="form-group" style="margin-bottom:0;">
            <label for="regFirst">Prénom *</label>
            <input id="regFirst" name="first_name" type="text"
                   placeholder="Votre prénom"
                   value="<?= e($_POST['first_name'] ?? '') ?>" required />
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label for="regLast">Nom *</label>
            <input id="regLast" name="last_name" type="text"
                   placeholder="Votre nom"
                   value="<?= e($_POST['last_name'] ?? '') ?>" required />
          </div>
        </div>

        <div class="form-group" style="margin-top:18px;">
          <label for="regEmail">Adresse email *</label>
          <input id="regEmail" name="email" type="email"
                 placeholder="votre.email@exemple.com"
                 value="<?= e($_POST['email'] ?? '') ?>" required />
        </div>

        <div class="form-group">
          <label for="regPhone">Téléphone</label>
          <input id="regPhone" name="phone" type="tel"
                 placeholder="+212 6 12 34 56 78"
                 value="<?= e($_POST['phone'] ?? '') ?>" />
        </div>

        <div class="form-group">
          <label for="regPassword">Mot de passe *</label>
          <div class="input-wrapper">
            <input id="regPassword" name="password" type="password"
                   placeholder="Minimum 8 caractères" required
                   oninput="checkStrength(this.value)" />
            <i class="fa-regular fa-eye" onclick="togglePwd('regPassword',this)"></i>
          </div>
          <div class="strength-bar" id="strengthBar">
            <span id="sb1"></span><span id="sb2"></span>
            <span id="sb3"></span><span id="sb4"></span>
          </div>
          <div class="strength-text" id="strengthText"></div>
        </div>

        <div class="form-group">
          <label for="regConfirm">Confirmer le mot de passe *</label>
          <div class="input-wrapper">
            <input id="regConfirm" name="password_confirm" type="password"
                   placeholder="Répétez le mot de passe" required />
            <i class="fa-regular fa-eye" onclick="togglePwd('regConfirm',this)"></i>
          </div>
        </div>

        <button type="submit" class="btn-auth">
          <i class="fa-solid fa-user-plus"></i> Créer mon compte
        </button>
      </form>

      <p class="terms-text">
        En vous inscrivant, vous acceptez nos
        <a href="<?= APP_URL ?>/public/shipping-returns.php">Conditions Générales</a> et notre
        <a href="<?= APP_URL ?>/public/privacy-policy.php">Politique de Confidentialité</a>.
      </p>
      <div class="toggle-text">
        Déjà un compte ? <a onclick="switchTab('login')">Se connecter</a>
      </div>
    </div><!-- /#registerForm -->

  </div><!-- /.auth-container -->
</main>

<script>
function switchTab(tab) {
  document.querySelectorAll('.auth-tabs button').forEach(b => b.classList.remove('active'));
  document.querySelectorAll('.auth-form').forEach(f => f.classList.remove('active'));
  document.querySelector(`.auth-tabs button[data-tab="${tab}"]`).classList.add('active');
  document.getElementById(tab + 'Form').classList.add('active');
}

function togglePwd(id, icon) {
  const inp = document.getElementById(id);
  if (inp.type === 'password') {
    inp.type = 'text';
    icon.classList.replace('fa-eye', 'fa-eye-slash');
  } else {
    inp.type = 'password';
    icon.classList.replace('fa-eye-slash', 'fa-eye');
  }
}

function checkStrength(pw) {
  const bars   = ['sb1','sb2','sb3','sb4'];
  const colors = ['#e74c3c','#e67e22','#f1c40f','#2ecc71'];
  const labels = ['Faible','Moyen','Bon','Fort'];
  let score = 0;
  if (pw.length >= 8) score++;
  if (/[a-z]/.test(pw) && /[A-Z]/.test(pw)) score++;
  if (/[0-9]/.test(pw)) score++;
  if (/[^a-zA-Z0-9]/.test(pw)) score++;

  bars.forEach((id, i) => {
    document.getElementById(id).style.background = i < score ? colors[score-1] : '#e8e3d7';
  });
  const txt = document.getElementById('strengthText');
  txt.textContent = pw.length ? labels[score-1] || 'Faible' : '';
  if (pw.length) txt.style.color = colors[score-1] || '#e74c3c';
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
