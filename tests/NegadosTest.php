<?php

declare(strict_types=1);

use App\Listas\Dominio;
use App\Listas\Historico;
use App\Listas\Ignorados;
use App\Logs\Negados;
use App\Painel\GraficoHoras;

/** @var T $t */

$t->test('domínio-base para agrupar', function (T $t): void {
    $t->eq('msn.com', Dominio::base('assets.msn.com'));
    $t->eq('msn.com', Dominio::base('msn.com'));
    $t->eq('itau.com.br', Dominio::base('www.itau.com.br'));
    $t->eq('sc.gov.br', Dominio::base('sefaz.sc.gov.br'));
    $t->eq('microsoft.com', Dominio::base('msedge.b.tlu.dl.delivery.mp.microsoft.com'));
    $t->eq('bbc.co.uk', Dominio::base('news.bbc.co.uk'));
    $t->eq('10.0.0.1', Dominio::base('10.0.0.1'));
    $t->eq('inter.co', Dominio::base('app.inter.co'));
});

$t->test('negados: agrupa por base e classifica bloqueado, ruído e liberado depois', function (T $t): void {
    $linhas = [
        ['dominio' => 'arc.msn.com', 'ip' => '10.0.0.1', 'requisicoes' => 10, 'ultimo' => 100],
        ['dominio' => 'assets.msn.com', 'ip' => '10.0.0.2', 'requisicoes' => 5, 'ultimo' => 200],
        ['dominio' => 'play.google.com', 'ip' => '10.0.0.1', 'requisicoes' => 3, 'ultimo' => 150],
        ['dominio' => 'jogo.com', 'ip' => '10.0.0.1', 'requisicoes' => 20, 'ultimo' => 300],
        ['dominio' => 'jogo.com', 'ip' => '10.0.0.3', 'requisicoes' => 1, 'ultimo' => 310],
    ];
    $g = Negados::agrupar($linhas, ['.msn.com'], ['play.google.com']);
    $porBase = array_column($g, null, 'base');
    $t->eq(['jogo.com', 'msn.com', 'google.com'], array_column($g, 'base'));
    $t->eq('pendente', $porBase['jogo.com']['situacao']);
    $t->eq(21, $porBase['jogo.com']['requisicoes']);
    $t->eq(['10.0.0.1', '10.0.0.3'], $porBase['jogo.com']['maquinas']);
    $t->eq('ignorado', $porBase['msn.com']['situacao']);
    $t->eq(2, count($porBase['msn.com']['enderecos']));
    $t->eq('liberado', $porBase['google.com']['situacao']);
    $t->eq('play.google.com', $porBase['google.com']['enderecos'][0]['regra']);
});

$t->test('negados: por hora separa ruído das negadas', function (T $t): void {
    $h = Negados::porHora([
        ['hora' => 3600, 'dominio' => 'a.com', 'negado' => 0, 'requisicoes' => 7],
        ['hora' => 3600, 'dominio' => 'arc.msn.com', 'negado' => 1, 'requisicoes' => 4],
        ['hora' => 3600, 'dominio' => 'jogo.com', 'negado' => 1, 'requisicoes' => 2],
        ['hora' => 0, 'dominio' => 'a.com', 'negado' => 0, 'requisicoes' => 1],
    ], ['.msn.com']);
    $t->eq([0, 3600], array_keys($h));
    $t->eq(['liberadas' => 7, 'negadas' => 2, 'ruido' => 4], $h[3600]);
});

$t->test('ignorados: regra ampla absorve as específicas e específica coberta é recusada', function (T $t): void {
    $pdo = banco_de_teste();
    $ig = new Ignorados($pdo, new Historico($pdo));
    $ig->ignorar('arc.msn.com', '', 'u');
    $ig->ignorar('assets.msn.com', 'telemetria', 'u');
    $r = $ig->regras();
    sort($r);
    $t->eq(['arc.msn.com', 'assets.msn.com'], $r);
    $abs = $ig->ignorar('.msn.com', 'telemetria do Windows', 'u');
    sort($abs);
    $t->eq(['arc.msn.com', 'assets.msn.com'], $abs);
    $t->eq(['.msn.com'], $ig->regras());
    try {
        $ig->ignorar('c.msn.com', '', 'u');
        $t->true(false, 'deveria recusar');
    } catch (InvalidArgumentException $e) {
        $t->true(str_contains($e->getMessage(), '.msn.com'));
    }
    $ig->remover('.msn.com', 'u');
    $t->eq([], $ig->regras());
});

$t->test('gráfico por hora: SVG válido, 24 barras, dica e sem estilo inline', function (T $t): void {
    $dia = 1797217200; // 14/12/2026 00:00 (-03)
    $svg = GraficoHoras::svg([$dia + 10 * 3600 => ['liberadas' => 120, 'negadas' => 30, 'ruido' => 50]], $dia);
    $t->eq(24, substr_count($svg, '<g class="barra-hora">'));
    $t->true(str_contains($svg, '10h: 200 requisição(ões) · 120 liberadas · 30 negadas · 50 ruído'));
    $t->true(!str_contains($svg, 'style='), 'estilo inline quebra a CSP');
    $t->eq(1, substr_count($svg, 'class="serie-ruido"'));
    $t->eq(substr_count($svg, '<g '), substr_count($svg, '</g>'), 'grupos desbalanceados');
    $t->true(str_starts_with($svg, '<svg ') && str_ends_with($svg, '</svg>'), 'SVG incompleto');
});
