<?php
/** @var bool $rodando */
/** @var int|null $idadeLog */
/** @var int $liberados */
/** @var array{requisicoes: int, negadas: int, dominios: int, maquinas: int, bytes: int} $resumo */
/** @var array{liberadas: int, negadas: int, ruido: int} $totais */
/** @var array<int, array{liberadas: int, negadas: int, ruido: int}> $porHora */
/** @var string $grafico */
/** @var int $inicioDia */
/** @var list<array<string, mixed>> $topLiberados */
/** @var list<array<string, mixed>> $topBloqueados */
/** @var list<array<string, mixed>> $maquinas */
/** @var int|null $importacaoIdade */
/** @var array<string, string> $apelidos */
/** @var bool $podeEditar */
$total = array_sum($totais);
$uteis = $totais['liberadas'] + $totais['negadas'];
$pctNegadas = $uteis > 0 ? (int) round($totais['negadas'] * 100 / $uteis) : 0;
?>
<div class="titulo-acoes">
    <h1>Início</h1>
    <a class="botao-secundario" href="/squidreport/"><?= icone('auditoria') ?><span>Relatórios do SquidAnalyzer</span></a>
</div>

<?php if ($importacaoIdade === null || $importacaoIdade > 600): ?>
    <div class="aviso aviso-aviso" role="status"><?= icone('alerta') ?><span>A importação dos logs não está rodando<?= $importacaoIdade !== null ? ' (última ' . e(ha_quanto($importacaoIdade)) . ')' : '' ?>. Os números abaixo podem estar desatualizados.</span></div>
<?php endif; ?>

<div class="indicadores">
    <div class="indicador<?= $rodando ? '' : ' indicador-alerta' ?>">
        <span class="indicador-icone"><?= icone('servidor', 20) ?></span>
        <span class="valor"><?= $rodando ? 'Ativo' : 'Parado' ?></span>
        <span class="rotulo">Squid · último acesso <?= e(ha_quanto($idadeLog)) ?></span>
    </div>
    <div class="indicador">
        <span class="indicador-icone"><?= icone('atividade', 20) ?></span>
        <span class="valor"><?= e(numero($total)) ?></span>
        <span class="rotulo">Requisições hoje · <?= e(bytes_legiveis($resumo['bytes'])) ?></span>
    </div>
    <a class="indicador indicador-link<?= $totais['negadas'] > 0 ? ' indicador-alerta' : '' ?>" href="/negados?periodo=hoje">
        <span class="indicador-icone"><?= icone('negados', 20) ?></span>
        <span class="valor"><?= e(numero($totais['negadas'])) ?></span>
        <span class="rotulo">Bloqueios que importam hoje (<?= e((string) $pctNegadas) ?>%) · <?= e(numero($totais['ruido'])) ?> de ruído</span>
    </a>
    <div class="indicador">
        <span class="indicador-icone"><?= icone('sistema', 20) ?></span>
        <span class="valor"><?= e(numero($resumo['maquinas'])) ?></span>
        <span class="rotulo">Máquinas hoje</span>
    </div>
    <a class="indicador indicador-link" href="/liberados">
        <span class="indicador-icone"><?= icone('liberados', 20) ?></span>
        <span class="valor"><?= e(numero($liberados)) ?></span>
        <span class="rotulo">Sites liberados</span>
    </a>
</div>

<section class="painel bloco-grupo">
    <div class="painel-cabecalho cabecalho-com-acao">
        <h2>Requisições por hora, hoje</h2>
        <ul class="legenda" aria-label="Legenda">
            <?php foreach (App\Painel\GraficoHoras::SERIES as $k => $rot): ?>
                <li><span class="legenda-marca serie-<?= e($k) ?>" aria-hidden="true"></span><?= e($rot) ?> <span class="suave"><?= e(numero($totais[$k])) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="painel-corpo grafico-corpo">
        <?= $grafico ?>
        <details class="tabela-alternativa">
            <summary>Ver em tabela</summary>
            <div class="tabela-interna">
                <table>
                    <thead><tr><th>Hora</th><?php foreach (App\Painel\GraficoHoras::SERIES as $rot): ?><th class="num"><?= e($rot) ?></th><?php endforeach; ?></tr></thead>
                    <tbody>
                    <?php for ($h = 0; $h < 24; $h++): $v = $porHora[$inicioDia + $h * 3600] ?? null; if ($v === null) { continue; } ?>
                        <tr><td class="mono"><?= sprintf('%02dh', $h) ?></td><td class="num"><?= e(numero($v['liberadas'])) ?></td><td class="num"><?= e(numero($v['negadas'])) ?></td><td class="num"><?= e(numero($v['ruido'])) ?></td></tr>
                    <?php endfor; ?>
                    <?php if (!$porHora): ?><tr><td colspan="4" class="vazio">Nenhum acesso hoje.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </details>
    </div>
</section>

<div class="colunas bloco-grupo">
    <section class="painel">
        <div class="painel-cabecalho cabecalho-com-acao"><h2>Mais bloqueados hoje</h2><a class="link" href="/negados?periodo=hoje">Ver todos</a></div>
        <div class="tabela-interna">
            <table>
                <thead><tr><th>Domínio</th><th class="num">Tentativas</th><th class="num">Máquinas</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($topBloqueados as $g): ?>
                    <tr>
                        <td class="mono quebra"><?= e($g['base']) ?></td>
                        <td class="num"><?= e(numero($g['requisicoes'])) ?></td>
                        <td class="num"><?= e((string) count($g['maquinas'])) ?></td>
                        <td class="acoes"><?php if ($podeEditar && $g['base'] !== '(sem domínio)' && filter_var($g['base'], FILTER_VALIDATE_IP) === false): ?>
                            <a class="link" href="/liberados/novo?dominio=<?= e(urlencode($g['base'])) ?>">Liberar</a>
                            <a class="link" href="/negados/ignorar?<?= e(http_build_query(['dominio' => $g['base'], 'voltar' => '/negados?periodo=hoje'])) ?>">Ignorar</a>
                        <?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$topBloqueados): ?><tr><td colspan="4" class="vazio">Nenhum bloqueio que precise de atenção hoje.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="painel">
        <div class="painel-cabecalho cabecalho-com-acao"><h2>Mais acessados hoje</h2><a class="link" href="/logs?periodo=hoje&amp;resultado=liberado">Ver logs</a></div>
        <div class="tabela-interna">
            <table>
                <thead><tr><th>Domínio</th><th class="num">Requisições</th><th class="num">Tráfego</th></tr></thead>
                <tbody>
                <?php foreach ($topLiberados as $d): ?>
                    <tr>
                        <td class="mono quebra"><?= e($d['dominio']) ?></td>
                        <td class="num"><?= e(numero((int) $d['requisicoes'])) ?></td>
                        <td class="num"><?= e(bytes_legiveis((int) $d['bytes'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$topLiberados): ?><tr><td colspan="3" class="vazio">Nenhum acesso liberado hoje.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<section class="painel">
    <div class="painel-cabecalho cabecalho-com-acao">
        <h2>Máquinas hoje</h2>
        <form method="get" action="/logs" class="seletor-maquina">
            <label for="ip-inicio" class="sr">Máquina</label>
            <select id="ip-inicio" name="ip" required>
                <option value="">Escolha uma máquina</option>
                <?php foreach ($maquinas as $m): ?>
                    <option value="<?= e($m['ip']) ?>"><?= e($m['ip']) ?><?= $m['apelido'] ? ' · ' . e($m['apelido']) : '' ?></option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="periodo" value="hoje">
            <button type="submit" class="botao-secundario"><?= icone('olho', 16) ?><span>Ver acessos</span></button>
        </form>
    </div>
    <div class="tabela-interna">
        <table>
            <thead><tr><th>Máquina</th><th>Nome</th><th class="num">Requisições</th><th class="num">Negadas</th><th class="num">Domínios</th><th class="num">Tráfego</th><th>Último acesso</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($maquinas as $m): ?>
                <tr>
                    <td class="mono"><?= e($m['ip']) ?></td>
                    <td><?= e($m['apelido'] ?? '') ?></td>
                    <td class="num"><?= e(numero((int) $m['requisicoes'])) ?></td>
                    <td class="num"><?= e(numero((int) $m['negadas'])) ?></td>
                    <td class="num"><?= e(numero((int) $m['dominios'])) ?></td>
                    <td class="num"><?= e(bytes_legiveis((int) $m['bytes'])) ?></td>
                    <td class="mono"><?= e(date('H:i', (int) $m['ultimo'])) ?></td>
                    <td class="acoes"><a class="link" href="/logs?<?= e(http_build_query(['periodo' => 'hoje', 'ip' => $m['ip']])) ?>">Ver acessos</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$maquinas): ?><tr><td colspan="8" class="vazio">Nenhum acesso registrado hoje.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
