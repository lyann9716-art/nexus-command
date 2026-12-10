<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

api_run(function (): void {
    api_require_post();
    api_require_csrf();
    $userId = api_require_user();
    Response::success(['reward' => GameEngine::synchronize(api_database(), $userId)]);
});
