<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * PDO Singleton & Safe Query Helper (Prepared Statements Only).
 */
final class Database
{
    private static ?PDO $pdo = null;
    private static array $config = [];
    private static ?string $lastError = null;

    public static function init(array $config): void
    {
        self::$config = $config;
    }

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        if (empty(self::$config['database']) || empty(self::$config['username'])) {
            throw new RuntimeException('Database configuration is incomplete. Please configure your .env file.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            self::$config['host'] ?? 'localhost',
            self::$config['port'] ?? '3306',
            self::$config['database'],
            self::$config['charset'] ?? 'utf8mb4'
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+06:00'",
        ];

        try {
            self::$pdo = new PDO(
                $dsn,
                self::$config['username'],
                self::$config['password'] ?? '',
                $options
            );
            self::$lastError = null;
            return self::$pdo;
        } catch (PDOException $e) {
            self::$lastError = $e->getMessage();
            ErrorHandler::log('Database connection failed: ' . $e->getMessage());
            throw new RuntimeException('Unable to connect to the database. Please verify your database settings.', 500, $e);
        }
    }

    public static function isConnected(): bool
    {
        try {
            $pdo = self::connection();
            $pdo->query('SELECT 1');
            return true;
        } catch (\Throwable $e) {
            self::$lastError = $e->getMessage();
            return false;
        }
    }

    public static function getLastError(): ?string
    {
        return self::$lastError;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function fetch(string $sql, array $params = []): ?array
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function fetchColumn(string $sql, array $params = []): mixed
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    public static function execute(string $sql, array $params = []): int
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public static function insert(string $sql, array $params = []): string
    {
        $pdo = self::connection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $pdo->lastInsertId();
    }

    public static function beginTransaction(): bool
    {
        return self::connection()->beginTransaction();
    }

    public static function commit(): bool
    {
        return self::connection()->commit();
    }

    public static function rollBack(): bool
    {
        if (self::$pdo instanceof PDO && self::$pdo->inTransaction()) {
            return self::$pdo->rollBack();
        }
        return false;
    }
}
