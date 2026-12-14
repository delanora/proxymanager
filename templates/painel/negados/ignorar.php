<?php
/** @var string $dominio */
/** @var string $base */
/** @var string $escolha */
/** @var string $motivo */
/** @var string $voltar */
/** @var ?string $erro */
/** @var string $csrf */
$todoBase = str_starts_with($escolha, '.');
?>
<h1>Marcar como ruído</h1>
<?php if ($erro): ?><div class="aviso aviso-erro" role="alert"><?= icone('alerta') ?><span><?= e($erro) ?></span></div><?php endif; ?>
<form method="post" action="/negados/ignorar" class="formulario">
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="dominio" value="<?= e($dominio) ?>">
    <input type="hidden" name="voltar" value="<?= e($voltar) ?>">
    <p class="ajuda ajuda-topo">Ruído são tentativas que não importam para o trabalho (telemetria do Windows, anúncios, atualizações de apps). Marcar como ruído <strong>não libera nada</strong>: o proxy continua bloqueando e o log continua registrando; só deixa de aparecer na tela de negados e nos indicadores.</p>

    <fieldset class="opcoes">
        <legend>O que ignorar</legend>
        <label class="checkbox"><input type="radio" name="regra" value=".<?= e($base) ?>"<?= $todoBase ? ' checked' : '' ?>> <span><span class="mono"><?= e($base) ?></span> e todos os subdomínios</span></label>
        <?php if ($dominio !== $base): ?>
            <label class="checkbox"><input type="radio" name="regra" value="<?= e($dominio) ?>"<?= !$todoBase ? ' checked' : '' ?>> <span>Só <span class="mono"><?= e($dominio) ?></span></span></label>
        <?php endif; ?>
    </fieldset>

    <label for="motivo">Motivo <span class="suave">(opcional)</span></label>
    <input id="motivo" name="motivo" maxlength="200" value="<?= e($motivo) ?>" placeholder="Ex.: telemetria do Windows">

    <div class="botoes">
        <button type="submit" class="botao">Marcar como ruído</button>
        <a class="botao-fantasma" href="<?= e($voltar) ?>">Cancelar</a>
    </div>
</form>
