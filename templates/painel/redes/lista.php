<?php
/** @var list<array<string, mixed>> $redes */
/** @var array{entram: list<string>, saem: list<string>}|null $pendencias */
/** @var bool $andamento */
/** @var bool $podeEditar */
/** @var string $csrf */
$qtdPend = $pendencias ? count($pendencias['entram']) + count($pendencias['saem']) : 0;
?>
<div class="titulo-acoes">
    <h1>Redes autorizadas</h1>
    <?php if ($podeEditar): ?>
        <a class="botao" href="/redes/nova"><?= icone('mais') ?><span>Incluir rede</span></a>
    <?php endif; ?>
</div>
<p class="suave resumo-lista">Máquinas dessas redes podem usar o proxy, sempre limitadas aos sites liberados. O firewall da VM só aceita conexões ao proxy vindas de 192.168.5.0/24: uma rede fora dela também precisa de ajuste no firewall.</p>

<?php if ($pendencias === null): ?>
    <div class="aviso aviso-erro" role="alert"><?= icone('alerta') ?><span>Não foi possível ler a lista em uso pelo proxy.</span></div>
<?php elseif ($qtdPend > 0): ?>
    <div class="aviso aviso-aviso faixa-pendencias" role="status">
        <?= icone('alerta') ?>
        <span><strong><?= e((string) $qtdPend) ?> mudança(s) ainda não aplicada(s).</strong> O proxy segue com a lista anterior até você aplicar.</span>
        <?php if ($podeEditar): ?><a class="botao" href="/aplicar/filtrados">Revisar e aplicar</a><?php endif; ?>
    </div>
<?php endif; ?>
<?php if ($andamento): ?>
    <div class="aviso aviso-aviso" role="status"><?= icone('relogio') ?><span>Há uma aplicação em andamento.</span></div>
<?php endif; ?>

<section class="painel">
    <div class="tabela-interna">
        <table>
            <thead><tr><th>Rede</th><th>Descrição</th><th>Situação</th><th>Atualizado</th><?php if ($podeEditar): ?><th></th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($redes as $r): ?>
                <tr<?= (int) $r['ativo'] ? '' : ' class="linha-inativa"' ?>>
                    <td class="mono"><?= e($r['cidr']) ?></td>
                    <td class="quebra"><?= e($r['descricao'] ?? '') ?></td>
                    <td><?= (int) $r['ativo'] ? '<span class="pill pill-ok">Ativa</span>' : '<span class="pill">Desativada</span>' ?></td>
                    <td class="suave"><?= e(date('d/m/Y', strtotime((string) $r['atualizado_em']))) ?> · <?= e((string) $r['atualizado_por']) ?></td>
                    <?php if ($podeEditar): ?>
                        <td class="acoes">
                            <a class="link" href="/redes/<?= e((string) $r['id']) ?>">Editar</a>
                            <form method="post" action="/redes/<?= e((string) $r['id']) ?>/ativo">
                                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                                <input type="hidden" name="ativo" value="<?= (int) $r['ativo'] ? '0' : '1' ?>">
                                <button type="submit" class="link"><?= (int) $r['ativo'] ? 'Desativar' : 'Reativar' ?></button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (!$redes): ?><tr><td colspan="5" class="vazio">Nenhuma rede cadastrada.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
