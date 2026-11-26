<?php

namespace App\Controllers;

use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Services\AuthService;

class AuthController
{
    public function showLogin(Request $request): void
    {
        Response::view('auth.login', [
            'layout' => 'auth',
            'pageTitle' => __('login_title'),
        ]);
    }

    public function login(Request $request): void
    {
        $username = (string)$request->input('username');
        $password = (string)$request->input('password');

        if (empty($username) || empty($password)) {
            Response::redirect('/login', 'error', 'Both username and password are required.');
        }

        $result = AuthService::login($username, $password);

        if (!$result['success']) {
            Response::redirect('/login', 'error', $result['message']);
        }

        $user = $result['user'];
        $role = $user['role'] ?? 'student';

        // Check if user must change password
        if (!empty($user['must_change_password'])) {
            Response::redirect('/password/change', 'warning', __('must_change_password_notice'));
        }

        // Redirect based on role
        switch ($role) {
            case 'admin':
                Response::redirect('/admin/dashboard', 'success', "Welcome back, {$user['full_name']}!");
            case 'registrar':
                Response::redirect('/registrar/dashboard', 'success', "Welcome back, {$user['full_name']}!");
            case 'office_staff':
                Response::redirect('/office/dashboard', 'success', "Welcome back, {$user['full_name']}!");
            case 'student':
            default:
                Response::redirect('/student/dashboard', 'success', "Welcome, {$user['full_name']}!");
        }
    }

    public function logout(Request $request): void
    {
        Session::destroy();
        Response::redirect('/login', 'success', 'You have been logged out securely.');
    }

    public function profile(Request $request): void
    {
        Response::view('auth.profile', [
            'layout' => 'app',
            'pageTitle' => __('profile'),
        ]);
    }

    public function showChangePassword(Request $request): void
    {
        $user = Session::user();
        Response::view('auth.change_password', [
            'layout' => 'app',
            'pageTitle' => __('change_password'),
            'mustChange' => !empty($user['must_change_password']),
        ]);
    }

    public function changePassword(Request $request): void
    {
        $userId = Session::userId();
        if (!$userId) {
            Response::redirect('/login');
        }

        $current = (string)$request->input('current_password');
        $new = (string)$request->input('new_password');
        $confirm = (string)$request->input('confirm_password');

        $result = AuthService::changePassword($userId, $current, $new, $confirm);

        if (!$result['success']) {
            Response::redirect('/password/change', 'error', $result['message']);
        }

        $user = Session::user();
        $role = $user['role'] ?? 'student';

        switch ($role) {
            case 'admin':
                Response::redirect('/admin/dashboard', 'success', $result['message']);
            case 'registrar':
                Response::redirect('/registrar/dashboard', 'success', $result['message']);
            case 'office_staff':
                Response::redirect('/office/dashboard', 'success', $result['message']);
            case 'student':
            default:
                Response::redirect('/student/dashboard', 'success', $result['message']);
        }
    }

    public function showResetRequest(Request $request): void
    {
        Response::view('auth.reset_request', [
            'layout' => 'auth',
            'pageTitle' => __('request_password_reset'),
        ]);
    }

    public function submitResetRequest(Request $request): void
    {
        $username = (string)$request->input('username');
        $reason = (string)$request->input('reason');

        if (empty($username) || empty($reason)) {
            Response::redirect('/password/reset', 'error', 'Username/Student ID and a justification reason are required.');
        }

        $result = AuthService::requestPasswordReset($username, $reason);

        if (!$result['success']) {
            Response::redirect('/password/reset', 'error', $result['message']);
        }

        Response::redirect('/login', 'success', $result['message']);
    }
}
