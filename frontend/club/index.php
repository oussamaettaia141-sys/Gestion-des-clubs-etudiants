<?php
require __DIR__ . '/../includes/init.php';
$titre = 'Compte club'; $section = 'club';
$v = $_GET['v'] ?? 'membres';
if (!in_array($v, ['membres','evenements','participants'])) $v = 'membres';
$demandes = [['R138210493','Yassine El Mansouri','Génie Industriel','28 Nov. 2026'],['R151094827','Hajar Alaoui','Data Science & IA','29 Nov. 2026']];
$membres = [['R134902184','Sara Bennani','Génie Informatique','ACCEPTEE']];
$mes = array_values(array_filter($evenements, fn($e) => $e[1] === 'Hackademy'));
$parts = [['R134902184','Sara Bennani','CONFIRMEE'],['R138210493','Yassine El Mansouri','EN_ATTENTE']];
$succes = ($v === 'evenements' && $_SERVER['REQUEST_METHOD'] === 'POST') ? "Événement soumis : statut EN_ATTENTE, en cours de validation par l'AEI." : '';
include INC . 'header.php';
?>
<div class="wrap space">
  <div class="lbl">Compte club</div>
  <div class="name">Hackademy</div>
  <div class="sub">Technique &amp; IT • <?= st('ACTIF') ?></div>
  <p style="color:var(--muted);margin:8px 0">Développement logiciel, sécurité informatique, ateliers pratiques et hackathons à l'ENSAJ.</p>
  <details class="prof"><summary>Modifier infos du club</summary>
    <form onsubmit="this.insertAdjacentHTML('beforeend','<div class=&quot;alert ok&quot;>Informations mises à jour (démo).</div>');return false">
      <label class="lbl">Description</label><textarea rows="3">Développement logiciel, sécurité informatique, ateliers pratiques et hackathons à l'ENSAJ.</textarea>
      <button class="btn fill" style="margin-top:14px">Enregistrer</button>
    </form></details>

  <div class="tabs">
    <?php tab('?v=membres','Membres & adhésions',count($demandes),$v==='membres'); tab('?v=evenements','Soumettre événement',count($mes),$v==='evenements'); tab('?v=participants','Participants',null,$v==='participants'); ?>
  </div>

<?php if ($v === 'membres'): ?>
  <h2>Demandes d'adhésion en attente</h2><div class="h-sec"></div>
  <table class="tbl"><thead><tr><th>CNE</th><th>Étudiant</th><th>Filière</th><th>Date</th><th class="r">Décision</th></tr></thead><tbody>
    <?php foreach ($demandes as $d): ?>
      <tr><td class="m"><?= $d[0] ?></td><td><b><?= $d[1] ?></b></td><td><?= $d[2] ?></td><td class="m"><?= $d[3] ?></td>
        <td class="r act"><button class="lnk ok js-act" data-done="Adhésion acceptée ✓">Accepter</button><button class="lnk no js-act" data-done="Adhésion refusée">Refuser</button></td></tr>
    <?php endforeach; ?>
  </tbody></table>
  <h2>Membres acceptés</h2><div class="h-sec"></div>
  <table class="tbl"><thead><tr><th>CNE</th><th>Membre</th><th>Filière</th><th>Statut</th><th class="r">Action</th></tr></thead><tbody>
    <?php foreach ($membres as $m): ?>
      <tr><td class="m"><?= $m[0] ?></td><td><b><?= $m[1] ?></b></td><td><?= $m[2] ?></td><td><?= st($m[3]) ?></td>
        <td class="r act"><button class="lnk js-act" data-done="Membre supprimé">Supprimer</button></td></tr>
    <?php endforeach; ?>
  </tbody></table>

<?php elseif ($v === 'evenements'): ?>
  <?php if ($succes): ?><div class="alert ok"><?= $succes ?></div><?php endif; ?>
  <h2>Soumettre un événement</h2><div class="h-sec"></div>
  <form method="POST" action="?v=evenements" style="background:var(--paper);border:1px solid var(--line);padding:6px 20px 20px;margin-bottom:26px">
    <label class="lbl">Titre</label><input name="titre" required>
    <div class="cols">
      <div><label class="lbl">Date</label><input type="date" name="date" required></div>
      <div><label class="lbl">Heure</label><input type="time" name="heure" required></div>
      <div><label class="lbl">Lieu</label><input name="lieu" required></div>
      <div><label class="lbl">Capacité maximale</label><input type="number" min="1" name="capacite" required></div>
    </div>
    <label class="lbl">Description</label><textarea rows="3" name="description"></textarea>
    <button class="btn fill" style="margin-top:16px">Soumettre à l'AEI →</button>
  </form>
  <h2>Mes événements</h2><div class="h-sec"></div>
  <table class="tbl"><thead><tr><th>Événement</th><th>Date &amp; lieu</th><th>Inscrits</th><th class="r">Statut</th></tr></thead><tbody>
    <?php foreach ($mes as $e): ?><tr><td><b><?= $e[0] ?></b></td><td class="m"><?= $e[2] ?></td><td class="m"><?= $e[5] ?>/<?= $e[4] ?></td><td class="r"><?= st($e[3]) ?></td></tr><?php endforeach; ?>
  </tbody></table>

<?php else: ?>
  <?php foreach ($mes as $e): if ($e[3] !== 'ACCEPTE') continue; ?>
    <h2><?= $e[0] ?></h2><div class="h-sec lbl"><?= $e[2] ?></div>
    <table class="tbl"><thead><tr><th>CNE</th><th>Étudiant</th><th>Statut inscription</th><th class="r">Modifier</th></tr></thead><tbody>
      <?php foreach ($parts as $p): ?>
        <tr><td class="m"><?= $p[0] ?></td><td><b><?= $p[1] ?></b></td><td><?= st($p[2]) ?></td>
          <td class="r act"><button class="lnk ok js-act" data-st="CONFIRMEE" data-done="Inscription confirmée">Confirmer</button><button class="lnk no js-act" data-st="REFUSEE" data-done="Inscription annulée">Annuler</button></td></tr>
      <?php endforeach; ?>
    </tbody></table>
  <?php endforeach; ?>
<?php endif; ?>
</div>
<?php include INC . 'footer.php'; ?>
