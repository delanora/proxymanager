<?php

declare(strict_types=1);

use App\Listas\ArquivoLista;
use App\Listas\Historico;
use App\Listas\Host;
use App\Listas\HostsRepository;
use App\Logs\Maquinas;
use App\Painel\Arp;

/** @var T $t */

$recusa = static function (T $t, callable $fn, string $caso): void {
    try {
        $fn();
        $t->true(false, "aceitou: {$caso}");
    } catch (InvalidArgumentException) {
    }
};

$repoHosts = static function (): HostsRepository {
    $pdo = banco_de_teste();
    return new HostsRepository($pdo, new Historico($pdo));
};

$t->test('host: normaliza IP e MAC', function (T $t) use ($recusa): void {
    $t->eq('192.168.5.20', Host::ip(' 192.168.5.20 '));
    $t->eq('36:89:12:7a:f0:ce', Host::mac('36-89-12-7A-F0-CE'));
    $t->eq('00:11:22:aa:bb:cc', Host::mac('0011.22aa.bbcc'));
    $t->eq('00:11:22:aa:bb:cc', Host::mac('001122AABBCC'));
    foreach (['192.168.5.0', '192.168.5.255', '127.0.0.1', '0.1.2.3', '224.0.0.1', '192.168.5', 'abc', '::1'] as $ip) {
        $recusa($t, fn () => Host::ip($ip), $ip);
    }
    foreach (['00:00:00:00:00:00', 'ff:ff:ff:ff:ff:ff', '01:00:5e:00:00:01', '00:11:22:33:44', 'zz:11:22:33:44:55'] as $mac) {
        $recusa($t, fn () => Host::mac($mac), $mac);
    }
    $t->true(Host::macLocal('36:89:12:7a:f0:ce'), 'MAC de VM deveria ser local');
    $t->true(!Host::macLocal('54:3a:d6:92:33:19'), 'MAC de fabricante não é local');
});

$t->test('host: liberado exige MAC; IP e MAC únicos', function (T $t) use ($recusa, $repoHosts): void {
    $r = $repoHosts();
    $d = ['nome' => 'Recepção', 'ip' => '192.168.5.20', 'mac' => '', 'modo' => 'liberado', 'observacao' => ''];
    $recusa($t, fn () => $r->salvar(null, $d, 'u'), 'liberado sem MAC');
    $id = $r->salvar(null, ['mac' => '00:11:22:33:44:55'] + $d, 'u');
    $recusa($t, fn () => $r->salvar(null, ['nome' => 'Outro', 'mac' => ''] + $d, 'u'), 'IP repetido');
    $recusa($t, fn () => $r->salvar(null, ['nome' => 'Outro', 'ip' => '192.168.5.21', 'mac' => '00-11-22-33-44-55'] + $d, 'u'), 'MAC repetido');
    $recusa($t, fn () => $r->salvar(null, ['modo' => 'root', 'ip' => '192.168.5.22', 'mac' => ''] + $d, 'u'), 'modo inválido');
    $r->salvar($id, ['nome' => 'Recepção 2', 'mac' => '00:11:22:33:44:55'] + $d, 'u');
    $t->eq('Recepção 2', $r->find($id)['nome']);
});

$t->test('host: arquivo só com liberados, em ordem de IP, e restauração', function (T $t) use ($repoHosts): void {
    $r = $repoHosts();
    $r->salvar(null, ['nome' => 'B', 'ip' => '192.168.5.100', 'mac' => '00:11:22:33:44:02', 'modo' => 'liberado', 'observacao' => ''], 'u');
    $r->salvar(null, ['nome' => 'A', 'ip' => '192.168.5.9', 'mac' => '00:11:22:33:44:01', 'modo' => 'liberado', 'observacao' => ''], 'u');
    $r->salvar(null, ['nome' => 'C', 'ip' => '192.168.5.50', 'mac' => '', 'modo' => 'padrao', 'observacao' => ''], 'u');
    $t->eq(['192.168.5.9 00:11:22:33:44:01', '192.168.5.100 00:11:22:33:44:02'], $r->entradasLiberadas());

    $conteudo = ArquivoLista::gerar($r->estrutura(), 'u', 'agora');
    $t->eq($r->entradasLiberadas(), ArquivoLista::entradas($conteudo));

    // Restaurar uma versão em que só A era liberado: B volta ao padrão
    $velho = ArquivoLista::gerar(['A' => ['192.168.5.9 00:11:22:33:44:01']], 'u', 'antes');
    $res = $r->substituirLiberados(ArquivoLista::grupos($velho, ''), 'u', 'teste');
    $t->eq(1, $res['ativas']);
    $t->eq(['192.168.5.9 00:11:22:33:44:01'], $r->entradasLiberadas());
    $t->eq('padrao', $r->porIp('192.168.5.100')['modo']);
});

$t->test('host: nome rápido dos logs usa o cadastro de hosts', function (T $t) use ($recusa): void {
    $pdo = banco_de_teste();
    $m = new Maquinas($pdo);
    $r = new HostsRepository($pdo, new Historico($pdo));
    $m->definir('192.168.5.30', 'Financeiro', 'u');
    $t->eq('padrao', $r->porIp('192.168.5.30')['modo']);
    $t->eq(['192.168.5.30' => 'Financeiro'], $m->todos());
    // host liberado não some ao apagar o nome pela tela de logs
    $r->salvar(null, ['nome' => 'Diretoria', 'ip' => '192.168.5.31', 'mac' => '00:11:22:33:44:31', 'modo' => 'liberado', 'observacao' => ''], 'u');
    $recusa($t, fn () => $m->definir('192.168.5.31', '', 'u'), 'apagou host liberado');
    $m->definir('192.168.5.30', '', 'u');
    $t->eq(null, $r->porIp('192.168.5.30'));
});

$t->test('arp: lê só entradas completas', function (T $t): void {
    $f = tempnam(sys_get_temp_dir(), 'arp');
    file_put_contents($f, "IP address       HW type     Flags       HW address            Mask     Device\n"
        . "192.168.5.142    0x1         0x2         36:89:12:7a:f0:ce     *        ens18\n"
        . "192.168.5.99     0x1         0x0         00:00:00:00:00:00     *        ens18\n");
    $t->eq(['192.168.5.142' => '36:89:12:7a:f0:ce'], (new Arp($f))->tabela());
    unlink($f);
});
