<?php
require __DIR__ . '/../includes/init.php';
$titre = 'Administration AEI'; $section = 'admin';
$v = $_GET['v'] ?? 'stats';
if (!in_array($v, ['stats','evenements','inscriptions','clubs','utilisateurs','nouveau'])) $v = 'stats';
$cat = $_GET['cat'] ?? '';
$attente = array_filter($evenements, fn($e) => $e[3] === 'EN_ATTENTE');
$nbEtud = count(array_filter($utilisateurs, fn($u) => $u[2] === 'Etudiant'));
$msg = null;
if ($v === 'nouveau' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $nom = trim($_POST['nom']); $mail = strtolower(trim($_POST['email']));
  foreach ($clubs as $c) {
    if (strcasecmp($c[1], $nom) === 0) { $msg = ['err', 'Erreur : ce club existe déjà.']; break; }
    if (strcasecmp($c[5], $mail) === 0) { $msg = ['err', 'Erreur : cet email est déjà utilisé.']; break; }
  }
  if (!$msg) $msg = ['ok', 'Club et compte club créés (démo : le backend les enregistrera).'];
}
function lien($v, $cat = '') { return '?v=' . $v . ($cat ? '&cat=' . urlencode($cat) : ''); }
include INC . 'header.php';
?>
<div class="tool">
  <button class="burger" type="button">☰</button><h3>Administration AEI</h3>
  <input class="js-search" placeholder="Filtrer par nom de club, CNE, étudiant ou événement...">
</div>
<div class="adm">
  <aside class="side">
    <a class="new" href="?v=nouveau">+ Nouveau club</a>
    <a class="it <?= $v==='stats' ? 'on' : '' ?>" href="?v=stats"><span>Statistiques</span><span>#</span></a>
    <a class="it <?= $v==='evenements' ? 'on' : '' ?>" href="?v=evenements"><span>Événements</span><span>[<?= count($attente) ?>]</span></a>
    <a class="it <?= $v==='inscriptions' ? 'on' : '' ?>" href="?v=inscriptions"><span>Inscriptions</span><span>[1]</span></a>
    <a class="it <?= $v==='clubs' ? 'on' : '' ?>" href="?v=clubs"><span>Clubs ENSAJ</span><span>[<?= count($clubs) ?>]</span></a>
    <a class="it <?= $v==='utilisateurs' ? 'on' : '' ?>" href="?v=utilisateurs"><span>Utilisateurs</span><span>[<?= count($utilisateurs) ?>]</span></a>
    <hr><div class="lbl mb" style="padding-left:8px">Libellés</div>
    <a class="it <?= ($v==='clubs' && !$cat) ? 'on' : '' ?>" href="?v=clubs">Tous</a>
    <?php foreach ($categories as $k): ?><a class="it <?= $cat === $k ? 'on' : '' ?>" href="<?= lien('clubs', $k) ?>"><?= $k ?></a><?php endforeach; ?>
    <div class="foot-n lbl">Compte unique AEI<br>non supprimable</div>
  </aside>
  <main class="adm-main">

<?php if ($v === 'stats'): ?>
  <div class="page-h"><h2>Statistiques générales</h2><span class="lbl">ENSA El Jadida</span></div>
  <div class="stats">
    <div><span class="lbl">Étudiants</span><b><?= $nbEtud ?></b></div>
    <div><span class="lbl">Clubs actifs</span><b style="color:var(--green)"><?= count($clubs) ?></b></div>
    <div><span class="lbl">Événements [EN_ATTENTE]</span><b style="color:var(--amber)"><?= count($attente) ?></b></div>
    <div><span class="lbl">Inscriptions en attente</span><b style="color:var(--navy)">1</b></div>
  </div>

<?php elseif ($v === 'evenements'): ?>
  <h2>Validation des événements</h2>
  <p class="intro">Le refus exige la saisie d'un motif obligatoire (motifRefus).</p>
  <div class="page-h"></div>
  <table class="tbl"><thead><tr><th>Événement</th><th>Club</th><th>Date &amp; lieu</th><th>Statut</th><th class="r">Action</th></tr></thead><tbody>
    <?php foreach ($evenements as $e): ?>
      <tr class="js-item"><td><b><?= $e[0] ?></b></td><td><?= $e[1] ?></td><td class="m"><?= $e[2] ?></td><td><?= st($e[3]) ?></td>
        <td class="r act">
          <?php if ($e[3] === 'EN_ATTENTE'): ?>
            <button class="lnk ok js-act" data-st="ACCEPTE" data-done="Événement validé">Valider</button><button class="lnk no js-act" data-motif data-st="REFUSE" data-done="Événement refusé">Refuser</button>
          <?php else: ?><span class="done">Traité</span><?php endif; ?>
        </td></tr>
    <?php endforeach; ?>
  </tbody></table>

<?php elseif ($v === 'inscriptions'): ?>
  <h2>Demandes d'inscription étudiants</h2>
  <p class="intro">Comptes ayant validé leur CodeOTP à 6 chiffres.</p>
  <div class="page-h"></div>
  <table class="tbl"><thead><tr><th>CNE</th><th>Étudiant</th><th>Filière / Niveau</th><th>Statut</th><th class="r">Décision</th></tr></thead><tbody>
    <tr class="js-item"><td class="m">R137741209</td><td><b>Salma Benjelloun</b><small>salma.benjelloun@etu.ucd.ac.ma</small></td><td>Réseaux &amp; Télécoms (N2)</td><td><?= st('EN_ATTENTE') ?></td>
      <td class="r act"><button class="lnk ok js-act" data-st="ACCEPTEE" data-done="Compte activé">Accepter</button><button class="lnk no js-act" data-motif data-st="REFUSEE" data-done="Demande refusée">Refuser</button></td></tr>
  </tbody></table>

<?php elseif ($v === 'clubs'): ?>
  <div class="page-h"><h2>Clubs de l'ENSAJ</h2><?php if ($cat): ?><span class="lbl">Libellé : <span style="color:var(--navy)"><?= htmlspecialchars($cat) ?></span></span><?php endif; ?></div>
  <table class="tbl"><thead><tr><th>Club</th><th>Catégorie</th><th>Compte</th><th>Statut</th><th class="r">Action</th></tr></thead><tbody>
    <?php foreach ($clubs as $c): if ($cat && $c[3] !== $cat) continue; ?>
      <tr class="js-item"><td><img src="<?= logo($c[2]) ?>" alt="" style="width:26px;height:26px;border-radius:50%;object-fit:cover;vertical-align:middle;margin-right:8px"><b><?= $c[1] ?></b> <span class="m">(<?= $c[0] ?>)</span></td>
        <td><?= $c[3] ?></td><td class="m"><?= $c[5] ?></td><td><?= st('ACTIF') ?></td>
        <td class="r act"><button class="lnk js-act" data-st="INACTIF" data-done="Club suspendu">Suspendre</button></td></tr>
    <?php endforeach; ?>
  </tbody></table>

<?php elseif ($v === 'utilisateurs'): ?>
  <h2>Utilisateurs du système</h2>
  <p class="intro">Le compteUniqueAEI est marqué nonSupprimable et protégé contre la suppression.</p>
  <div class="page-h"></div>
  <table class="tbl"><thead><tr><th>Utilisateur</th><th>Rôle</th><th>Statut</th><th class="r">Gestion</th></tr></thead><tbody>
    <?php foreach ($utilisateurs as $u): ?>
      <tr class="js-item"><td><b><?= $u[0] ?></b><small><?= $u[1] ?></small></td><td class="m"><?= $u[2] ?></td><td><?= st($u[3]) ?></td>
        <td class="r act">
          <?php if ($u[2] === 'Administrateur AEI'): ?><span class="done">[nonSupprimable]</span>
          <?php elseif ($u[3] === 'ACTIF'): ?><button class="lnk js-act" data-st="INACTIF" data-done="Compte désactivé">Désactiver</button>
          <?php else: ?><button class="lnk js-act" data-st="ACTIF" data-done="Compte activé">Activer</button><?php endif; ?>
        </td></tr>
    <?php endforeach; ?>
  </tbody></table>

<?php else: ?>
  <h2>Nouveau club</h2>
  <p class="intro">Création du club et de son compte (compteClub).</p>
  <div class="page-h"></div>
  <?php if ($msg): ?><div class="alert <?= $msg[0] ?>"><?= $msg[1] ?></div><?php endif; ?>
  <form method="POST" action="?v=nouveau" style="background:var(--paper);border:1px solid var(--line);padding:6px 20px 20px;max-width:640px">
    <div class="cols">
      <div><label class="lbl">Nom du club</label><input name="nom" required></div>
      <div><label class="lbl">Catégorie</label><select name="categorie"><?php foreach ($categories as $k) echo "<option>$k</option>"; ?></select></div>
    </div>
    <label class="lbl">Description</label><textarea rows="3" name="description"></textarea>
    <div class="cols">
      <div><label class="lbl">Email du compte club</label><input type="email" name="email" required></div>
      <div><label class="lbl">Mot de passe</label><input type="password" name="mdp" minlength="6" required></div>
    </div>
    <button class="btn fill" style="margin-top:16px">Créer le club →</button>
  </form>
<?php endif; ?>
  </main>
</div>
<?php include INC . 'footer.php'; ?>
