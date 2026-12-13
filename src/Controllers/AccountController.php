<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Security\Auth;
use App\Security\Sanitizer;
use App\Services\AuditService;
use App\Services\NotificationService;
use RuntimeException;

/**
 * Authenticated user profile, password management, and notification endpoints.
 */
final class AccountController extends BaseController
{
    public function updateProfile(): never
    {
        $user = Auth::requireUser();
        $input = $this->input();

        $name = Sanitizer::cleanString($input['full_name'] ?? $user['full_name'], 160);
        $phone = Sanitizer::cleanString($input['phone'] ?? '', 40);

        if ($user['role'] === 'student') {
            $this->db->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?')
                ->execute([$name, $phone, $user['id']]);
        } else {
            $this->db->prepare('UPDATE users SET full_name = ? WHERE id = ?')
                ->execute([$name, $user['id']]);
        }

        $this->ok(['message' => 'Profil mis à jour.']);
    }

    public function changePassword(): never
    {
        $user = Auth::requireUser();
        $input = $this->input();

        $current = (string)($input['current_password'] ?? '');
        $next = (string)($input['new_password'] ?? '');

        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($current, (string)$hash)) {
            throw new RuntimeException('Mot de passe actuel incorrect.');
        }

        Sanitizer::validatePassword($next, true, 'Le nouveau mot de passe');

        $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($next, PASSWORD_DEFAULT), $user['id']]);

        AuditService::record((int)$user['id'], 'auth.password_changed', 'user', (int)$user['id']);
        $this->ok(['message' => 'Mot de passe modifié.']);
    }

    public function notifications(): never
    {
        $user = Auth::requireUser();
        $this->ok([
            'notifications' => NotificationService::listForUser((int)$user['id']),
        ]);
    }

    public function markNotificationRead(): never
    {
        $user = Auth::requireUser();
        $input = $this->input();

        NotificationService::markRead(
            (int)$user['id'],
            isset($input['id']) ? (int)$input['id'] : null,
            !empty($input['all'])
        );

        $this->ok(['message' => 'Notifications mises à jour.']);
    }
}
