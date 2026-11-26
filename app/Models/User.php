<?php

namespace App\Models;

use App\Services\Database;

class User
{
    public static function findById(int $id): ?array
    {
        return Database::fetchOne("SELECT * FROM users WHERE id = :id LIMIT 1", ['id' => $id]);
    }

    public static function findByUsername(string $username): ?array
    {
        return Database::fetchOne("SELECT * FROM users WHERE username = :username LIMIT 1", ['username' => $username]);
    }

    public static function recordFailedLogin(int $userId, int $maxAttempts = 5, int $lockoutMinutes = 15): void
    {
        $user = self::findById($userId);
        if (!$user) {
            return;
        }

        $newFailed = (int)$user['failed_logins'] + 1;
        $lockedUntil = null;

        if ($newFailed >= $maxAttempts) {
            $lockedUntil = date('Y-m-d H:i:s', strtotime("+{$lockoutMinutes} minutes"));
        }

        Database::execute(
            "UPDATE users SET failed_logins = :failed, locked_until = :locked WHERE id = :id",
            [
                'failed' => $newFailed,
                'locked' => $lockedUntil,
                'id' => $userId,
            ]
        );
    }

    public static function resetFailedLogins(int $userId): void
    {
        Database::execute(
            "UPDATE users SET failed_logins = 0, locked_until = NULL WHERE id = :id",
            ['id' => $userId]
        );
    }

    public static function isLocked(array $user): bool
    {
        if (empty($user['locked_until'])) {
            return false;
        }

        $lockTime = strtotime($user['locked_until']);
        return $lockTime > time();
    }

    public static function updatePassword(int $userId, string $newPasswordHash, bool $clearMustChange = true): bool
    {
        return Database::execute(
            "UPDATE users SET password_hash = :hash, must_change_password = :mcp WHERE id = :id",
            [
                'hash' => $newPasswordHash,
                'mcp' => $clearMustChange ? 0 : 1,
                'id' => $userId,
            ]
        ) > 0;
    }

    public static function updateLanguage(int $userId, string $locale): void
    {
        Database::execute(
            "UPDATE users SET preferred_language = :lang WHERE id = :id",
            ['lang' => $locale, 'id' => $userId]
        );
    }

    public static function getStaffOffice(int $userId): ?array
    {
        return Database::fetchOne(
            "SELECT so.*, o.name as office_name, o.code as office_code, o.sequence_number, d.name as dept_name 
             FROM staff_offices so 
             JOIN offices o ON so.office_id = o.id 
             LEFT JOIN departments d ON so.department_id = d.id 
             WHERE so.user_id = :uid LIMIT 1",
            ['uid' => $userId]
        );
    }

    public static function getStudentProfile(int $userId): ?array
    {
        return Database::fetchOne(
            "SELECT s.*, d.name as department_name, d.code as department_code 
             FROM students s 
             JOIN departments d ON s.department_id = d.id 
             WHERE s.user_id = :uid LIMIT 1",
            ['uid' => $userId]
        );
    }
}
