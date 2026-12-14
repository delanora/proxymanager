<?php
/** @var App\Logs\Periodo $periodo */
/** @var string $ip */
/** @var string $mostrar */
/** @var list<array<string, mixed>> $grupos */
/** @var array{pendentes: int, ignorados: int, liberados: int} $contagem */
/** @var list<array<string, mixed>> $seletor */
/** @var array<string, string> $apelidos */
/** @var bool $podeEditar */
$q = array_filter(['periodo' => $periodo->tipo, 'de' => $periodo->tipo === 'personalizado' ? $periodo->de : '', 'ate' => $periodo->tipo === 'personalizado' ? $periodo->ate : '', 'ip' => $ip, 'mostrar' => $mostrar !== 'pendentes' ? $mostrar : '']);
$aqui = '/negados' . ($q ? '?' . http_build_query($q) : '');
$abas = ['pendentes' => 'Bloqueados', 'ignorados' => 'Ruído ignorado', 'liberados' => 'Já liberados', 'todos' => 'Todos'];
$pillSituacao = [
    'pendente' => '<span class="pill pill-erro">Bloqueado</span>',
    'ignorado' => '<span class="pill">Ruído</span>',
    'liberado' => '<span class="pill pill-ok">Liberado depois</span>',
];
$maquinasTexto = static function (array $ips) use ($apelidos): string {
    $nomes = array_map(static fn (string $i): string => isset($apelidos[$i]) ? "{$apelidos[$i]} ({$i})" : $i, array_slice($ips, 0, 3));
    return implode(', ', $nomes) . (count($ips) > 3 ? ' e mais ' . (count($ips) - 3) : '');
};
?>
<div class="titulo-acoes">
    <h1>Negados</h1>
    <a class="botao-fantasma" href="/negados/ignorados"><?= icone('olho', 16) ?><span>Regras de ruído</span></a>
</div>
<p class="suave resumo-lista">Sites que as máquinas tentaram acessar e o proxy bloqueou, agrupados por domínio. Para cada um: libere, se for necessário ao trabalho, ou marque como ruído (telemetria, anúncios), para sumir desta lista sem mudar o proxy.</p>

<form method="get" action="/negados" class="filtros">
    <label>Período
        <select name="periodo">
            <?php foreach (App\Logs\Periodo::OPCOES as $k => $rot): if ($k === 'personalizado') { continue; } ?>
                <option value="<?= e($k) ?>"<?= $periodo->tipo === $k ? ' selected' : '' ?>><?= e($rot) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Máquina
        <select name="ip">
            <option value="">Todas</option>
            <?php foreach ($seletor as $m): ?>
                <option value="<?= e($m['ip']) ?>"<?= $ip === $m['ip'] ? ' selected' : '' ?>><?= e($m['ip']) ?><?= $m['apelido'] ? ' · ' . e($m['apelido']) : '' ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <input type="hidden" name="mostrar" value="<?= e($mostrar) ?>">
    <div class="filtros-acoes"><button type="submit" class="botao-secundario">Filtrar</button></div>
</form>

<nav class="abas" aria-label="Situação">
    <?php foreach ($abas as $k => $rot): $qa = $q; $qa['mostrar'] = $k === 'pendentes' ? '' : $k; $qa = array_filter($qa); ?>
        <a href="/negados<?= $qa ? '?' . e(http_build_query($qa)) : '' ?>"<?= $mostrar === $k ? ' class="ativa" aria-current="page"' : '' ?>>
            <?= e($rot) ?><?php if (isset($contagem[$k])): ?> <span class="suave">· <?= e(numero($contagem[$k])) ?></span><?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>
<p class="suave resumo-lista"><?= e($periodo->descricao()) ?> · números são tentativas (requisições)</p>

<?php foreach ($grupos as $g): $ehIp = filter_var($g['base'], FILTER_VALIDATE_IP) !== false; ?>
    <details class="painel bloco-grupo grupo-recolhivel">
        <summary class="painel-cabecalho">
            <span class="negado-titulo">
                <span class="mono"><?= e($g['base']) ?></span>
                <?= $pillSituacao[$g['situacao']] ?? '<span class="pill pill-aviso">Parcial</span>' ?>
                <span class="suave negado-resumo"><?= e(numero($g['requisicoes'])) ?> tentativa(s) · <?= e((string) count($g['enderecos'])) ?> endereço(s) · <?= e($maquinasTexto($g['maquinas'])) ?> · <?= e(date('d/m H:i', (int) $g['ultimo'])) ?></span>
            </span>
            <span class="negado-acoes">
                <?php if ($ehIp): ?>
                    <span class="suave negado-resumo" title="A lista do Squid trabalha com nomes de domínio. Acesso direto por IP costuma ser de aplicativo ou atualização.">Acesso direto por IP</span>
                <?php elseif ($podeEditar && $g['situacao'] !== 'liberado' && $g['situacao'] !== 'ignorado' && $g['base'] !== '(sem domínio)'): ?>
                    <a class="botao-confirmar botao-pequeno" href="/liberados/novo?dominio=<?= e(urlencode($g['base'])) ?>">Liberar</a>
                    <a class="botao-fantasma botao-pequeno" href="/negados/ignorar?<?= e(http_build_query(['dominio' => $g['base'], 'voltar' => $aqui])) ?>">Ignorar</a>
                <?php endif; ?>
                <span class="alternar-grupo" aria-hidden="true"><span class="icone-expandir"><?= icone('mais', 16) ?></span><span class="icone-recolher"><?= icone('menos', 16) ?></span></span>
            </span>
        </summary>
        <div class="tabela-interna">
            <table>
                <thead><tr><th>Endereço</th><th>Situação</th><th class="num">Tentativas</th><th class="num">Máquinas</th><th>Última</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($g['enderecos'] as $e): ?>
                    <tr>
                        <td class="mono quebra"><?= e($e['dominio']) ?></td>
                        <td><?= $pillSituacao[$e['situacao']] ?><?php if ($e['regra']): ?> <span class="suave mono">por <?= e($e['regra']) ?></span><?php endif; ?></td>
                        <td class="num"><?= e(numero($e['requisicoes'])) ?></td>
                        <td class="num"><?= e((string) $e['maquinas']) ?></td>
                        <td class="mono"><?= e(date('d/m H:i', (int) $e['ultimo'])) ?></td>
                        <td class="acoes">
                            <a class="link" href="/logs?<?= e(http_build_query(array_filter(['periodo' => $periodo->tipo === 'personalizado' ? '' : $periodo->tipo, 'dominio' => $e['dominio'], 'resultado' => 'negado', 'ip' => $ip]))) ?>">Ver máquinas</a>
                            <?php if ($podeEditar && $e['situacao'] === 'pendente' && !$ehIp): ?>
                                <a class="link" href="/liberados/novo?<?= e(http_build_query(['dominio' => $e['dominio'], 'sub' => '0'])) ?>">Liberar só este</a>
                                <a class="link" href="/negados/ignorar?<?= e(http_build_query(['dominio' => $e['dominio'], 'voltar' => $aqui])) ?>">Ignorar</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </details>
<?php endforeach; ?>
<?php if (!$grupos): ?>
    <section class="painel"><p class="vazio"><?= $mostrar === 'pendentes' ? 'Nenhuma tentativa bloqueada que precise de atenção neste período.' : 'Nada para mostrar com esses filtros.' ?></p></section>
<?php endif; ?>
