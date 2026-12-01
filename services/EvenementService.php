<?php

require_once __DIR__ . '/NotificationService.php';

class EvenementService
{
    private PDO $pdo;
    private NotificationService $notificationService;

    public function __construct(PDO $pdo, ?NotificationService $notificationService = null)
    {
        $this->pdo = $pdo;
        $this->notificationService = $notificationService ?? new NotificationService($pdo);
    }

    /**
     * Crée un événement en statut EN_ATTENTE et notifie le ou les administrateurs.
     */
    public function creerEvenement(int $idClub, array $donnees): array
    {
        $titre = trim($donnees['titre'] ?? '');
        $description = trim($donnees['description'] ?? '');
        $dateEvent = trim($donnees['date_event'] ?? '');
        $lieu = trim($donnees['lieu'] ?? '');
        $capaciteMax = (int) ($donnees['capacite_max'] ?? 0);

        if ($titre === '' || $dateEvent === '' || $lieu === '' || $capaciteMax <= 0) {
            return ['ok' => false, 'message' => 'Veuillez renseigner un titre, une date, un lieu et une capacité valide.'];
        }

        $sql = "INSERT INTO evenement (id_club, titre, description, date_event, lieu, capacite_max, statut)
                VALUES (:id_club, :titre, :description, :date_event, :lieu, :capacite_max, 'EN_ATTENTE')";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_club'      => $idClub,
            ':titre'        => $titre,
            ':description'  => $description !== '' ? $description : null,
            ':date_event'   => $dateEvent,
            ':lieu'         => $lieu,
            ':capacite_max' => $capaciteMax,
        ]);

        $idEvenement = (int) $this->pdo->lastInsertId();

        $admins = $this->pdo->query("SELECT id FROM utilisateur WHERE role = 'ADMIN' AND statut_compte = 'ACTIF'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $idAdmin) {
            $this->notificationService->creerNotification(
                (int) $idAdmin,
                "Nouvelle demande d'événement : « {$titre} »."
            );
        }

        return ['ok' => true, 'id' => $idEvenement, 'message' => 'Événement soumis, en attente de validation.'];
    }

    /**
     * Récupère les événements en attente de validation pour l'administrateur.
     */
    public function getEvenementsEnAttente(): array
    {
        $sql = "SELECT e.*, u.nom AS nom_club, c.categorie
                FROM evenement e
                JOIN club c ON c.id = e.id_club
                JOIN utilisateur u ON u.id = c.id
                WHERE e.statut = 'EN_ATTENTE'
                ORDER BY e.date_event ASC, e.id DESC";
        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Accepte ou refuse un événement et notifie le club.
     */
    public function traiterEvenement(int $idEvenement, string $decision, ?string $motifRefus = null): array
    {
        $decision = strtoupper(trim($decision));
        if (!in_array($decision, ['ACCEPTE', 'REFUSE'], true)) {
            return ['ok' => false, 'message' => 'Décision invalide.'];
        }

        $motifClean = trim((string) $motifRefus);
        if ($decision === 'REFUSE' && $motifClean === '') {
            return ['ok' => false, 'message' => 'Veuillez indiquer un motif de refus.'];
        }

        $stmtSelect = $this->pdo->prepare("SELECT id, id_club, titre FROM evenement WHERE id = :id");
        $stmtSelect->execute([':id' => $idEvenement]);
        $evenement = $stmtSelect->fetch(PDO::FETCH_ASSOC);

        if (!$evenement) {
            return ['ok' => false, 'message' => 'Événement introuvable.'];
        }

        $sqlUpdate = "UPDATE evenement
                      SET statut = :statut,
                          motif_refus = :motif_refus
                      WHERE id = :id";
        $stmtUpdate = $this->pdo->prepare($sqlUpdate);
        $stmtUpdate->execute([
            ':statut'      => $decision,
            ':motif_refus' => $decision === 'REFUSE' ? $motifClean : null,
            ':id'          => $idEvenement,
        ]);

        $idClub = (int) $evenement['id_club'];
        $titre = $evenement['titre'];

        if ($decision === 'ACCEPTE') {
            $this->notificationService->creerNotification(
                $idClub,
                "Votre événement « {$titre} » a été accepté."
            );
            return ['ok' => true, 'message' => 'Événement accepté.'];
        }

        $this->notificationService->creerNotification(
            $idClub,
            "Votre événement « {$titre} » a été refusé. Motif : {$motifClean}"
        );
        return ['ok' => true, 'message' => 'Événement refusé avec motif.'];
    }

    /**
     * Liste les événements acceptés avec le nombre d'inscrits actifs et les places restantes.
     */
    public function getEvenementsAcceptes(): array
    {
        $sql = "SELECT e.*,
                       u.nom AS nom_club,
                       c.categorie,
                       COUNT(p.id) AS nb_inscrits
                FROM evenement e
                JOIN club c ON c.id = e.id_club
                JOIN utilisateur u ON u.id = c.id
                LEFT JOIN participation p
                       ON p.id_evenement = e.id
                      AND p.statut != 'ANNULE'
                WHERE e.statut = 'ACCEPTE'
                GROUP BY e.id, u.nom, c.categorie
                ORDER BY e.date_event ASC, e.id DESC";
        $stmt = $this->pdo->query($sql);
        $evenements = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($evenements as &$ev) {
            $placesRestantes = max(0, (int) $ev['capacite_max'] - (int) $ev['nb_inscrits']);
            $ev['places_restantes'] = $placesRestantes;
        }
        unset($ev);

        return $evenements;
    }

    /**
     * Inscrit un étudiant à un événement accepté si non déjà inscrit et s'il reste des places.
     */
    public function inscrireEtudiant(int $idEtudiant, int $idEvenement): array
    {
        $stmtEv = $this->pdo->prepare("SELECT id, titre, capacite_max, statut FROM evenement WHERE id = :id");
        $stmtEv->execute([':id' => $idEvenement]);
        $evenement = $stmtEv->fetch(PDO::FETCH_ASSOC);

        if (!$evenement || $evenement['statut'] !== 'ACCEPTE') {
            return ['ok' => false, 'message' => 'Cet événement n\'est pas disponible à l\'inscription.'];
        }

        $stmtCheck = $this->pdo->prepare("SELECT id, statut FROM participation WHERE id_etudiant = :id_etudiant AND id_evenement = :id_evenement");
        $stmtCheck->execute([
            ':id_etudiant'  => $idEtudiant,
            ':id_evenement' => $idEvenement,
        ]);
        $existante = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if ($existante && $existante['statut'] !== 'ANNULE') {
            return ['ok' => false, 'message' => 'Vous êtes déjà inscrit à cet événement.'];
        }

        $stmtCount = $this->pdo->prepare("SELECT COUNT(*) FROM participation WHERE id_evenement = :id_evenement AND statut != 'ANNULE'");
        $stmtCount->execute([':id_evenement' => $idEvenement]);
        $nbInscrits = (int) $stmtCount->fetchColumn();

        if ($nbInscrits >= (int) $evenement['capacite_max']) {
            return ['ok' => false, 'message' => 'L\'événement est complet.'];
        }

        if ($existante) {
            $stmtUpd = $this->pdo->prepare("UPDATE participation SET statut = 'INSCRIT', date_inscription = CURRENT_TIMESTAMP WHERE id = :id");
            $stmtUpd->execute([':id' => $existante['id']]);
        } else {
            $stmtIns = $this->pdo->prepare("INSERT INTO participation (id_etudiant, id_evenement, statut) VALUES (:id_etudiant, :id_evenement, 'INSCRIT')");
            $stmtIns->execute([
                ':id_etudiant'  => $idEtudiant,
                ':id_evenement' => $idEvenement,
            ]);
        }

        return ['ok' => true, 'message' => 'Inscription confirmée à l\'événement « ' . $evenement['titre'] . ' ».'];
    }

    /**
     * Récupère tous les événements d'un club donné.
     */
    public function getEvenementsParClub(int $idClub): array
    {
        $sql = "SELECT e.*,
                       COUNT(p.id) AS nb_inscrits
                FROM evenement e
                LEFT JOIN participation p
                       ON p.id_evenement = e.id
                      AND p.statut != 'ANNULE'
                WHERE e.id_club = :id_club
                GROUP BY e.id
                ORDER BY e.date_event DESC, e.id DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_club' => $idClub]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Liste les participants inscrits à un événement appartenant au club.
     */
    public function getParticipantsEvenement(int $idEvenement, int $idClub): array
    {
        $sql = "SELECT p.id AS id_participation,
                       p.date_inscription,
                       p.statut,
                       e.id AS id_etudiant,
                       e.prenom,
                       u.nom,
                       u.email,
                       e.cne,
                       e.filiere,
                       e.niveau
                FROM participation p
                JOIN evenement ev ON ev.id = p.id_evenement
                JOIN etudiant e ON e.id = p.id_etudiant
                JOIN utilisateur u ON u.id = e.id
                WHERE p.id_evenement = :id_evenement
                  AND ev.id_club = :id_club
                ORDER BY p.date_inscription ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_evenement' => $idEvenement,
            ':id_club'      => $idClub,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Modifie le statut d'une participation pour un événement du club.
     */
    public function modifierStatutParticipation(int $idParticipation, string $statut, int $idClub): array
    {
        $statut = strtoupper(trim($statut));
        $statutsAutorises = ['INSCRIT', 'PRESENT', 'ABSENT', 'ANNULE'];

        if (!in_array($statut, $statutsAutorises, true)) {
            return ['ok' => false, 'message' => 'Statut de participation invalide.'];
        }

        $sqlCheck = "SELECT p.id, p.statut
                     FROM participation p
                     JOIN evenement ev ON ev.id = p.id_evenement
                     WHERE p.id = :id_participation
                       AND ev.id_club = :id_club";
        $stmtCheck = $this->pdo->prepare($sqlCheck);
        $stmtCheck->execute([
            ':id_participation' => $idParticipation,
            ':id_club'          => $idClub,
        ]);
        $participation = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$participation) {
            return ['ok' => false, 'message' => 'Participation introuvable ou non autorisée.'];
        }

        if ($participation['statut'] === $statut) {
            return ['ok' => true, 'message' => 'Le statut est déjà défini sur ' . $statut . '.'];
        }

        $sql = "UPDATE participation p
                JOIN evenement ev ON ev.id = p.id_evenement
                SET p.statut = :statut
                WHERE p.id = :id_participation
                  AND ev.id_club = :id_club";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':statut'           => $statut,
            ':id_participation' => $idParticipation,
            ':id_club'          => $idClub,
        ]);

        return ['ok' => true, 'message' => 'Statut de participation mis à jour.'];
    }

    /**
     * Décale la date d'un événement appartenant au club,
     * notifie l'administrateur et les étudiants inscrits,
     * et repasse l'événement en EN_ATTENTE s'il était déjà accepté.
     */
    public function decalerEvenement(int $idEvenement, int $idClub, string $nouvelleDate): array
    {
        $dateClean = trim($nouvelleDate);
        if ($dateClean === '') {
            return ['ok' => false, 'message' => 'Veuillez renseigner une nouvelle date et heure.'];
        }

        $stmt = $this->pdo->prepare("SELECT id, titre, statut FROM evenement WHERE id = :id AND id_club = :id_club");
        $stmt->execute([
            ':id'      => $idEvenement,
            ':id_club' => $idClub,
        ]);
        $evenement = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$evenement) {
            return ['ok' => false, 'message' => 'Événement introuvable ou non autorisé.'];
        }

        $nouveauStatut = ($evenement['statut'] === 'ACCEPTE') ? 'EN_ATTENTE' : $evenement['statut'];

        $sql = "UPDATE evenement
                SET date_event = :date_event,
                    statut = :statut,
                    motif_refus = NULL
                WHERE id = :id AND id_club = :id_club";
        $stmtUpd = $this->pdo->prepare($sql);
        $stmtUpd->execute([
            ':date_event' => $dateClean,
            ':statut'     => $nouveauStatut,
            ':id'         => $idEvenement,
            ':id_club'    => $idClub,
        ]);

        $titre = $evenement['titre'];

        // Notifier les administrateurs actifs
        $admins = $this->pdo->query("SELECT id FROM utilisateur WHERE role = 'ADMIN' AND statut_compte = 'ACTIF'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $idAdmin) {
            $msgAdmin = ($nouveauStatut === 'EN_ATTENTE')
                ? "Modification : l'événement « {$titre} » a été décalé au {$dateClean} et nécessite une nouvelle validation."
                : "Modification : la date de l'événement « {$titre} » a été décalée au {$dateClean}.";
            $this->notificationService->creerNotification((int) $idAdmin, $msgAdmin);
        }

        // Notifier les étudiants inscrits (non annulés)
        $stmtEtudiants = $this->pdo->prepare(
            "SELECT DISTINCT id_etudiant
             FROM participation
             WHERE id_evenement = :id_evenement
               AND statut != 'ANNULE'"
        );
        $stmtEtudiants->execute([':id_evenement' => $idEvenement]);
        $etudiants = $stmtEtudiants->fetchAll(PDO::FETCH_COLUMN);

        foreach ($etudiants as $idEtudiant) {
            $this->notificationService->creerNotification(
                (int) $idEtudiant,
                "Mise à jour : l'événement « {$titre} » a été décalé au {$dateClean}."
            );
        }

        if ($nouveauStatut === 'EN_ATTENTE') {
            return ['ok' => true, 'message' => 'Événement décalé, remis en attente de validation et admin/inscrits notifiés.'];
        }

        return ['ok' => true, 'message' => 'Date mise à jour et admin/inscrits notifiés.'];
    }

    /**
     * Supprime un événement appartenant au club après avoir notifié
     * l'administrateur et les étudiants inscrits.
     */
    public function supprimerEvenement(int $idEvenement, int $idClub): array
    {
        $stmtCheck = $this->pdo->prepare("SELECT id, titre FROM evenement WHERE id = :id AND id_club = :id_club");
        $stmtCheck->execute([
            ':id'      => $idEvenement,
            ':id_club' => $idClub,
        ]);
        $evenement = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$evenement) {
            return ['ok' => false, 'message' => 'Événement introuvable ou non autorisé.'];
        }

        $titre = $evenement['titre'];

        $stmtEtudiants = $this->pdo->prepare(
            "SELECT DISTINCT id_etudiant
             FROM participation
             WHERE id_evenement = :id_evenement
               AND statut != 'ANNULE'"
        );
        $stmtEtudiants->execute([':id_evenement' => $idEvenement]);
        $etudiants = $stmtEtudiants->fetchAll(PDO::FETCH_COLUMN);

        $admins = $this->pdo->query("SELECT id FROM utilisateur WHERE role = 'ADMIN' AND statut_compte = 'ACTIF'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $idAdmin) {
            $this->notificationService->creerNotification(
                (int) $idAdmin,
                "Modification : l'événement « {$titre} » a été supprimé par le club."
            );
        }

        foreach ($etudiants as $idEtudiant) {
            $this->notificationService->creerNotification(
                (int) $idEtudiant,
                "Annulation : l'événement « {$titre} » auquel vous étiez inscrit a été supprimé."
            );
        }

        $stmtPart = $this->pdo->prepare("DELETE FROM participation WHERE id_evenement = :id_evenement");
        $stmtPart->execute([':id_evenement' => $idEvenement]);

        $stmtDel = $this->pdo->prepare("DELETE FROM evenement WHERE id = :id AND id_club = :id_club");
        $stmtDel->execute([
            ':id'      => $idEvenement,
            ':id_club' => $idClub,
        ]);

        return ['ok' => true, 'message' => "L'événement « {$titre} » a été supprimé et les personnes concernées ont été notifiées."];
    }
}