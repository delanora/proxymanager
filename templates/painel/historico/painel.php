<?php
/** @var App\Logs\Periodo $periodo */
/** @var array{periodo: string, de: string, ate: string, pessoa: string, tipo: string} $f */
/** @var list<string> $pessoas */
/** @var list<array<string, mixed>> $registros */
/** @var int $total */
/** @var int $pagina */
/** @var int $paginas */
use App\Painel\Auditoria;

$url = static fn (array $extra = []): string => '/historico?' . http_build_query(array_filter($extra + $f + ['aba' => 'painel'], static fn ($v): bool => $v !== '' && $v !== null));
$nomesListas = App\Controllers\AplicarController::NOMES;
$situacoes = ['ok' => 'aplicada', 'erro' => 'recusada', 'pendente' => 'em andamento'];
$motivos = ['senha' => 'senha errada', 'inativo' => 'usuário desativado', 'inexistente' => 'e-mail não cadastrado'];
$chaves = ['perfil' => 'perfil', 'de' => 'de', 'para' => 'para', 'nome' => 'nome', 'modo' => 'modo', 'mac' => 'MAC', 'aplicacao' => 'aplicação',
    'status' => 'situação', 'entram' => 'entram', 'saem' => 'saem', 'apelido' => 'nome', 'motivo' => 'motivo', 'regra' => 'regra'];
$detalhe = static function (array $r) use ($motivos, $chaves, $situacoes): string {
    $d = json_decode((string) ($r['detalhes'] ?? ''), true);
    if (!is_array($d) || $d === []) {
        return '';
    }
    $partes = [];
    foreach ($d as $k => $v) {
        if ($k === 'origem' || $k === 'usuario_id') {
            continue;
        }
        if ($k === 'motivo' && is_string($v) && isset($motivos[$v])) {
            $v = $motivos[$v];
        }
        if ($k === 'status' && is_string($v) && isset($situacoes[$v])) {
            $v = $situacoes[$v];
        }
        $partes[] = ($chaves[$k] ?? $k) . ': ' . (is_scalar($v) || $v === null ? (string) ($v ?? '—') : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    return implode(' · ', $partes);
};
?>
<h1>Auditoria</h1>
<nav class="abas" aria-label="Tipo de registro">
    <a href="/historico">Listas do proxy</a>
    <a class="ativa" href="/historico?aba=painel" aria-current="page">Ações no painel</a>
</nav>

<form method="get" action="/historico" class="filtros filtros-grade">
    <input type="hidden" name="aba" value="painel">
    <div class="filtros-campos">
        <label>Período
            <select name="periodo">
                <?php foreach (App\Logs\Periodo::OPCOES as $k => $rot): ?>
                    <option value="<?= e($k) ?>"<?= $f['periodo'] === $k ? ' selected' : '' ?>><?= e($rot) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>De <input type="date" name="de" value="<?= e($f['de'] !== '' ? $f['de'] : $periodo->de) ?>"></label>
        <label>Até <input type="date" name="ate" value="<?= e($f['ate'] !== '' ? $f['ate'] : $periodo->ate) ?>"></label>
        <label>Pessoa
            <select name="pessoa">
                <option value="">Todas</option>
                <?php foreach ($pessoas as $p): ?><option value="<?= e($p) ?>"<?= $f['pessoa'] === $p ? ' selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Tipo
            <select name="tipo">
                <option value="">Todos</option>
                <?php foreach (Auditoria::GRUPOS as $k => [$rot]): ?><option value="<?= e($k) ?>"<?= $f['tipo'] === $k ? ' selected' : '' ?>><?= e($rot) ?></option><?php endforeach; ?>
            </select>
        </label>
    </div>
    <div class="botoes"><button type="submit" class="botao"><?= icone('busca') ?><span>Filtrar</span></button></div>
</form>

<p class="suave resumo-lista"><?= e($periodo->descricao()) ?> · <?= e(numero($total)) ?> registro(s). A pessoa de uma tentativa recusada é o e-mail digitado, que pode nem existir no painel.</p>

<section class="painel">
    <div class="tabela-interna">
        <table>
            <thead><tr><th>Quando</th><th>Pessoa</th><th>Ação</th><th>Alvo</th><th>Detalhes</th></tr></thead>
            <tbody>
            <?php foreach ($registros as $r):
                $alerta = in_array($r['acao'], Auditoria::ALERTAS, true);
                $det = json_decode((string) ($r['detalhes'] ?? ''), true) ?: [];
                $console = ($det['origem'] ?? '') === 'console';
                $alvo = (string) ($r['alvo'] ?? '');
                if (in_array($r['acao'], ['lista_aplicada', 'versao_restaurada'], true)) {
                    $alvo = $nomesListas[$alvo] ?? $alvo;
                }
            ?>
                <tr>
                    <td class="mono"><?= e(date('d/m/Y H:i:s', strtotime((string) $r['criado_em']))) ?></td>
                    <td>
                        <?= $console ? '<span class="suave">Console do servidor</span>' : e((string) ($r['pessoa'] ?? '—')) ?>
                        <?php if (!empty($r['ip'])): ?><br><span class="mono suave">IP <?= e((string) $r['ip']) ?></span><?php endif; ?>
                    </td>
                    <td><?= $alerta ? '<span class="pill pill-erro">' . e(Auditoria::ROTULOS[$r['acao']] ?? $r['acao']) . '</span>' : e(Auditoria::ROTULOS[$r['acao']] ?? (string) $r['acao']) ?></td>
                    <td class="mono quebra"><?= e($alvo) ?></td>
                    <td class="quebra suave"><?= e($detalhe($r)) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$registros): ?><tr><td colspan="5" class="vazio">Nenhum registro no período.</td></tr><?php endif; ?>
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
