<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../services/EvenementService.php';
require_once __DIR__ . '/_session_test.php';

if ($_SESSION['role'] !== 'ETUDIANT') {
    header('Location: etudiant_evenements.php?switch_role=ETUDIANT');
    exit;
}

$evenementService = new EvenementService($pdo);
$idEtudiant = (int) $_SESSION['user_id'];
$feedback = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'inscrire') {
    $idEvenement = (int) ($_POST['id_evenement'] ?? 0);
    $feedback = $evenementService->inscrireEtudiant($idEtudiant, $idEvenement);
}

$evenementsAcceptes = $evenementService->getEvenementsAcceptes();

// Récupérer les événements auxquels l'étudiant a déjà une inscription active
$stmtMesInscriptions = $pdo->prepare(
    "SELECT id_evenement, statut
     FROM participation
     WHERE id_etudiant = :id_etudiant"
);
$stmtMesInscriptions->execute([':id_etudiant' => $idEtudiant]);
$mesParticipations = [];
foreach ($stmtMesInscriptions->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $mesParticipations[(int) $row['id_evenement']] = $row['statut'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Événements disponibles — Étudiant</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Événements disponibles — <?= htmlspecialchars($_SESSION['user_nom']) ?></h1>
        <div class="btn-group">
            <a href="club_evenements.php?switch_role=CLUB" class="btn btn-outline-primary btn-sm">Vue Club</a>
            <a href="admin_evenements.php?switch_role=ADMIN" class="btn btn-outline-dark btn-sm">Vue Admin</a>
            <a href="etudiant_evenements.php?switch_role=ETUDIANT" class="btn btn-outline-success btn-sm active">Vue Étudiant</a>
        </div>
    </div>

    <?php require __DIR__ . '/notifications.php'; ?>

    <?php if ($feedback !== null): ?>
        <div class="alert alert-<?= $feedback['ok'] ? 'success' : 'danger' ?>">
            <?= htmlspecialchars($feedback['message']) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-header"><strong>Événements acceptés</strong></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th>Club</th>
                        <th>Événement</th>
                        <th>Date</th>
                        <th>Lieu</th>
                        <th>Places restantes</th>
                        <th>Inscription</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($evenementsAcceptes)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">
                                Aucun événement accepté pour le moment. Validez d'abord un événement dans la Vue Admin.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($evenementsAcceptes as $ev): ?>
                            <?php
                            $idEv = (int) $ev['id'];
                            $placesRestantes = (int) $ev['places_restantes'];
                            $statutParticipation = $mesParticipations[$idEv] ?? null;
                            $dejaInscrit = ($statutParticipation !== null && $statutParticipation !== 'ANNULE');
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($ev['nom_club']) ?></strong></td>
                                <td>
                                    <div><strong><?= htmlspecialchars($ev['titre']) ?></strong></div>
                                    <?php if (!empty($ev['description'])): ?>
                                        <small class="text-muted"><?= htmlspecialchars($ev['description']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($ev['date_event']) ?></td>
                                <td><?= htmlspecialchars($ev['lieu'] ?? '-') ?></td>
                                <td>
                                    <span class="badge bg-<?= $placesRestantes > 0 ? 'info text-dark' : 'secondary' ?>">
                                        <?= $placesRestantes ?> / <?= (int) $ev['capacite_max'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($dejaInscrit): ?>
                                        <span class="badge bg-success">Inscrit (<?= htmlspecialchars($statutParticipation) ?>)</span>
                                    <?php elseif ($placesRestantes <= 0): ?>
                                        <span class="badge bg-danger">Complet</span>
                                    <?php else: ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="inscrire">
                                            <input type="hidden" name="id_evenement" value="<?= $idEv ?>">
                                            <button type="submit" class="btn btn-sm btn-success">S'inscrire</button>
                                        </form>
                                    <?php endif; ?>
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