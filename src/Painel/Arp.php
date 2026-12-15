<?php

declare(strict_types=1);

namespace App\Painel;

/**
 * Tabela ARP da VM (só leitura): o MAC que cada IP da rede local está usando agora.
 * Só aparece quem falou com a VM recentemente.
 */
final class Arp
{
    public function __construct(private readonly string $arquivo = '/proc/net/arp')
    {
    }

    /** @return array<string, string> ip => mac */
    public function tabela(): array
    {
        $linhas = @file($this->arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($linhas === false) {
            return [];
        }
        $out = [];
        foreach (array_slice($linhas, 1) as $l) {
            $c = preg_split('/\s+/', trim($l)) ?: [];
            // IP, tipo, flags, MAC, máscara, interface; flags 0x0 = entrada incompleta
            if (count($c) >= 4 && $c[2] !== '0x0' && preg_match('/^([0-9a-f]{2}:){5}[0-9a-f]{2}$/', $c[3]) && $c[3] !== '00:00:00:00:00:00') {
                $out[$c[0]] = $c[3];
            }
        }
        return $out;
    }

    public function mac(string $ip): ?string
    {
        return $this->tabela()[$ip] ?? null;
    }
}
