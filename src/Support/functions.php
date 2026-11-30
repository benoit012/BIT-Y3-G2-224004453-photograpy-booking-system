<?php
declare(strict_types=1);

use App\Support\Database;

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function verify_csrf(): void
{
    $provided = (string) ($_POST['csrf'] ?? '');
    if (!hash_equals((string) ($_SESSION['csrf'] ?? ''), $provided)) {
        http_response_code(403);
        render('error', ['title' => 'Request rejected', 'message' => 'Your form session expired. Reload the page and try again.']);
        exit;
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    if (!current_user()) {
        flash('error', 'Please sign in to continue.');
        redirect('?route=login');
    }

    return current_user();
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        render('error', ['title' => 'Access denied', 'message' => 'Administrator access is required for this action.']);
        exit;
    }

    return $user;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function render(string $view, array $data = []): void
{
    $viewFile = dirname(__DIR__) . '/Views/' . $view . '.php';
    if (!is_file($viewFile)) {
        throw new RuntimeException('View not found.');
    }

    extract($data, EXTR_SKIP);
    ob_start();
    require $viewFile;
    $content = (string) ob_get_clean();
    require dirname(__DIR__) . '/Views/layout.php';
}

function db(): PDO
{
    return Database::connection();
}
