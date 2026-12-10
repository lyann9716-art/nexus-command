<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

api_run(function (): void {
    api_require_post();
    api_require_csrf();
    $input = api_input();
    $action = $input['action'] ?? '';
    $pdo = api_database();

    if ($action === 'guest') {
        $user = Auth::guest($pdo);
    } elseif ($action === 'register') {
        $user = Auth::register(
            $pdo,
            (string) ($input['username'] ?? ''),
            (string) ($input['email'] ?? ''),
            (string) ($input['password'] ?? '')
        );
    } elseif ($action === 'login') {
        $user = Auth::login(
            $pdo,
            (string) ($input['username'] ?? ''),
            (string) ($input['password'] ?? '')
        );
    } elseif ($action === 'logout') {
        Auth::logout();
        Response::success(['logged_out' => true]);
    } else {
        throw new InvalidArgumentException('Choose a valid authentication action.');
    }

    Response::success([
        'user' => $user,
        'csrf_token' => Session::csrfToken(),
    ]);
});
