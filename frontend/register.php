<?php
require __DIR__ . '/includes/init.php';
$titre = 'Inscription'; $section = 'inscription';
include INC . 'header.php';
?>
<div class="card">
  <div class="card-h lbl"><span>Classe Étudiant &amp; CodeOTP</span><span id="etape">Étape 1 / 2</span></div>
  <h2 style="margin:10px 0 0">Inscription étudiante</h2>

  <form id="f1">
    <div class="cols">
      <div><label class="lbl">Nom complet</label><input name="nom" placeholder="Youssef El Amrani" required></div>
      <div><label class="lbl">CNE</label><input name="cne" placeholder="R130482910" required></div>
    </div>
    <label class="lbl">Email académique</label><input type="email" name="email" placeholder="youssef.elamrani@etu.ucd.ac.ma" required>
    <div class="cols" style="grid-template-columns:2fr 1fr">
      <div><label class="lbl">Filière</label><select name="filiere"><option>Génie Informatique</option><option>Génie Civil</option><option>Génie Industriel</option><option>Réseaux &amp; Télécoms</option><option>Data Science &amp; IA</option></select></div>
      <div><label class="lbl">Niveau</label><select name="niveau"><option>1ère année</option><option>2ème année</option><option>3ème année</option></select></div>
    </div>
    <label class="lbl">Mot de passe</label><input type="password" name="mdp" minlength="6" placeholder="Au moins 6 caractères" required>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:22px">
      <a class="lnk" style="margin:0" href="index.php">← Retour connexion</a>
      <button class="btn fill" type="submit">Générer le codeOTP →</button>
    </div>
  </form>

  <div id="f2" style="display:none">
    <p style="color:var(--muted);font-size:13px">Un code à 6 chiffres a été envoyé à votre email académique. Il expire dans 5 minutes (3 tentatives maximum).</p>
    <div class="alert ok" id="demo"></div>
    <label class="lbl">CodeOTP</label><input id="otp" maxlength="6" inputmode="numeric" placeholder="000000">
    <div id="msg"></div>
    <div style="text-align:right;margin-top:22px"><button class="btn fill" id="ok" type="button">Valider</button></div>
  </div>
</div>
<script>
let code = '', essais = 3;
document.getElementById('f1').addEventListener('submit', e => {
  e.preventDefault();
  code = String(Math.floor(100000 + Math.random() * 900000));
  document.getElementById('demo').textContent = 'Démo : votre codeOTP est ' + code;
  e.target.style.display = 'none';
  document.getElementById('f2').style.display = 'block';
  document.getElementById('etape').textContent = 'Étape 2 / 2';
});
document.getElementById('ok').addEventListener('click', () => {
  const msg = document.getElementById('msg');
  if (document.getElementById('otp').value === code) {
    msg.innerHTML = "<div class='alert ok'>Code valide. Votre demande est envoyée à l'AEI : elle sera traitée sous peu.</div>";
    document.getElementById('ok').disabled = true;
  } else {
    essais--;
    msg.innerHTML = "<div class='alert err'>" + (essais > 0 ? 'Code incorrect. Tentatives restantes : ' + essais : 'Code bloqué. Recommencez l\'inscription.') + "</div>";
    if (essais <= 0) document.getElementById('ok').disabled = true;
  }
});
</script>
<?php include INC . 'footer.php'; ?>
