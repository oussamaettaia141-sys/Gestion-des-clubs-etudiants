<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../services/NotificationService.php';
require_once __DIR__ . '/_session_test.php';

$notifService = new NotificationService($pdo);
$userId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['marquer_lue_id'])) {
    $notifId = (int) $_POST['marquer_lue_id'];
    $notifService->marquerLue($notifId, $userId);
    header('Location: ' . $_SERVER['PHP_SELF'] . '?role=' . urlencode($_SESSION['role']));
    exit;
}

$notifications = $notifService->getNotificationsUtilisateur($userId, false);
$nonLuesCount = $notifService->compterNonLues($userId);
?>

<div class="card mb-4 shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center bg-light">
        <strong>Notifications (<?= htmlspecialchars($_SESSION['user_nom']) ?>)</strong>
        <span class="badge bg-primary"><?= $nonLuesCount ?> non lue(s)</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($notifications)): ?>
            <p class="text-muted p-3 mb-0">Aucune notification pour le moment.</p>
        <?php else: ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($notifications as $notif): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center <?= (int) $notif['lue'] === 0 ? 'list-group-item-warning' : '' ?>">
                        <div>
                            <div><?= htmlspecialchars($notif['message']) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($notif['date_envoi']) ?></small>
                        </div>
                        <?php if ((int) $notif['lue'] === 0): ?>
                            <form method="POST" class="ms-3">
                                <input type="hidden" name="marquer_lue_id" value="<?= (int) $notif['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-success">Marquer comme lue</button>
                            </form>
                        <?php else: ?>
                            <span class="badge bg-secondary">Lue</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>