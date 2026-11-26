<?php

namespace App\Middleware;

use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;

class AuthMiddleware
{
    public function handle(Request $request): void
    {
        if (!Session::check()) {
            if ($request->isAjax()) {
                Response::json(['error' => 'Unauthenticated'], 401);
            }
            Response::redirect('/login', 'error', __('invalid_credentials'));
        }

        $user = Session::user();

        // Check if user account was deactivated
        if (isset($user['is_active']) && !(bool)$user['is_active']) {
            Session::destroy();
            Response::redirect('/login', 'error', 'Your account has been deactivated. Please contact the administrator.');
        }

        // Force password change if must_change_password is true and not already on the change password page
        if (!empty($user['must_change_password']) && $request->getPath() !== '/password/change' && $request->getPath() !== '/logout') {
            Response::redirect('/password/change', 'warning', __('must_change_password_notice'));
        }
    }
}
