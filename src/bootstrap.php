<?php
declare(strict_types=1);

use App\Core\Autoloader;
use App\Core\Config;
use App\Core\Env;
use App\Security\Auth;

require_once __DIR__ . '/Core/Autoloader.php';
Autoloader::register(__DIR__);

$rootDir = dirname(__DIR__);
$composerAutoload = $rootDir . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require_once $composerAutoload;
}

Env::load($rootDir . '/.env');
Config::load($rootDir . '/config/app.php');

date_default_timezone_set((string)Config::get('app.timezone', 'Africa/Casablanca'));
Auth::startSession();
