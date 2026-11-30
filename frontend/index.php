<?php
require __DIR__ . '/includes/init.php';
$titre = 'Connexion'; $section = 'connexion';
$erreur = '';
$acces = $_GET['acces'] ?? '';
if (in_array($acces, ['etudiant','club','admin'])) { header('Location: ' . BASE . $acces . '/index.php'); exit; }
if (($_GET['simuler'] ?? '') === 'inactif') $erreur = 'Accès refusé : compte INACTIF.';
if (($_GET['simuler'] ?? '') === 'faux') $erreur = 'Identifiants incorrects.';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // DÉMO : le backend remplacera cette partie par la vraie authentification
  $e = strtolower(trim($_POST['email'] ?? ''));
  if (strpos($e, 'faux') !== false) $erreur = 'Identifiants incorrects.';
  elseif (strpos($e, 'inactif') !== false) $erreur = 'Accès refusé : compte INACTIF.';
  else {
    $d = strpos($e, 'admin') !== false ? 'admin' : (strpos($e, 'hackademy') !== false || strpos($e, 'club') !== false ? 'club' : 'etudiant');
    header('Location: ' . BASE . $d . '/index.php'); exit;
  }
}
include INC . 'header.php';
?>
<div class="hero">
  <div class="lbl">École Nationale des Sciences Appliquées • El Jadida</div>
  <h1>Vie associative &amp; clubs étudiants</h1>
  <p>L'Association des Étudiants Ingénieurs fédère onze structures actives. Passez le curseur sur un emblème pour suspendre la rotation ou cliquez sur un club pour consulter sa fiche.</p>
</div>
<div class="orbit">
  <div class="ringline"></div><div class="inner"></div>
  <div class="ring">
    <?php foreach ($clubs as $i => $c): ?>
      <div class="item" style="--a:<?= round($i * 360 / count($clubs)) ?>deg"><img src="<?= logo($c[2]) ?>" alt="<?= $c[0] ?>" title="<?= $c[1] ?>"></div>
    <?php endforeach; ?>
  </div>
  <div class="centre"><strong>AEI</strong><span class="lbl">ENSAJ</span><span class="lbl" style="color:var(--navy)"><?= count($clubs) ?> clubs</span></div>
</div>
<div class="info" id="info">
  <div><h3></h3> <span class="lbl"></span><p></p></div>
  <a class="btn" href="<?= BASE ?>etudiant/index.php">Voir les clubs →</a>
</div>
<div class="actifs lbl">Actifs : <?= implode(' • ', array_map(fn($c) => strtoupper($c[1]), $clubs)) ?></div>

<div class="wrap">
  <div class="section-t lbl"><span>Authentification</span><span>Rôles : Étudiant • Club • Admin AEI</span></div>
  <div class="login-box">
    <h2>Connexion</h2>
    <p>Saisissez votre adresse email et votre mot de passe. L'accès dépend du statut du compte (ACTIF ou INACTIF).</p>
    <?php if ($erreur): ?><div class="alert err"><?= htmlspecialchars($erreur) ?></div><?php endif; ?>
    <form method="POST" action="index.php">
      <label class="lbl">Adresse email</label><input type="email" name="email" required>
      <label class="lbl">Mot de passe</label><input type="password" name="mot_de_passe" required>
      <button class="btn fill" style="width:100%;margin-top:16px">Se connecter</button>
    </form>
    <hr class="sep">
    <div class="lbl mb">Accès rapide selon le rôle</div>
    <div class="quick"><a href="?acces=etudiant">Étudiant</a><a href="?acces=club">Resp. Club</a><a href="?acces=admin">Admin AEI</a></div>
    <p style="margin:12px 0 0"><a class="lnk" style="margin:0;color:var(--amber)" href="?simuler=inactif">Simuler compte INACTIF</a>
       <a class="lnk" style="color:var(--red)" href="?simuler=faux">Simuler identifiants faux</a></p>
    <hr class="sep">
    <p style="font-size:13px;color:var(--muted)">Nouvel étudiant ? <a class="lnk" style="float:right;color:var(--navy)" href="register.php">Créer un compte (OTP) →</a></p>
  </div>
</div>
<script>
const CL = <?= json_encode(array_map(fn($c) => ['nom' => $c[1], 'cat' => $c[3], 'desc' => $c[4]], $clubs), JSON_UNESCAPED_UNICODE) ?>;
const info = document.getElementById('info');
function show(i){
  const c = CL[i];
  info.querySelector('h3').textContent = c.nom;
  info.querySelector('.lbl').textContent = '/ ' + c.cat;
  info.querySelector('p').textContent = c.desc;
  document.querySelectorAll('.item img').forEach((x, j) => x.classList.toggle('sel', j === i));
}
document.querySelectorAll('.item').forEach((el, i) => { el.addEventListener('mouseenter', () => show(i)); el.addEventListener('click', () => show(i)); });
show(5);
</script>
<?php include INC . 'footer.php'; ?>
