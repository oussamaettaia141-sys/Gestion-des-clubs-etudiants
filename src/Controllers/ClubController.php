<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Security\Auth;
use App\Security\Sanitizer;
use App\Services\AuditService;
use App\Services\ClubService;
use App\Services\UploadService;
use RuntimeException;

/**
 * Handles club listings, public/student club detail views, and club profile management.
 */
final class ClubController extends BaseController
{
    public function list(): never
    {
        $user = Auth::user();
        $clubs = $this->db->query(
            "SELECT c.id, c.name, c.slug, c.category, c.faculty, c.description, c.logo_path, c.cover_path, c.status,
                (SELECT COUNT(*) FROM memberships m WHERE m.club_id = c.id AND m.status = 'accepted') AS member_count
             FROM clubs c
             WHERE c.status = 'active'
             ORDER BY c.name"
        )->fetchAll();

        if ($user && $user['role'] === 'student') {
            $stmt = $this->db->prepare('SELECT club_id, status FROM memberships WHERE student_id = ?');
            $stmt->execute([$user['id']]);
            $membershipMap = [];
            foreach ($stmt->fetchAll() as $row) {
                $membershipMap[(int)$row['club_id']] = $row['status'];
            }
            foreach ($clubs as &$club) {
                $club['my_status'] = $membershipMap[(int)$club['id']] ?? null;
            }
            unset($club);
        }

        $this->ok(['clubs' => $clubs]);
    }

    public function detail(): never
    {
        $clubId = (int)$this->request->query('id', 0);
        $user = Auth::user();

        $stmt = $this->db->prepare(
            "SELECT c.*,
                (SELECT COUNT(*) FROM memberships m WHERE m.club_id = c.id AND m.status = 'accepted') AS member_count
             FROM clubs c WHERE c.id = ?"
        );
        $stmt->execute([$clubId]);
        $club = $stmt->fetch();

        if (!$club) {
            throw new RuntimeException('Club introuvable.');
        }
        if ($club['status'] !== 'active' && !($user && $user['role'] === 'admin')) {
            throw new RuntimeException('Ce club n’est pas disponible.');
        }
        if ($user && $user['role'] === 'club') {
            $own = ClubService::requireClubForUser((int)$user['id']);
            if ((int)$own['id'] !== $clubId) {
                throw new RuntimeException('Accès non autorisé à ce profil.');
            }
        }

        $polesStmt = $this->db->prepare('SELECT name, description FROM club_poles WHERE club_id = ? ORDER BY display_order');
        $polesStmt->execute([$clubId]);
        $club['poles'] = $polesStmt->fetchAll();

        $boardStmt = $this->db->prepare('SELECT full_name, title, email FROM club_board_members WHERE club_id = ? ORDER BY display_order');
        $boardStmt->execute([$clubId]);
        $club['board_members'] = $boardStmt->fetchAll();

        $eventsStmt = $this->db->prepare(
            "SELECT id, title, category, description, event_date, start_time, location, capacity
             FROM events
             WHERE club_id = ? AND status = 'accepted' AND event_date >= CURDATE()
             ORDER BY event_date LIMIT 8"
        );
        $eventsStmt->execute([$clubId]);
        $club['upcoming_events'] = $eventsStmt->fetchAll();

        if ($user && $user['role'] === 'student') {
            $myStmt = $this->db->prepare('SELECT status FROM memberships WHERE club_id = ? AND student_id = ?');
            $myStmt->execute([$clubId, $user['id']]);
            $club['my_status'] = $myStmt->fetchColumn() ?: null;
        }

        $this->ok(['club' => $club]);
    }

    public function profileData(): never
    {
        $clubUser = Auth::requireRole(['club']);
        $club = ClubService::requireClubForUser((int)$clubUser['id']);

        $polesStmt = $this->db->prepare('SELECT name, description, display_order FROM club_poles WHERE club_id = ? ORDER BY display_order');
        $polesStmt->execute([$club['id']]);
        $club['poles'] = $polesStmt->fetchAll();

        $boardStmt = $this->db->prepare('SELECT full_name, title, email, display_order FROM club_board_members WHERE club_id = ? ORDER BY display_order');
        $boardStmt->execute([$club['id']]);
        $club['board_members'] = $boardStmt->fetchAll();

        $this->ok(['club' => $club]);
    }

    public function updateProfile(): never
    {
        $clubUser = Auth::requireRole(['club']);
        $club = ClubService::requireClubForUser((int)$clubUser['id']);
        $input = $this->input();

        $name = Sanitizer::cleanString($input['name'] ?? $club['name'], 160);
        $allowedCategories = (array)Config::get('domain.club_categories', ['Autre']);
        $category = Sanitizer::whitelist(
            Sanitizer::cleanString($input['category'] ?? $club['category'], 80),
            $allowedCategories,
            'Autre'
        );
        $faculty = Sanitizer::cleanString($input['faculty'] ?? '', 120);
        $description = Sanitizer::cleanString($input['description'] ?? '', 10000);
        $objectives = Sanitizer::cleanString($input['objectives'] ?? '', 5000);
        $awards = Sanitizer::cleanString($input['awards'] ?? '', 2000);
        $contact = Sanitizer::cleanString($input['contact_email'] ?? '', 190);
        $phone = Sanitizer::cleanString($input['contact_phone'] ?? '', 40);

        $year = isset($input['founding_year']) && $input['founding_year'] !== ''
            ? (int)$input['founding_year']
            : null;
        if ($year !== null && ($year < 1900 || $year > 2100)) {
            throw new RuntimeException('Année de fondation invalide.');
        }
        if ($contact !== '' && !filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Adresse e-mail de contact invalide.');
        }

        $logo = UploadService::uploadImage('logo', 'clubs');
        $cover = UploadService::uploadImage('cover', 'clubs');

        $poles = is_array($input['pole_name'] ?? null) ? $input['pole_name'] : [];
        $poleDescriptions = is_array($input['pole_description'] ?? null) ? $input['pole_description'] : [];
        $boardNames = is_array($input['board_name'] ?? null) ? $input['board_name'] : [];
        $boardTitles = is_array($input['board_title'] ?? null) ? $input['board_title'] : [];
        $boardEmails = is_array($input['board_email'] ?? null) ? $input['board_email'] : [];

        $this->db->beginTransaction();

        $sql = 'UPDATE clubs SET name = ?, category = ?, faculty = ?, founding_year = ?, description = ?, objectives = ?, awards = ?, contact_email = ?, contact_phone = ?';
        $args = [$name, $category, $faculty, $year, $description, $objectives, $awards, $contact, $phone];
        if ($logo) {
            $sql .= ', logo_path = ?';
            $args[] = $logo;
        }
        if ($cover) {
            $sql .= ', cover_path = ?';
            $args[] = $cover;
        }
        $sql .= ' WHERE id = ?';
        $args[] = $club['id'];
        $this->db->prepare($sql)->execute($args);

        $this->db->prepare('DELETE FROM club_poles WHERE club_id = ?')->execute([$club['id']]);
        $poleInsert = $this->db->prepare('INSERT INTO club_poles (club_id, name, description, display_order) VALUES (?, ?, ?, ?)');
        foreach (array_slice($poles, 0, 15) as $index => $poleName) {
            $cleanedPole = Sanitizer::cleanString($poleName, 120);
            if ($cleanedPole !== '') {
                $poleInsert->execute([
                    $club['id'],
                    $cleanedPole,
                    Sanitizer::cleanString($poleDescriptions[$index] ?? '', 500),
                    $index,
                ]);
            }
        }

        $this->db->prepare('DELETE FROM club_board_members WHERE club_id = ?')->execute([$club['id']]);
        $boardInsert = $this->db->prepare(
            'INSERT INTO club_board_members (club_id, full_name, title, email, display_order) VALUES (?, ?, ?, ?, ?)'
        );
        foreach (array_slice($boardNames, 0, 20) as $index => $memberName) {
            $cleanedName = Sanitizer::cleanString($memberName, 160);
            $cleanedTitle = Sanitizer::cleanString($boardTitles[$index] ?? '', 100);
            $cleanedEmail = Sanitizer::cleanString($boardEmails[$index] ?? '', 190);
            if ($cleanedName !== '' && $cleanedTitle !== '') {
                $boardInsert->execute([
                    $club['id'],
                    $cleanedName,
                    $cleanedTitle,
                    $cleanedEmail !== '' ? $cleanedEmail : null,
                    $index,
                ]);
            }
        }

        $this->db->prepare('UPDATE users SET full_name = ? WHERE id = ?')->execute([$name, $clubUser['id']]);
        $this->db->commit();

        AuditService::record((int)$clubUser['id'], 'club.profile_updated', 'club', (int)$club['id']);
        $this->ok(['message' => 'Profil du club mis à jour.']);
    }
}
