<?php
/** @var string $lista */
/** @var string $nome */
/** @var array{entram: list<string>, saem: list<string>} $dif */
/** @var int $total */
/** @var list<string> $foraDoPainel */
/** @var bool $andamento */
/** @var string $voltar */
/** @var string $csrf */
$fmt = static fn (string $v): string => match ($lista) {
    'liberados' => str_starts_with($v, '.') ? ltrim($v, '.') . ' (com subdomínios)' : $v . ' (só este endereço)',
    'hosts'     => str_replace(' ', ' · MAC ', $v),
    default     => $v,
};
$vazio = $dif['entram'] === [] && $dif['saem'] === [];
?>
<h1>Aplicar: <?= e(mb_strtolower($nome)) ?></h1>

<?php if ($vazio): ?>
    <div class="aviso aviso-ok" role="status"><?= icone('ok') ?><span>Nada a aplicar: o proxy já está igual ao painel (<?= e((string) $total) ?> entradas).</span></div>
    <p><a class="botao-secundario" href="<?= e($voltar) ?>">Voltar</a></p>
<?php else: ?>
    <p class="suave resumo-lista">Confira o que muda no proxy. Antes de trocar, o Squid testa a lista; se algo der errado, a versão anterior volta sozinha.</p>

    <?php if ($foraDoPainel): ?>
        <div class="aviso aviso-aviso" role="status"><?= icone('alerta') ?><span>
            <?= e((string) count($foraDoPainel)) ?> entrada(s) foram incluídas direto no arquivo, fora do painel, e vão sair:
            <span class="mono"><?= e(implode(', ', $foraDoPainel)) ?></span>. Se devem continuar, inclua-as no painel antes de aplicar.
        </span></div>
    <?php endif; ?>

    <div class="colunas">
        <section class="painel">
            <h2 class="painel-cabecalho">Entram <span class="suave">· <?= e((string) count($dif['entram'])) ?></span></h2>
            <ul class="lista-diff lista-diff-entra">
                <?php foreach ($dif['entram'] as $v): ?><li class="mono">+ <?= e($fmt($v)) ?></li><?php endforeach; ?>
                <?php if (!$dif['entram']): ?><li class="suave">Nada entra.</li><?php endif; ?>
            </ul>
        </section>
        <section class="painel">
            <h2 class="painel-cabecalho">Saem <span class="suave">· <?= e((string) count($dif['saem'])) ?></span></h2>
            <ul class="lista-diff lista-diff-sai">
                <?php foreach ($dif['saem'] as $v): ?><li class="mono">− <?= e($fmt($v)) ?></li><?php endforeach; ?>
                <?php if (!$dif['saem']): ?><li class="suave">Nada sai.</li><?php endif; ?>
            </ul>
        </section>
    </div>

    <form method="post" action="/aplicar/<?= e($lista) ?>" class="formulario formulario-aplicar">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <label for="mensagem">Motivo <span class="suave">(opcional, fica na auditoria)</span></label>
        <input id="mensagem" name="mensagem" maxlength="200" placeholder="Ex.: liberação pedida pelo financeiro">
        <p class="ajuda">Depois de aplicar, o proxy passa a ter <?= e((string) $total) ?> entradas. A recarga leva poucos segundos e não derruba a navegação.</p>
        <div class="botoes">
            <button type="submit" class="botao"<?= $andamento ? ' disabled' : '' ?>><?= icone('enviar') ?><span>Aplicar no proxy</span></button>
            <a class="botao-fantasma" href="<?= e($voltar) ?>">Voltar</a>
        </div>
        <?php if ($andamento): ?><p class="ajuda">Há uma aplicação em andamento. Aguarde alguns segundos e recarregue a página.</p><?php endif; ?>
    </form>
<?php endif; ?>
