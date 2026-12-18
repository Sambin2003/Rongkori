<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Shared-Hosting Safe SQL Database Backup Service (Pure PHP / PDO — No exec/mysqldump)
 */
final class BackupService
{
    public static function backupDirectory(): string
    {
        $dir = STORAGE_PATH . '/backups';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public static function listBackups(): array
    {
        $dir = self::backupDirectory();
        $files = @glob($dir . '/rongkori_backup_*.sql') ?: [];
        rsort($files);

        $list = [];
        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }
            $name = basename($file);
            if (!self::isValidFilename($name)) {
                continue;
            }
            $list[] = [
                'filename'   => $name,
                'size_bytes' => (int) filesize($file),
                'created_at' => date('Y-m-d H:i:s', (int) filemtime($file)),
            ];
        }
        return $list;
    }

    public static function createSnapshot(): array
    {
        $pdo = Database::pdo();
        $dir = self::backupDirectory();
        $filename = 'rongkori_backup_' . date('Y-m-d_His') . '_' . bin2hex(random_bytes(3)) . '.sql';
        $fullPath = $dir . '/' . $filename;

        $handle = @fopen($fullPath, 'wb');
        if ($handle === false) {
            return ['ok' => false, 'reason' => 'write_failed'];
        }

        try {
            fwrite($handle, "-- RONGKORI Database Backup\n");
            fwrite($handle, '-- Generated: ' . date('Y-m-d H:i:s') . "\n");
            fwrite($handle, "SET NAMES utf8mb4;\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS = 0;\n\n");

            $tablesStmt = $pdo->query('SHOW TABLES');
            $tables = $tablesStmt !== false ? $tablesStmt->fetchAll(PDO::FETCH_COLUMN) : [];

            foreach ($tables as $table) {
                if (!is_string($table) || preg_match('/^[a-zA-Z0-9_]+$/', $table) !== 1) {
                    continue;
                }

                $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
                if (!empty($createRow['Create Table'])) {
                    fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
                    fwrite($handle, $createRow['Create Table'] . ";\n\n");
                }

                $rowsStmt = $pdo->query("SELECT * FROM `{$table}`");
                if ($rowsStmt === false) {
                    continue;
                }

                while ($row = $rowsStmt->fetch(PDO::FETCH_ASSOC)) {
                    $cols = array_map(static fn (string $c): string => "`{$c}`", array_keys($row));
                    $vals = [];
                    foreach ($row as $val) {
                        if ($val === null) {
                            $vals[] = 'NULL';
                        } elseif (is_int($val) || is_float($val)) {
                            $vals[] = (string) $val;
                        } else {
                            $vals[] = $pdo->quote((string) $val);
                        }
                    }
                    fwrite(
                        $handle,
                        "INSERT INTO `{$table}` (" . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ");\n"
                    );
                }
                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS = 1;\n");
            fclose($handle);
            @chmod($fullPath, 0640);

            return ['ok' => true, 'filename' => $filename];
        } catch (\Throwable $e) {
            @fclose($handle);
            @unlink($fullPath);
            throw $e;
        }
    }

    public static function resolveBackupFile(string $filename): ?string
    {
        $clean = basename(trim($filename));
        if (!self::isValidFilename($clean)) {
            return null;
        }
        $base = realpath(self::backupDirectory());
        $target = realpath(self::backupDirectory() . '/' . $clean);
        if ($base === false || $target === false || !is_file($target)) {
            return null;
        }
        if (!str_starts_with($target, $base . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return $target;
    }

    public static function isValidFilename(string $filename): bool
    {
        return preg_match('/^rongkori_backup_\d{4}-\d{2}-\d{2}_\d{6}_[a-f0-9]{6}\.sql$/', $filename) === 1;
    }
}
