<?php

declare(strict_types=1);

use App\Painel\UsuarioRepository;
use App\Security\RateLimiter;

/** @var T $t */

$t->test('usuário: cria, normaliza e-mail e recusa duplicado', function (T $t): void {
    $repo = new UsuarioRepository(banco_de_teste());
    $id = $repo->create('Fulano', ' Suporte@Exemplo.com ', 'uma-senha-bem-longa', 'admin', true);
    $u = $repo->findByEmail('suporte@exemplo.com');
    $t->eq($id, (int) $u['id']);
    $t->eq(1, (int) $u['trocar_senha']);
    $t->true(password_verify('uma-senha-bem-longa', (string) $u['senha_hash']));
    try {
        $repo->create('Outro', 'SUPORTE@exemplo.com', 'outra-senha-longa-1', 'admin', false);
        $t->true(false, 'deveria recusar duplicado');
    } catch (InvalidArgumentException) {
    }
});

$t->test('usuário: regras de senha', function (T $t): void {
    foreach (['curta', 'aaaaaaaaaaaaaaa', 'joao-senha-123456'] as $ruim) {
        try {
            UsuarioRepository::assertSenha($ruim, 'joao@exemplo.com');
            $t->true(false, "aceitou senha fraca: {$ruim}");
        } catch (InvalidArgumentException) {
        }
    }
    UsuarioRepository::assertSenha('cavalo-bateria-grampo', 'joao@exemplo.com');
});

$t->test('usuário: bloqueia após 5 falhas e login zera', function (T $t): void {
    $repo = new UsuarioRepository(banco_de_teste());
    $id = $repo->create('Fulano', 'f@exemplo.com', 'uma-senha-bem-longa', 'admin', false);
    for ($i = 0; $i < UsuarioRepository::MAX_FALHAS - 1; $i++) {
        $repo->registrarFalha($id);
    }
    $t->true(!UsuarioRepository::bloqueado($repo->find($id)), 'bloqueou cedo demais');
    $repo->registrarFalha($id);
    $t->true(UsuarioRepository::bloqueado($repo->find($id)), 'não bloqueou');
    $repo->registrarLogin($id, null);
    $t->true(!UsuarioRepository::bloqueado($repo->find($id)), 'login não desbloqueou');
});

$t->test('usuário: senha provisória atende às regras', function (T $t): void {
    // e-mail de uma letra força o caso em que a senha sorteada contém o e-mail
    for ($i = 0; $i < 200; $i++) {
        UsuarioRepository::assertSenha(UsuarioRepository::senhaProvisoria('x@exemplo.com'), 'x@exemplo.com');
    }
    $t->true(true);
});

$t->test('rate limiter: barra acima do limite', function (T $t): void {
    $rl = new RateLimiter(banco_de_teste());
    $t->true($rl->hit('k', 2, 60));
    $t->true($rl->hit('k', 2, 60));
    $t->true(!$rl->hit('k', 2, 60));
    $t->true($rl->hit('outra', 2, 60));
});

$t->test("usuário: mínimo de 8 caracteres", function (T $t): void {
    UsuarioRepository::assertSenha("Abc12345", "fulano@exemplo.com");
    try {
        UsuarioRepository::assertSenha("Abc1234", "fulano@exemplo.com");
        $t->true(false, "aceitou senha de 7 caracteres");
    } catch (InvalidArgumentException) {
    }
});
