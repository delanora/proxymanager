<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Roteador mínimo: caminhos fixos e parâmetros no formato {nome}.
 * Parâmetros aceitam apenas [A-Za-z0-9_-], o que já filtra entradas inesperadas.
 */
final class Router
{
    public const FOUND = 1;
    public const NOT_FOUND = 2;
    public const METHOD_NOT_ALLOWED = 3;

    /** @var list<array{method: string, regex: string, handler: array{class-string, string}}> */
    private array $routes = [];

    /** @param array{class-string, string} $handler */
    public function get(string $path, array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    /** @param array{class-string, string} $handler */
    public function post(string $path, array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    /** @param array{class-string, string} $handler */
    public function add(string $method, string $path, array $handler): void
    {
        $regex = preg_replace('#\\\{([a-z_]+)\\\}#', '(?P<$1>[A-Za-z0-9_-]+)', preg_quote(rtrim($path, '/') ?: '/', '#'));
        $this->routes[] = [
            'method'  => strtoupper($method),
            'regex'   => '#^' . $regex . '/?$#',
            'handler' => $handler,
        ];
    }

    /**
     * @return array{status: int, handler?: array{class-string, string}, params?: array<string, string>, allowed?: list<string>}
     */
    public function match(string $method, string $path): array
    {
        $method = strtoupper($method);
        $allowed = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            if ($route['method'] !== $method && !($method === 'HEAD' && $route['method'] === 'GET')) {
                $allowed[] = $route['method'];
                continue;
            }

            return [
                'status'  => self::FOUND,
                'handler' => $route['handler'],
                'params'  => array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY),
            ];
        }

        return $allowed === []
            ? ['status' => self::NOT_FOUND]
            : ['status' => self::METHOD_NOT_ALLOWED, 'allowed' => array_values(array_unique($allowed))];
    }
}
