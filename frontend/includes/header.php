<?php
$titre = $titre ?? 'AEI / ENSAJ';
$section = $section ?? '';
$nav = [
 'connexion' => ['index.php','01. Connexion'],
 'inscription' => ['register.php','02. Inscription'],
 'etudiant' => ['etudiant/index.php','03. Étudiant'],
 'club' => ['club/index.php','04. Club'],
 'admin' => ['admin/index.php','05. Admin AEI'],
];
$notifs = ["Votre demande d'adhésion à Hackademy a été acceptée.", "Nouvel événement en attente de validation : Hackathon d'hiver ENSAJ."];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $titre ?> | AEI / ENSAJ</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600&family=Newsreader:wght@400;500;700&display=swap" rel="stylesheet">
  <link href="<?= BASE ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<header class="topbar">
  <a class="logo-t" href="<?= BASE ?>index.php">AEI / ENSAJ <small>EL JADIDA • REGISTRE ASSOCIATIF</small></a>
  <nav class="pnav">
    <?php foreach ($nav as $k => $n): ?>
      <a class="<?= $section === $k ? 'on' : '' ?>" href="<?= BASE . $n[0] ?>"><?= $n[1] ?></a>
    <?php endforeach; ?>
    <button class="notif" type="button">NOTIFS <b>[<?= count($notifs) ?>]</b></button>
  </nav>
  <div class="notif-panel">
    <div class="lbl mb">Notifications</div>
    <?php foreach ($notifs as $n): ?><p class="notif-i"><?= $n ?></p><?php endforeach; ?>
  </div>
</header>
