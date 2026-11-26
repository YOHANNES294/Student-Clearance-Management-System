<?php

if (!function_exists('__')) {
    function __(string $key, array $replace = []): string
    {
        return \App\Helpers\I18n::trans($key, $replace);
    }
}

if (!function_exists('t')) {
    function t(string $key, array $replace = []): string
    {
        return \App\Helpers\I18n::trans($key, $replace);
    }
}

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}
