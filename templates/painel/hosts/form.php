<?php
/** @var array<string, mixed> $dados */
/** @var ?string $erro */
/** @var ?string $visto */
/** @var string $csrf */
$novo = $dados['id'] === null;
?>
<h1><?= $novo ? 'Cadastrar host' : 'Editar host' ?></h1>
<?php if ($erro): ?><div class="aviso aviso-erro" role="alert"><?= icone('alerta') ?><span><?= e($erro) ?></span></div><?php endif; ?>
<form method="post" action="/hosts<?= $novo ? '' : '/' . e((string) $dados['id']) ?>" class="formulario">
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">

    <label for="nome">Nome</label>
    <input id="nome" name="nome" maxlength="60" value="<?= e((string) $dados['nome']) ?>" placeholder="Ex.: Recepção" required<?= $novo ? ' autofocus' : '' ?>>

    <label for="ip">IP</label>
    <input id="ip" name="ip" class="mono" value="<?= e((string) $dados['ip']) ?>" placeholder="192.168.5.20" autocomplete="off" required>
    <p class="ajuda">Para host liberado, o IP precisa estar reservado no DHCP.</p>

    <label for="mac">MAC <span class="suave">(obrigatório para liberado)</span></label>
    <input id="mac" name="mac" class="mono" value="<?= e((string) $dados['mac']) ?>" placeholder="00:11:22:33:44:55" autocomplete="off" spellcheck="false" maxlength="17" data-mascara-mac>
    <p class="ajuda">
        <?php if ($visto !== null): ?>
            Este IP está usando agora o MAC <span class="mono"><?= e($visto) ?></span><?= $visto !== strtolower((string) $dados['mac']) && (string) $dados['mac'] !== '' ? ', diferente do informado' : '' ?>.
        <?php else: ?>
            No Windows: <span class="mono">ipconfig /all</span> (Endereço Físico). Se a máquina acessou o proxy há pouco, abra este cadastro pelo IP para o MAC vir preenchido.
        <?php endif; ?>
    </p>

    <fieldset class="opcoes">
        <legend>Modo</legend>
        <label class="checkbox"><input type="radio" name="modo" value="padrao"<?= $dados['modo'] !== 'liberado' ? ' checked' : '' ?>> <span><strong>Padrão</strong>: segue as regras do proxy (só sites liberados)</span></label>
        <label class="checkbox"><input type="radio" name="modo" value="liberado"<?= $dados['modo'] === 'liberado' ? ' checked' : '' ?>> <span><strong>Liberado</strong>: acessa qualquer site; os acessos continuam no log</span></label>
    </fieldset>

    <label for="observacao">Observação <span class="suave">(opcional)</span></label>
    <input id="observacao" name="observacao" maxlength="200" value="<?= e((string) $dados['observacao']) ?>" placeholder="Ex.: liberado a pedido da diretoria">

    <div class="botoes">
        <button type="submit" class="botao">Salvar</button>
        <a class="botao-fantasma" href="/hosts">Cancelar</a>
    </div>
</form>
