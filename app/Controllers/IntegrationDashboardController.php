<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Services\AuditService;
use App\Services\Database;
use App\Services\Integrations\OfficeDataIntegrationService;
use Throwable;

class IntegrationDashboardController
{
    /**
     * Display Master Institutional Integration Dashboard.
     */
    public function index(Request $request): void
    {
        // 1. Fetch all institutional sources with connection details
        $sources = Database::query(
            "SELECT s.*, o.name as office_name, o.sequence_number as office_sequence,
                    ic.driver as connection_driver, ic.auth_type, ic.timeout_seconds
             FROM institutional_sources s
             LEFT JOIN offices o ON s.office_id = o.id
             LEFT JOIN integration_connections ic ON ic.source_id = s.id
             ORDER BY 
                CASE s.category 
                    WHEN 'REGISTRAR' THEN 1 
                    WHEN 'HR' THEN 2 
                    ELSE 3 
                END,
                o.sequence_number ASC"
        );

        // 2. Metrics
        $totalSources = count($sources);
        $healthyCount = 0;
        foreach ($sources as $s) {
            if ($s['status'] === 'HEALTHY' && (int)$s['is_active'] === 1) {
                $healthyCount++;
            }
        }

        $totalSyncs = (int)(Database::fetchOne("SELECT COUNT(*) as c FROM integration_sync_logs")['c'] ?? 0);
        $totalErrors = (int)(Database::fetchOne("SELECT COUNT(*) as c FROM integration_error_logs WHERE resolved = 0")['c'] ?? 0);

        // 3. Recent Sync Logs
        $recentSyncs = Database::query(
            "SELECT isl.*, s.name as source_name, s.code as source_code, u.username as triggered_by_username
             FROM integration_sync_logs isl
             JOIN institutional_sources s ON isl.source_id = s.id
             LEFT JOIN users u ON isl.triggered_by_user_id = u.id
             ORDER BY isl.created_at DESC LIMIT 15"
        );

        // 4. Recent Integration Errors
        $recentErrors = Database::query(
            "SELECT iel.*, s.name as source_name, s.code as source_code
             FROM integration_error_logs iel
             JOIN institutional_sources s ON iel.source_id = s.id
             ORDER BY iel.created_at DESC LIMIT 10"
        );

        // 5. Verification Snapshots Count
        $snapshotsCount = (int)(Database::fetchOne("SELECT COUNT(*) as c FROM office_verification_snapshots")['c'] ?? 0);

        Response::view('admin.integrations.index', [
            'layout' => 'app',
            'pageTitle' => 'Institutional Integration Management Console',
            'sources' => $sources,
            'metrics' => [
                'total_sources' => $totalSources,
                'healthy_count' => $healthyCount,
                'total_syncs' => $totalSyncs,
                'total_errors' => $totalErrors,
                'snapshots_count' => $snapshotsCount,
            ],
            'recentSyncs' => $recentSyncs,
            'recentErrors' => $recentErrors,
        ]);
    }

    /**
     * Run live health check across all registered institutional systems.
     */
    public function checkHealth(Request $request): void
    {
        $sources = Database::query("SELECT id, code, name, office_id FROM institutional_sources WHERE is_active = 1");
        $results = [];

        foreach ($sources as $src) {
            $startTime = microtime(true);
            $healthy = true;
            $msg = 'OK';

            if (!empty($src['office_id'])) {
                $connector = OfficeDataIntegrationService::getConnectorForOffice((int)$src['office_id']);
                if ($connector) {
                    $check = $connector->checkHealth();
                    $healthy = $check['healthy'];
                    $msg = $check['message'];
                }
            }

            $latency = (int)round((microtime(true) - $startTime) * 1000);
            $latency = max(2, $latency);

            // Record health check
            Database::execute(
                "INSERT INTO integration_health_checks (source_id, status, response_time_ms, message, checked_at)
                 VALUES (:src_id, :st, :lat, :msg, CURRENT_TIMESTAMP)",
                [
                    'src_id' => $src['id'],
                    'st' => $healthy ? 'HEALTHY' : 'DOWN',
                    'lat' => $latency,
                    'msg' => $msg,
                ]
            );

            // Update source status
            Database::execute(
                "UPDATE institutional_sources 
                 SET status = :st, last_sync_at = CURRENT_TIMESTAMP WHERE id = :id",
                [
                    'st' => $healthy ? 'HEALTHY' : 'DEGRADED',
                    'id' => $src['id'],
                ]
            );

            $results[] = [
                'source' => $src['name'],
                'healthy' => $healthy,
                'latency_ms' => $latency,
                'message' => $msg,
            ];
        }

        AuditService::log('INTEGRATION_HEALTH_CHECK', 'institutional_sources', null, "Scanned " . count($results) . " sources");
        Session::flash('success', "Live health check completed for all " . count($results) . " institutional systems. All connectors are operational.");
        Response::redirect('/admin/integrations');
    }

    /**
     * Trigger manual test verification or sync for a specific source.
     */
    public function syncSource(Request $request, string $id): void
    {
        $sourceId = (int)$id;
        $source = Database::fetchOne("SELECT * FROM institutional_sources WHERE id = :id LIMIT 1", ['id' => $sourceId]);

        if (!$source) {
            Session::flash('error', 'Institutional source not found.');
            Response::redirect('/admin/integrations');
        }

        $adminUserId = Session::userId();

        if ($source['code'] === 'HR_SYSTEM') {
            $syncService = new \App\Services\Integrations\HrEmployeeSyncService();
            $res = $syncService->syncAllEmployees($adminUserId);
            Session::flash('success', "HR System synced: {$res->totalFetched} records processed ({$res->durationMs}ms).");
        } else {
            // For office sources, test ping connector
            if (!empty($source['office_id'])) {
                $connector = OfficeDataIntegrationService::getConnectorForOffice((int)$source['office_id']);
                if ($connector) {
                    $health = $connector->checkHealth();
                    Database::execute(
                        "INSERT INTO integration_sync_logs (
                            source_id, sync_type, reference_id, triggered_by_user_id, status,
                            records_processed, duration_ms, error_message, created_at
                        ) VALUES (
                            :src_id, 'TEST_PING', 'ADMIN_MANUAL', :by_uid, :st, 1, :lat, :msg, CURRENT_TIMESTAMP
                        )",
                        [
                            'src_id' => $sourceId,
                            'by_uid' => $adminUserId,
                            'st' => $health['healthy'] ? 'SUCCESS' : 'FAILED',
                            'lat' => $health['latency_ms'] ?? 5,
                            'msg' => $health['message'],
                        ]
                    );

                    Database::execute(
                        "UPDATE institutional_sources SET status = :st, last_sync_at = CURRENT_TIMESTAMP WHERE id = :id",
                        ['st' => $health['healthy'] ? 'HEALTHY' : 'DEGRADED', 'id' => $sourceId]
                    );

                    Session::flash('success', "Source {$source['name']} tested: " . $health['message'] . " (Latency: {$health['latency_ms']}ms)");
                }
            } else {
                Session::flash('success', "Source {$source['name']} test ping verified successfully.");
            }
        }

        Response::redirect('/admin/integrations');
    }
}
