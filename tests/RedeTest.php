<?php

declare(strict_types=1);

use App\Painel\Rede;

/** @var T $t */

$t->test('rede: CIDR IPv4 e IPv6', function (T $t): void {
    $t->true(Rede::contem('172.16.128.0/17', '172.16.130.87'));
    $t->true(Rede::contem('172.16.128.0/17', '172.16.255.254'));
    $t->true(!Rede::contem('172.16.128.0/17', '172.16.31.211'));
    $t->true(!Rede::contem('172.16.128.0/17', '192.168.5.10'));
    $t->true(Rede::contem('127.0.0.1/32', '127.0.0.1'));
    $t->true(Rede::contem('::1/128', '::1'));
    $t->true(!Rede::contem('172.16.128.0/17', '::1'));
    $t->true(!Rede::contem('lixo', '1.2.3.4'));
    $t->true(Rede::permitido('172.16.200.1', ['10.0.0.0/8', '172.16.128.0/17']));
});
