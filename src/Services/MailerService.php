<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;
use Throwable;

/**
 * Dispatches verification OTP emails with a local development file fallback.
 */
final class MailerService
{
    public static function sendOtp(string $email, string $name, string $otp): void
    {
        $minutes = (int)Config::get('app.otp_ttl_minutes', 10);
        $subject = 'Code de vérification — ENSAJ Clubs';
        $message = "Bonjour {$name},\n\n"
            . "Ton code de vérification ENSAJ Clubs est : {$otp}\n\n"
            . "Ce code expire dans {$minutes} minutes. Si tu n'es pas à l'origine de cette demande, ignore ce message.\n\n"
            . 'AEI — ENSA El Jadida';

        $sent = false;
        $smtpHost = (string)Config::get('smtp.host', '');
        if ($smtpHost !== '') {
            try {
                self::sendWithSmtp($smtpHost, $email, $name, $subject, $message);
                return;
            } catch (Throwable $error) {
                error_log('ENSAJ Clubs: SMTP OTP delivery failed: ' . $error->getMessage());
            }
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) && function_exists('mail')) {
            $fromEmail = (string)Config::get('smtp.from_email', '');
            $fromName = (string)Config::get('smtp.from_name', 'ENSAJ Clubs');
            if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
                $fromEmail = 'no-reply@ensaj-clubs.local';
            }
            $headers = 'From: ' . mb_encode_mimeheader($fromName, 'UTF-8') . " <{$fromEmail}>\r\n"
                . "Content-Type: text/plain; charset=UTF-8";
            try {
                $sent = @mail($email, '=?UTF-8?B?' . base64_encode($subject) . '?=', $message, $headers);
            } catch (Throwable) {
                $sent = false;
            }
        }

        if ($sent) {
            return;
        }

        if (Config::get('app.env', 'local') === 'local') {
            $logDir = dirname(__DIR__, 2) . '/storage/logs';
            if (!is_dir($logDir)) {
                mkdir($logDir, 0775, true);
            }
            $line = sprintf("[%s] to=%s otp=%s\n", date('Y-m-d H:i:s'), $email, $otp);
            file_put_contents($logDir . '/outbox.log', $line, FILE_APPEND | LOCK_EX);
            return;
        }

        error_log('ENSAJ Clubs: OTP email delivery failed for ' . $email);
        throw new RuntimeException('L’envoi du code OTP a échoué. Vérifie la configuration e-mail du serveur puis réessaie.');
    }

    private static function sendWithSmtp(
        string $host,
        string $email,
        string $name,
        string $subject,
        string $message
    ): void {
        $username = (string)Config::get('smtp.username', '');
        $password = (string)Config::get('smtp.password', '');
        $fromEmail = (string)Config::get('smtp.from_email', $username);
        $fromName = (string)Config::get('smtp.from_name', 'ENSAJ Clubs');
        $encryption = (string)Config::get('smtp.encryption', 'tls');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Adresse destinataire invalide.');
        }
        if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Définis une adresse d’expéditeur SMTP valide.');
        }

        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = $host;
        $mailer->Port = (int)Config::get('smtp.port', 587);
        $mailer->SMTPAuth = (bool)Config::get('smtp.auth', true);
        $mailer->Username = $username;
        $mailer->Password = $password;
        $mailer->Timeout = 15;
        $mailer->SMTPDebug = 0;

        if ($encryption === 'tls') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($encryption === 'ssl') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($encryption === 'none') {
            $mailer->SMTPSecure = '';
            $mailer->SMTPAutoTLS = false;
        } else {
            throw new RuntimeException('SMTP_ENCRYPTION doit valoir tls, ssl ou none.');
        }

        $mailer->CharSet = PHPMailer::CHARSET_UTF8;
        $mailer->setFrom($fromEmail, $fromName);
        $mailer->addAddress($email, $name);
        $mailer->Subject = $subject;
        $mailer->Body = $message;
        $mailer->isHTML(false);
        $mailer->send();
    }
}
