<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;

/**
 * Admin Authentication, Rate-Limiting, RBAC & One-Time Setup Service
 */
final class AdminAuthService
{
    private const SESSION_ADMIN_KEY = 'admin_auth';
    private const MAX_ATTEMPTS      = 5;
    private const LOCKOUT_MINUTES   = 15;

    public static function hasAnyAdmin(): bool
    {
        try {
            return (int) Database::fetchColumn('SELECT COUNT(*) FROM admins') > 0;
        } catch (\Throwable) {
            return true; // Fail closed if DB unavailable
        }
    }

    public static function check(): bool
    {
        $admin = Session::get(self::SESSION_ADMIN_KEY);
        return is_array($admin) && !empty($admin['id']);
    }

    public static function user(): ?array
    {
        $admin = Session::get(self::SESSION_ADMIN_KEY);
        return is_array($admin) && !empty($admin['id']) ? $admin : null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user !== null ? (int) $user['id'] : null;
    }

    public static function can(string $permission): bool
    {
        $user = self::user();
        if ($user === null) {
            return false;
        }
        $perms = $user['permissions'] ?? [];
        return in_array('manage_all', $perms, true) || in_array($permission, $perms, true);
    }

    public static function isRateLimited(string $email, string $ip): bool
    {
        $count = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM login_attempts
             WHERE (identifier = :email OR ip_address = :ip)
               AND was_successful = 0
               AND attempted_at >= (NOW() - INTERVAL ' . self::LOCKOUT_MINUTES . ' MINUTE)',
            ['email' => strtolower(trim($email)), 'ip' => $ip]
        );
        return $count >= self::MAX_ATTEMPTS;
    }

    public static function attemptLogin(string $email, string $password, string $ip): array
    {
        $cleanEmail = strtolower(trim($email));
        if ($cleanEmail === '' || $password === '') {
            return ['ok' => false, 'reason' => 'invalid'];
        }

        if (self::isRateLimited($cleanEmail, $ip)) {
            return ['ok' => false, 'reason' => 'rate_limited'];
        }

        $admin = Database::fetch(
            'SELECT a.*, r.slug AS role_slug, r.name_en AS role_name_en, r.name_bn AS role_name_bn
             FROM admins a
             INNER JOIN admin_roles r ON r.id = a.role_id
             WHERE a.email = :email
             LIMIT 1',
            ['email' => $cleanEmail]
        );

        if ($admin === null || !(int) $admin['is_active'] || !password_verify($password, (string) $admin['password_hash'])) {
            self::recordAttempt($cleanEmail, $ip, false);
            return ['ok' => false, 'reason' => 'invalid'];
        }

        self::recordAttempt($cleanEmail, $ip, true);

        $permRows = Database::fetchAll(
            'SELECT permission_key FROM admin_role_permissions WHERE role_id = :role_id',
            ['role_id' => (int) $admin['role_id']]
        );
        $permissions = array_map(static fn($r) => (string) $r['permission_key'], $permRows);

        Database::execute(
            'UPDATE admins SET last_login_at = NOW(), last_login_ip = :ip WHERE id = :id',
            ['ip' => $ip, 'id' => (int) $admin['id']]
        );

        Session::regenerate();
        Csrf::rotate();

        Session::set(self::SESSION_ADMIN_KEY, [
            'id'           => (int) $admin['id'],
            'uuid'         => (string) $admin['uuid'],
            'full_name'    => (string) $admin['full_name'],
            'email'        => (string) $admin['email'],
            'role_slug'    => (string) $admin['role_slug'],
            'role_name_en' => (string) $admin['role_name_en'],
            'role_name_bn' => (string) $admin['role_name_bn'],
            'permissions'  => $permissions,
        ]);

        return ['ok' => true];
    }

    public static function createInitialSuperAdmin(string $fullName, string $email, string $password): array
    {
        if (self::hasAnyAdmin()) {
            return ['ok' => false, 'reason' => 'already_initialized'];
        }

        $cleanName = trim($fullName);
        $cleanEmail = strtolower(trim($email));
        if ($cleanName === '' || !filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            return ['ok' => false, 'reason' => 'validation'];
        }

        $roleId = (int) Database::fetchColumn("SELECT id FROM admin_roles WHERE slug = 'super_admin' LIMIT 1");
        if ($roleId <= 0) {
            return ['ok' => false, 'reason' => 'missing_role'];
        }

        $uuid = self::generateUuidV4();
        $hash = password_hash($password, PASSWORD_DEFAULT);

        Database::beginTransaction();
        try {
            // Double-check inside transaction
            $existing = (int) Database::fetchColumn('SELECT COUNT(*) FROM admins FOR UPDATE');
            if ($existing > 0) {
                Database::rollBack();
                return ['ok' => false, 'reason' => 'already_initialized'];
            }

            Database::insert(
                'INSERT INTO admins (uuid, role_id, full_name, email, password_hash, is_active)
                 VALUES (:uuid, :role_id, :full_name, :email, :password_hash, 1)',
                [
                    'uuid'          => $uuid,
                    'role_id'       => $roleId,
                    'full_name'     => $cleanName,
                    'email'         => $cleanEmail,
                    'password_hash' => $hash,
                ]
            );
            Database::commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            Database::rollBack();
            return ['ok' => false, 'reason' => 'db_error'];
        }
    }

    public static function changePassword(int $adminId, string $currentPassword, string $newPassword): array
    {
        if (strlen($newPassword) < 8) {
            return ['ok' => false, 'reason' => 'weak_password'];
        }

        $row = Database::fetch('SELECT password_hash FROM admins WHERE id = :id LIMIT 1', ['id' => $adminId]);
        if ($row === null || !password_verify($currentPassword, (string) $row['password_hash'])) {
            return ['ok' => false, 'reason' => 'wrong_current'];
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        Database::execute(
            'UPDATE admins SET password_hash = :hash WHERE id = :id',
            ['hash' => $newHash, 'id' => $adminId]
        );

        Session::regenerate();
        return ['ok' => true];
    }

    public static function logout(): void
    {
        Session::remove(self::SESSION_ADMIN_KEY);
        Session::regenerate();
        Csrf::rotate();
    }

    public static function generateUuidV4(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    private static function recordAttempt(string $email, string $ip, bool $success): void
    {
        try {
            Database::insert(
                'INSERT INTO login_attempts (identifier, ip_address, was_successful) VALUES (:email, :ip, :ok)',
                ['email' => $email, 'ip' => $ip, 'ok' => $success ? 1 : 0]
            );
        } catch (\Throwable) {
            // Non-blocking audit log
        }
    }
}
