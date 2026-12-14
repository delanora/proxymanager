<?php

declare(strict_types=1);

namespace App\Squid;

/**
 * Leitura do access.log no formato nativo "squid":
 *   epoch.ms duração ip código/status bytes método url usuário hierarquia/servidor tipo
 */
final class AccessLog
{
    public function __construct(private readonly string $arquivo)
    {
    }

    /**
     * Interpreta uma linha. Retorna null se não estiver no formato esperado.
     *
     * @return array{data: int, duracao_ms: int, ip: string, resultado: string, status: int, bytes: int,
     *               metodo: string, url: string, dominio: string, negado: bool}|null
     */
    public static function parse(string $linha): ?array
    {
        $c = preg_split('/\s+/', trim($linha));
        if ($c === false || count($c) < 7 || !preg_match('/^\d+(\.\d+)?$/', $c[0]) || !str_contains($c[3], '/')) {
            return null;
        }
        [$resultado, $status] = explode('/', $c[3], 2);
        $metodo = $c[5];
        $url = $c[6];

        return [
            'data'       => (int) $c[0],
            'duracao_ms' => (int) $c[1],
            'ip'         => $c[2],
            'resultado'  => $resultado,
            'status'     => (int) $status,
            'bytes'      => (int) $c[4],
            'metodo'     => $metodo,
            'url'        => $url,
            'dominio'    => self::dominio($metodo, $url),
            'negado'     => str_contains($resultado, 'DENIED'),
        ];
    }

    /** Domínio da requisição: "host:porta" no CONNECT, host da URL nos demais métodos. */
    public static function dominio(string $metodo, string $url): string
    {
        if ($metodo === 'CONNECT') {
            $host = preg_replace('/:\d+$/', '', $url);
        } else {
            $host = parse_url($url, PHP_URL_HOST);
        }

        return mb_strtolower(is_string($host) ? $host : '');
    }

    /**
     * Últimas $n linhas válidas, da mais recente para a mais antiga, lendo só o fim do arquivo.
     *
     * @return list<array<string, mixed>>
     */
    public function ultimas(int $n): array
    {
        $fh = @fopen($this->arquivo, 'rb');
        if ($fh === false) {
            return [];
        }
        try {
            fseek($fh, 0, SEEK_END);
            $tamanho = ftell($fh);
            $bloco = 65536;
            $buffer = '';
            $pos = $tamanho;
            while ($pos > 0 && substr_count($buffer, "\n") <= $n) {
                $ler = min($bloco, $pos);
                $pos -= $ler;
                fseek($fh, $pos);
                $buffer = fread($fh, $ler) . $buffer;
            }
        } finally {
            fclose($fh);
        }

        $linhas = array_reverse(array_filter(explode("\n", $buffer), static fn (string $l): bool => trim($l) !== ''));
        $out = [];
        foreach ($linhas as $l) {
            if (($r = self::parse($l)) !== null) {
                $out[] = $r;
                if (count($out) >= $n) {
                    break;
                }
            }
        }

        return $out;
    }
}
