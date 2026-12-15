<?php

declare(strict_types=1);

use App\Painel\Auditoria;
use App\Painel\UsuarioRepository;

/** @var T $t */

$t->test('auditoria: filtra por período, pessoa e tipo; resolve e-mail pelo usuário', function (T $t): void {
    $pdo = banco_de_teste();
    $a = new Auditoria($pdo);
    $id = (new UsuarioRepository($pdo))->create('Fulano', 'fulano@exemplo.com', 'uma-senha-bem-longa', 'admin', false);
    $a->log($id, 'fulano@exemplo.com', 'login_ok');
    $a->log(null, 'estranho@exemplo.com', 'login_falha', null, ['motivo' => 'inexistente']);
    $a->log($id, 'fulano@exemplo.com', 'usuario_criado', 'x@exemplo.com');
    $a->log($id, 'fulano@exemplo.com', 'dominio_incluido', '.exemplo.com.br');
    $a->log($id, null, 'logout');   // registro antigo, sem e-mail
    $ini = time() - 60;
    $fim = time() + 60;

    $t->eq(5, $a->contar($ini, $fim));
    $t->eq(0, $a->contar($ini - 7200, $ini - 3600));
    $t->eq(3, $a->contar($ini, $fim, '', 'acesso'));        // login_ok, login_falha, logout
    $t->eq(1, $a->contar($ini, $fim, '', 'usuarios'));
    $t->eq(1, $a->contar($ini, $fim, '', 'listas'));
    $t->eq(4, $a->contar($ini, $fim, 'fulano@exemplo.com')); // inclui o logout sem e-mail
    $t->eq(['estranho@exemplo.com', 'fulano@exemplo.com'], $a->pessoas());
    $r = $a->buscar($ini, $fim, '', '', 2, 0);
    $t->eq('logout', $r[0]['acao']);
    $t->eq('fulano@exemplo.com', $r[0]['pessoa']);
    $t->eq(2, count($r));
    // "_" do prefixo não vira curinga do LIKE
    $a->log($id, 'fulano@exemplo.com', 'loginXok');
    $t->eq(3, $a->contar($ini, $fim, '', 'acesso'));
});
