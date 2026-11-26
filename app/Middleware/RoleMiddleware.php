<?php

namespace App\Middleware;

use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;

class RoleMiddleware
{
    public function handle(Request $request, string ...$allowedRoles): void
    {
        if (!Session::check()) {
            Response::redirect('/login');
        }

        $user = Session::user();
        $userRole = $user['role'] ?? '';

        // Flatten any comma-separated roles passed in string
        $roles = [];
        foreach ($allowedRoles as $r) {
            foreach (explode(',', $r) as $sub) {
                $roles[] = trim($sub);
            }
        }

        // Admin can always access administrative and registrar routes
        if ($userRole === 'admin') {
            return;
        }

        if (!in_array($userRole, $roles, true)) {
            if ($request->isAjax()) {
                Response::json(['error' => 'Unauthorized: Insufficient role permissions.'], 403);
            }
            Response::abort(403, "Access Denied: Your account role ({$userRole}) does not have permission to view this resource.");
        }
    }
}
