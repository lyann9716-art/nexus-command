<?php
declare(strict_types=1);

final class Response
{
    public static function success(array $data = [], int $status = 200): void
    {
        self::send(['success' => true, 'data' => $data], $status);
    }

    public static function error(string $message, int $status = 400): void
    {
        self::send(['success' => false, 'error' => $message], $status);
    }

    private static function send(array $payload, int $status): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
