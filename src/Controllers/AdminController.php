<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Security\Auth;
use App\Security\Sanitizer;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Services\UploadService;
use RuntimeException;

/**
 * AEI Administrator endpoints for managing students, club accounts, and event approvals.
 */
final class AdminController extends BaseController
{
    public function students(): never
    {
        Auth::requireRole(['admin']);

        $status = Sanitizer::cleanString($this->request->query('status', 'pending'), 20);
        $allowed = ['all', 'pending', 'active', 'refused', 'rejected', 'suspended'];
        $status = Sanitizer::whitelist($status, $allowed, 'pending');

        $where = $status === 'all' ? '' : ' AND account_status = ?';
        if ($status === 'pending') {
            $where .= ' AND email_verified_at IS NOT NULL';
        }

        $sql = "SELECT id, full_name, email, student_code, faculty, study_year, account_status, email_verified_at, created_at
                FROM users
                WHERE role = 'student'{$where}
                ORDER BY created_at DESC LIMIT 250";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($status === 'all' ? [] : [$status]);

        $this->ok(['students' => $stmt->fetchAll()]);
    }

    public function reviewStudent(): never
    {
        $admin = Auth::requireRole(['admin']);
        $input = $this->input();

        $id = (int)($input['id'] ?? 0);
        $status = Sanitizer::cleanString($input['status'] ?? '', 20);
        $note = Sanitizer::cleanString($input['note'] ?? '', 1000);

        $labels = [
            'active' => 'acceptée',
            'refused' => 'refusée',
            'rejected' => 'rejetée',
            'suspended' => 'suspendue',
        ];
        if (!isset($labels[$status])) {
            throw new RuntimeException('Décision invalide.');
        }

        $stmt = $this->db->prepare(
            "SELECT id, full_name FROM users WHERE id = ? AND role = 'student' AND email_verified_at IS NOT NULL"
        );
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            throw new RuntimeException('Étudiant introuvable ou e-mail non vérifié.');
        }

        $this->db->prepare('UPDATE users SET account_status = ? WHERE id = ?')->execute([$status, $id]);

        $message = 'Ta demande de compte étudiant a été ' . $labels[$status] . '.' . ($note !== '' ? ' Motif : ' . $note : '');
        NotificationService::notifyUser(
            $id,
            'Décision AEI sur ton compte',
            $message,
            $status === 'active' ? 'success' : 'warning',
            '#student/dashboard'
        );
        AuditService::record((int)$admin['id'], 'student.reviewed', 'user', $id, ['status' => $status, 'note' => $note]);

        $this->ok(['message' => 'Décision enregistrée.']);
    }

    public function clubs(): never
    {
        Auth::requireRole(['admin']);

        $clubs = $this->db->query(
            "SELECT c.*, u.email AS account_email,
                (SELECT COUNT(*) FROM memberships m WHERE m.club_id = c.id AND m.status = 'accepted') AS member_count
             FROM clubs c
             JOIN users u ON u.id = c.account_user_id
             ORDER BY c.created_at DESC"
        )->fetchAll();

        $this->ok(['clubs' => $clubs]);
    }

    public function createClub(): never
    {
        $admin = Auth::requireRole(['admin']);
        $input = $this->input();

        $name = Sanitizer::cleanString($input['name'] ?? '', 160);
        $email = strtolower(Sanitizer::cleanString($input['email'] ?? '', 190));
        $password = (string)($input['password'] ?? '');
        $category = Sanitizer::cleanString($input['category'] ?? 'Autre', 80);
        $faculty = Sanitizer::cleanString($input['faculty'] ?? '', 120);
        $description = Sanitizer::cleanString($input['description'] ?? '', 5000);

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Nom du club et e-mail du compte obligatoires.');
        }

        Sanitizer::validatePassword($password, false, 'Le mot de passe initial');

        $allowedCategories = (array)Config::get('domain.club_categories', ['Autre']);
        $category = Sanitizer::whitelist($category, $allowedCategories, 'Autre');

        $exists = $this->db->prepare('SELECT id FROM users WHERE email = ?');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            throw new RuntimeException('Cet e-mail est déjà utilisé.');
        }

        $logo = UploadService::uploadImage('logo', 'clubs');

        $this->db->beginTransaction();
        $this->db->prepare(
            "INSERT INTO users (role, full_name, email, password_hash, account_status, email_verified_at)
             VALUES ('club', ?, ?, ?, 'active', NOW())"
        )->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        $userId = (int)$this->db->lastInsertId();

        $slug = Sanitizer::slugify($name);
        $this->db->prepare(
            "INSERT INTO clubs (account_user_id, name, slug, category, faculty, description, logo_path, contact_email, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')"
        )->execute([$userId, $name, $slug, $category, $faculty, $description, $logo, $email]);
        $clubId = (int)$this->db->lastInsertId();
        $this->db->commit();

        AuditService::record((int)$admin['id'], 'club.created', 'club', $clubId, ['name' => $name, 'email' => $email]);

        $this->ok([
            'message' => 'Compte Club créé. Les identifiants peuvent être transmis au bureau du club.',
            'club_id' => $clubId,
        ], 201);
    }

    public function toggleClub(): never
    {
        $admin = Auth::requireRole(['admin']);
        $input = $this->input();

        $id = (int)($input['id'] ?? 0);
        $status = Sanitizer::cleanString($input['status'] ?? '', 20);
        if (!in_array($status, ['active', 'suspended', 'archived'], true)) {
            throw new RuntimeException('Statut invalide.');
        }

        $this->db->prepare('UPDATE clubs SET status = ? WHERE id = ?')->execute([$status, $id]);
        $ownerStmt = $this->db->prepare('SELECT account_user_id FROM clubs WHERE id = ?');
        $ownerStmt->execute([$id]);
        $ownerId = $ownerStmt->fetchColumn();

        if ($ownerId) {
            $userStatus = $status === 'active' ? 'active' : 'suspended';
            $this->db->prepare('UPDATE users SET account_status = ? WHERE id = ?')->execute([$userStatus, (int)$ownerId]);
            NotificationService::notifyUser(
                (int)$ownerId,
                'Statut du club modifié',
                "Le statut de ton club a été mis à jour : {$status}.",
                $status === 'active' ? 'success' : 'warning'
            );
        }

        AuditService::record((int)$admin['id'], 'club.status_changed', 'club', $id, ['status' => $status]);
        $this->ok(['message' => 'Statut du club mis à jour.']);
    }

    public function events(): never
    {
        Auth::requireRole(['admin']);

        $events = $this->db->query(
            "SELECT e.*, c.name AS club_name
             FROM events e
             JOIN clubs c ON c.id = e.club_id
             ORDER BY FIELD(e.status, 'pending', 'accepted', 'refused', 'rejected', 'draft'), e.event_date DESC
             LIMIT 300"
        )->fetchAll();

        $this->ok(['events' => $events]);
    }

    public function reviewEvent(): never
    {
        $admin = Auth::requireRole(['admin']);
        $input = $this->input();

        $id = (int)($input['id'] ?? 0);
        $status = Sanitizer::cleanString($input['status'] ?? '', 20);
        $note = Sanitizer::cleanString($input['note'] ?? '', 1000);

        if (!in_array($status, ['accepted', 'refused', 'rejected'], true)) {
            throw new RuntimeException('Décision invalide.');
        }

        $stmt = $this->db->prepare(
            'SELECT e.title, c.account_user_id FROM events e JOIN clubs c ON c.id = e.club_id WHERE e.id = ?'
        );
        $stmt->execute([$id]);
        $target = $stmt->fetch();
        if (!$target) {
            throw new RuntimeException('Événement introuvable.');
        }

        $this->db->prepare(
            'UPDATE events SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?'
        )->execute([$status, $note !== '' ? $note : null, $admin['id'], $id]);

        $decision = $status === 'accepted' ? 'acceptée' : 'refusée';
        $message = "La proposition « {$target['title']} » a été {$decision}." . ($note !== '' ? " Motif : {$note}" : '');
        NotificationService::notifyUser(
            (int)$target['account_user_id'],
            'Décision AEI sur un événement',
            $message,
            $status === 'accepted' ? 'success' : 'warning',
            '#club/events'
        );

        AuditService::record((int)$admin['id'], 'event.reviewed', 'event', $id, ['status' => $status, 'note' => $note]);
        $this->ok(['message' => 'Décision enregistrée.']);
    }
}
