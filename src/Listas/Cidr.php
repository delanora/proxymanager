<?php

declare(strict_types=1);

namespace App\Listas;

use InvalidArgumentException;

/**
 * Redes IPv4 de origem (filtrados.txt), sempre normalizadas como "a.b.c.d/n".
 */
final class Cidr
{
    /** Máscara mínima aceita: redes maiores que /16 seriam abertas demais para um proxy de cliente. */
    public const MASCARA_MINIMA = 16;

    /** @throws InvalidArgumentException */
    public static function normalizar(string $entrada): string
    {
        $v = trim($entrada);
        if (!preg_match('#^(\d{1,3}(?:\.\d{1,3}){3})(?:/(\d{1,2}))?$#', $v, $m)) {
            throw new InvalidArgumentException('Use o formato 192.168.5.0/24 (rede) ou 192.168.5.10 (uma máquina).');
        }
        $ip = $m[1];
        $bits = isset($m[2]) ? (int) $m[2] : 32;
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false || $bits > 32) {
            throw new InvalidArgumentException('Endereço ou máscara inválidos.');
        }
        if ($bits < self::MASCARA_MINIMA) {
            throw new InvalidArgumentException('Rede ampla demais: use máscara /' . self::MASCARA_MINIMA . ' ou menor.');
        }
        $mascara = $bits === 0 ? 0 : (~0 << (32 - $bits)) & 0xFFFFFFFF;
        $rede = ip2long($ip) & $mascara;
        if ($rede !== ip2long($ip)) {
            throw new InvalidArgumentException('O endereço não é o início da rede: para /' . $bits . ' use ' . long2ip($rede) . '/' . $bits . '.');
        }

        return $ip . '/' . $bits;
    }

    /** A rede $a contém a rede $b? */
    public static function contem(string $a, string $b): bool
    {
        [$ipA, $bitsA] = explode('/', $a);
        [$ipB, $bitsB] = explode('/', $b);
        if ((int) $bitsA > (int) $bitsB) {
            return false;
        }
        $mascara = (int) $bitsA === 0 ? 0 : (~0 << (32 - (int) $bitsA)) & 0xFFFFFFFF;

        return (ip2long($ipA) & $mascara) === (ip2long($ipB) & $mascara);
    }

    /** Ordenação numérica por endereço e máscara. */
    public static function comparar(string $a, string $b): int
    {
        [$ipA, $bitsA] = explode('/', $a);
        [$ipB, $bitsB] = explode('/', $b);

        return (ip2long($ipA) <=> ip2long($ipB)) ?: ((int) $bitsA <=> (int) $bitsB);
    }
}
