<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';
session_start_secure();
$page_title = 'À Propos';
$active_nav = 'about';
include __DIR__ . '/../includes/header.php';
?>
<style>
.about-page{max-width:960px;margin:0 auto;padding:48px 24px;}
.about-hero{text-align:center;margin-bottom:56px;}
.about-hero h1{font-family:"Cormorant Garamond",serif;font-size:clamp(34px,6vw,58px);font-weight:700;line-height:1.15;margin-bottom:16px;}
.about-hero p{font-size:16px;color:var(--text-mid);max-width:580px;margin:0 auto;line-height:1.8;}
.gold-line{width:60px;height:3px;background:linear-gradient(90deg,var(--gold),var(--crimson));border-radius:2px;margin:20px auto;}
.values-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:24px;margin:48px 0;}
.value-card{background:#fff;border:1.5px solid var(--border-light);border-radius:20px;padding:28px 22px;text-align:center;transition:transform .25s,box-shadow .25s;}
.value-card:hover{transform:translateY(-4px);box-shadow:0 16px 40px rgba(0,0,0,.08);}
.value-icon{width:56px;height:56px;border-radius:16px;background:var(--cream);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:22px;color:var(--crimson);}
.value-card h3{font-family:"Cormorant Garamond",serif;font-size:20px;font-weight:600;margin-bottom:8px;}
.value-card p{font-size:13px;color:var(--text-mid);line-height:1.7;}
.story-section{display:grid;grid-template-columns:1fr 1fr;gap:48px;align-items:center;margin:56px 0;}
.story-section h2{font-family:"Cormorant Garamond",serif;font-size:34px;font-weight:700;margin-bottom:16px;}
.story-section p{font-size:15px;color:var(--text-mid);line-height:1.8;margin-bottom:14px;}
.story-img{aspect-ratio:4/3;border-radius:20px;background:linear-gradient(135deg,var(--cream),var(--border-light));display:flex;align-items:center;justify-content:center;font-size:80px;color:var(--gold);}
.team-section{margin:56px 0;}
.team-section h2{font-family:"Cormorant Garamond",serif;font-size:34px;font-weight:700;text-align:center;margin-bottom:8px;}
.team-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:20px;margin-top:32px;}
.team-card{text-align:center;}
.team-avatar{width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,var(--crimson),var(--gold));display:flex;align-items:center;justify-content:center;margin:0 auto 14px;font-size:28px;color:#fff;font-family:"Cormorant Garamond",serif;font-weight:700;}
.team-name{font-size:15px;font-weight:600;margin-bottom:4px;}
.team-role{font-size:13px;color:var(--text-light);}
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;background:var(--text-dark);border-radius:24px;padding:36px;margin:48px 0;}
.stat-item{text-align:center;}
.stat-num{font-family:"Cormorant Garamond",serif;font-size:38px;font-weight:700;color:var(--gold);}
.stat-label{font-size:13px;color:rgba(255,255,255,.65);margin-top:4px;}
@media(max-width:700px){
  .story-section{grid-template-columns:1fr;}
  .stats-row{grid-template-columns:1fr 1fr;gap:16px;padding:24px;}
}
</style>
<main class="about-page">
  <div class="about-hero">
    <h1>La Nature au Cœur<br>de Votre Beauté</h1>
    <div class="gold-line"></div>
    <p>Fondée à Casablanca en 2019, Yomi Cosmétiques est née d'une conviction simple : la beauté la plus authentique puise ses racines dans la nature.</p>
  </div>

  <!-- Values -->
  <div class="values-grid">
    <?php foreach ([
      ['fa-leaf',         'Naturel',        'Nos ingrédients sont soigneusement sélectionnés dans la nature — jamais de produits chimiques agressifs.'],
      ['fa-heart',        'Sans Cruauté',   'Nous n\'effectuons aucun test sur les animaux, à chaque étape de notre processus.'],
      ['fa-globe',        'Éco-Responsable','Emballages recyclables et approvisionnement éthique pour préserver notre planète.'],
      ['fa-shield-halved','Testé',          'Chaque formule est testée dermatologiquement avant d\'être proposée à la vente.'],
    ] as [$icon,$title,$desc]): ?>
    <div class="value-card">
      <div class="value-icon"><i class="fa-solid <?= $icon ?>"></i></div>
      <h3><?= $title ?></h3>
      <p><?= $desc ?></p>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Story -->
  <div class="story-section">
    <div>
      <h2>Notre Histoire</h2>
      <p>Tout a commencé dans une petite cuisine à Casablanca, avec la volonté de créer des produits de soin qui respectent à la fois la peau et l'environnement.</p>
      <p>Inspirées par la richesse des traditions beauté marocaines — l'huile d'argan, le ghassoul, le safran — nos fondatrices ont voulu marier ces trésors ancestraux avec les exigences de la cosmétique moderne.</p>
      <p>Aujourd'hui, Yomi propose plus de 50 produits distribués au Maroc et en Europe, toujours avec la même exigence de pureté et d'éthique.</p>
    </div>
    <div class="story-img">🌿</div>
  </div>

  <!-- Stats -->
  <div class="stats-row">
    <?php foreach ([
      ['50+','Produits'],['10 000+','Clientes satisfaites'],['5','Pays'],['4.8★','Note moyenne'],
    ] as [$num,$lbl]): ?>
    <div class="stat-item">
      <div class="stat-num"><?= $num ?></div>
      <div class="stat-label"><?= $lbl ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Team -->
  <div class="team-section">
    <h2>Notre Équipe</h2>
    <div class="gold-line"></div>
    <div class="team-grid">
      <?php foreach ([
        ['S','Salma Idrissi',  'Co-Fondatrice & CEO'],
        ['L','Leila Bennani',  'Co-Fondatrice & R&D'],
        ['A','Amine Tazi',     'Directeur Commercial'],
        ['N','Nadia Chaoui',   'Chef de Produit'],
      ] as [$initial,$name,$role]): ?>
      <div class="team-card">
        <div class="team-avatar"><?= $initial ?></div>
        <div class="team-name"><?= $name ?></div>
        <div class="team-role"><?= $role ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
