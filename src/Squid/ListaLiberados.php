<?php

declare(strict_types=1);

namespace App\Squid;

/**
 * Leitura do liberados.txt atual (somente leitura; a partir da Fase 2 o arquivo passa a ser gerado pelo painel).
 */
final class ListaLiberados
{
    public function __construct(private readonly string $arquivo)
    {
    }

    /** Quantidade de domínios (linhas que não são vazias nem comentários); null se não for possível ler. */
    public function total(): ?int
    {
        $linhas = @file($this->arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($linhas === false) {
            return null;
        }

        return count(array_filter($linhas, static fn (string $l): bool => trim($l) !== '' && !str_starts_with(ltrim($l), '#')));
    }
}
