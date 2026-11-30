<?php
require __DIR__ . '/../includes/init.php';
$titre = 'Espace étudiant'; $section = 'etudiant';
$v = $_GET['v'] ?? 'clubs';
if (!in_array($v, ['clubs','evenements','adhesions'])) $v = 'clubs';
$valides = array_filter($evenements, fn($e) => $e[3] === 'ACCEPTE');
$adh = [['Hackademy','Technique & IT','ACCEPTEE'],['Forum','Entrepreneuriat','EN_ATTENTE']];
$insc = [['Session pratique : Architecture Web & Sécurité','14 Déc. 2026','CONFIRMEE']];
include INC . 'header.php';
?>
<div class="wrap space">
  <div class="lbl">Espace étudiant</div>
  <div class="name">Sara Bennani</div>
  <div class="sub">CNE: R134902184 • Génie Informatique (N2)</div>
  <details class="prof"><summary>Modifier le profil</summary>
    <form onsubmit="this.insertAdjacentHTML('beforeend','<div class=&quot;alert ok&quot;>Profil mis à jour (démo).</div>');return false">
      <label class="lbl">Nom complet</label><input value="Sara Bennani">
      <label class="lbl">Email</label><input type="email" value="sara.bennani@etu.ucd.ac.ma">
      <button class="btn fill" style="margin-top:14px">Enregistrer</button>
    </form></details>

  <div class="tabs">
    <?php tab('?v=clubs','Clubs ENSAJ',count($clubs),$v==='clubs'); tab('?v=evenements','Événements validés',count($valides),$v==='evenements'); tab('?v=adhesions','Mes adhésions & inscriptions',count($adh)+count($insc),$v==='adhesions'); ?>
  </div>

<?php if ($v === 'clubs'): ?>
  <h2>Catalogue des clubs</h2>
  <p class="lbl" style="text-transform:none;letter-spacing:0;font-family:var(--sans);font-size:13px">Demandez l'adhésion à un club actif. Les demandes en double sont bloquées.</p>
  <div class="chips">
    <button class="chip on" data-f="*">Tous</button>
    <?php foreach ($categories as $cat): ?><button class="chip" data-f="<?= $cat ?>"><?= $cat ?></button><?php endforeach; ?>
  </div>
  <?php foreach ($clubs as $c): ?>
    <div class="row-club" data-cat="<?= $c[3] ?>">
      <div><h3><?= $c[1] ?></h3><span class="cat">/ <?= $c[3] ?></span><p><?= $c[4] ?></p></div>
      <div class="act"><button class="btn js-act" data-done="Demande envoyée (EN_ATTENTE)">Demander l'adhésion</button></div>
    </div>
  <?php endforeach; ?>

<?php elseif ($v === 'evenements'): ?>
  <h2>Événements validés</h2>
  <div class="h-sec"></div>
  <?php foreach ($valides as $e): $complet = $e[5] >= $e[4]; ?>
    <div class="row-club">
      <div><h3><?= $e[0] ?><?= $complet ? ' (Complet)' : '' ?></h3><p><?= $e[1] ?> • <?= $e[2] ?> • <?= $e[5] ?>/<?= $e[4] ?> inscrits</p></div>
      <div class="act">
        <?php if ($complet): ?><button class="btn" disabled>Complet</button>
        <?php else: ?><button class="btn js-act" data-done="Inscription confirmée ✓">S'inscrire</button><?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>

<?php else: ?>
  <h2>Mes adhésions</h2><div class="h-sec"></div>
  <table class="tbl"><thead><tr><th>Club</th><th>Catégorie</th><th class="r">Statut</th></tr></thead><tbody>
    <?php foreach ($adh as $a): ?><tr><td><b><?= $a[0] ?></b></td><td><?= $a[1] ?></td><td class="r"><?= st($a[2]) ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <h2>Mes inscriptions aux événements</h2><div class="h-sec"></div>
  <table class="tbl"><thead><tr><th>Événement</th><th>Date</th><th class="r">Statut</th></tr></thead><tbody>
    <?php foreach ($insc as $a): ?><tr><td><b><?= $a[0] ?></b></td><td><?= $a[1] ?></td><td class="r"><?= st($a[2]) ?></td></tr><?php endforeach; ?>
  </tbody></table>
<?php endif; ?>
</div>
<?php include INC . 'footer.php'; ?>
