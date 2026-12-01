<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../services/EvenementService.php';
require_once __DIR__ . '/_session_test.php';

if ($_SESSION['role'] !== 'CLUB') {
    header('Location: club_evenements.php?switch_role=CLUB');
    exit;
}

// Récupérer tous les clubs enregistrés dans la base
$stmtClubs = $pdo->query("SELECT u.id, u.nom, c.categorie
                          FROM utilisateur u
                          JOIN club c ON c.id = u.id
                          WHERE u.role = 'CLUB'
                          ORDER BY u.nom ASC");
$tousLesClubs = $stmtClubs->fetchAll(PDO::FETCH_ASSOC);

$evenementService = new EvenementService($pdo);
$idClub = (int) $_SESSION['user_id'];
$feedback = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'creer_evenement') {
        $dateInput = str_replace('T', ' ', trim($_POST['date_event'] ?? ''));
        if (strlen($dateInput) === 16) {
            $dateInput .= ':00';
        }

        $feedback = $evenementService->creerEvenement($idClub, [
            'titre'        => $_POST['titre'] ?? '',
            'description'  => $_POST['description'] ?? '',
            'date_event'   => $dateInput,
            'lieu'         => $_POST['lieu'] ?? '',
            'capacite_max' => $_POST['capacite_max'] ?? 0,
        ]);
    } elseif ($action === 'decaler_evenement') {
        $idEvenement = (int) ($_POST['id_evenement'] ?? 0);
        $dateInput = str_replace('T', ' ', trim($_POST['nouvelle_date'] ?? ''));
        if (strlen($dateInput) === 16) {
            $dateInput .= ':00';
        }
        $feedback = $evenementService->decalerEvenement($idEvenement, $idClub, $dateInput);
    } elseif ($action === 'supprimer_evenement') {
        $idEvenement = (int) ($_POST['id_evenement'] ?? 0);
        $feedback = $evenementService->supprimerEvenement($idEvenement, $idClub);
    }
}

$evenements = $evenementService->getEvenementsParClub($idClub);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Événements du club</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Gestion des événements — <?= htmlspecialchars($_SESSION['user_nom']) ?></h1>
        <div class="btn-group">
            <a href="club_evenements.php?switch_role=CLUB" class="btn btn-outline-primary btn-sm active">Vue Club</a>
            <a href="admin_evenements.php?switch_role=ADMIN" class="btn btn-outline-dark btn-sm">Vue Admin</a>
            <a href="etudiant_evenements.php?switch_role=ETUDIANT" class="btn btn-outline-success btn-sm">Vue Étudiant</a>
        </div>
    </div>

    <!-- Sélecteur de club -->
    <div class="card mb-4 shadow-sm border-primary">
        <div class="card-body py-2">
            <form method="GET" action="club_evenements.php" class="row g-2 align-items-center">
                <input type="hidden" name="switch_role" value="CLUB">
                <div class="col-auto">
                    <label for="club_id" class="col-form-label fw-bold">Choisir votre club :</label>
                </div>
                <div class="col-md-5">
                    <select name="club_id" id="club_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <?php foreach ($tousLesClubs as $club): ?>
                            <option value="<?= (int) $club['id'] ?>" <?= (int) $club['id'] === $idClub ? 'selected' : '' ?>>
                                <?= htmlspecialchars($club['nom']) ?><?= !empty($club['categorie']) ? ' (' . htmlspecialchars($club['categorie']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">Changer</button>
                </div>
            </form>
        </div>
    </div>

    <?php require __DIR__ . '/notifications.php'; ?>

    <?php if ($feedback !== null): ?>
        <div class="alert alert-<?= $feedback['ok'] ? 'success' : 'danger' ?>">
            <?= htmlspecialchars($feedback['message']) ?>
        </div>
    <?php endif; ?>

    <div class="card mb-4 shadow-sm">
        <div class="card-header"><strong>Proposer un nouvel événement (<?= htmlspecialchars($_SESSION['user_nom']) ?>)</strong></div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="action" value="creer_evenement">
                <div class="col-md-6">
                    <label class="form-label">Titre *</label>
                    <input type="text" name="titre" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Date et heure *</label>
                    <input type="datetime-local" name="date_event" class="form-control" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Lieu *</label>
                    <input type="text" name="lieu" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Capacité maximale *</label>
                    <input type="number" name="capacite_max" class="form-control" min="1" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Soumettre l'événement</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header"><strong>Mes événements</strong></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th>Titre</th>
                        <th>Date</th>
                        <th>Lieu</th>
                        <th>Inscrits / Capacité</th>
                        <th>Statut</th>
                        <th>Motif de refus</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($evenements)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">Aucun événement enregistré pour ce club.</td></tr>
                    <?php else: ?>
                        <?php foreach ($evenements as $ev): ?>
                            <?php
                            $badge = match ($ev['statut']) {
                                'ACCEPTE' => 'success',
                                'REFUSE'  => 'danger',
                                default   => 'warning text-dark',
                            };
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($ev['titre']) ?></strong></td>
                                <td><?= htmlspecialchars($ev['date_event']) ?></td>
                                <td><?= htmlspecialchars($ev['lieu'] ?? '-') ?></td>
                                <td><?= (int) $ev['nb_inscrits'] ?> / <?= (int) $ev['capacite_max'] ?></td>
                                <td><span class="badge bg-<?= $badge ?>"><?= htmlspecialchars($ev['statut']) ?></span></td>
                                <td><?= htmlspecialchars($ev['motif_refus'] ?? '-') ?></td>
                                <td>
                                    <div class="d-flex flex-column gap-2" style="min-width: 230px;">
                                        <form method="POST" class="d-flex gap-1">
                                            <input type="hidden" name="action" value="decaler_evenement">
                                            <input type="hidden" name="id_evenement" value="<?= (int) $ev['id'] ?>">
                                            <input type="datetime-local"
                                                   name="nouvelle_date"
                                                   value="<?= htmlspecialchars(date('Y-m-d\TH:i', strtotime($ev['date_event']))) ?>"
                                                   class="form-control form-control-sm"
                                                   required>
                                            <button type="submit" class="btn btn-sm btn-warning">Décaler</button>
                                        </form>

                                        <div class="d-flex gap-1">
                                            <a href="participants_evenement.php?id_evenement=<?= (int) $ev['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                                Participants
                                            </a>

                                            <form method="POST" onsubmit="return confirm('Supprimer définitivement cet événement ?');">
                                                <input type="hidden" name="action" value="supprimer_evenement">
                                                <input type="hidden" name="id_evenement" value="<?= (int) $ev['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Éliminer</button>
                                            </form>
                                        </div>
                                    </div>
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