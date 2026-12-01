<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../services/EvenementService.php';
require_once __DIR__ . '/_session_test.php';

if ($_SESSION['role'] !== 'CLUB') {
    header('Location: club_evenements.php?switch_role=CLUB');
    exit;
}

$evenementService = new EvenementService($pdo);
$idClub = (int) $_SESSION['user_id'];
$idEvenement = isset($_GET['id_evenement']) ? (int) $_GET['id_evenement'] : 0;
$feedback = null;

// Vérifier que l'événement appartient bien au club connecté
$stmtEv = $pdo->prepare("SELECT * FROM evenement WHERE id = :id AND id_club = :id_club");
$stmtEv->execute([
    ':id'      => $idEvenement,
    ':id_club' => $idClub,
]);
$evenement = $stmtEv->fetch(PDO::FETCH_ASSOC);

if (!$evenement) {
    header('Location: club_evenements.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'changer_statut') {
    $idParticipation = (int) ($_POST['id_participation'] ?? 0);
    $nouveauStatut = (string) ($_POST['statut'] ?? '');
    $feedback = $evenementService->modifierStatutParticipation($idParticipation, $nouveauStatut, $idClub);
}

$participants = $evenementService->getParticipantsEvenement($idEvenement, $idClub);
$statutsDisponibles = ['INSCRIT', 'PRESENT', 'ABSENT', 'ANNULE'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Participants — <?= htmlspecialchars($evenement['titre']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1">Participants — <?= htmlspecialchars($evenement['titre']) ?></h1>
            <div class="text-muted small">
                Club : <strong><?= htmlspecialchars($_SESSION['user_nom']) ?></strong> |
                Date : <?= htmlspecialchars($evenement['date_event']) ?> |
                Lieu : <?= htmlspecialchars($evenement['lieu'] ?? '-') ?> |
                Capacité max : <?= (int) $evenement['capacite_max'] ?>
            </div>
        </div>
        <a href="club_evenements.php" class="btn btn-outline-secondary btn-sm">← Retour à mes événements</a>
    </div>

    <?php if ($feedback !== null): ?>
        <div class="alert alert-<?= $feedback['ok'] ? 'success' : 'danger' ?>">
            <?= htmlspecialchars($feedback['message']) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>Liste des participants</strong>
            <span class="badge bg-primary"><?= count($participants) ?> ligne(s)</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th>Étudiant</th>
                        <th>Email</th>
                        <th>CNE</th>
                        <th>Filière / Niveau</th>
                        <th>Date d'inscription</th>
                        <th>Statut actuel</th>
                        <th style="min-width: 220px;">Modifier le statut</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($participants)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-3">
                                Aucun étudiant inscrit à cet événement pour le moment.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($participants as $p): ?>
                            <?php
                            $badge = match ($p['statut']) {
                                'PRESENT' => 'success',
                                'ABSENT'  => 'warning text-dark',
                                'ANNULE'  => 'danger',
                                default   => 'info text-dark',
                            };
                            $nomComplet = trim(($p['prenom'] ?? '') . ' ' . ($p['nom'] ?? ''));
                            $filiereNiveau = trim(($p['filiere'] ?? '') . ' ' . ($p['niveau'] ?? ''));
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($nomComplet !== '' ? $nomComplet : '-') ?></strong></td>
                                <td><?= htmlspecialchars($p['email'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($p['cne'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($filiereNiveau !== '' ? $filiereNiveau : '-') ?></td>
                                <td><?= htmlspecialchars($p['date_inscription']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $badge ?>"><?= htmlspecialchars($p['statut']) ?></span>
                                </td>
                                <td>
                                    <form method="POST" class="d-flex gap-2">
                                        <input type="hidden" name="action" value="changer_statut">
                                        <input type="hidden" name="id_participation" value="<?= (int) $p['id_participation'] ?>">
                                        <select name="statut" class="form-select form-select-sm">
                                            <?php foreach ($statutsDisponibles as $st): ?>
                                                <option value="<?= $st ?>" <?= $p['statut'] === $st ? 'selected' : '' ?>>
                                                    <?= $st ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-primary">Valider</button>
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