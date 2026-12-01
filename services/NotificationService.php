<?php

class NotificationService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Crée une notification pour un utilisateur donné.
     */
    public function creerNotification(int $idUtilisateur, string $message): bool
    {
        $sql = "INSERT INTO notification (id_utilisateur, message) VALUES (:id_utilisateur, :message)";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':id_utilisateur' => $idUtilisateur,
            ':message'        => trim($message),
        ]);
    }

    /**
     * Récupère les notifications d'un utilisateur (les plus récentes en premier).
     */
    public function getNotificationsUtilisateur(int $idUtilisateur, bool $uniquementNonLues = false): array
    {
        $sql = "SELECT id, id_utilisateur, message, date_envoi, lue
                FROM notification
                WHERE id_utilisateur = :id_utilisateur";

        if ($uniquementNonLues) {
            $sql .= " AND lue = 0";
        }

        $sql .= " ORDER BY date_envoi DESC, id DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_utilisateur' => $idUtilisateur]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Compte le nombre de notifications non lues d'un utilisateur.
     */
    public function compterNonLues(int $idUtilisateur): int
    {
        $sql = "SELECT COUNT(*) FROM notification WHERE id_utilisateur = :id_utilisateur AND lue = 0";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_utilisateur' => $idUtilisateur]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Marque une notification comme lue (en vérifiant qu'elle appartient bien à l'utilisateur).
     */
    public function marquerLue(int $idNotification, int $idUtilisateur): bool
    {
        $sql = "UPDATE notification
                SET lue = 1
                WHERE id = :id AND id_utilisateur = :id_utilisateur";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':id'             => $idNotification,
            ':id_utilisateur' => $idUtilisateur,
        ]);
    }
}