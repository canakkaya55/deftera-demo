<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', __DIR__);
define('VIEW_PATH', BASE_PATH . '/views');
define('STORAGE_PATH', BASE_PATH . '/storage');

$config = require BASE_PATH . '/config.php';
$GLOBALS['config'] = $config;

date_default_timezone_set($config['timezone'] ?? 'Europe/Istanbul');
mb_internal_encoding('UTF-8');

if (!empty($config['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
}

// PSR-4 benzeri basit autoloader: App\Foo\Bar => app/Foo/Bar.php
spl_autoload_register(function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $file = APP_PATH . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require APP_PATH . '/helpers.php';

foreach (['', '/ebelge', '/ebelge/outbox', '/ebelge/inbox', '/logs'] as $dir) {
    if (!is_dir(STORAGE_PATH . $dir)) {
        @mkdir(STORAGE_PATH . $dir, 0775, true);
    }
}

// Veritabanı yoksa otomatik kurulum (SQLite) - MySQL için: php database/install.php
if (!defined('SKIP_AUTO_INSTALL')) {
    \App\Core\Installer::ensureInstalled();
}

if (PHP_SAPI !== 'cli') {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name($config['session_name'] ?? 'MALIPANELSESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();

    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}
