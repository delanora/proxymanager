<?php

declare(strict_types=1);

namespace App\Painel;

/**
 * Verificação de IP contra redes em notação CIDR (IPv4 e IPv6).
 */
final class Rede
{
    /** @param list<string> $redes */
    public static function permitido(string $ip, array $redes): bool
    {
        foreach ($redes as $rede) {
            if (self::contem($rede, $ip)) {
                return true;
            }
        }
        return false;
    }

    public static function contem(string $cidr, string $ip): bool
    {
        [$base, $bits] = array_pad(explode('/', trim($cidr), 2), 2, null);
        $ipBin = @inet_pton($ip);
        $baseBin = @inet_pton((string) $base);
        if ($ipBin === false || $baseBin === false || strlen($ipBin) !== strlen($baseBin)) {
            return false;
        }
        $max = strlen($ipBin) * 8;
        $bits = $bits === null ? $max : (ctype_digit($bits) ? (int) $bits : -1);
        if ($bits < 0 || $bits > $max) {
            return false;
        }

        $bytes = intdiv($bits, 8);
        if (substr($ipBin, 0, $bytes) !== substr($baseBin, 0, $bytes)) {
            return false;
        }
        $resto = $bits % 8;
        if ($resto === 0) {
            return true;
        }
        $mascara = (0xFF << (8 - $resto)) & 0xFF;

        return (ord($ipBin[$bytes]) & $mascara) === (ord($baseBin[$bytes]) & $mascara);
    }
}
