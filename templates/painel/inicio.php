<?php
/** @var bool $rodando */
/** @var int|null $idadeLog */
/** @var int|null $liberados */
/** @var int $amostra */
/** @var int $negadas */
/** @var list<array<string, mixed>> $recentes */

$haQuanto = static function (?int $s): string {
    if ($s === null) {
        return 'sem leitura';
    }
    return match (true) {
        $s < 60    => 'agora',
        $s < 3600  => 'há ' . intdiv($s, 60) . ' min',
        $s < 86400 => 'há ' . intdiv($s, 3600) . ' h',
        default    => 'há ' . intdiv($s, 86400) . ' dia(s)',
    };
};
$pctNegadas = $amostra > 0 ? (int) round($negadas * 100 / $amostra) : 0;
?>
<div class="titulo-acoes">
    <h1>Início</h1>
    <a class="botao-secundario" href="/squidreport/"><?= icone('auditoria') ?><span>Relatórios do SquidAnalyzer</span></a>
</div>

<div class="indicadores">
    <div class="indicador<?= $rodando ? '' : ' indicador-alerta' ?>">
        <span class="indicador-icone"><?= icone('servidor', 20) ?></span>
        <span class="valor"><?= $rodando ? 'Ativo' : 'Parado' ?></span>
        <span class="rotulo">Squid</span>
    </div>
    <div class="indicador">
        <span class="indicador-icone"><?= icone('liberados', 20) ?></span>
        <span class="valor"><?= $liberados === null ? '–' : e(number_format($liberados, 0, ',', '.')) ?></span>
        <span class="rotulo">Sites liberados</span>
    </div>
    <div class="indicador">
        <span class="indicador-icone"><?= icone('relogio', 20) ?></span>
        <span class="valor"><?= e($haQuanto($idadeLog)) ?></span>
        <span class="rotulo">Último acesso registrado</span>
    </div>
    <div class="indicador">
        <span class="indicador-icone"><?= icone('negados', 20) ?></span>
        <span class="valor"><?= e((string) $pctNegadas) ?>%</span>
        <span class="rotulo">Negadas nas últimas <?= e((string) $amostra) ?> requisições</span>
    </div>
</div>

<section class="painel">
    <h2 class="painel-cabecalho">Últimos acessos</h2>
    <div class="tabela-interna">
        <table>
            <thead><tr><th>Horário</th><th>Máquina</th><th>Domínio</th><th>Resultado</th><th class="num">Bytes</th></tr></thead>
            <tbody>
            <?php foreach ($recentes as $l): ?>
                <tr>
                    <td class="mono"><?= e(date('d/m H:i:s', (int) $l['data'])) ?></td>
                    <td class="mono"><?= e($l['ip']) ?></td>
                    <td class="quebra"><?= e($l['dominio'] !== '' ? $l['dominio'] : $l['url']) ?></td>
                    <td>
                        <?php if ($l['negado']): ?>
                            <span class="pill pill-erro">Negado</span>
                        <?php else: ?>
                            <span class="pill pill-ok">Liberado</span>
                        <?php endif; ?>
                    </td>
                    <td class="num"><?= e(number_format((int) $l['bytes'], 0, ',', '.')) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recentes): ?><tr><td colspan="5" class="vazio">Nenhum acesso registrado no log atual.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
