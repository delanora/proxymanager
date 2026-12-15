<?php

declare(strict_types=1);

namespace App\Listas;

use InvalidArgumentException;

/** Validação de IP e MAC de um host. */
final class Host
{
    public static function ip(string $ip): string
    {
        $ip = trim($ip);
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            throw new InvalidArgumentException('Informe um IPv4 válido, como 192.168.5.20.');
        }
        $p = array_map('intval', explode('.', $ip));
        if ($p[0] === 0 || $p[0] === 127 || $p[0] >= 224 || $p[3] === 0 || $p[3] === 255) {
            throw new InvalidArgumentException("{$ip} não é o endereço de uma máquina.");
        }
        return implode('.', $p);
    }

    /** Aceita 00:11:22:AA:BB:CC, 00-11-22-aa-bb-cc, 0011.22aa.bbcc ou 001122aabbcc; devolve minúsculas com ":". */
    public static function mac(string $mac): string
    {
        $hex = strtolower((string) preg_replace('/[\s:.\-]/', '', $mac));
        if (!preg_match('/^[0-9a-f]{12}$/', $hex)) {
            throw new InvalidArgumentException('MAC inválido. Use o formato 00:11:22:33:44:55.');
        }
        if ($hex === '000000000000' || (hexdec($hex[1]) & 1) === 1) {
            throw new InvalidArgumentException('Esse MAC não é de uma placa de rede (nulo, broadcast ou multicast).');
        }
        return implode(':', str_split($hex, 2));
    }

    /**
     * MAC "administrado localmente": gerado por hypervisor (VM) ou pelo recurso de MAC aleatório
     * do Windows/celulares. Numa VM costuma ser fixo; com MAC aleatório pode mudar.
     */
    public static function macLocal(string $mac): bool
    {
        return (hexdec($mac[1]) & 2) === 2;
    }

    /** Ordena IPs numericamente. */
    public static function comparar(string $a, string $b): int
    {
        return ip2long($a) <=> ip2long($b);
    }
}
