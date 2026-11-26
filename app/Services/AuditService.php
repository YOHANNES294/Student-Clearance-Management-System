<?php

namespace App\Services;

use App\Helpers\Request;
use App\Helpers\Session;

class AuditService
{
    public static function log(string $action, ?string $entityType = null, ?int $entityId = null, ?string $details = null): void
    {
        try {
            $req = new Request();
            $userId = Session::userId();

            Database::execute(
                "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, ip_address, user_agent, details, created_at) 
                 VALUES (:uid, :act, :etype, :eid, :ip, :ua, :det, :cat)",
                [
                    'uid' => $userId,
                    'act' => $action,
                    'etype' => $entityType,
                    'eid' => $entityId,
                    'ip' => $req->ip(),
                    'ua' => substr($req->userAgent(), 0, 250),
                    'det' => $details,
                    'cat' => date('Y-m-d H:i:s'),
                ]
            );
        } catch (\Throwable $e) {
            // Silently ignore audit logging failure to prevent blocking business flow
        }
    }
}
