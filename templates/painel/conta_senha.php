<?php
/** @var bool $obrigatoria */
/** @var string $csrf */
?>
<h1>Trocar senha</h1>
<?php if ($obrigatoria): ?>
    <div class="aviso aviso-aviso" role="status"><?= icone('senha') ?><span>Defina uma nova senha para continuar.</span></div>
<?php endif; ?>
<?php if (!empty($erro)): ?><div class="aviso aviso-erro" role="alert"><?= icone('alerta') ?><span><?= e($erro) ?></span></div><?php endif; ?>
<form method="post" action="/conta/senha" class="formulario">
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">

    <label for="atual"><?= $obrigatoria ? 'Senha provisória' : 'Senha atual' ?></label>
    <input id="atual" name="atual" type="password" autocomplete="current-password" required>

    <label for="nova">Nova senha</label>
    <input id="nova" name="nova" type="password" autocomplete="new-password" minlength="12" required>
    <p class="ajuda">Mínimo de 12 caracteres.</p>

    <label for="confirmacao">Repita a nova senha</label>
    <input id="confirmacao" name="confirmacao" type="password" autocomplete="new-password" minlength="12" required>

    <div class="botoes">
        <button type="submit" class="botao">Salvar</button>
        <?php if (!$obrigatoria): ?><a class="botao-fantasma" href="/">Cancelar</a><?php endif; ?>
    </div>
</form>
