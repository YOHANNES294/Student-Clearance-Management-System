<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('CONFIG_PATH', BASE_PATH . '/config');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('PUBLIC_PATH', BASE_PATH . '/public');
define('RESOURCES_PATH', BASE_PATH . '/resources');

// Autoloader for App\* namespace
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = APP_PATH . '/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

// Load I18n helper and global translation function
require_once APP_PATH . '/Helpers/I18n.php';
require_once APP_PATH . '/Helpers/helpers.php';

// Load environment variables
\App\Helpers\Env::load(BASE_PATH . '/.env');

// Set error handling & timezone
$config = require CONFIG_PATH . '/app.php';
date_default_timezone_set($config['timezone'] ?? 'Africa/Addis_Ababa');

if ($config['debug'] ?? false) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(0);
}

// Session initialization with secure defaults
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    $sessionLifetime = (int)(require CONFIG_PATH . '/security.php')['session_lifetime'] ?? 1800;
    ini_set('session.gc_maxlifetime', (string)$sessionLifetime);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => $sessionLifetime,
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}
