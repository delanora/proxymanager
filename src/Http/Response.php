<?php

declare(strict_types=1);

namespace App\Http;

final class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        private readonly string $body = '',
        private readonly int $status = 200,
        private array $headers = [],
    ) {
    }

    /** @param array<mixed> $data */
    public static function json(array $data, int $status = 200): self
    {
        return new self(
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            $status,
            ['Content-Type' => 'application/json; charset=utf-8'],
        );
    }

    public static function html(string $html, int $status = 200): self
    {
        return new self($html, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    /** Redireciona somente para caminhos internos (evita open redirect). */
    public static function redirect(string $path): self
    {
        if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
            $path = '/';
        }
        return new self('', 303, ['Location' => $path]);
    }

    /**
     * Resposta enviada em partes (ex.: CSV grande), sem montar tudo em memória.
     *
     * @param callable(): void $writer escreve diretamente na saída
     * @param array<string, string> $headers
     */
    public static function stream(callable $writer, array $headers): self
    {
        $r = new self('', 200, $headers);
        $r->writer = $writer;
        return $r;
    }

    /** @var (callable(): void)|null */
    private $writer = null;

    public function withHeader(string $name, string $value): self
    {
        $clone = clone $this;
        $clone->headers[$name] = $value;
        return $clone;
    }

    public function send(): void
    {
        http_response_code($this->status);
        header('Cache-Control: no-store');
        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}");
        }
        if ($this->writer !== null) {
            ($this->writer)();
            return;
        }
        echo $this->body;
    }
}
