<?php
/** @var array<string, string> $f */
/** @var App\Logs\Periodo $periodo */
/** @var array{requisicoes: int, negadas: int, dominios: int, maquinas: int, bytes: int} $resumo */
/** @var list<array<string, mixed>> $dominios */
/** @var list<array<string, mixed>> $maquinas */
/** @var list<array<string, mixed>> $seletor */
/** @var ?string $apelido */
/** @var list<array<string, mixed>> $detalhe */
/** @var int $total */
/** @var int $pagina */
/** @var int $paginas */
/** @var array<string, string> $query */
/** @var int $retencao */
/** @var array<string, mixed>|null $importacao */
/** @var bool $podeEditar */
/** @var string $csrf */
$url = static fn (array $extra = []): string => '/logs?' . http_build_query(array_filter($extra + $query, static fn ($v): bool => $v !== '' && $v !== null));
$pct = $resumo['requisicoes'] > 0 ? (int) round($resumo['negadas'] * 100 / $resumo['requisicoes']) : 0;
$aqui = $url(['pagina' => $pagina > 1 ? (string) $pagina : '']);
$ipNoSeletor = $f['ip'] === '' || in_array($f['ip'], array_column($seletor, 'ip'), true);
$personalizado = $f['periodo'] === 'personalizado';
$ativos = (int) ($f['periodo'] !== 'hoje') + (int) ($f['ip'] !== '') + (int) ($f['resultado'] !== '') + (int) ($f['dominio'] !== '');
?>
<div class="titulo-acoes">
    <h1>Logs<?php if ($f['ip'] !== ''): ?> <span class="suave">· <?= e($f['ip']) ?><?= $apelido ? ' (' . e($apelido) . ')' : '' ?></span><?php endif; ?></h1>
    <div class="botoes-titulo">
        <details class="filtro-popover" data-popover>
            <summary class="botao-secundario"><?= icone('filtro', 16) ?><span>Filtros</span><?php if ($ativos > 0): ?><span class="contador-filtros" aria-label="<?= e((string) $ativos) ?> filtro(s) ativo(s)"><?= e((string) $ativos) ?></span><?php endif; ?></summary>
            <form method="get" action="/logs" class="painel-filtros" aria-label="Filtros dos logs">
                <div class="painel-filtros-campos">
                    <label class="largo">Período
                        <select name="periodo" data-periodo>
                            <?php foreach (App\Logs\Periodo::OPCOES as $k => $rot): ?>
                                <option value="<?= e($k) ?>"<?= $f['periodo'] === $k ? ' selected' : '' ?>><?= e($rot) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label data-so-personalizado>De <input type="date" name="de" value="<?= e($f['de'] !== '' ? $f['de'] : $periodo->de) ?>"></label>
                    <label data-so-personalizado>Até <input type="date" name="ate" value="<?= e($f['ate'] !== '' ? $f['ate'] : $periodo->ate) ?>"></label>
                    <label class="largo">Máquina
                        <select name="ip">
                            <option value="">Todas</option>
                            <?php foreach ($seletor as $m): ?>
                                <option value="<?= e($m['ip']) ?>"<?= $f['ip'] === $m['ip'] ? ' selected' : '' ?>><?= e($m['ip']) ?><?= $m['apelido'] ? ' · ' . e($m['apelido']) : '' ?></option>
                            <?php endforeach; ?>
                            <?php if (!$ipNoSeletor): ?><option value="<?= e($f['ip']) ?>" selected><?= e($f['ip']) ?> (sem acessos no período)</option><?php endif; ?>
                        </select>
                    </label>
                    <label class="largo">Resultado
                        <select name="resultado">
                            <?php foreach (App\Logs\Consulta::RESULTADOS as $k => $rot): ?>
                                <option value="<?= e($k) ?>"<?= $f['resultado'] === $k ? ' selected' : '' ?>><?= e($rot) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="largo">Domínio
                        <input type="search" name="dominio" value="<?= e($f['dominio']) ?>" placeholder="ex.: google">
                    </label>
                </div>
                <p class="ajuda">O detalhe fica guardado por <?= e((string) $retencao) ?> dias.<?php if ($importacao): ?> Última importação <?= e(ha_quanto(max(0, time() - (int) $importacao['executado_em']))) ?>.<?php endif; ?></p>
                <div class="painel-filtros-botoes">
                    <a class="botao-fantasma" href="/logs">Limpar</a>
                    <button type="submit" class="botao">Aplicar</button>
                </div>
            </form>
        </details>
        <a class="botao-fantasma" href="/logs/ao-vivo<?= $f['ip'] !== '' ? '?ip=' . e(urlencode($f['ip'])) : '' ?>"><?= icone('atividade', 16) ?><span>Ao vivo</span></a>
        <a class="botao-secundario" href="/logs/exportar?<?= e(http_build_query($query)) ?>"><?= icone('download', 16) ?><span>Exportar CSV</span></a>
    </div>
</div>


<?php if ($f['ip'] !== '' && $podeEditar): ?>
    <form method="post" action="/maquinas/apelido" class="painel apelido-maquina">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="ip" value="<?= e($f['ip']) ?>">
        <input type="hidden" name="voltar" value="<?= e($aqui) ?>">
        <label for="apelido">Nome desta máquina <span class="suave">(opcional, ex.: Recepção)</span></label>
        <div class="linha">
            <input id="apelido" name="apelido" maxlength="60" value="<?= e($apelido ?? '') ?>" placeholder="<?= e($f['ip']) ?>">
            <button type="submit" class="botao-secundario">Salvar nome</button>
        </div>
        <p class="ajuda">O nome fica ligado ao IP. Se o IP da máquina mudar (DHCP sem reserva), o nome passa a valer para outra máquina.</p>
    </form>
<?php endif; ?>

<div class="resumo-lista filtros-ativos">
    <span class="suave"><?= e($periodo->descricao()) ?></span>
    <?php
    $chips = [];
    if ($f['ip'] !== '') { $chips[] = ['Máquina: ' . $f['ip'] . ($apelido ? ' (' . $apelido . ')' : ''), ['ip' => '']]; }
    if ($f['resultado'] !== '') { $chips[] = [App\Logs\Consulta::RESULTADOS[$f['resultado']] ?? $f['resultado'], ['resultado' => '']]; }
    if ($f['dominio'] !== '') { $chips[] = ['Domínio: ' . $f['dominio'], ['dominio' => '']]; }
    foreach ($chips as [$rotulo, $tirar]): ?>
        <a class="chip-filtro" href="<?= e($url($tirar + ['pagina' => ''])) ?>" title="Remover este filtro"><span><?= e($rotulo) ?></span><?= icone('fechar', 14) ?></a>
    <?php endforeach; ?>
    <?php if ($ativos > 0): ?><a class="link" href="/logs">Limpar filtros</a><?php endif; ?>
</div>
<div class="indicadores">
    <div class="indicador"><span class="indicador-icone"><?= icone('atividade', 20) ?></span><span class="valor"><?= e(numero($resumo['requisicoes'])) ?></span><span class="rotulo">Requisições</span></div>
    <div class="indicador<?= $pct >= 50 ? ' indicador-alerta' : '' ?>"><span class="indicador-icone"><?= icone('negados', 20) ?></span><span class="valor"><?= e((string) $pct) ?>%</span><span class="rotulo">Negadas (<?= e(numero($resumo['negadas'])) ?>)</span></div>
    <div class="indicador"><span class="indicador-icone"><?= icone('liberados', 20) ?></span><span class="valor"><?= e(numero($resumo['dominios'])) ?></span><span class="rotulo">Domínios diferentes</span></div>
    <?php if ($f['ip'] === ''): ?>
        <div class="indicador"><span class="indicador-icone"><?= icone('sistema', 20) ?></span><span class="valor"><?= e(numero($resumo['maquinas'])) ?></span><span class="rotulo">Máquinas</span></div>
    <?php endif; ?>
    <div class="indicador"><span class="indicador-icone"><?= icone('download', 20) ?></span><span class="valor"><?= e(bytes_legiveis($resumo['bytes'])) ?></span><span class="rotulo">Tráfego</span></div>
</div>

<div class="colunas">
    <section class="painel">
        <h2 class="painel-cabecalho">Domínios <?= $f['ip'] !== '' ? 'que esta máquina tentou acessar' : 'acessados' ?> <span class="suave">· <?= e((string) count($dominios)) ?><?= count($dominios) >= 100 ? '+' : '' ?></span></h2>
        <div class="tabela-interna tabela-rolagem">
            <table>
                <thead><tr><th>Domínio</th><th class="num">Liberadas</th><th class="num">Negadas</th><th>Último</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($dominios as $d): $neg = (int) $d['negadas']; $lib = (int) $d['requisicoes'] - $neg; ?>
                    <tr>
                        <td class="mono quebra"><a class="link-discreto" href="<?= e($url(['dominio' => $d['dominio'], 'pagina' => ''])) ?>"><?= e($d['dominio'] !== '' ? $d['dominio'] : '(sem domínio)') ?></a></td>
                        <td class="num"><?= e(numero($lib)) ?></td>
                        <td class="num"><?= $neg > 0 ? '<span class="texto-erro">' . e(numero($neg)) . '</span>' : '0' ?></td>
                        <td class="mono"><?= e(date('d/m H:i', (int) $d['ultimo'])) ?></td>
                        <td class="acoes"><?php if ($neg > 0 && $lib === 0 && $podeEditar && $d['dominio'] !== ''): ?><a class="link" href="/liberados/novo?dominio=<?= e(urlencode($d['dominio'])) ?>">Liberar</a><?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$dominios): ?><tr><td colspan="5" class="vazio">Nenhum acesso com esses filtros.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php if ($f['ip'] === ''): ?>
        <section class="painel">
            <h2 class="painel-cabecalho">Máquinas <span class="suave">· <?= e((string) count($maquinas)) ?></span></h2>
            <div class="tabela-interna tabela-rolagem">
                <table>
                    <thead><tr><th>Máquina</th><th class="num">Requisições</th><th class="num">Negadas</th><th>Último</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($maquinas as $m): ?>
                        <tr>
                            <td class="mono"><?= e($m['ip']) ?><?= $m['apelido'] ? ' <span class="suave">· ' . e($m['apelido']) . '</span>' : '' ?></td>
                            <td class="num"><?= e(numero((int) $m['requisicoes'])) ?></td>
                            <td class="num"><?= (int) $m['negadas'] > 0 ? '<span class="texto-erro">' . e(numero((int) $m['negadas'])) . '</span>' : '0' ?></td>
                            <td class="mono"><?= e(date('d/m H:i', (int) $m['ultimo'])) ?></td>
                            <td class="acoes"><a class="link" href="<?= e($url(['ip' => $m['ip'], 'pagina' => ''])) ?>">Ver acessos</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$maquinas): ?><tr><td colspan="5" class="vazio">Nenhuma máquina com esses filtros.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>

<section class="painel bloco-detalhe">
    <h2 class="painel-cabecalho">Requisições <span class="suave">· <?= e(numero($total)) ?></span></h2>
    <div class="tabela-interna">
        <table>
            <thead><tr><th>Horário</th><th>Máquina</th><th>Método</th><th>Domínio / endereço</th><th>Resultado</th><th class="num">Tráfego</th></tr></thead>
            <tbody>
            <?php foreach ($detalhe as $l): ?>
                <tr>
                    <td class="mono"><?= e(date('d/m H:i:s', (int) $l['data'])) ?></td>
                    <td class="mono"><?= e($l['ip']) ?><?= $l['apelido'] ? ' <span class="suave">· ' . e($l['apelido']) . '</span>' : '' ?></td>
                    <td class="mono"><?= e($l['metodo']) ?></td>
                    <td class="quebra url-log" title="<?= e($l['url']) ?>"><?= e($l['metodo'] === 'CONNECT' ? $l['dominio'] : $l['url']) ?></td>
                    <td><?= (int) $l['negado'] ? '<span class="pill pill-erro">Negado</span>' : '<span class="pill pill-ok">Liberado</span>' ?></td>
                    <td class="num"><?= e(bytes_legiveis((int) $l['bytes'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$detalhe): ?><tr><td colspan="6" class="vazio">Nenhuma requisição com esses filtros.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php if ($paginas > 1): ?>
    <nav class="paginacao" aria-label="Páginas">
        <span class="paginacao-info">Página <?= e((string) $pagina) ?> de <?= e(numero($paginas)) ?></span>
        <span class="paginacao-links">
            <?php if ($pagina > 1): ?><a class="pag-botao" href="<?= e($url(['pagina' => (string) ($pagina - 1)])) ?>"><?= icone('anterior', 16) ?><span>Anterior</span></a><?php endif; ?>
            <?php if ($pagina < $paginas): ?><a class="pag-botao" href="<?= e($url(['pagina' => (string) ($pagina + 1)])) ?>"><span>Próxima</span><?= icone('proxima', 16) ?></a><?php endif; ?>
        </span>
    </nav>
<?php endif; ?>
