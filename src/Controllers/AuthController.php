<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Response;
use App\Security\Auth;
use App\Security\Csrf;
use App\Security\Sanitizer;
use App\Services\AuditService;
use App\Services\ClubService;
use App\Services\MailerService;
use App\Services\NotificationService;
use RuntimeException;

/**
 * Handles session inspection, student registration, OTP verification, login, and logout.
 */
final class AuthController extends BaseController
{
    public function me(): never
    {
        $user = Auth::user();
        $club = ($user && $user['role'] === 'club')
            ? ClubService::requireClubForUser((int)$user['id'])
            : null;
        $unread = $user ? NotificationService::unreadCount((int)$user['id']) : 0;

        $this->ok([
            'user' => $user,
            'club' => $club,
            'csrf' => Csrf::token(),
            'unread_notifications' => $unread,
        ]);
    }

    public function register(): never
    {
        $input = $this->input();
        $name = Sanitizer::cleanString($input['full_name'] ?? '', 160);
        $email = strtolower(Sanitizer::cleanString($input['email'] ?? '', 190));
        $password = (string)($input['password'] ?? '');
        $code = strtoupper(Sanitizer::cleanString($input['student_code'] ?? '', 50));
        $faculty = Sanitizer::cleanString($input['faculty'] ?? '', 120);
        $year = Sanitizer::cleanString($input['study_year'] ?? '', 80);
        $phone = Sanitizer::cleanString($input['phone'] ?? '', 40);

        $suffix = (string)Config::get('domain.student_email_suffix', '@ucd.ac.ma');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, $suffix)) {
            throw new RuntimeException("Utilise une adresse e-mail universitaire se terminant par {$suffix}.");
        }

        Sanitizer::validatePassword($password, true);

        if ($code === '' || $faculty === '' || $year === '') {
            throw new RuntimeException('Complète tous les champs obligatoires.');
        }

        $faculties = ['ISIC', 'GEE', 'GI', 'CCN', '2ITE', 'GC', 'Classe prépas'];
        $studyYears = ['1ère année', '2ème année', '3ème année', '4ème année', '5ème année'];
        if (!in_array($faculty, $faculties, true) || !in_array($year, $studyYears, true)) {
            throw new RuntimeException('Sélectionne une filière et un niveau valides.');
        }

        $exists = $this->db->prepare('SELECT id FROM users WHERE email = ? OR student_code = ? LIMIT 1');
        $exists->execute([$email, $code]);
        if ($exists->fetch()) {
            throw new RuntimeException('Un compte existe déjà avec cet e-mail ou ce code étudiant.');
        }

        $otp = (string)random_int(100000, 999999);
        $ttlMinutes = (int)Config::get('app.otp_ttl_minutes', 10);
        $expiry = date('Y-m-d H:i:s', time() + $ttlMinutes * 60);

        $stmt = $this->db->prepare(
            "INSERT INTO users (role, full_name, email, password_hash, student_code, faculty, study_year, phone, account_status, otp_hash, otp_expires_at, otp_sent_at, otp_attempts)
             VALUES ('student', ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, NOW(), 0)"
        );
        $stmt->execute([
            $name,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            $code,
            $faculty,
            $year,
            $phone !== '' ? $phone : null,
            password_hash($otp, PASSWORD_DEFAULT),
            $expiry,
        ]);

        $userId = (int)$this->db->lastInsertId();
        MailerService::sendOtp($email, $name, $otp);

        NotificationService::notifyAdmins(
            'Nouvelle inscription étudiante',
            "{$name} a créé un compte et doit vérifier son adresse e-mail.",
            'warning',
            '#admin/students'
        );
        AuditService::record($userId, 'student.registered', 'user', $userId, ['email' => $email]);

        $this->ok([
            'message' => 'Un code de vérification a été envoyé à ton adresse universitaire.',
            'email' => $email,
        ], 201);
    }

    public function verifyOtp(): never
    {
        $input = $this->input();
        $email = strtolower(Sanitizer::cleanString($input['email'] ?? '', 190));
        $otp = preg_replace('/\D/', '', (string)($input['otp'] ?? '')) ?: '';

        $stmt = $this->db->prepare(
            "SELECT id, full_name, otp_hash, otp_expires_at, otp_attempts
             FROM users WHERE email = ? AND role = 'student' LIMIT 1"
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !$user['otp_hash']) {
            throw new RuntimeException('Demande de vérification introuvable. Recommence l’inscription.');
        }
        if ((int)$user['otp_attempts'] >= 5) {
            throw new RuntimeException('Trop de tentatives. Demande un nouveau code.');
        }
        if (!$user['otp_expires_at'] || strtotime($user['otp_expires_at']) < time()) {
            throw new RuntimeException('Le code a expiré. Demande un nouveau code.');
        }
        if (!password_verify($otp, $user['otp_hash'])) {
            $this->db->prepare('UPDATE users SET otp_attempts = otp_attempts + 1 WHERE id = ?')
                ->execute([$user['id']]);
            throw new RuntimeException('Code incorrect. Vérifie les 6 chiffres.');
        }

        $this->db->prepare(
            'UPDATE users SET email_verified_at = NOW(), otp_hash = NULL, otp_expires_at = NULL, otp_attempts = 0 WHERE id = ?'
        )->execute([$user['id']]);

        NotificationService::notifyAdmins(
            'E-mail étudiant vérifié',
            $user['full_name'] . ' a vérifié son e-mail. Le compte attend la validation AEI.',
            'success',
            '#admin/students'
        );
        AuditService::record((int)$user['id'], 'student.email_verified', 'user', (int)$user['id']);

        $this->ok(['message' => 'Adresse vérifiée. Ton compte attend maintenant la validation de l’AEI.']);
    }

    public function resendOtp(): never
    {
        $input = $this->input();
        $email = strtolower(Sanitizer::cleanString($input['email'] ?? '', 190));

        $stmt = $this->db->prepare(
            "SELECT id, full_name, otp_sent_at, email_verified_at
             FROM users WHERE email = ? AND role = 'student' LIMIT 1"
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || $user['email_verified_at']) {
            throw new RuntimeException('Aucune vérification en attente pour cette adresse.');
        }

        $cooldown = (int)Config::get('app.otp_resend_seconds', 60);
        if ($user['otp_sent_at'] && (time() - strtotime($user['otp_sent_at'])) < $cooldown) {
            throw new RuntimeException('Attends quelques secondes avant de demander un nouveau code.');
        }

        $otp = (string)random_int(100000, 999999);
        $ttlMinutes = (int)Config::get('app.otp_ttl_minutes', 10);
        $expiry = date('Y-m-d H:i:s', time() + $ttlMinutes * 60);

        $this->db->prepare(
            'UPDATE users SET otp_hash = ?, otp_expires_at = ?, otp_sent_at = NOW(), otp_attempts = 0 WHERE id = ?'
        )->execute([password_hash($otp, PASSWORD_DEFAULT), $expiry, $user['id']]);

        MailerService::sendOtp($email, $user['full_name'], $otp);
        $this->ok(['message' => 'Un nouveau code a été envoyé.']);
    }

    public function login(): never
    {
        $input = $this->input();
        $email = strtolower(Sanitizer::cleanString($input['email'] ?? '', 190));
        $password = (string)($input['password'] ?? '');

        $stmt = $this->db->prepare(
            'SELECT id, role, password_hash, account_status, email_verified_at, full_name
             FROM users WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            throw new RuntimeException('Adresse e-mail ou mot de passe incorrect.');
        }
        if ($user['account_status'] === 'suspended') {
            throw new RuntimeException('Ce compte est suspendu. Contacte l’administration AEI.');
        }
        if ($user['role'] === 'student' && in_array($user['account_status'], ['refused', 'rejected'], true)) {
            throw new RuntimeException('Ta demande de compte a été refusée. Contacte l’administration AEI pour plus d’informations.');
        }
        if ($user['role'] === 'student' && !$user['email_verified_at']) {
            Response::json([
                'ok' => false,
                'needs_otp' => true,
                'email' => $email,
                'message' => 'Vérifie ton adresse e-mail avec le code OTP.',
            ], 403);
        }

        Auth::login((int)$user['id']);
        AuditService::record((int)$user['id'], 'auth.login', 'user', (int)$user['id']);

        $this->ok([
            'role' => $user['role'],
            'account_status' => $user['account_status'],
            'message' => 'Connexion réussie.',
        ]);
    }

    public function logout(): never
    {
        $user = Auth::user();
        if ($user) {
            AuditService::record((int)$user['id'], 'auth.logout', 'user', (int)$user['id']);
        }

        Auth::logout();

        $this->ok([
            'message' => 'Tu es déconnecté.',
            'csrf' => Csrf::token(),
        ]);
    }
}
