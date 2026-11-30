<?php
declare(strict_types=1);

use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\CrudController;
use App\Controllers\DashboardController;

ini_set('display_errors', '0');
error_reporting(E_ALL);
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
require dirname(__DIR__) . '/src/Support/functions.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . '/src/' . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
    }

    $route = (string) ($_GET['route'] ?? (current_user() ? 'dashboard' : 'login'));
    $method = $_SERVER['REQUEST_METHOD'];

    if ($route === 'login') {
        $controller = new AuthController();
        if ($method === 'GET') {
            $controller->login();
        } elseif ($method === 'POST') {
            $controller->authenticate();
        } else {
            http_response_code(405);
            render('error', ['title' => 'Method not allowed', 'message' => 'Use GET or POST for this route.']);
        }
    } elseif ($route === 'register') {
        $controller = new AuthController();
        if ($method === 'GET') {
            $controller->register();
        } elseif ($method === 'POST') {
            $controller->storeRegistration();
        } else {
            http_response_code(405);
            render('error', ['title' => 'Method not allowed', 'message' => 'Use GET or POST for this route.']);
        }
    } elseif ($route === 'account') {
        $controller = new AuthController();
        if ($method === 'GET') {
            $controller->account();
        } elseif ($method === 'POST') {
            $controller->updateAccount();
        } else {
            http_response_code(405);
            render('error', ['title' => 'Method not allowed', 'message' => 'Use GET or POST for this route.']);
        }
    } elseif ($route === 'logout') {
        if ($method !== 'POST') {
            http_response_code(405);
            render('error', ['title' => 'Method not allowed', 'message' => 'Sign out must be submitted as a form.']);
        } else {
            (new AuthController())->logout();
        }
    } elseif ($route === 'dashboard' || $route === '') {
        (new DashboardController())->index();
    } elseif ($route === 'api.photographers') {
        if ($method !== 'GET') {
            http_response_code(405);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['message' => 'Use GET to search photographers.']);
        } else {
            (new ApiController())->photographers();
        }
    } elseif (in_array($route, ['photographers', 'bookings', 'galleries', 'users'], true)) {
        $action = (string) ($_GET['action'] ?? 'index');
        $getActions = ['index', 'create', 'edit'];
        $postActions = ['store', 'update', 'delete'];
        if (($method === 'GET' && in_array($action, $getActions, true))
            || ($method === 'POST' && in_array($action, $postActions, true))) {
            $controller = new CrudController($route);
            $controller->{$action}();
        } else {
            http_response_code(405);
            render('error', ['title' => 'Method not allowed', 'message' => 'That action is not available for this request.']);
        }
    } else {
        http_response_code(404);
        render('error', ['title' => 'Page not found', 'message' => 'The requested page could not be found.']);
    }
} catch (Throwable $exception) {
    error_log('Photography booking application error: ' . $exception);
    if (!headers_sent()) {
        http_response_code(500);
        if (($route ?? '') === 'api.photographers') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['message' => 'The search could not be completed.']);
        } else {
            render('error', [
                'title' => 'Something went wrong',
                'message' => 'The request could not be completed. Check the application configuration and server log.',
            ]);
        }
    }
}
