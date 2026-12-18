<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Strict File Upload Service.
 * - Public images -> /public/uploads/...
 * - Private payment proofs -> /storage/payment-proofs/... (never publicly served)
 */
final class UploadService
{
    private const ALLOWED_MIME_MAP = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public static function uploadPublicImage(array $file, string $subFolder = 'products', int $maxBytes = 2097152): array
    {
        $validated = self::validateImageFile($file, $maxBytes);
        if (!$validated['ok']) {
            return $validated;
        }

        $safeFolder = preg_replace('/[^a-zA-Z0-9_-]/', '', $subFolder) ?: 'misc';
        $targetDir = PUBLIC_PATH . '/uploads/' . $safeFolder;
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $randomName = bin2hex(random_bytes(16)) . '.' . $validated['ext'];
        $destPath = $targetDir . '/' . $randomName;

        if (!move_uploaded_file($validated['tmp_path'], $destPath)) {
            return ['ok' => false, 'reason' => 'move_failed'];
        }

        @chmod($destPath, 0644);

        return [
            'ok'        => true,
            'path'      => '/uploads/' . $safeFolder . '/' . $randomName,
            'mime_type' => $validated['mime_type'],
            'size'      => $validated['size'],
        ];
    }

    public static function uploadPaymentProof(array $file, int $maxBytes = 2097152): array
    {
        $validated = self::validateImageFile($file, $maxBytes);
        if (!$validated['ok']) {
            return $validated;
        }

        $subDir = date('Y/m');
        $targetDir = STORAGE_PATH . '/payment-proofs/' . $subDir;
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $randomName = bin2hex(random_bytes(16)) . '.' . $validated['ext'];
        $destPath = $targetDir . '/' . $randomName;

        if (!move_uploaded_file($validated['tmp_path'], $destPath)) {
            return ['ok' => false, 'reason' => 'move_failed'];
        }

        @chmod($destPath, 0644);

        return [
            'ok'            => true,
            'file_name'     => $randomName,
            'stored_path'   => $subDir . '/' . $randomName,
            'mime_type'     => $validated['mime_type'],
            'size'          => $validated['size'],
        ];
    }

    public static function resolvePrivateProofPath(string $storedPath): ?string
    {
        $clean = ltrim(str_replace('\\', '/', $storedPath), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }
        $baseDir = realpath(STORAGE_PATH . '/payment-proofs');
        $fullPath = realpath(STORAGE_PATH . '/payment-proofs/' . $clean);
        if ($baseDir === false || $fullPath === false) {
            return null;
        }
        if (!str_starts_with($fullPath, $baseDir . DIRECTORY_SEPARATOR) || !is_file($fullPath)) {
            return null;
        }
        return $fullPath;
    }

    public static function deletePublicFile(?string $relativePath): void
    {
        if (!is_string($relativePath) || $relativePath === '' || !str_starts_with($relativePath, '/uploads/')) {
            return;
        }
        $baseDir = realpath(PUBLIC_PATH . '/uploads');
        $fullPath = realpath(PUBLIC_PATH . $relativePath);
        if ($baseDir !== false && $fullPath !== false && str_starts_with($fullPath, $baseDir . DIRECTORY_SEPARATOR) && is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private static function validateImageFile(array $file, int $maxBytes): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['ok' => false, 'reason' => 'invalid_file'];
        }
        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'reason' => 'no_file'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'reason' => 'upload_error'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            return ['ok' => false, 'reason' => 'size_limit'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'reason' => 'invalid_file'];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo !== false ? (string) finfo_file($finfo, $tmpPath) : '';
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        if (!isset(self::ALLOWED_MIME_MAP[$mime])) {
            return ['ok' => false, 'reason' => 'invalid_type'];
        }

        $imageInfo = @getimagesize($tmpPath);
        if ($imageInfo === false || empty($imageInfo[0]) || empty($imageInfo[1])) {
            return ['ok' => false, 'reason' => 'invalid_type'];
        }

        $origName = strtolower((string) ($file['name'] ?? ''));
        $extFromName = pathinfo($origName, PATHINFO_EXTENSION);
        if (!in_array($extFromName, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return ['ok' => false, 'reason' => 'invalid_type'];
        }

        return [
            'ok'        => true,
            'tmp_path'  => $tmpPath,
            'mime_type' => $mime,
            'ext'       => self::ALLOWED_MIME_MAP[$mime],
            'size'      => $size,
        ];
    }
}
