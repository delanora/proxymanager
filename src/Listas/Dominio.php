<?php

declare(strict_types=1);

namespace App\Listas;

use InvalidArgumentException;

/**
 * Regras de domínio no formato do Squid (dstdomain):
 *   ".exemplo.com.br"  vale para exemplo.com.br e todos os subdomínios
 *   "exemplo.com.br"   vale só para esse endereço exato
 *
 * Atenção: o Squid derruba a configuração (FATAL) se "a.com" e ".a.com" estiverem juntos,
 * por isso toda inclusão passa por cobre()/conflitos antes de ir para a lista.
 */
final class Dominio
{
    /** Domínios de topo genéricos: liberar um deles abriria boa parte da internet. */
    private const TOPO_GENERICO = [
        'com', 'net', 'org', 'br', 'edu', 'gov', 'int', 'mil', 'info', 'biz', 'io', 'co', 'app', 'dev', 'xyz',
        'online', 'site', 'top', 'me', 'tv', 'us', 'uk', 'eu', 'pt', 'ar', 'cloud', 'shop', 'store', 'tech', 'ai',
    ];

    /** Segundo nível genérico de ccTLD (com.br, net.br, co.uk...). gov/jus/leg/mp ficam de fora: são usados de propósito. */
    private const SEGUNDO_NIVEL_GENERICO = [
        'com', 'net', 'org', 'edu', 'co', 'ind', 'eng', 'art', 'blog', 'app', 'tv', 'info', 'nom', 'ong', 'emp', 'srv', 'tmp', 'adv', 'arq', 'eco',
    ];

    /**
     * Converte o que o usuário digitou (URL, "*.dominio", maiúsculas, acentos) na regra do Squid.
     *
     * @throws InvalidArgumentException com mensagem pronta para a tela
     */
    public static function normalizar(string $entrada, bool $subdominios): string
    {
        $v = mb_strtolower(trim($entrada));
        if ($v === '') {
            throw new InvalidArgumentException('Informe o domínio.');
        }
        if (str_contains($v, '://')) {
            $host = parse_url($v, PHP_URL_HOST);
            $v = is_string($host) ? $host : '';
        }
        $v = (string) preg_replace('#[/?\#].*$#', '', $v);     // caminho, consulta, âncora
        $v = (string) preg_replace('/:\d+$/', '', $v);          // porta
        if (str_starts_with($v, '*.')) {
            $v = substr($v, 1);
        }
        if (str_starts_with($v, '.')) {
            $subdominios = true;
            $v = ltrim($v, '.');
        }
        $v = rtrim($v, '.');

        if ($v === '' || preg_match('/\s/', $v)) {
            throw new InvalidArgumentException('Domínio inválido: use só o endereço, como exemplo.com.br.');
        }
        if (filter_var($v, FILTER_VALIDATE_IP) !== false) {
            throw new InvalidArgumentException('Endereço IP não é aceito aqui: a lista de liberados trabalha com nomes de domínio.');
        }
        if (preg_match('/[^\x20-\x7e]/', $v)) {
            $ascii = idn_to_ascii($v, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if ($ascii === false) {
                throw new InvalidArgumentException('Domínio com acentuação inválida.');
            }
            $v = $ascii;
        }
        if (strlen($v) > 253 || !preg_match('/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)*$/', $v)) {
            throw new InvalidArgumentException('Domínio inválido: use letras, números, hífen e ponto (ex.: exemplo.com.br).');
        }

        // "www.exemplo.com.br" com subdomínios quase sempre quer dizer o domínio todo
        if ($subdominios && str_starts_with($v, 'www.') && substr_count($v, '.') >= 2) {
            $v = substr($v, 4);
        }

        $rotulos = explode('.', $v);
        if (count($rotulos) === 1 && in_array($v, self::TOPO_GENERICO, true)) {
            throw new InvalidArgumentException("\".{$v}\" é amplo demais: liberaria praticamente todos os sites terminados em .{$v}.");
        }
        if (count($rotulos) === 1 && !$subdominios) {
            throw new InvalidArgumentException('Um domínio de um só nome só faz sentido com os subdomínios incluídos.');
        }
        if (count($rotulos) === 2 && strlen($rotulos[1]) === 2 && in_array($rotulos[0], self::SEGUNDO_NIVEL_GENERICO, true)) {
            throw new InvalidArgumentException("\".{$v}\" é amplo demais: liberaria todos os sites .{$v}.");
        }

        return ($subdominios ? '.' : '') . $v;
    }

    /** A regra $a já libera tudo o que $b libera? */
    public static function cobre(string $a, string $b): bool
    {
        if ($a === $b) {
            return true;
        }
        if (!str_starts_with($a, '.')) {
            return false; // regra exata só cobre ela mesma
        }
        $base = substr($a, 1);
        $nomeB = ltrim($b, '.');

        return $nomeB === $base || str_ends_with($nomeB, '.' . $base);
    }

    /**
     * Domínio "registrável" de um endereço, para agrupar: assets.msn.com -> msn.com,
     * www.itau.com.br -> itau.com.br, sefaz.sc.gov.br -> sc.gov.br. IPs voltam como estão.
     */
    public static function base(string $host): string
    {
        $host = mb_strtolower(ltrim(trim($host), '.'));
        if ($host === '' || filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return $host;
        }
        $r = explode('.', $host);
        $n = count($r);
        if ($n <= 2) {
            return $host;
        }
        $segundoNivel = array_merge(self::SEGUNDO_NIVEL_GENERICO, ['gov', 'jus', 'leg', 'mp', 'mil', 'def', 'coop', 'gob', 'ac', 'ne', 'or', 'go']);
        $corte = strlen($r[$n - 1]) === 2 && in_array($r[$n - 2], $segundoNivel, true) ? 3 : 2;

        return implode('.', array_slice($r, -$corte));
    }

    /** Alguma das regras cobre este endereço? */
    public static function cobertoPorAlguma(string $host, array $regras): ?string
    {
        foreach ($regras as $r) {
            if (self::cobre((string) $r, $host)) {
                return (string) $r;
            }
        }
        return null;
    }

    public static function nome(string $regra): string
    {
        return ltrim($regra, '.');
    }

    public static function comSubdominios(string $regra): bool
    {
        return str_starts_with($regra, '.');
    }

    /** Ordenação natural: pelo nome, ignorando o ponto inicial. */
    public static function comparar(string $a, string $b): int
    {
        return strcmp(self::nome($a), self::nome($b)) ?: strcmp($a, $b);
    }
}
