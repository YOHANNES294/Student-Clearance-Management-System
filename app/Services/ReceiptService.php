<?php

namespace App\Services;

use App\Helpers\Session;
use RuntimeException;

class ReceiptService
{
    public static function store(array $file, int $clearanceRequestId): array
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException("File upload failed with error code: " . $file['error']);
        }

        $securityConfig = require CONFIG_PATH . '/security.php';
        $allowedMimes = $securityConfig['allowed_receipt_mime_types'] ?? ['application/pdf', 'image/jpeg', 'image/png'];
        $maxBytes = $securityConfig['max_receipt_size_bytes'] ?? (5 * 1024 * 1024);

        if ($file['size'] > $maxBytes) {
            throw new RuntimeException("Receipt file exceeds maximum permitted size of 5MB.");
        }

        // Validate actual MIME type using finfo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($detectedMime, $allowedMimes, true)) {
            throw new RuntimeException("Invalid file format ({$detectedMime}). Only PDF, JPEG, and PNG files are accepted.");
        }

        // Generate safe randomized filename
        $ext = match ($detectedMime) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => 'bin'
        };

        $storedName = 'rcpt_' . bin2hex(random_bytes(16)) . '.' . $ext;
        $targetDir = STORAGE_PATH . '/receipts';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $targetPath = $targetDir . '/' . $storedName;

        $moved = is_uploaded_file($file['tmp_name'])
            ? move_uploaded_file($file['tmp_name'], $targetPath)
            : copy($file['tmp_name'], $targetPath);

        if (!$moved) {
            throw new RuntimeException("Failed to save uploaded file to private storage.");
        }

        Database::execute(
            "INSERT INTO payment_receipts (clearance_request_id, original_filename, stored_filename, file_path, file_size, mime_type, uploaded_at) 
             VALUES (:crid, :orig, :stored, :path, :size, :mime, :uat)",
            [
                'crid' => $clearanceRequestId,
                'orig' => substr($file['name'], 0, 250),
                'stored' => $storedName,
                'path' => $targetPath,
                'size' => $file['size'],
                'mime' => $detectedMime,
                'uat' => date('Y-m-d H:i:s'),
            ]
        );

        return [
            'id' => (int)Database::lastInsertId(),
            'stored_filename' => $storedName,
            'file_path' => $targetPath,
            'mime_type' => $detectedMime,
        ];
    }

    public static function canAccess(array $receipt, array $user): bool
    {
        $role = $user['role'] ?? '';
        if ($role === 'admin' || $role === 'registrar' || $role === 'office_staff') {
            return true;
        }

        // Student owner check
        if ($role === 'student') {
            $owner = Database::fetchOne(
                "SELECT cr.student_id, s.user_id 
                 FROM clearance_requests cr 
                 JOIN students s ON cr.student_id = s.id 
                 WHERE cr.id = :crid LIMIT 1",
                ['crid' => $receipt['clearance_request_id']]
            );
            return $owner && (int)$owner['user_id'] === (int)$user['id'];
        }

        return false;
    }
}
