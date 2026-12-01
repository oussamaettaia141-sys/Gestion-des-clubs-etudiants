<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../services/EvenementService.php';
require_once __DIR__ . '/_session_test.php';

if ($_SESSION['role'] !== 'ADMIN') {
    header('Location: admin_evenements.php?switch_role=ADMIN');
    exit;
}

$evenementService = new EvenementService($pdo);
$feedback = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'traiter_evenement') {
    $idEvenement = (int) ($_POST['id_evenement'] ?? 0);
    $decision = (string) ($_POST['decision'] ?? '');
    $motifRefus = (string) ($_POST['motif_refus'] ?? '');

    $feedback = $evenementService->traiterEvenement($idEvenement, $decision, $motifRefus);
}

$enAttente = $evenementService->getEvenementsEnAttente();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Validation des événements — Admin AEI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Validation des événements — Administrateur AEI</h1>
        <div class="btn-group">
            <a href="club_evenements.php?switch_role=CLUB" class="btn btn-outline-primary btn-sm">Vue Club</a>
            <a href="admin_evenements.php?switch_role=ADMIN" class="btn btn-outline-dark btn-sm active">Vue Admin</a>
            <a href="etudiant_evenements.php?switch_role=ETUDIANT" class="btn btn-outline-success btn-sm">Vue Étudiant</a>
        </div>
    </div>

    <?php require __DIR__ . '/notifications.php'; ?>

    <?php if ($feedback !== null): ?>
        <div class="alert alert-<?= $feedback['ok'] ? 'success' : 'danger' ?>">
            <?= htmlspecialchars($feedback['message']) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-header"><strong>Demandes d'événements en attente</strong></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th>Club</th>
                        <th>Titre &amp; Description</th>
                        <th>Date</th>
                        <th>Lieu</th>
                        <th>Capacité</th>
                        <th style="min-width: 280px;">Décision</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($enAttente)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">Aucun événement en attente de validation.</td></tr>
                    <?php else: ?>
                        <?php foreach ($enAttente as $ev): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($ev['nom_club']) ?></strong></td>
                                <td>
                                    <div><strong><?= htmlspecialchars($ev['titre']) ?></strong></div>
                                    <small class="text-muted"><?= htmlspecialchars($ev['description'] ?? '') ?></small>
                                </td>
                                <td><?= htmlspecialchars($ev['date_event']) ?></td>
                                <td><?= htmlspecialchars($ev['lieu'] ?? '-') ?></td>
                                <td><?= (int) $ev['capacite_max'] ?></td>
                                <td>
                                    <form method="POST" class="d-flex flex-column gap-2">
                                        <input type="hidden" name="action" value="traiter_evenement">
                                        <input type="hidden" name="id_evenement" value="<?= (int) $ev['id'] ?>">
                                        <input type="text" name="motif_refus" class="form-control form-control-sm" placeholder="Motif (obligatoire si refus)">
                                        <div class="d-flex gap-2">
                                            <button type="submit" name="decision" value="ACCEPTE" class="btn btn-sm btn-success">Accepter</button>
                                            <button type="submit" name="decision" value="REFUSE" class="btn btn-sm btn-danger">Refuser</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>