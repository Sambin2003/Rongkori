<?php
declare(strict_types=1);

/**
 * RONGKORI Front Controller
 * Supports both dedicated public/ document root and cPanel public_html deployment.
 */

$coreRoot = is_dir(dirname(__DIR__) . '/app')
    ? dirname(__DIR__)
    : dirname(__DIR__) . '/rongkori_core';

define('BASE_PATH', $coreRoot);
define('PUBLIC_PATH', __DIR__);
define('STORAGE_PATH', BASE_PATH . '/storage');

$appConfig = require BASE_PATH . '/config/app.php';
$dbConfig  = require BASE_PATH . '/config/database.php';

require_once BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH . '/app');

\App\Core\ErrorHandler::register((bool) ($appConfig['debug'] ?? false));
\App\Core\Database::init($dbConfig);
\App\Core\Session::start($appConfig);
\App\Core\Lang::init((string) ($appConfig['default_lang'] ?? 'bn'));

require_once BASE_PATH . '/app/Helpers/functions.php';

$router = new \App\Core\Router();

$webRoutes = require BASE_PATH . '/routes/web.php';
if (is_callable($webRoutes)) {
    $webRoutes($router);
}

$adminRoutes = require BASE_PATH . '/routes/admin.php';
if (is_callable($adminRoutes)) {
    $adminRoutes($router);
}

$request = new \App\Core\Request();
$router->dispatch($request);
