<?php

namespace App\Controllers;

use App\Helpers\I18n;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Models\User;

class LanguageController
{
    public function switchLocale(Request $request, string $locale): void
    {
        if (in_array($locale, ['en', 'am', 'om'], true)) {
            I18n::setLocale($locale);

            if (Session::check()) {
                $user = Session::user();
                User::updateLanguage((int)$user['id'], $locale);
                $user['preferred_language'] = $locale;
                Session::set('user', $user);
            }
        }

        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        Response::redirect($referer);
    }
}
