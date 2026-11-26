<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Helpers\Request;
use App\Helpers\Response;
use App\Router;

try {
    // Load registered application web routes
    require_once BASE_PATH . '/routes/web.php';

    // Dispatch request through router
    $request = Request::createFromGlobals();
    Router::dispatch($request);
} catch (\Throwable $e) {
    // Log exception to storage/logs/app.log
    $logDir = STORAGE_PATH . '/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }
    $logMessage = sprintf(
        "[%s] %s in %s:%d\nStack trace:\n%s\n\n",
        date('Y-m-d H:i:s'),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    );
    file_put_contents($logDir . '/app.log', $logMessage, FILE_APPEND);

    $debug = (require CONFIG_PATH . '/app.php')['debug'] ?? false;
    if ($debug) {
        Response::abort(500, sprintf(
            "Application Error: %s<br><small>in %s on line %d</small><pre>%s</pre>",
            htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'),
            $e->getFile(),
            $e->getLine(),
            htmlspecialchars($e->getTraceAsString(), ENT_QUOTES, 'UTF-8')
        ));
    } else {
        Response::abort(500, "An unexpected server error occurred. Our administrative engineers have been notified.");
    }
}
