<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Session.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/GameEngine.php';

Session::start();

function api_run(callable $handler): void
{
    try {
        $handler();
    } catch (InvalidArgumentException $exception) {
        Response::error($exception->getMessage(), 422);
    } catch (DomainException $exception) {
        Response::error($exception->getMessage(), 409);
    } catch (Throwable $exception) {
        error_log(sprintf('[Nexus Command API] %s: %s', get_class($exception), $exception->getMessage()));
        Response::error('The request could not be completed. Please try again.', 500);
    }
}

function api_require_post(): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        Response::error('This endpoint requires POST.', 405);
    }
}

function api_require_csrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!Session::validateCsrf(is_string($token) ? $token : null)) {
        Response::error('Your security token has expired. Reload the page and try again.', 419);
    }
}

function api_require_user(): int
{
    $user = Session::user();
    if ($user === null) {
        Response::error('Please sign in to continue.', 401);
    }
    return $user['id'];
}

function api_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return $_POST;
    }
    $input = json_decode($raw, true);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Request body must be valid JSON.');
    }
    return $input;
}

function api_database(): PDO
{
    return Database::getConnection();
}
