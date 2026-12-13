<?php
declare(strict_types=1);

use App\Security\Csrf;

require_once dirname(__DIR__) . '/src/bootstrap.php';
$csrf = Csrf::token();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#211F38">
  <meta name="description" content="Portail de la vie associative de l’ENSAJ : clubs étudiants, adhésions et événements.">
  <meta name="csrf-token" content="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
  <title>ENSAJ Clubs — Vie associative</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Alata&family=Instrument+Sans:wght@400;500;600;700&family=Spline+Sans+Mono:wght@500;600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
  <div id="app-root">
    <div class="boot-screen">
      <img src="assets/img/clubs/aei.png" alt="AEI ENSAJ">
      <span>ENSAJ Clubs</span>
      <small>Chargement de la plateforme…</small>
    </div>
  </div>
  <script>window.CLUB_APP = { api: 'api.php', base: './' };</script>
  <script type="module" src="assets/js/main.js"></script>
</body>
</html>
