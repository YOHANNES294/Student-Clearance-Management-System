<?php

namespace App\Middleware;

use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;

class GuestMiddleware
{
    public function handle(Request $request): void
    {
        if (Session::check()) {
            $user = Session::user();
            $role = $user['role'] ?? 'student';

            switch ($role) {
                case 'admin':
                    Response::redirect('/admin/dashboard');
                    break;
                case 'registrar':
                    Response::redirect('/registrar/dashboard');
                    break;
                case 'office_staff':
                    Response::redirect('/office/dashboard');
                    break;
                case 'student':
                default:
                    Response::redirect('/student/dashboard');
                    break;
            }
        }
    }
}
