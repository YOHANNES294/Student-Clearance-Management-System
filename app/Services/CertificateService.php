<?php

namespace App\Services;

use App\Helpers\QrCode;
use RuntimeException;

class CertificateService
{
    public static function generate(int $clearanceRequestId, int $studentId): array
    {
        // Check if certificate already exists
        $existing = Database::fetchOne(
            "SELECT * FROM certificates WHERE clearance_request_id = :crid LIMIT 1",
            ['crid' => $clearanceRequestId]
        );

        if ($existing) {
            return $existing;
        }

        // Verify all 15 offices have approved
        $approvedCount = Database::fetchOne(
            "SELECT COUNT(*) as cnt FROM clearance_approvals 
             WHERE clearance_request_id = :crid AND status = 'APPROVED'",
            ['crid' => $clearanceRequestId]
        );

        if ((int)($approvedCount['cnt'] ?? 0) !== 15) {
            throw new RuntimeException("Cannot generate clearance certificate: All 15 offices must approve first.");
        }

        $now = date('Y-m-d H:i:s');
        $certNumber = 'GC-CERT-' . date('Y') . '-' . str_pad((string)random_int(1000, 99999), 5, '0', STR_PAD_LEFT);
        $token = bin2hex(random_bytes(32));

        Database::execute(
            "INSERT INTO certificates (
                certificate_number, clearance_request_id, student_id, verification_token, 
                is_revoked, issued_at, created_at
            ) VALUES (
                :cnum, :crid, :sid, :tok, 
                0, :now, :now
            )",
            [
                'cnum' => $certNumber,
                'crid' => $clearanceRequestId,
                'sid' => $studentId,
                'tok' => $token,
                'now' => $now,
            ]
        );

        $certId = (int)Database::lastInsertId();
        AuditService::log('CERTIFICATE_ISSUED', 'certificate', $certId, "Issued certificate {$certNumber}");

        return [
            'id' => $certId,
            'certificate_number' => $certNumber,
            'verification_token' => $token,
            'issued_at' => $now,
        ];
    }

    public static function verify(string $token): ?array
    {
        $cert = Database::fetchOne(
            "SELECT c.certificate_number, c.is_revoked, c.revocation_reason, c.issued_at, 
                    u.full_name as student_full_name, 
                    ct.name as clearance_type_name, 
                    d.name as department_name,
                    cr.completed_at
             FROM certificates c 
             JOIN clearance_requests cr ON c.clearance_request_id = cr.id 
             JOIN students s ON c.student_id = s.id 
             JOIN users u ON s.user_id = u.id 
             JOIN departments d ON s.department_id = d.id 
             JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
             WHERE c.verification_token = :tok LIMIT 1",
            ['tok' => $token]
        );

        if (!$cert) {
            return null;
        }

        // Return strictly the safe public verification payload (No student ID, phone, or receipts)
        return [
            'valid' => !(bool)$cert['is_revoked'],
            'certificate_number' => $cert['certificate_number'],
            'student_full_name' => $cert['student_full_name'],
            'clearance_type' => $cert['clearance_type_name'],
            'department' => $cert['department_name'],
            'issued_at' => $cert['issued_at'],
            'completed_at' => $cert['completed_at'],
            'is_revoked' => (bool)$cert['is_revoked'],
            'revocation_reason' => $cert['revocation_reason'],
        ];
    }

    public static function revoke(int $certificateId, string $reason, int $adminUserId): void
    {
        $reason = trim($reason);
        if (empty($reason)) {
            throw new RuntimeException("Revocation reason is required.");
        }

        $now = date('Y-m-d H:i:s');
        Database::execute(
            "UPDATE certificates 
             SET is_revoked = 1, revocation_reason = :rsn, revoked_by_user_id = :admin, revoked_at = :now 
             WHERE id = :id",
            [
                'rsn' => $reason,
                'admin' => $adminUserId,
                'now' => $now,
                'id' => $certificateId,
            ]
        );

        AuditService::log('CERTIFICATE_REVOKED', 'certificate', $certificateId, "Revocation reason: {$reason}");
    }
}
