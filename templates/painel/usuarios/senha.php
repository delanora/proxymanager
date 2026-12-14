<?php
/** @var array<string, mixed> $alvo */
/** @var string $senha */
/** @var string $titulo */
?>
<h1><?= e($titulo) ?></h1>
<div class="aviso aviso-aviso" role="status"><?= icone('senha') ?><span>Esta senha aparece <strong>só agora</strong>. Entregue à pessoa por um canal seguro (de preferência pessoalmente ou por telefone). No primeiro acesso, o painel pede uma senha nova.</span></div>
<section class="formulario">
    <label>Usuário</label>
    <p class="mono"><?= e((string) $alvo['email']) ?></p>
    <label for="senha-provisoria">Senha provisória</label>
    <input id="senha-provisoria" class="mono senha-provisoria" value="<?= e($senha) ?>" readonly>
    <div class="botoes">
        <button type="button" class="botao" data-copiar="senha-provisoria">Copiar senha</button>
        <a class="botao-fantasma" href="/usuarios">Voltar aos usuários</a>
    </div>
</section>
