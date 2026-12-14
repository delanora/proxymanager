<?php
/** @var array<string, mixed> $dados */
/** @var list<array<string, mixed>> $grupos */
/** @var ?string $erro */
/** @var string $csrf */
$novo = $dados['id'] === null;
?>
<h1><?= $novo ? 'Incluir site liberado' : 'Editar site liberado' ?></h1>
<?php if ($erro): ?><div class="aviso aviso-erro" role="alert"><?= icone('alerta') ?><span><?= e($erro) ?></span></div><?php endif; ?>
<?php if (!$novo && isset($dados['ativo']) && !(int) $dados['ativo']): ?>
    <div class="aviso aviso-aviso" role="status"><?= icone('alerta') ?><span>Este domínio está desativado. Reative-o na lista para voltar a liberar.</span></div>
<?php endif; ?>
<form method="post" action="/liberados<?= $novo ? '' : '/' . e((string) $dados['id']) ?>" class="formulario">
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">

    <label for="dominio">Domínio</label>
    <input id="dominio" name="dominio" class="mono" value="<?= e($dados['dominio']) ?>" placeholder="exemplo.com.br" autocomplete="off" required<?= $novo ? ' autofocus' : '' ?><?= $erro ? ' aria-invalid="true"' : '' ?>>
    <p class="ajuda">Pode colar o endereço completo do navegador: o painel extrai o domínio (e tira o www quando os subdomínios estão incluídos).</p>

    <label class="checkbox"><input type="checkbox" name="subdominios" value="1"<?= $dados['subdominios'] ? ' checked' : '' ?>> Incluir subdomínios</label>
    <p class="ajuda">Marcado, libera também www, login, app e qualquer outro endereço terminado nesse domínio. É o recomendado para bancos e órgãos públicos, que usam vários endereços.</p>

    <label for="grupo_id">Grupo</label>
    <select id="grupo_id" name="grupo_id">
        <option value="0">Escolha um grupo</option>
        <?php foreach ($grupos as $g): ?>
            <option value="<?= e((string) $g['id']) ?>"<?= (int) $dados['grupo_id'] === (int) $g['id'] ? ' selected' : '' ?>><?= e($g['nome']) ?></option>
        <?php endforeach; ?>
    </select>
    <label for="novo_grupo">Ou crie um grupo novo <span class="suave">(opcional)</span></label>
    <input id="novo_grupo" name="novo_grupo" maxlength="60" value="<?= e($dados['novo_grupo']) ?>" placeholder="Ex.: Fornecedores">

    <label for="observacao">Observação <span class="suave">(opcional)</span></label>
    <input id="observacao" name="observacao" maxlength="200" value="<?= e($dados['observacao']) ?>" placeholder="Ex.: pedido do setor financeiro, chamado 1234">

    <?php if (!$novo && !empty($dados['atualizado'])): ?><p class="ajuda">Última alteração: <?= e($dados['atualizado']) ?>.</p><?php endif; ?>

    <div class="botoes">
        <button type="submit" class="botao">Salvar</button>
        <a class="botao-fantasma" href="/liberados">Cancelar</a>
    </div>
    <p class="ajuda">Salvar não muda o proxy na hora: as mudanças ficam pendentes até você revisar e aplicar.</p>
</form>
