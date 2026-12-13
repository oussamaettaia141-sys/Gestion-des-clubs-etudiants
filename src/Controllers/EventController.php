<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Security\Auth;
use App\Security\Sanitizer;
use App\Services\AuditService;
use App\Services\ClubService;
use App\Services\NotificationService;
use App\Services\UploadService;
use PDOException;
use RuntimeException;

/**
 * Manages club event proposals, public/student event listings, registrations, and attendance.
 */
final class EventController extends BaseController
{
    public function list(): never
    {
        $user = Auth::user();

        if ($user && $user['role'] === 'club') {
            $club = ClubService::requireClubForUser((int)$user['id']);
            $stmt = $this->db->prepare(
                "SELECT e.*,
                    (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status IN ('registered', 'attended')) AS registered_count
                 FROM events e
                 WHERE e.club_id = ?
                 ORDER BY e.event_date DESC"
            );
            $stmt->execute([$club['id']]);
            $events = $stmt->fetchAll();
        } elseif ($user && $user['role'] === 'admin') {
            $events = $this->db->query(
                "SELECT e.*, c.name AS club_name,
                    (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status IN ('registered', 'attended')) AS registered_count
                 FROM events e
                 JOIN clubs c ON c.id = e.club_id
                 ORDER BY e.event_date DESC"
            )->fetchAll();
        } else {
            $events = $this->db->query(
                "SELECT e.*, c.name AS club_name, c.logo_path AS club_logo,
                    (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status IN ('registered', 'attended')) AS registered_count
                 FROM events e
                 JOIN clubs c ON c.id = e.club_id
                 WHERE e.status = 'accepted' AND e.event_date >= CURDATE()
                 ORDER BY e.event_date, e.start_time"
            )->fetchAll();
        }

        if ($user && $user['role'] === 'student') {
            $regStmt = $this->db->prepare('SELECT event_id, status, ticket_code FROM event_registrations WHERE student_id = ?');
            $regStmt->execute([$user['id']]);
            $map = [];
            foreach ($regStmt->fetchAll() as $row) {
                $map[(int)$row['event_id']] = $row;
            }
            foreach ($events as &$event) {
                $event['registration'] = $map[(int)$event['id']] ?? null;
            }
            unset($event);
        }

        $this->ok(['events' => $events]);
    }

    public function create(): never
    {
        $clubUser = Auth::requireRole(['club']);
        $club = ClubService::requireClubForUser((int)$clubUser['id']);
        $input = $this->input();

        $title = Sanitizer::cleanString($input['title'] ?? '', 180);
        $description = Sanitizer::cleanString($input['description'] ?? '', 10000);
        $allowedCategories = (array)Config::get('domain.event_categories', ['Autre']);
        $category = Sanitizer::whitelist(
            Sanitizer::cleanString($input['category'] ?? 'Autre', 80),
            $allowedCategories,
            'Autre'
        );
        $date = Sanitizer::cleanString($input['event_date'] ?? '', 10);
        $start = Sanitizer::cleanString($input['start_time'] ?? '', 8);
        $end = Sanitizer::cleanString($input['end_time'] ?? '', 8);
        $location = Sanitizer::cleanString($input['location'] ?? '', 180);
        $capacity = max(1, min(1000, (int)($input['capacity'] ?? 30)));

        if ($title === '' || $description === '' || $date === '' || $start === '' || $end === '' || $location === '') {
            throw new RuntimeException('Complète tous les champs obligatoires de l’événement.');
        }
        if ($date < date('Y-m-d')) {
            throw new RuntimeException('La date doit être dans le futur.');
        }
        if ($end <= $start) {
            throw new RuntimeException('L’heure de fin doit être après l’heure de début.');
        }

        $poster = UploadService::uploadImage('poster', 'events');
        $status = ($input['submit'] ?? 'draft') === 'submit' ? 'pending' : 'draft';
        $audience = ($input['audience'] ?? 'all_students') === 'club_members' ? 'club_members' : 'all_students';

        $this->db->beginTransaction();

        $this->db->prepare(
            'INSERT INTO events (club_id, created_by, title, category, description, prerequisites, event_date, start_time, end_time, location, capacity, audience, certificate_enabled, poster_path, status, submitted_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $club['id'],
            $clubUser['id'],
            $title,
            $category,
            $description,
            Sanitizer::cleanString($input['prerequisites'] ?? '', 2000),
            $date,
            $start,
            $end,
            $location,
            $capacity,
            $audience,
            !empty($input['certificate_enabled']) ? 1 : 0,
            $poster,
            $status,
            $status === 'pending' ? date('Y-m-d H:i:s') : null,
        ]);

        $eventId = (int)$this->db->lastInsertId();
        $program = $input['program'] ?? [];
        if (is_string($program)) {
            $program = json_decode($program, true) ?? [];
        }
        if (is_array($program)) {
            $stepInsert = $this->db->prepare(
                'INSERT INTO event_program (event_id, title, start_time, display_order) VALUES (?, ?, ?, ?)'
            );
            foreach (array_slice($program, 0, 20) as $index => $step) {
                $stepTitle = Sanitizer::cleanString($step['title'] ?? '', 180);
                if ($stepTitle !== '') {
                    $stepTime = Sanitizer::cleanString($step['time'] ?? '', 8);
                    $stepInsert->execute([$eventId, $stepTitle, $stepTime !== '' ? $stepTime : null, $index]);
                }
            }
        }

        $this->db->commit();

        if ($status === 'pending') {
            NotificationService::notifyAdmins(
                'Nouvel événement à valider',
                "{$club['name']} a soumis « {$title} ».",
                'warning',
                '#admin/events'
            );
        }

        AuditService::record((int)$clubUser['id'], 'event.created', 'event', $eventId, ['status' => $status]);

        $this->ok([
            'message' => $status === 'pending' ? 'Événement soumis à l’AEI pour validation.' : 'Brouillon enregistré.',
            'event_id' => $eventId,
        ], 201);
    }

    public function detail(): never
    {
        $user = Auth::user();
        $eventId = (int)$this->request->query('id', 0);

        $stmt = $this->db->prepare(
            'SELECT e.*, c.name AS club_name, c.logo_path AS club_logo
             FROM events e
             JOIN clubs c ON c.id = e.club_id
             WHERE e.id = ?'
        );
        $stmt->execute([$eventId]);
        $event = $stmt->fetch();

        if (!$event) {
            throw new RuntimeException('Événement introuvable.');
        }

        $allowed = ($event['status'] === 'accepted');
        if ($user && $user['role'] === 'admin') {
            $allowed = true;
        }
        if ($user && $user['role'] === 'club') {
            $owner = ClubService::requireClubForUser((int)$user['id']);
            if ((int)$owner['id'] === (int)$event['club_id']) {
                $allowed = true;
            }
        }
        if (!$allowed) {
            throw new RuntimeException('Cet événement n’est pas publié.');
        }

        $progStmt = $this->db->prepare('SELECT title, start_time, display_order FROM event_program WHERE event_id = ? ORDER BY display_order');
        $progStmt->execute([$eventId]);
        $event['program'] = $progStmt->fetchAll();

        if ($user && $user['role'] === 'student') {
            $regStmt = $this->db->prepare('SELECT status, ticket_code FROM event_registrations WHERE event_id = ? AND student_id = ?');
            $regStmt->execute([$eventId, $user['id']]);
            $event['registration'] = $regStmt->fetch() ?: null;
        }

        $this->ok(['event' => $event]);
    }

    public function register(): never
    {
        $student = Auth::requireRole(['student']);
        if ($student['account_status'] !== 'active') {
            throw new RuntimeException('Ton compte attend encore la validation AEI.');
        }

        $input = $this->input();
        $eventId = (int)($input['event_id'] ?? 0);

        $this->db->beginTransaction();

        $eventStmt = $this->db->prepare(
            "SELECT e.*, c.account_user_id
             FROM events e
             JOIN clubs c ON c.id = e.club_id
             WHERE e.id = ? AND e.status = 'accepted'
             FOR UPDATE"
        );
        $eventStmt->execute([$eventId]);
        $event = $eventStmt->fetch();

        if (!$event) {
            $this->db->rollBack();
            throw new RuntimeException('Cet événement n’est pas disponible à l’inscription.');
        }

        if ($event['audience'] === 'club_members') {
            $memberStmt = $this->db->prepare(
                "SELECT id FROM memberships WHERE student_id = ? AND club_id = ? AND status = 'accepted'"
            );
            $memberStmt->execute([$student['id'], $event['club_id']]);
            if (!$memberStmt->fetch()) {
                $this->db->rollBack();
                throw new RuntimeException('Cet événement est réservé aux membres du club.');
            }
        }

        $countStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status IN ('registered', 'attended')"
        );
        $countStmt->execute([$eventId]);
        $count = (int)$countStmt->fetchColumn();

        $status = $count < (int)$event['capacity'] ? 'registered' : 'waitlisted';
        $ticket = 'UCD-' . strtoupper(bin2hex(random_bytes(4)));

        try {
            $this->db->prepare(
                'INSERT INTO event_registrations (event_id, student_id, status, ticket_code) VALUES (?, ?, ?, ?)'
            )->execute([$eventId, $student['id'], $status, $ticket]);
        } catch (PDOException) {
            $this->db->rollBack();
            throw new RuntimeException('Tu es déjà inscrit à cet événement.');
        }

        $this->db->commit();

        NotificationService::notifyUser(
            (int)$event['account_user_id'],
            'Nouvelle inscription à un événement',
            "{$student['full_name']} s’est inscrit à « {$event['title']} ».",
            'info',
            '#club/participants'
        );

        $this->ok([
            'message' => $status === 'registered'
                ? 'Inscription confirmée.'
                : 'Événement complet : tu es sur la liste d’attente.',
            'ticket_code' => $ticket,
            'status' => $status,
        ], 201);
    }

    public function participants(): never
    {
        $clubUser = Auth::requireRole(['club']);
        $club = ClubService::requireClubForUser((int)$clubUser['id']);
        $eventId = (int)$this->request->query('event_id', 0);

        $eventStmt = $this->db->prepare('SELECT id, title, event_date FROM events WHERE id = ? AND club_id = ?');
        $eventStmt->execute([$eventId, $club['id']]);
        $event = $eventStmt->fetch();
        if (!$event) {
            throw new RuntimeException('Événement introuvable.');
        }

        $partStmt = $this->db->prepare(
            'SELECT r.id, r.status, r.ticket_code, r.registered_at, u.full_name, u.email, u.student_code
             FROM event_registrations r
             JOIN users u ON u.id = r.student_id
             WHERE r.event_id = ?
             ORDER BY r.registered_at'
        );
        $partStmt->execute([$eventId]);

        $this->ok([
            'event' => $event,
            'participants' => $partStmt->fetchAll(),
        ]);
    }

    public function attendance(): never
    {
        $clubUser = Auth::requireRole(['club']);
        $club = ClubService::requireClubForUser((int)$clubUser['id']);
        $input = $this->input();

        $id = (int)($input['registration_id'] ?? 0);
        $status = Sanitizer::cleanString($input['status'] ?? 'attended', 20);
        if (!in_array($status, ['attended', 'absent'], true)) {
            throw new RuntimeException('Statut de présence invalide.');
        }

        $stmt = $this->db->prepare(
            'SELECT r.id FROM event_registrations r JOIN events e ON e.id = r.event_id WHERE r.id = ? AND e.club_id = ?'
        );
        $stmt->execute([$id, $club['id']]);
        if (!$stmt->fetch()) {
            throw new RuntimeException('Inscription introuvable.');
        }

        $this->db->prepare(
            "UPDATE event_registrations SET status = ?, attended_at = IF(? = 'attended', NOW(), NULL) WHERE id = ?"
        )->execute([$status, $status, $id]);

        $this->ok(['message' => 'Présence mise à jour.']);
    }
}
