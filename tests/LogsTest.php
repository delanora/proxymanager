<?php

declare(strict_types=1);

use App\Logs\Consulta;
use App\Logs\Importador;
use App\Logs\Maquinas;
use App\Logs\Periodo;

/** @var T $t */

$linha = static fn (int $ts, string $ip, string $dominio, bool $negado = false, int $bytes = 100): string
    => sprintf("%d.123 %5d %s %s %d CONNECT %s:443 - %s -\n",
        $ts, 10, $ip, $negado ? 'TCP_DENIED/403' : 'TCP_TUNNEL/200', $bytes, $dominio, $negado ? 'HIER_NONE/-' : 'HIER_DIRECT/1.1.1.1');

$t->test('importador: incremental, ignora linha incompleta e continua depois', function (T $t) use ($linha): void {
    $dir = sys_get_temp_dir() . '/pm-imp-' . bin2hex(random_bytes(4));
    mkdir($dir);
    $arq = "{$dir}/access.log";
    $base = 1797256800;
    file_put_contents($arq, $linha($base, '192.168.5.10', 'a.com.br') . $linha($base + 1, '192.168.5.10', 'b.com', true) . '1797256802.000 1 192.168.5.11 TCP_TU');
    $pdo = banco_de_teste();
    $imp = new Importador($pdo, $arq, 90, 400);

    $r = $imp->executar($base + 10);
    $t->eq(2, $r['linhas']);
    $t->eq(2, (int) $pdo->query('SELECT COUNT(*) FROM acessos')->fetchColumn());

    // completa a linha que estava sendo escrita e acrescenta outra
    file_put_contents($arq, "NNEL/200 50 CONNECT c.com:443 - HIER_DIRECT/1.1.1.1 -\n" . $linha($base + 3, '192.168.5.10', 'a.com.br'), FILE_APPEND);
    $r = $imp->executar($base + 10);
    $t->eq(2, $r['linhas']);
    $t->eq(['a.com.br', 'b.com', 'c.com', 'a.com.br'], $pdo->query('SELECT dominio FROM acessos ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));

    // sem novidades: nada importado
    $t->eq(0, $imp->executar($base + 10)['linhas']);

    // resumo por hora soma certo
    $h = $pdo->query("SELECT requisicoes, bytes FROM acessos_hora WHERE dominio = 'a.com.br'")->fetch();
    $t->eq(2, (int) $h['requisicoes']);
    $t->eq(200, (int) $h['bytes']);

    array_map('unlink', glob("{$dir}/*"));
    rmdir($dir);
});

$t->test('importador: rotação termina o arquivo antigo e começa o novo; truncamento recomeça', function (T $t) use ($linha): void {
    $dir = sys_get_temp_dir() . '/pm-rot-' . bin2hex(random_bytes(4));
    mkdir($dir);
    $arq = "{$dir}/access.log";
    $base = 1797256800;
    file_put_contents($arq, $linha($base, '10.0.0.1', 'um.com'));
    $pdo = banco_de_teste();
    $imp = new Importador($pdo, $arq, 90, 400);
    $imp->executar($base + 5);

    // chega mais uma linha e o logrotate roda antes da próxima importação
    file_put_contents($arq, $linha($base + 1, '10.0.0.1', 'dois.com'), FILE_APPEND);
    rename($arq, "{$arq}.1");
    file_put_contents($arq, $linha($base + 2, '10.0.0.1', 'tres.com'));
    $r = $imp->executar($base + 5);
    $t->true($r['rotacao'], 'não detectou a rotação');
    $t->eq(['um.com', 'dois.com', 'tres.com'], $pdo->query('SELECT dominio FROM acessos ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));

    // truncado (mesmo inode, menor que a posição): recomeça do zero
    $fh = fopen($arq, 'r+');
    ftruncate($fh, 0);
    fclose($fh);
    file_put_contents($arq, $linha($base + 3, '10.0.0.1', 'quatro.com'));
    $imp->executar($base + 5);
    $t->eq('quatro.com', $pdo->query('SELECT dominio FROM acessos ORDER BY id DESC LIMIT 1')->fetchColumn());

    array_map('unlink', glob("{$dir}/*"));
    rmdir($dir);
});

$t->test('importador: retenção remove detalhe antigo e mantém resumo', function (T $t) use ($linha): void {
    $dir = sys_get_temp_dir() . '/pm-ret-' . bin2hex(random_bytes(4));
    mkdir($dir);
    $arq = "{$dir}/access.log";
    $agora = 1797256800;
    file_put_contents($arq, $linha($agora - 40 * 86400, '10.0.0.1', 'velho.com') . $linha($agora - 3600, '10.0.0.1', 'novo.com'));
    $pdo = banco_de_teste();
    $r = (new Importador($pdo, $arq, 30, 400))->executar($agora);
    $t->eq(1, $r['removidas']);
    $t->eq(['novo.com'], $pdo->query('SELECT dominio FROM acessos')->fetchAll(PDO::FETCH_COLUMN));
    $t->eq(2, (int) $pdo->query('SELECT COUNT(*) FROM acessos_hora')->fetchColumn());
    array_map('unlink', glob("{$dir}/*"));
    rmdir($dir);
});

$t->test('período: hoje, 7 dias, personalizado invertido e limite de retenção', function (T $t): void {
    $agora = (new DateTimeImmutable('2026-12-14 15:30:00'))->getTimestamp();
    $p = Periodo::de('hoje', '', '', $agora);
    $t->eq('2026-12-14', $p->de);
    $t->eq((new DateTimeImmutable('2026-12-15 00:00:00'))->getTimestamp(), $p->fim);
    $t->eq('2026-12-08', Periodo::de('7d', '', '', $agora)->de);
    $p = Periodo::de('personalizado', '2026-12-10', '2026-12-01', $agora);
    $t->eq(['2026-12-01', '2026-12-10'], [$p->de, $p->ate]);
    $t->eq('2026-11-15', Periodo::de('personalizado', '2020-01-01', '2026-12-14', $agora, 30)->de);
    $t->eq('2026-12-14', Periodo::de('personalizado', '2026-12-14', '2030-01-01', $agora)->ate);
    $t->eq('hoje', Periodo::de('qualquer', '', '', $agora)->tipo);
});

$t->test('consulta: o que cada máquina acessou, com filtros', function (T $t) use ($linha): void {
    $dir = sys_get_temp_dir() . '/pm-con-' . bin2hex(random_bytes(4));
    mkdir($dir);
    $arq = "{$dir}/access.log";
    $base = (new DateTimeImmutable('2026-12-14 10:00:00'))->getTimestamp();
    file_put_contents($arq,
        $linha($base, '192.168.5.10', 'banco.com.br') . $linha($base + 60, '192.168.5.10', 'banco.com.br')
        . $linha($base + 120, '192.168.5.10', 'jogo.com', true) . $linha($base + 180, '192.168.5.20', 'gov.br'));
    $pdo = banco_de_teste();
    (new Importador($pdo, $arq, 90, 400))->executar($base + 200);
    (new Maquinas($pdo))->definir('192.168.5.10', 'Recepção', 'u');
    $periodo = Periodo::de('hoje', '', '', $base + 200);

    $tudo = new Consulta($pdo, $periodo);
    $t->eq(4, $tudo->resumo()['requisicoes']);
    $t->eq(2, $tudo->resumo()['maquinas']);
    $maq = $tudo->maquinas();
    $t->eq('192.168.5.10', $maq[0]['ip']);
    $t->eq('Recepção', $maq[0]['apelido']);
    $t->eq(1, (int) $maq[0]['negadas']);

    $recepcao = new Consulta($pdo, $periodo, '192.168.5.10');
    $dom = $recepcao->dominios();
    $t->eq(['banco.com.br', 'jogo.com'], array_column($dom, 'dominio'));
    $t->eq(1, (int) $dom[1]['negadas']);
    $t->eq(3, $recepcao->totalDetalhe());
    $t->eq('jogo.com', $recepcao->detalhe(1)[0]['dominio']);

    $negados = new Consulta($pdo, $periodo, '', '', 'negado');
    $t->eq(1, $negados->totalDetalhe());
    $t->eq(1, (new Consulta($pdo, $periodo, '', 'BANCO'))->resumo()['dominios']);
    $t->eq(0, (new Consulta($pdo, $periodo, '', '100%_'))->totalDetalhe());
    $t->eq(4, iterator_count($tudo->percorrer()));

    (new Maquinas($pdo))->definir('192.168.5.10', '  ', 'u');
    $t->eq(null, (new Maquinas($pdo))->apelido('192.168.5.10'));
    array_map('unlink', glob("{$dir}/*"));
    rmdir($dir);
});
