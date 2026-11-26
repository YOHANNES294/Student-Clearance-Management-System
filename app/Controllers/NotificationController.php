<?php

namespace App\Controllers;

use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Services\Database;

class NotificationController
{
    public function index(Request $request): void
    {
        $userId = Session::userId();
        $notifications = Database::query(
            "SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT 50",
            ['uid' => $userId]
        );

        // Mark unread as read
        Database::execute(
            "UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0",
            ['uid' => $userId]
        );

        Response::view('notifications.index', [
            'layout' => 'app',
            'pageTitle' => __('notifications'),
            'notifications' => $notifications,
        ]);
    }
}
