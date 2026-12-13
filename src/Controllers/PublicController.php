<?php
declare(strict_types=1);

namespace App\Controllers;

/**
 * Public unauthenticated portal data endpoints.
 */
final class PublicController extends BaseController
{
    public function data(): never
    {
        $clubs = $this->db->query(
            "SELECT c.id, c.name, c.slug, c.category, c.faculty, c.description, c.logo_path, c.cover_path, c.status,
                (SELECT COUNT(*) FROM memberships m WHERE m.club_id = c.id AND m.status = 'accepted') AS member_count,
                (SELECT COUNT(*) FROM events e WHERE e.club_id = c.id AND e.status = 'accepted' AND e.event_date >= CURDATE()) AS event_count
             FROM clubs c
             WHERE c.status = 'active'
             ORDER BY c.name"
        )->fetchAll();

        $events = $this->db->query(
            "SELECT e.id, e.title, e.category, e.description, e.event_date, e.start_time, e.end_time,
                    e.location, e.capacity, e.poster_path, c.name AS club_name, c.logo_path AS club_logo,
                    (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status IN ('registered', 'attended')) AS registered_count
             FROM events e
             JOIN clubs c ON c.id = e.club_id
             WHERE e.status = 'accepted' AND e.event_date >= CURDATE()
             ORDER BY e.event_date, e.start_time
             LIMIT 12"
        )->fetchAll();

        $stats = [
            'clubs' => (int)$this->db->query("SELECT COUNT(*) FROM clubs WHERE status = 'active'")->fetchColumn(),
            'students' => (int)$this->db->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND account_status = 'active'")->fetchColumn(),
            'events' => (int)$this->db->query("SELECT COUNT(*) FROM events WHERE status = 'accepted' AND event_date >= CURDATE()")->fetchColumn(),
            'categories' => (int)$this->db->query("SELECT COUNT(DISTINCT category) FROM clubs WHERE status = 'active'")->fetchColumn(),
        ];

        $this->ok([
            'clubs' => $clubs,
            'events' => $events,
            'stats' => $stats,
        ]);
    }
}
