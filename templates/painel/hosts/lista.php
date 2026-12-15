<?php
/** @var list<array<string, mixed>> $hosts */
/** @var array<string, string> $arp */
/** @var array{entram: list<string>, saem: list<string>}|null $pendencias */
/** @var bool $andamento */
/** @var bool $podeEditar */
/** @var string $csrf */
$qtdPend = $pendencias ? count($pendencias['entram']) + count($pendencias['saem']) : 0;
$liberados = count(array_filter($hosts, static fn (array $h): bool => $h['modo'] === 'liberado'));
?>
<div class="titulo-acoes">
    <h1>Hosts</h1>
    <?php if ($podeEditar): ?>
        <a class="botao" href="/hosts/novo"><?= icone('mais') ?><span>Cadastrar host</span></a>
    <?php endif; ?>
</div>
<p class="suave resumo-lista"><strong>Padrão</strong>: segue as regras do proxy (só os sites liberados). O cadastro serve para dar nome à máquina nos logs. <strong>Liberado</strong>: acessa qualquer site, e os acessos continuam no log. O proxy só reconhece um host liberado quando o IP <em>e</em> o MAC conferem. Use reserva de DHCP para esses IPs. Máquinas não cadastradas seguem o padrão.</p>

<?php if ($pendencias === null): ?>
    <div class="aviso aviso-erro" role="alert"><?= icone('alerta') ?><span>Não foi possível ler a lista de hosts liberados em uso pelo proxy.</span></div>
<?php elseif ($qtdPend > 0): ?>
    <div class="aviso aviso-aviso faixa-pendencias" role="status">
        <?= icone('alerta') ?>
        <span><strong><?= e((string) $qtdPend) ?> mudança(s) em hosts liberados ainda não aplicada(s).</strong> O proxy segue com a lista anterior até você aplicar.</span>
        <?php if ($podeEditar): ?><a class="botao" href="/aplicar/hosts">Revisar e aplicar</a><?php endif; ?>
    </div>
<?php endif; ?>
<?php if ($andamento): ?>
    <div class="aviso aviso-aviso" role="status"><?= icone('relogio') ?><span>Há uma aplicação em andamento.</span></div>
<?php endif; ?>

<section class="painel">
    <div class="tabela-interna">
        <table>
            <thead><tr><th>Nome</th><th>IP</th><th>MAC</th><th>Modo</th><th>Observação</th><th>Atualizado</th><?php if ($podeEditar): ?><th></th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($hosts as $h): ?>
                <?php
                $naRede = $arp[$h['ip']] ?? null;
                $diferente = $h['mac'] !== null && $naRede !== null && $naRede !== $h['mac'];
                ?>
                <tr>
                    <td><?= e($h['nome']) ?></td>
                    <td class="mono"><a class="link-discreto" href="/logs?<?= e(http_build_query(['periodo' => 'hoje', 'ip' => $h['ip']])) ?>" title="Ver acessos de hoje"><?= e($h['ip']) ?></a></td>
                    <td class="mono">
                        <?= $h['mac'] !== null ? e($h['mac']) : '<span class="suave">—</span>' ?>
                        <?php if ($diferente): ?>
                            <br><span class="pill pill-erro" title="O MAC que este IP está usando agora não é o cadastrado.<?= $h['modo'] === 'liberado' ? ' O proxy não o reconhece como liberado.' : '' ?>">Na rede: <?= e($naRede) ?></span>
                        <?php elseif ($h['mac'] === null && $naRede !== null): ?>
                            <br><span class="suave">na rede: <?= e($naRede) ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= $h['modo'] === 'liberado' ? '<span class="pill pill-info">Liberado</span>' : '<span class="pill">Padrão</span>' ?></td>
                    <td class="quebra"><?= e($h['observacao'] ?? '') ?></td>
                    <td class="suave"><?= e(date('d/m/Y', strtotime((string) $h['atualizado_em']))) ?> · <?= e((string) $h['atualizado_por']) ?></td>
                    <?php if ($podeEditar): ?>
                        <td class="acoes">
                            <a class="link" href="/hosts/<?= e((string) $h['id']) ?>">Editar</a>
                            <form method="post" action="/hosts/<?= e((string) $h['id']) ?>/excluir">
                                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                                <button type="submit" class="link" data-confirmar="Remover o host <?= e($h['nome']) ?> (<?= e($h['ip']) ?>)?<?= $h['modo'] === 'liberado' ? ' Depois de aplicar, ele volta às regras padrão.' : '' ?>">Remover</button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (!$hosts): ?><tr><td colspan="7" class="vazio">Nenhum host cadastrado. Todas as máquinas seguem as regras padrão.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<p class="suave"><?= e((string) count($hosts)) ?> host(s), <?= e((string) $liberados) ?> liberado(s). "Na rede" é o MAC que o IP está usando agora, segundo a VM do proxy.</p>
