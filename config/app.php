<?php
declare(strict_types=1);

return [
    'app' => [
        'env' => getenv('APP_ENV') ?: 'local',
        'url' => getenv('APP_URL') ?: 'http://localhost/club-ensaj/public',
        'timezone' => getenv('APP_TIMEZONE') ?: 'Africa/Casablanca',
        'otp_ttl_minutes' => (int)(getenv('OTP_TTL_MINUTES') ?: 10),
        'otp_resend_seconds' => (int)(getenv('OTP_RESEND_SECONDS') ?: 60),
        'upload_max_mb' => (int)(getenv('UPLOAD_MAX_MB') ?: 5),
    ],
    'smtp' => [
        'host' => trim((string)(getenv('SMTP_HOST') ?: '')),
        'port' => (int)(getenv('SMTP_PORT') ?: 587),
        'auth' => filter_var(getenv('SMTP_AUTH') ?: 'true', FILTER_VALIDATE_BOOLEAN),
        'username' => trim((string)(getenv('SMTP_USERNAME') ?: '')),
        'password' => (string)(getenv('SMTP_PASSWORD') ?: ''),
        'encryption' => strtolower(trim((string)(getenv('SMTP_ENCRYPTION') ?: 'tls'))),
        'from_email' => trim((string)(getenv('SMTP_FROM_EMAIL') ?: (getenv('SMTP_USERNAME') ?: ''))),
        'from_name' => trim((string)(getenv('SMTP_FROM_NAME') ?: 'ENSAJ Clubs')),
    ],
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'club_ensaj',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
    'domain' => [
        'student_email_suffix' => '@ucd.ac.ma',
        'club_categories' => [
            'Technologie & IA',
            'Entrepreneuriat',
            'Solidaire & Social',
            'Culture & Arts',
            'Sport',
            'Autre',
        ],
        'event_categories' => [
            'Atelier technique',
            'Conférence',
            'Compétition / Hackathon',
            'Action solidaire',
            'Autre',
        ],
    ],
];
