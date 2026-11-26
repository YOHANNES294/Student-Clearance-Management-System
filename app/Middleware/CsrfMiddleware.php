<?php

namespace App\Middleware;

use App\Helpers\Csrf;
use App\Helpers\Request;
use App\Helpers\Response;

class CsrfMiddleware
{
    public function handle(Request $request): void
    {
        $method = $request->getMethod();
        if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
            $token = $request->input('_csrf_token');

            // Also check HTTP header X-CSRF-TOKEN for AJAX
            if (!$token && isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
                $token = $_SERVER['HTTP_X_CSRF_TOKEN'];
            }

            if (!Csrf::validate($token)) {
                if ($request->isAjax()) {
                    Response::json(['error' => 'CSRF token mismatch or expired.'], 419);
                }
                Response::abort(419, "Security token expired or invalid. Please refresh the page and try again.");
            }
        }
    }
}
