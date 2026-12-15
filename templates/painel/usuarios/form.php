<?php
/** @var array<string, mixed> $dados */
/** @var ?string $erro */
/** @var bool $proprio */
/** @var string $csrf */
$novo = $dados['id'] === null;
?>
<h1><?= $novo ? 'Novo usuário' : 'Editar usuário' ?></h1>
<?php if ($erro): ?><div class="aviso aviso-erro" role="alert"><?= icone('alerta') ?><span><?= e($erro) ?></span></div><?php endif; ?>
<form method="post" action="/usuarios<?= $novo ? '' : '/' . e((string) $dados['id']) ?>" class="formulario">
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">

    <label for="nome">Nome</label>
    <input id="nome" name="nome" maxlength="120" value="<?= e((string) $dados['nome']) ?>" required<?= $novo ? ' autofocus' : '' ?>>

    <label for="email">Usuário</label>
    <?php if ($novo): ?>
        <input id="email" name="email" class="mono" maxlength="190" value="<?= e((string) $dados['email']) ?>" autocomplete="off" autocapitalize="none" spellcheck="false" required>
        <p class="ajuda">É o login: um nome (ex.: joao.silva) ou um e-mail. Não dá para trocar depois.</p>
    <?php else: ?>
        <input id="email" class="mono" value="<?= e((string) $dados['email']) ?>" disabled>
    <?php endif; ?>

    <label for="perfil">Perfil</label>
    <select id="perfil" name="perfil"<?= $proprio ? ' disabled' : '' ?>>
        <option value="leitura"<?= $dados['perfil'] === 'leitura' ? ' selected' : '' ?>>Só consulta</option>
        <option value="gerente"<?= $dados['perfil'] === 'gerente' ? ' selected' : '' ?>>Gerente</option>
        <option value="admin"<?= $dados['perfil'] === 'admin' ? ' selected' : '' ?>>Administrador</option>
    </select>
    <p class="ajuda"><?= $proprio ? 'Você não pode mudar o próprio perfil.' : 'Gerente: sites, hosts e ruído, sem auditoria, usuários e redes. Só consulta: vê tudo, sem alterar.' ?></p>

    <?php if ($novo): ?>
        <p class="ajuda">Ao salvar, o painel gera uma senha provisória e mostra uma única vez. A pessoa troca a senha no primeiro acesso.</p>
    <?php endif; ?>

    <div class="botoes">
        <button type="submit" class="botao"><?= $novo ? 'Criar usuário' : 'Salvar' ?></button>
        <a class="botao-fantasma" href="/usuarios">Cancelar</a>
    </div>
</form>
