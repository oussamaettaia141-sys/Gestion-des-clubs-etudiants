<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use finfo;
use RuntimeException;

/**
 * Validates and persists uploaded club logos, covers, and event posters.
 */
final class UploadService
{
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function uploadImage(string $field, string $folder = 'general'): ?string
    {
        if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $file = $_FILES[$field];
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Le fichier image n’a pas pu être envoyé.');
        }

        $maxMb = (int)Config::get('app.upload_max_mb', 5);
        if (($file['size'] ?? 0) > $maxMb * 1024 * 1024) {
            throw new RuntimeException("Image trop volumineuse (maximum {$maxMb} Mo).");
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!is_string($mime) || !isset(self::ALLOWED_MIME_TYPES[$mime])) {
            throw new RuntimeException('Format invalide. Utilise JPG, PNG ou WEBP.');
        }

        $safeFolder = preg_replace('/[^a-z0-9_-]/i', '', $folder) ?: 'general';
        $targetDir = dirname(__DIR__, 2) . '/public/uploads/' . $safeFolder;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Impossible de préparer le dossier des images.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . self::ALLOWED_MIME_TYPES[$mime];
        if (!move_uploaded_file($file['tmp_name'], $targetDir . '/' . $filename)) {
            throw new RuntimeException('Impossible d’enregistrer cette image.');
        }

        return 'uploads/' . $safeFolder . '/' . $filename;
    }
}
