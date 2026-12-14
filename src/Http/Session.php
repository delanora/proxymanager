<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Sessão PHP com cookie endurecido e token CSRF.
 */
final class Session
{
    private const CSRF_KEY = '_csrf';

    /**
     * Painel: cookie pm_sess em "/" com SameSite=Strict.
     */
    public static function start(string $name = 'pm_sess', string $path = '/', string $sameSite = 'Strict'): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $https = (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off');

        session_name($name);
        $ok = session_set_cookie_params([
            'lifetime' => 0,
            'path'     => $path,
            'secure'   => $https,
            'httponly' => true,
            'samesite' => $sameSite,
        ]);
        // Falha aqui significa cookie sem os atributos de segurança: melhor não seguir
        if (!$ok || ini_get('session.cookie_samesite') !== $sameSite) {
            throw new \RuntimeException('Não foi possível configurar o cookie de sessão (verifique php_admin_* no pool do PHP-FPM)');
        }
        session_start();
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'],
                'httponly' => true, 'samesite' => $p['samesite'],
            ]);
            session_destroy();
        }
    }

    /** Mensagem exibida uma única vez na próxima página. */
    public static function flash(string $tipo, string $msg): void
    {
        $_SESSION['_flash'][] = ['tipo' => $tipo, 'msg' => $msg];
    }

    /** @return list<array{tipo: string, msg: string}> */
    public static function takeFlash(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($f) ? $f : [];
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION[self::CSRF_KEY])) {
            $_SESSION[self::CSRF_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::CSRF_KEY];
    }

    public static function checkCsrf(?string $token): bool
    {
        $expected = $_SESSION[self::CSRF_KEY] ?? '';
        return is_string($token) && $expected !== '' && hash_equals($expected, $token);
    }
}
