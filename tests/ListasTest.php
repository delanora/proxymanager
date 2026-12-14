<?php

declare(strict_types=1);

use App\Listas\ArquivoLista;
use App\Listas\Cidr;
use App\Listas\Dominio;
use App\Listas\Historico;
use App\Listas\LiberadosRepository;
use App\Listas\RedesRepository;

/** @var T $t */

$falha = static function (T $t, callable $fn, string $trecho): void {
    try {
        $fn();
    } catch (InvalidArgumentException $e) {
        $t->true(str_contains($e->getMessage(), $trecho), "mensagem inesperada: {$e->getMessage()}");
        return;
    }
    $t->true(false, "deveria falhar ({$trecho})");
};

$t->test('domínio: normaliza o que o usuário cola', function (T $t): void {
    $t->eq('www.itau.com.br', Dominio::normalizar('https://www.Itau.com.br/conta?x=1', false));
    $t->eq('.itau.com.br', Dominio::normalizar('itau.com.br', true));
    $t->eq('.itau.com.br', Dominio::normalizar('*.itau.com.br', false));
    $t->eq('.itau.com.br', Dominio::normalizar('.itau.com.br', false));
    $t->eq('sefaz.sc.gov.br', Dominio::normalizar(' sefaz.sc.gov.br:443 ', false));
    $t->eq('.xn--caf-dma.com.br', Dominio::normalizar('café.com.br', true));
    $t->eq('.bradesco', Dominio::normalizar('.bradesco', false));
    $t->eq('.caixa.gov.br', Dominio::normalizar('https://www.caixa.gov.br/x', true));
    $t->eq('www.caixa.gov.br', Dominio::normalizar('https://www.caixa.gov.br/x', false));
    $t->eq('.gov.br', Dominio::normalizar('.gov.br', false));
    $t->eq('.inter.co', Dominio::normalizar('inter.co', true));
});

$t->test('domínio: recusa entradas perigosas ou inválidas', function (T $t) use ($falha): void {
    $falha($t, fn () => Dominio::normalizar('.com.br', false), 'amplo demais');
    $falha($t, fn () => Dominio::normalizar('com', true), 'amplo demais');
    $falha($t, fn () => Dominio::normalizar('net.br', true), 'amplo demais');
    $falha($t, fn () => Dominio::normalizar('www.com.br', true), 'amplo demais');
    $falha($t, fn () => Dominio::normalizar('192.168.0.1', true), 'IP');
    $falha($t, fn () => Dominio::normalizar('exa mple.com', true), 'inválido');
    $falha($t, fn () => Dominio::normalizar('-x.com', true), 'inválido');
    $falha($t, fn () => Dominio::normalizar('', true), 'Informe');
    $falha($t, fn () => Dominio::normalizar('bradesco', false), 'subdomínios');
});

$t->test('domínio: cobertura igual à do Squid', function (T $t): void {
    $t->true(Dominio::cobre('.a.com', 'a.com'));
    $t->true(Dominio::cobre('.a.com', 'www.a.com'));
    $t->true(Dominio::cobre('.a.com', '.x.a.com'));
    $t->true(!Dominio::cobre('a.com', '.a.com'));
    $t->true(!Dominio::cobre('a.com', 'www.a.com'));
    $t->true(!Dominio::cobre('.a.com', 'ba.com'));
    $t->true(!Dominio::cobre('.a.com', 'a.com.br'));
});

$t->test('cidr: normaliza e valida', function (T $t) use ($falha): void {
    $t->eq('192.168.5.0/24', Cidr::normalizar('192.168.5.0/24'));
    $t->eq('192.168.5.10/32', Cidr::normalizar(' 192.168.5.10 '));
    $falha($t, fn () => Cidr::normalizar('192.168.5.1/24'), '192.168.5.0/24');
    $falha($t, fn () => Cidr::normalizar('10.0.0.0/8'), 'ampla demais');
    $falha($t, fn () => Cidr::normalizar('300.1.1.1'), 'inválidos');
    $falha($t, fn () => Cidr::normalizar('rede'), 'formato');
    $t->true(Cidr::contem('192.168.5.0/24', '192.168.5.10/32'));
    $t->true(!Cidr::contem('192.168.5.10/32', '192.168.5.0/24'));
    $t->true(!Cidr::contem('192.168.5.0/24', '192.168.6.0/24'));
});

$t->test('arquivo: lê grupos, ignora cabeçalho gerado e gera de volta', function (T $t): void {
    $orig = "# Governo\n.gov.br\n.jus.br\n# Bancos e cooperativas\n.bb.com.br\n";
    $g = ArquivoLista::grupos($orig);
    $t->eq(['Governo' => ['.gov.br', '.jus.br'], 'Bancos e cooperativas' => ['.bb.com.br']], $g);
    $gerado = ArquivoLista::gerar($g, 'x@y', '14/12/2026 10:00');
    $t->eq($g, ArquivoLista::grupos($gerado));
    $t->eq(['.gov.br', '.jus.br', '.bb.com.br'], ArquivoLista::entradas($gerado));
    $t->eq(['Geral' => ['a.com']], ArquivoLista::grupos("a.com\n"));
    $t->eq('Grupo com quebra', ArquivoLista::nomeGrupo("Grupo\ncom quebra"));
    $d = ArquivoLista::diferenca(['a', 'b'], ['b', 'c']);
    $t->eq(['c'], $d['entram']);
    $t->eq(['a'], $d['saem']);
});

$t->test('liberados: incluir mais amplo desativa os cobertos; mais específico é recusado', function (T $t) use ($falha): void {
    $pdo = banco_de_teste();
    $repo = new LiberadosRepository($pdo, new Historico($pdo));
    $g = $repo->grupoId('Microsoft');
    $repo->incluir('www.microsoft.com', $g, '', 'u');
    $repo->incluir('login.microsoft.com', $g, '', 'u');
    $r = $repo->incluir('.microsoft.com', $g, '', 'u');
    sort($r['desativados']);
    $t->eq(['login.microsoft.com', 'www.microsoft.com'], $r['desativados']);
    $t->eq(['.microsoft.com'], $repo->regrasAtivas());
    $falha($t, fn () => $repo->incluir('teams.microsoft.com', $g, '', 'u'), 'Já liberado');
    $falha($t, fn () => $repo->incluir('.microsoft.com', $g, '', 'u'), 'já está na lista');
    // reativar um coberto é recusado (o Squid recusaria a dupla)
    $id = (int) $repo->porRegra('www.microsoft.com')['id'];
    $falha($t, fn () => $repo->setAtivo($id, true, 'u'), 'Já liberado');
});

$t->test('liberados: "a.com" + ".a.com" nunca ficam juntos (FATAL no Squid)', function (T $t): void {
    $pdo = banco_de_teste();
    $repo = new LiberadosRepository($pdo, new Historico($pdo));
    $g = $repo->grupoId('Teste');
    $repo->incluir('a.com', $g, '', 'u');
    $r = $repo->incluir('.a.com', $g, '', 'u');
    $t->eq(['a.com'], $r['desativados']);
    $t->eq(['.a.com'], $repo->regrasAtivas());
});

$t->test('liberados: importação mantém grupos e desativa regras já cobertas', function (T $t): void {
    $pdo = banco_de_teste();
    $repo = new LiberadosRepository($pdo, new Historico($pdo));
    $r = $repo->substituir(ArquivoLista::grupos("# Google\n.google.com\nmail.google.com\n# Lixo\nhttp://x .com\n"), 'imp', 'importado');
    $t->eq(1, $r['ativas']);
    $t->eq(['mail.google.com'], $r['cobertas']);
    $t->eq(['http://x .com'], $r['invalidas']);
    $t->eq(['Google' => ['.google.com']], $repo->estrutura());
    // restaurar outra versão desativa o que não está nela, sem apagar
    $repo->substituir(['Bancos' => ['.bb.com.br']], 'u', 'restaurado');
    $t->eq(['Bancos' => ['.bb.com.br']], $repo->estrutura());
    $t->true($repo->porRegra('.google.com') !== null);
});

$t->test('redes: cobertura e última rede ativa', function (T $t) use ($falha): void {
    $pdo = banco_de_teste();
    $repo = new RedesRepository($pdo, new Historico($pdo));
    $repo->incluir('192.168.5.10/32', '', 'u');
    $r = $repo->incluir('192.168.5.0/24', 'escritório', 'u');
    $t->eq(['192.168.5.10/32'], $r['desativadas']);
    $falha($t, fn () => $repo->incluir('192.168.5.20/32', '', 'u'), 'Já autorizada');
    $id = (int) $repo->listar(false)[0]['id'];
    $falha($t, fn () => $repo->setAtivo($id, false, 'u'), 'última rede');
    $t->eq(['192.168.5.0/24'], $repo->ativas());
});
