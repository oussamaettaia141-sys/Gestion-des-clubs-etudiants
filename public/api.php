<?php
declare(strict_types=1);

use App\Core\Request;
use App\Core\Router;

require_once dirname(__DIR__) . '/src/bootstrap.php';

$routes = require dirname(__DIR__) . '/routes/api.php';
$request = new Request();
$action = (string)$request->query('action', 'me');

Router::dispatch($action, $routes, $request);
