<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Acesso somente-leitura aos dados da requisição, sempre como string.
 */
final class Request
{
    public static function query(string $key): string
    {
        $v = $_GET[$key] ?? '';
        return is_string($v) ? $v : '';
    }

    public static function post(string $key): string
    {
        $v = $_POST[$key] ?? '';
        return is_string($v) ? $v : '';
    }

    public static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    public static function userAgent(): string
    {
        return mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }
}
