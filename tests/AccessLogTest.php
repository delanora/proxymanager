<?php

declare(strict_types=1);

use App\Squid\AccessLog;

/** @var T $t */

$t->test('log: CONNECT negado', function (T $t): void {
    $l = AccessLog::parse('1797257360.019      0 192.168.5.142 TCP_DENIED/403 3373 CONNECT arc.msn.com:443 - HIER_NONE/- text/html');
    $t->eq('arc.msn.com', $l['dominio']);
    $t->eq(true, $l['negado']);
    $t->eq(403, $l['status']);
    $t->eq('192.168.5.142', $l['ip']);
});

$t->test('log: GET liberado com URL', function (T $t): void {
    $l = AccessLog::parse('1797257433.338     53 192.168.5.142 TCP_MISS/200 822 GET http://ocsp.DigiCert.com/MFEw - HIER_DIRECT/23.11.34.158 application/ocsp-response');
    $t->eq('ocsp.digicert.com', $l['dominio']);
    $t->eq(false, $l['negado']);
    $t->eq(822, $l['bytes']);
});

$t->test('log: linha inválida', function (T $t): void {
    $t->eq(null, AccessLog::parse(''));
    $t->eq(null, AccessLog::parse('2026/12/14 09:37:52 kid1| Store logging disabled'));
});

$t->test('log: últimas linhas do fim do arquivo, mais recente primeiro', function (T $t): void {
    $arq = tempnam(sys_get_temp_dir(), 'acc');
    $linhas = '';
    for ($i = 1; $i <= 500; $i++) {
        $linhas .= (1797257000 + $i) . ".000 1 192.168.5.1 TCP_TUNNEL/200 10 CONNECT site{$i}.com.br:443 - HIER_DIRECT/1.1.1.1 -\n";
    }
    file_put_contents($arq, $linhas . "linha quebrada\n");
    $r = (new AccessLog($arq))->ultimas(3);
    unlink($arq);
    $t->eq(3, count($r));
    $t->eq('site500.com.br', $r[0]['dominio']);
    $t->eq('site498.com.br', $r[2]['dominio']);
});
