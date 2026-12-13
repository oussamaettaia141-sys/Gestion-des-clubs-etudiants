<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Security\Auth;
use App\Security\Sanitizer;
use App\Services\AuditService;
use App\Services\ClubService;
use App\Services\NotificationService;
use RuntimeException;

/**
 * Handles student club membership requests, cancellations, and club-level decisions.
 */
final class MembershipController extends BaseController
{
    public function list(): never
    {
        $user = Auth::requireRole(['student', 'club']);

        if ($user['role'] === 'student') {
            $stmt = $this->db->prepare(
                'SELECT m.*, c.name AS club_name, c.logo_path, c.category
                 FROM memberships m
                 JOIN clubs c ON c.id = m.club_id
                 WHERE m.student_id = ?
                 ORDER BY m.created_at DESC'
            );
            $stmt->execute([$user['id']]);
            $this->ok(['memberships' => $stmt->fetchAll()]);
        }

        $club = ClubService::requireClubForUser((int)$user['id']);
        $stmt = $this->db->prepare(
            "SELECT m.*, u.full_name, u.email, u.student_code, u.faculty, u.study_year
             FROM memberships m
             JOIN users u ON u.id = m.student_id
             WHERE m.club_id = ?
             ORDER BY FIELD(m.status, 'pending', 'accepted', 'refused', 'rejected'), m.created_at DESC"
        );
        $stmt->execute([$club['id']]);

        $this->ok(['memberships' => $stmt->fetchAll()]);
    }

    public function request(): never
    {
        $student = Auth::requireRole(['student']);
        if ($student['account_status'] !== 'active') {
            throw new RuntimeException('Ton compte attend encore la validation AEI.');
        }

        $input = $this->input();
        $clubId = (int)($input['club_id'] ?? 0);
        $pole = Sanitizer::cleanString($input['pole'] ?? '', 120);
        $motivation = Sanitizer::cleanString($input['motivation'] ?? '', 2000);

        $clubStmt = $this->db->prepare("SELECT id, name, account_user_id FROM clubs WHERE id = ? AND status = 'active'");
        $clubStmt->execute([$clubId]);
        $club = $clubStmt->fetch();
        if (!$club) {
            throw new RuntimeException('Club indisponible.');
        }

        $existingStmt = $this->db->prepare('SELECT id, status FROM memberships WHERE student_id = ? AND club_id = ?');
        $existingStmt->execute([$student['id'], $clubId]);
        $existing = $existingStmt->fetch();

        if ($existing && in_array($existing['status'], ['pending', 'accepted'], true)) {
            throw new RuntimeException('Tu as déjà une demande ou une adhésion pour ce club.');
        }

        if ($existing) {
            $this->db->prepare(
                "UPDATE memberships SET desired_pole = ?, motivation = ?, status = 'pending', reviewed_by = NULL, reviewed_at = NULL WHERE id = ?"
            )->execute([$pole, $motivation, $existing['id']]);
        } else {
            $this->db->prepare(
                "INSERT INTO memberships (student_id, club_id, desired_pole, motivation, status) VALUES (?, ?, ?, ?, 'pending')"
            )->execute([$student['id'], $clubId, $pole, $motivation]);
        }

        NotificationService::notifyUser(
            (int)$club['account_user_id'],
            'Nouvelle demande d’adhésion',
            "{$student['full_name']} souhaite rejoindre {$club['name']}.",
            'info',
            '#club/members'
        );
        AuditService::record((int)$student['id'], 'membership.requested', 'club', $clubId);

        $this->ok(['message' => 'Ta demande d’adhésion a été envoyée.'], 201);
    }

    public function cancel(): never
    {
        $student = Auth::requireRole(['student']);
        $input = $this->input();
        $id = (int)($input['id'] ?? 0);

        $stmt = $this->db->prepare("SELECT id FROM memberships WHERE id = ? AND student_id = ? AND status = 'pending'");
        $stmt->execute([$id, $student['id']]);
        if (!$stmt->fetch()) {
            throw new RuntimeException('Seules les demandes en attente peuvent être annulées.');
        }

        $this->db->prepare("UPDATE memberships SET status = 'cancelled' WHERE id = ?")->execute([$id]);
        $this->ok(['message' => 'Ta demande a été annulée.']);
    }

    public function review(): never
    {
        $clubUser = Auth::requireRole(['club']);
        $club = ClubService::requireClubForUser((int)$clubUser['id']);
        $input = $this->input();

        $id = (int)($input['id'] ?? 0);
        $status = Sanitizer::cleanString($input['status'] ?? '', 20);
        if (!in_array($status, ['accepted', 'refused'], true)) {
            throw new RuntimeException('Décision invalide.');
        }

        $stmt = $this->db->prepare("SELECT student_id FROM memberships WHERE id = ? AND club_id = ? AND status = 'pending'");
        $stmt->execute([$id, $club['id']]);
        $target = $stmt->fetch();
        if (!$target) {
            throw new RuntimeException('Demande introuvable.');
        }

        $this->db->prepare('UPDATE memberships SET status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?')
            ->execute([$status, $clubUser['id'], $id]);

        $decision = $status === 'accepted' ? 'accepté' : 'refusé';
        NotificationService::notifyUser(
            (int)$target['student_id'],
            'Réponse à ta demande d’adhésion',
            "Le club {$club['name']} a {$decision} ta demande.",
            $status === 'accepted' ? 'success' : 'warning',
            '#student/memberships'
        );
        AuditService::record((int)$clubUser['id'], 'membership.reviewed', 'membership', $id, ['status' => $status]);

        $this->ok(['message' => 'Demande mise à jour.']);
    }
}
