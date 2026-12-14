<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

/**
 * Configuração da aplicação, fora do repositório e do webroot (/etc/proxymanager):
 *   - config.php: ajustes sem nada sensível;
 *   - .env:       somente segredos (opcional enquanto não houver nenhum).
 *
 * Um segredo preenchido no config.php impede a aplicação de subir: segredo só no .env.
 */
final class Config
{
    /** Caminho na configuração => variável no .env */
    public const SEGREDOS = [
        'app.key' => 'APP_KEY',
    ];

    /** @param array<string, mixed> $values */
    private function __construct(private readonly array $values)
    {
    }

    public static function load(string $path, ?string $envPath = null): self
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException("Arquivo de configuração não encontrado ou sem permissão de leitura: {$path}");
        }

        $values = require $path;
        if (!is_array($values)) {
            throw new RuntimeException("Arquivo de configuração inválido: {$path}");
        }

        $envPath ??= getenv('PROXYMANAGER_ENV') ?: dirname($path) . '/.env';
        $env = is_file($envPath) ? Env::load($envPath) : [];

        return self::fromArrays($values, $env);
    }

    /**
     * @param array<string, mixed>  $values
     * @param array<string, string> $env
     */
    public static function fromArrays(array $values, array $env): self
    {
        foreach (self::SEGREDOS as $caminho => $variavel) {
            if ((string) (new self($values))->get($caminho, '') !== '') {
                throw new RuntimeException("Segredo '{$caminho}' preenchido no config.php: mova para {$variavel} no .env.");
            }
            if (array_key_exists($variavel, $env)) {
                $values = self::definir($values, $caminho, $env[$variavel]);
            }
        }

        return new self($values);
    }

    /** Lê um valor por caminho com ponto, ex.: get('squid.log'). */
    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->values;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, mixed>
     */
    private static function definir(array $values, string $caminho, string $valor): array
    {
        $ref = &$values;
        foreach (explode('.', $caminho) as $parte) {
            if (!isset($ref[$parte]) || !is_array($ref[$parte])) {
                $ref[$parte] ??= [];
            }
            $ref = &$ref[$parte];
        }
        $ref = $valor;
        unset($ref);

        return $values;
    }
}
