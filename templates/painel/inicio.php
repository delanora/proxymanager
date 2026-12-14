<?php
/** @var bool $rodando */
/** @var int|null $idadeLog */
/** @var int $liberados */
/** @var array{requisicoes: int, negadas: int, dominios: int, maquinas: int, bytes: int} $resumo */
/** @var list<array<string, mixed>> $maquinas */
/** @var int|null $importacaoIdade */
/** @var list<array<string, mixed>> $recentes */
/** @var array<string, string> $apelidos */
$pct = $resumo['requisicoes'] > 0 ? (int) round($resumo['negadas'] * 100 / $resumo['requisicoes']) : 0;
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
        <span class="valor"><?= e(numero($resumo['requisicoes'])) ?></span>
        <span class="rotulo">Requisições hoje</span>
    </div>
    <div class="indicador<?= $pct >= 50 ? ' indicador-alerta' : '' ?>">
        <span class="indicador-icone"><?= icone('negados', 20) ?></span>
        <span class="valor"><?= e((string) $pct) ?>%</span>
        <span class="rotulo">Negadas hoje (<?= e(numero($resumo['negadas'])) ?>)</span>
    </div>
    <div class="indicador">
        <span class="indicador-icone"><?= icone('sistema', 20) ?></span>
        <span class="valor"><?= e(numero($resumo['maquinas'])) ?></span>
        <span class="rotulo">Máquinas hoje</span>
    </div>
    <div class="indicador">
        <span class="indicador-icone"><?= icone('liberados', 20) ?></span>
        <span class="valor"><?= e(numero($liberados)) ?></span>
        <span class="rotulo">Sites liberados</span>
    </div>
</div>

<section class="painel bloco-grupo">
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
                    <td class="num"><?= (int) $m['negadas'] > 0 ? '<span class="texto-erro">' . e(numero((int) $m['negadas'])) . '</span>' : '0' ?></td>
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

<section class="painel">
    <div class="painel-cabecalho cabecalho-com-acao">
        <h2>Últimos acessos</h2>
        <a class="link" href="/logs/ao-vivo">Acompanhar ao vivo</a>
    </div>
    <div class="tabela-interna">
        <table>
            <thead><tr><th>Horário</th><th>Máquina</th><th>Domínio</th><th>Resultado</th><th class="num">Tráfego</th></tr></thead>
            <tbody>
            <?php foreach ($recentes as $l): ?>
                <tr>
                    <td class="mono"><?= e(date('H:i:s', (int) $l['data'])) ?></td>
                    <td class="mono"><?= e($l['ip']) ?><?= isset($apelidos[$l['ip']]) ? ' <span class="suave">· ' . e($apelidos[$l['ip']]) . '</span>' : '' ?></td>
                    <td class="quebra"><?= e($l['dominio'] !== '' ? $l['dominio'] : $l['url']) ?></td>
                    <td><?= $l['negado'] ? '<span class="pill pill-erro">Negado</span>' : '<span class="pill pill-ok">Liberado</span>' ?></td>
                    <td class="num"><?= e(bytes_legiveis((int) $l['bytes'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recentes): ?><tr><td colspan="5" class="vazio">Nenhum acesso no log atual.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
