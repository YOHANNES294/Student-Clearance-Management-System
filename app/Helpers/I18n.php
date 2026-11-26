<?php

namespace App\Helpers;

class I18n
{
    private static array $translations = [];
    private static ?string $currentLocale = null;

    public static function getLocale(): string
    {
        if (self::$currentLocale !== null) {
            return self::$currentLocale;
        }

        $sessionLocale = Session::get('locale');
        if ($sessionLocale && in_array($sessionLocale, ['en', 'am', 'om'], true)) {
            self::$currentLocale = $sessionLocale;
            return self::$currentLocale;
        }

        $user = Session::user();
        if ($user && !empty($user['preferred_language']) && in_array($user['preferred_language'], ['en', 'am', 'om'], true)) {
            self::$currentLocale = $user['preferred_language'];
            return self::$currentLocale;
        }

        self::$currentLocale = 'en';
        return self::$currentLocale;
    }

    public static function setLocale(string $locale): void
    {
        if (in_array($locale, ['en', 'am', 'om'], true)) {
            self::$currentLocale = $locale;
            Session::set('locale', $locale);
        }
    }

    public static function trans(string $key, array $replace = []): string
    {
        $locale = self::getLocale();

        if (!isset(self::$translations[$locale])) {
            $path = RESOURCES_PATH . "/languages/{$locale}.php";
            if (file_exists($path)) {
                self::$translations[$locale] = require $path;
            } else {
                self::$translations[$locale] = [];
            }
        }

        $line = self::$translations[$locale][$key] ?? null;

        // Fallback to English if translation is missing in the chosen locale
        if ($line === null && $locale !== 'en') {
            if (!isset(self::$translations['en'])) {
                $enPath = RESOURCES_PATH . "/languages/en.php";
                self::$translations['en'] = file_exists($enPath) ? require $enPath : [];
            }
            $line = self::$translations['en'][$key] ?? $key;
        }

        if ($line === null) {
            $line = $key;
        }

        foreach ($replace as $k => $v) {
            $line = str_replace(':' . $k, (string)$v, $line);
        }

        return $line;
    }
}

// Global translation function
if (!function_exists('__')) {
    function __(string $key, array $replace = []): string
    {
        return \App\Helpers\I18n::trans($key, $replace);
    }
}
