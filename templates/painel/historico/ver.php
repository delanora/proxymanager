<?php
/** @var array<string, mixed> $a */
/** @var string $nome */
/** @var bool $podeEditar */
/** @var string $csrf */
$entram = json_decode((string) $a['adicionados'], true) ?: [];
$saem = json_decode((string) $a['removidos'], true) ?: [];
$aviso = ['ok' => 'aviso-ok', 'erro' => 'aviso-erro', 'pendente' => 'aviso-aviso'][$a['status']] ?? 'aviso-aviso';
?>
<div class="titulo-acoes">
    <h1>Aplicação #<?= e((string) $a['id']) ?> <span class="suave">· <?= e($nome) ?></span></h1>
    <a class="botao-fantasma" href="/historico">Voltar ao histórico</a>
</div>

<div class="aviso <?= e($aviso) ?>" role="status"><?= icone($a['status'] === 'ok' ? 'ok' : 'alerta') ?><span>
    <?= e($a['status'] === 'pendente' ? 'Em processamento. Recarregue a página em instantes.' : (string) $a['resultado']) ?>
</span></div>

<section class="painel bloco-grupo">
    <div class="painel-corpo detalhes-aplicacao">
        <div><span class="suave">Pedida em</span> <?= e(date('d/m/Y H:i:s', strtotime((string) $a['criado_em']))) ?> por <?= e((string) $a['usuario']) ?></div>
        <?php if ($a['concluido_em']): ?><div><span class="suave">Concluída em</span> <?= e(date('d/m/Y H:i:s', strtotime((string) $a['concluido_em']))) ?></div><?php endif; ?>
        <?php if ($a['mensagem']): ?><div><span class="suave">Motivo</span> <?= e($a['mensagem']) ?></div><?php endif; ?>
        <div><span class="suave">Entradas na lista</span> <?= e((string) $a['entradas']) ?></div>
        <?php if ($a['commit_squid']): ?><div><span class="suave">Versão no git de /etc/squid</span> <span class="mono"><?= e($a['commit_squid']) ?></span></div><?php endif; ?>
    </div>
</section>

<div class="colunas">
    <section class="painel">
        <h2 class="painel-cabecalho">Entraram <span class="suave">· <?= e((string) count($entram)) ?></span></h2>
        <ul class="lista-diff lista-diff-entra">
            <?php foreach ($entram as $v): ?><li class="mono">+ <?= e($v) ?></li><?php endforeach; ?>
            <?php if (!$entram): ?><li class="suave">Nada.</li><?php endif; ?>
        </ul>
    </section>
    <section class="painel">
        <h2 class="painel-cabecalho">Saíram <span class="suave">· <?= e((string) count($saem)) ?></span></h2>
        <ul class="lista-diff lista-diff-sai">
            <?php foreach ($saem as $v): ?><li class="mono">− <?= e($v) ?></li><?php endforeach; ?>
            <?php if (!$saem): ?><li class="suave">Nada.</li><?php endif; ?>
        </ul>
    </section>
</div>

<details class="painel conteudo-versao">
    <summary class="painel-cabecalho">Conteúdo enviado ao proxy</summary>
    <pre class="mono"><?= e($a['conteudo']) ?></pre>
</details>

<?php if ($podeEditar && $a['status'] === 'ok'): ?>
    <form method="post" action="/historico/<?= e((string) $a['id']) ?>/restaurar" class="restaurar">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <button type="submit" class="botao-secundario"><?= icone('historico') ?><span>Restaurar esta versão no painel</span></button>
        <p class="ajuda">Carrega esta lista no painel para você revisar. O proxy só muda quando você aplicar.</p>
    </form>
<?php endif; ?>
