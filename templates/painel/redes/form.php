<?php
/** @var array<string, mixed> $dados */
/** @var ?string $erro */
/** @var string $csrf */
$novo = $dados['id'] === null;
?>
<h1><?= $novo ? 'Incluir rede' : 'Editar rede' ?></h1>
<?php if ($erro): ?><div class="aviso aviso-erro" role="alert"><?= icone('alerta') ?><span><?= e($erro) ?></span></div><?php endif; ?>
<form method="post" action="/redes<?= $novo ? '' : '/' . e((string) $dados['id']) ?>" class="formulario">
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">

    <label for="cidr">Rede ou máquina</label>
    <?php if ($novo): ?>
        <input id="cidr" name="cidr" class="mono" value="<?= e($dados['cidr']) ?>" placeholder="192.168.5.0/24" autocomplete="off" required autofocus<?= $erro ? ' aria-invalid="true"' : '' ?>>
        <p class="ajuda">Rede no formato 192.168.5.0/24 ou uma máquina, como 192.168.5.10.</p>
    <?php else: ?>
        <input id="cidr" class="mono" value="<?= e($dados['cidr']) ?>" disabled>
        <p class="ajuda">Para trocar o endereço, desative esta rede e inclua a nova.</p>
    <?php endif; ?>

    <label for="descricao">Descrição <span class="suave">(opcional)</span></label>
    <input id="descricao" name="descricao" maxlength="120" value="<?= e($dados['descricao']) ?>" placeholder="Ex.: rede do escritório">

    <div class="botoes">
        <button type="submit" class="botao">Salvar</button>
        <a class="botao-fantasma" href="/redes">Cancelar</a>
    </div>
</form>
