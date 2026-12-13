<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Security\Auth;
use App\Services\ClubService;

/**
 * Provides role-specific overview statistics and pending items for dashboards.
 */
final class DashboardController extends BaseController
{
    public function index(): never
    {
        $user = Auth::requireUser();

        match ($user['role']) {
            'admin' => $this->adminDashboard(),
            'club' => $this->clubDashboard($user),
            default => $this->studentDashboard((int)$user['id']),
        };
    }

    private function adminDashboard(): never
    {
        $stats = [
            'clubs' => (int)$this->db->query("SELECT COUNT(*) FROM clubs WHERE status = 'active'")->fetchColumn(),
            'students' => (int)$this->db->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND account_status = 'active'")->fetchColumn(),
            'pending_students' => (int)$this->db->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND account_status = 'pending' AND email_verified_at IS NOT NULL")->fetchColumn(),
            'pending_events' => (int)$this->db->query("SELECT COUNT(*) FROM events WHERE status = 'pending'")->fetchColumn(),
        ];

        $students = $this->db->query(
            "SELECT id, full_name, email, student_code, faculty, study_year, created_at
             FROM users
             WHERE role = 'student' AND account_status = 'pending' AND email_verified_at IS NOT NULL
             ORDER BY created_at DESC LIMIT 8"
        )->fetchAll();

        $events = $this->db->query(
            "SELECT e.id, e.title, e.event_date, e.location, c.name AS club_name
             FROM events e
             JOIN clubs c ON c.id = e.club_id
             WHERE e.status = 'pending'
             ORDER BY e.created_at DESC LIMIT 5"
        )->fetchAll();

        $this->ok([
            'stats' => $stats,
            'students' => $students,
            'events' => $events,
        ]);
    }

    /**
     * @param array<string, mixed> $user
     */
    private function clubDashboard(array $user): never
    {
        $club = ClubService::requireClubForUser((int)$user['id']);
        $clubId = (int)$club['id'];

        $members = $this->scalarCount("SELECT COUNT(*) FROM memberships WHERE club_id = ? AND status = 'accepted'", [$clubId]);
        $pending = $this->scalarCount("SELECT COUNT(*) FROM memberships WHERE club_id = ? AND status = 'pending'", [$clubId]);
        $eventCount = $this->scalarCount("SELECT COUNT(*) FROM events WHERE club_id = ? AND status IN ('accepted', 'pending')", [$clubId]);
        $participants = $this->scalarCount(
            "SELECT COUNT(*) FROM event_registrations r JOIN events e ON e.id = r.event_id WHERE e.club_id = ? AND r.status IN ('registered', 'attended')",
            [$clubId]
        );

        $membershipsStmt = $this->db->prepare(
            "SELECT m.id, m.status, m.created_at, u.full_name, u.email, u.student_code
             FROM memberships m
             JOIN users u ON u.id = m.student_id
             WHERE m.club_id = ? AND m.status = 'pending'
             ORDER BY m.created_at DESC LIMIT 6"
        );
        $membershipsStmt->execute([$clubId]);

        $eventsStmt = $this->db->prepare(
            'SELECT id, title, event_date, status, location FROM events WHERE club_id = ? ORDER BY event_date DESC LIMIT 6'
        );
        $eventsStmt->execute([$clubId]);

        $this->ok([
            'club' => $club,
            'stats' => [
                'members' => $members,
                'pending_memberships' => $pending,
                'events' => $eventCount,
                'participants' => $participants,
            ],
            'memberships' => $membershipsStmt->fetchAll(),
            'events' => $eventsStmt->fetchAll(),
        ]);
    }

    private function studentDashboard(int $studentId): never
    {
        $joined = $this->scalarCount("SELECT COUNT(*) FROM memberships WHERE student_id = ? AND status = 'accepted'", [$studentId]);
        $pending = $this->scalarCount("SELECT COUNT(*) FROM memberships WHERE student_id = ? AND status = 'pending'", [$studentId]);
        $events = $this->scalarCount("SELECT COUNT(*) FROM event_registrations WHERE student_id = ? AND status IN ('registered', 'attended')", [$studentId]);

        $this->ok([
            'stats' => [
                'clubs' => $joined,
                'pending' => $pending,
                'events' => $events,
            ],
        ]);
    }

    /**
     * @param array<int, mixed> $params
     */
    private function scalarCount(string $sql, array $params): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }
}
