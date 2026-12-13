<?php
declare(strict_types=1);

namespace App\Core;

use App\Security\Csrf;
use RuntimeException;
use Throwable;

/**
 * Action-based API router dispatching requests to controller methods.
 */
final class Router
{
    /**
     * @param array<string, array{0: string, 1: class-string, 2: string}> $routes
     */
    public static function dispatch(string $action, array $routes, ?Request $request = null): never
    {
        $request ??= new Request();

        try {
            if ($request->method() !== 'GET') {
                Csrf::verify();
            }

            if (!isset($routes[$action])) {
                Response::json(['ok' => false, 'message' => 'Action API inconnue.'], 404);
            }

            [$httpMethod, $controllerClass, $handler] = $routes[$action];
            $request->ensureMethod($httpMethod);

            if (!class_exists($controllerClass) || !method_exists($controllerClass, $handler)) {
                throw new RuntimeException('Contrôleur API introuvable.');
            }

            $controller = new $controllerClass($request);
            $controller->$handler();

            Response::json(['ok' => false, 'message' => 'Réponse contrôleur manquante.'], 500);
        } catch (Throwable $e) {
            Response::fromException($e);
        }
    }
}
