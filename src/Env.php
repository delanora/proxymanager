<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

/**
 * Leitor mínimo de arquivo .env (sem dependências), usado só para os segredos da aplicação.
 *
 * Formato: CHAVE=valor por linha; linhas vazias e iniciadas por # são ignoradas.
 *   - "entre aspas duplas": aceita \" \\ \n
 *   - 'entre aspas simples': literal
 *   - sem aspas: espaços das pontas removidos; " #" inicia comentário
 * Mensagens de erro citam a linha, nunca o valor.
 */
final class Env
{
    /** @return array<string, string> */
    public static function load(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException("Arquivo de segredos não encontrado ou sem permissão de leitura: {$path}");
        }
        $perms = fileperms($path);
        if ($perms !== false && ($perms & 0o007) !== 0) {
            throw new RuntimeException("{$path} não pode ser acessível por outros usuários (use chmod 640).");
        }

        return self::parse((string) file_get_contents($path));
    }

    /** @return array<string, string> */
    public static function parse(string $conteudo): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\n|\r/', $conteudo) ?: [] as $i => $linha) {
            $linha = trim($linha);
            if ($linha === '' || str_starts_with($linha, '#')) {
                continue;
            }
            if (!preg_match('/^([A-Z][A-Z0-9_]*)\s*=\s*(.*)$/', $linha, $m)) {
                throw new RuntimeException('Linha ' . ($i + 1) . ' do .env inválida (esperado CHAVE=valor).');
            }
            $out[$m[1]] = self::valor($m[2], $i + 1);
        }
        return $out;
    }

    private static function valor(string $bruto, int $linha): string
    {
        if ($bruto === '') {
            return '';
        }
        if ($bruto[0] === '"') {
            if (!preg_match('/^"((?:[^"\\\\]|\\\\.)*)"\s*(#.*)?$/', $bruto, $m)) {
                throw new RuntimeException("Linha {$linha} do .env: aspas duplas sem fechamento.");
            }
            return strtr($m[1], ['\\"' => '"', '\\\\' => '\\', '\\n' => "\n"]);
        }
        if ($bruto[0] === "'") {
            if (!preg_match("/^'([^']*)'\\s*(#.*)?$/", $bruto, $m)) {
                throw new RuntimeException("Linha {$linha} do .env: aspas simples sem fechamento.");
            }
            return $m[1];
        }
        return trim((string) preg_replace('/\s+#.*$/', '', $bruto));
    }
}
