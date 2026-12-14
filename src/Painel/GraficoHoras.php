<?php

declare(strict_types=1);

namespace App\Painel;

/**
 * Barras empilhadas por hora (00h a 23h) em SVG puro, sem biblioteca e sem estilo inline (CSP).
 * Séries de baixo para cima: liberadas (série 1), negadas (série 2), ruído ignorado (neutro).
 * Barras finas (24px), 2px de vão entre segmentos, ponta superior arredondada (4px), grade discreta,
 * dica por barra (<title>) e área de toque da altura toda.
 */
final class GraficoHoras
{
    private const L = 960;
    private const A = 220;
    private const ESQ = 48;
    private const DIR = 8;
    private const TOPO = 12;
    private const BASE = 28;
    private const BARRA = 24;
    private const VAO = 2;
    private const RAIO = 4;
    public const SERIES = ['liberadas' => 'Liberadas', 'negadas' => 'Negadas', 'ruido' => 'Ruído ignorado'];

    /** @param array<int, array{liberadas: int, negadas: int, ruido: int}> $porHora hora (epoch) => contagens */
    public static function svg(array $porHora, int $inicioDia): string
    {
        $horas = [];
        for ($h = 0; $h < 24; $h++) {
            $horas[$h] = $porHora[$inicioDia + $h * 3600] ?? ['liberadas' => 0, 'negadas' => 0, 'ruido' => 0];
        }
        $max = max(1, ...array_map(static fn (array $v): int => $v['liberadas'] + $v['negadas'] + $v['ruido'], $horas));
        $topoEscala = self::teto($max);
        $altUtil = self::A - self::TOPO - self::BASE;
        $larUtil = self::L - self::ESQ - self::DIR;
        $slot = $larUtil / 24;
        $y = static fn (float $v): float => self::TOPO + $altUtil - $v / $topoEscala * $altUtil;

        $s = sprintf('<svg class="grafico-horas" viewBox="0 0 %d %d" role="img" aria-labelledby="grafico-horas-titulo">', self::L, self::A);
        $s .= '<title id="grafico-horas-titulo">Requisições por hora hoje: liberadas, negadas e ruído ignorado</title>';

        // Grade e eixo Y (4 divisões, valores redondos)
        for ($i = 0; $i <= 4; $i++) {
            $v = $topoEscala * $i / 4;
            $yy = round($y($v), 1);
            $s .= sprintf('<line class="grade%s" x1="%d" x2="%d" y1="%s" y2="%s"/>', $i === 0 ? ' grade-base' : '', self::ESQ, self::L - self::DIR, $yy, $yy);
            $s .= sprintf('<text class="eixo" x="%d" y="%s" text-anchor="end" dominant-baseline="middle">%s</text>', self::ESQ - 8, $yy, self::rotulo($v));
        }

        foreach ($horas as $h => $v) {
            $x = self::ESQ + $h * $slot + ($slot - self::BARRA) / 2;
            $total = $v['liberadas'] + $v['negadas'] + $v['ruido'];
            $dica = sprintf('%02dh: %s requisição(ões) · %s liberadas · %s negadas · %s ruído', $h,
                self::num($total), self::num($v['liberadas']), self::num($v['negadas']), self::num($v['ruido']));
            $s .= '<g class="barra-hora"><title>' . htmlspecialchars($dica, ENT_QUOTES | ENT_XML1) . '</title>';
            $s .= sprintf('<rect class="alvo" x="%s" y="%d" width="%s" height="%d"/>', round(self::ESQ + $h * $slot, 1), self::TOPO, round($slot, 1), $altUtil);

            // Segmentos visíveis, de baixo para cima; o último recebe a ponta arredondada
            $segs = array_values(array_filter(
                array_map(null, array_keys(self::SERIES), [$v['liberadas'], $v['negadas'], $v['ruido']]),
                static fn (array $p): bool => $p[1] > 0,
            ));
            $acumulado = 0;
            foreach ($segs as $i => [$serie, $n]) {
                $y0 = $y($acumulado);
                $acumulado += $n;
                $y1 = $y($acumulado);
                $ultimo = $i === count($segs) - 1;
                $alt = max(1.0, $y0 - $y1 - ($i > 0 ? self::VAO : 0));
                $topo = $y0 - ($i > 0 ? self::VAO : 0) - $alt;
                $s .= $ultimo
                    ? sprintf('<path class="serie-%s" d="%s"/>', $serie, self::topoArredondado($x, $topo, self::BARRA, $alt, self::RAIO))
                    : sprintf('<rect class="serie-%s" x="%s" y="%s" width="%d" height="%s"/>', $serie, round($x, 1), round($topo, 1), self::BARRA, round($alt, 1));
            }
            $s .= '</g>';

            if ($h % 3 === 0) {
                $s .= sprintf('<text class="eixo" x="%s" y="%d" text-anchor="middle">%02dh</text>', round($x + self::BARRA / 2, 1), self::A - 8, $h);
            }
        }

        return $s . '</svg>';
    }

    private static function topoArredondado(float $x, float $y, int $w, float $h, int $r): string
    {
        $r = min($r, $h, $w / 2);
        $f = static fn (float $n): string => (string) round($n, 1);
        return sprintf('M%s %s V%s Q%s %s %s %s H%s Q%s %s %s %s V%s Z',
            $f($x), $f($y + $h), $f($y + $r), $f($x), $f($y), $f($x + $r), $f($y),
            $f($x + $w - $r), $f($x + $w), $f($y), $f($x + $w), $f($y + $r), $f($y + $h));
    }

    /** Teto "redondo" da escala: 1, 2, 2,5 ou 5 vezes potência de 10. */
    private static function teto(int $max): float
    {
        $p = 10 ** floor(log10($max));
        foreach ([1, 2, 2.5, 5, 10] as $m) {
            if ($m * $p >= $max) {
                return $m * $p;
            }
        }
        return 10 * $p;
    }

    private static function rotulo(float $v): string
    {
        return $v >= 1000 ? number_format($v / 1000, $v % 1000 === 0 ? 0 : 1, ',', '.') . ' mil' : self::num($v);
    }

    private static function num(float|int $v): string
    {
        return number_format($v, 0, ',', '.');
    }
}
