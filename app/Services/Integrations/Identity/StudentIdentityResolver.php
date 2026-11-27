<?php

declare(strict_types=1);

namespace App\Services\Integrations\Identity;

use App\Services\Database;
use RuntimeException;

class StudentIdentityResolver
{
    /**
     * Normalize Student ID for consistent lookups (trim whitespace and uppercase).
     */
    public static function normalize(string $studentId): string
    {
        return strtoupper(trim($studentId));
    }

    /**
     * Resolve a student from official Student ID.
     */
    public static function resolveByStudentId(string $studentId): ?array
    {
        $normalized = self::normalize($studentId);

        $student = Database::fetchOne(
            "SELECT s.*, u.full_name, u.email, u.username, u.is_active, d.name as department_name, d.code as department_code
             FROM students s
             JOIN users u ON s.user_id = u.id
             LEFT JOIN departments d ON s.department_id = d.id
             WHERE s.student_id_number = :sid OR s.student_id_code = :sid2
             LIMIT 1",
            ['sid' => $normalized, 'sid2' => $normalized]
        );

        if (!$student) {
            // Also check student_external_references
            $ext = Database::fetchOne(
                "SELECT student_id FROM student_external_references 
                 WHERE external_student_id = :ext_id LIMIT 1",
                ['ext_id' => $normalized]
            );

            if ($ext) {
                return Database::fetchOne(
                    "SELECT s.*, u.full_name, u.email, u.username, u.is_active, d.name as department_name, d.code as department_code
                     FROM students s
                     JOIN users u ON s.user_id = u.id
                     LEFT JOIN departments d ON s.department_id = d.id
                     WHERE s.id = :id LIMIT 1",
                    ['id' => $ext['student_id']]
                );
            }
        }

        return $student ?: null;
    }

    /**
     * Resolve student identity from student record ID.
     */
    public static function resolveByRecordId(int $studentRecordId): ?array
    {
        return Database::fetchOne(
            "SELECT s.*, u.full_name, u.email, u.username, u.is_active, d.name as department_name, d.code as department_code
             FROM students s
             JOIN users u ON s.user_id = u.id
             LEFT JOIN departments d ON s.department_id = d.id
             WHERE s.id = :id LIMIT 1",
            ['id' => $studentRecordId]
        ) ?: null;
    }

    /**
     * Link or record an external source reference for a student.
     */
    public static function recordExternalReference(
        int $studentId,
        string $sourceCode,
        string $externalStudentId,
        string $academicStatus = 'ENROLLED',
        ?string $program = null
    ): void {
        $source = Database::fetchOne(
            "SELECT id FROM institutional_sources WHERE code = :code LIMIT 1",
            ['code' => $sourceCode]
        );

        if (!$source) {
            return;
        }

        $sourceId = (int)$source['id'];
        $driver = Database::getDriver();

        if ($driver === 'sqlite') {
            Database::execute(
                "INSERT INTO student_external_references (
                    student_id, source_id, external_student_id, external_academic_status, external_program, sync_status, last_synced_at
                ) VALUES (
                    :sid, :src_id, :ext_id, :status, :prog, 'SYNCED', CURRENT_TIMESTAMP
                ) ON CONFLICT(source_id, external_student_id) DO UPDATE SET
                    student_id = excluded.student_id,
                    external_academic_status = excluded.external_academic_status,
                    external_program = excluded.external_program,
                    last_synced_at = CURRENT_TIMESTAMP",
                [
                    'sid' => $studentId,
                    'src_id' => $sourceId,
                    'ext_id' => self::normalize($externalStudentId),
                    'status' => $academicStatus,
                    'prog' => $program,
                ]
            );
        } else {
            Database::execute(
                "INSERT INTO student_external_references (
                    student_id, source_id, external_student_id, external_academic_status, external_program, sync_status, last_synced_at
                ) VALUES (
                    :sid, :src_id, :ext_id, :status, :prog, 'SYNCED', NOW()
                ) ON DUPLICATE KEY UPDATE
                    student_id = VALUES(student_id),
                    external_academic_status = VALUES(external_academic_status),
                    external_program = VALUES(external_program),
                    last_synced_at = NOW()",
                [
                    'sid' => $studentId,
                    'src_id' => $sourceId,
                    'ext_id' => self::normalize($externalStudentId),
                    'status' => $academicStatus,
                    'prog' => $program,
                ]
            );
        }
    }
}
