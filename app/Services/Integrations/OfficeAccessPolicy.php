<?php

declare(strict_types=1);

namespace App\Services\Integrations;

use App\Models\User;
use App\Services\Database;
use RuntimeException;

class OfficeAccessPolicy
{
    /**
     * Check if a user is authorized to view verification data for an office.
     *
     * @param array $user Authenticated user session array
     * @param int $officeId Target office ID
     * @param int|null $studentDepartmentId Department of the student (for department head isolation)
     * @return bool
     */
    public static function canAccessOfficeData(array $user, int $officeId, ?int $studentDepartmentId = null): bool
    {
        $role = $user['role'] ?? '';

        // Administrators and Registrar Head have overall oversight
        if ($role === 'admin' || $role === 'registrar_head') {
            return true;
        }

        // Office staff must match the target office
        $userOfficeId = isset($user['office_id']) ? (int)$user['office_id'] : null;

        if ($userOfficeId === null) {
            // Check employee table or users table
            $dbUser = Database::fetchOne(
                "SELECT u.role, u.department_id, he.suggested_office_id 
                 FROM users u 
                 LEFT JOIN hr_employees he ON u.hr_employee_id = he.hr_employee_id
                 WHERE u.id = :id LIMIT 1",
                ['id' => $user['id']]
            );

            if ($dbUser && $dbUser['suggested_office_id']) {
                $userOfficeId = (int)$dbUser['suggested_office_id'];
            }
        }

        // Must match target office
        if ($userOfficeId !== $officeId) {
            return false;
        }

        // Strict Department Isolation for Department Head (Office 10)
        $targetOffice = Database::fetchOne("SELECT sequence_number, code FROM offices WHERE id = :id LIMIT 1", ['id' => $officeId]);
        if ($targetOffice && (int)$targetOffice['sequence_number'] === 10) {
            $userDeptId = $user['department_id'] ?? null;
            if ($userDeptId === null && isset($user['id'])) {
                $staff = Database::fetchOne("SELECT department_id FROM users WHERE id = :id LIMIT 1", ['id' => $user['id']]);
                $userDeptId = $staff['department_id'] ?? null;
            }

            if ($userDeptId !== null && $studentDepartmentId !== null) {
                return (int)$userDeptId === (int)$studentDepartmentId;
            }
        }

        return true;
    }

    /**
     * Assert authorization or throw an access denied exception.
     */
    public static function authorizeOfficeAccess(array $user, int $officeId, ?int $studentDepartmentId = null): void
    {
        if (!self::canAccessOfficeData($user, $officeId, $studentDepartmentId)) {
            throw new RuntimeException("Unauthorized: You do not have permission to view confidential source records for this office.");
        }
    }
}
