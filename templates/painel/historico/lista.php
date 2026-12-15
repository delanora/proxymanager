<?php
/** @var string $lista */
/** @var array<string, string> $nomes */
/** @var list<array<string, mixed>> $aplicacoes */
/** @var list<array<string, mixed>> $alteracoes */
$pill = ['ok' => ['pill-ok', 'Aplicada'], 'erro' => ['pill-erro', 'Recusada'], 'pendente' => ['pill-aviso', 'Em andamento']];
$acoes = [
    'incluido' => 'Incluído', 'editado' => 'Editado', 'desativado' => 'Desativado', 'reativado' => 'Reativado',
    'importado' => 'Importado do arquivo',
    'ignorado' => 'Marcado como ruído', 'deixou_de_ignorar' => 'Deixou de ser ruído',
];
?>
<h1>Auditoria</h1>
<nav class="abas" aria-label="Tipo de registro">
    <a class="ativa" href="/historico" aria-current="page">Listas do proxy</a>
    <a href="/historico?aba=painel">Ações no painel</a>
</nav>
<form method="get" action="/historico" class="filtros">
    <label>Lista
        <select name="lista" data-enviar-ao-mudar>
            <option value="">Todas</option>
            <?php foreach ($nomes as $k => $n): ?><option value="<?= e($k) ?>"<?= $lista === $k ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?>
        </select>
    </label>
    <noscript><button type="submit" class="botao-secundario">Filtrar</button></noscript>
</form>

<section class="painel bloco-grupo">
    <h2 class="painel-cabecalho">Aplicações no proxy</h2>
    <div class="tabela-interna">
        <table>
            <thead><tr><th>Quando</th><th>Lista</th><th>Situação</th><th class="num">Entram</th><th class="num">Saem</th><th>Por</th><th>Motivo</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($aplicacoes as $a): [$cls, $rot] = $pill[$a['status']] ?? ['', $a['status']]; ?>
                <tr>
                    <td class="mono"><?= e(date('d/m/Y H:i', strtotime((string) $a['criado_em']))) ?></td>
                    <td><?= e($nomes[$a['lista']] ?? $a['lista']) ?></td>
                    <td><span class="pill <?= e($cls) ?>"><?= e($rot) ?></span></td>
                    <td class="num"><?= e((string) count(json_decode((string) $a['adicionados'], true) ?: [])) ?></td>
                    <td class="num"><?= e((string) count(json_decode((string) $a['removidos'], true) ?: [])) ?></td>
                    <td><?= e((string) $a['usuario']) ?></td>
                    <td class="quebra"><?= e($a['mensagem'] ?? '') ?></td>
                    <td class="acoes"><a class="link" href="/historico/<?= e((string) $a['id']) ?>">Detalhes</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$aplicacoes): ?><tr><td colspan="8" class="vazio">Nenhuma aplicação ainda.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="painel">
    <h2 class="painel-cabecalho">Edições no painel</h2>
    <div class="tabela-interna">
        <table>
            <thead><tr><th>Quando</th><th>Lista</th><th>Ação</th><th>Entrada</th><th>Por</th><th>Detalhes</th></tr></thead>
            <tbody>
            <?php foreach ($alteracoes as $h): $det = json_decode((string) ($h['detalhes'] ?? ''), true) ?: []; ?>
                <tr>
                    <td class="mono"><?= e(date('d/m/Y H:i', strtotime((string) $h['criado_em']))) ?></td>
                    <td><?= e($nomes[$h['lista']] ?? $h['lista']) ?></td>
                    <td><?= e($acoes[$h['acao']] ?? ucfirst((string) $h['acao'])) ?></td>
                    <td class="mono"><?= e($h['valor']) ?></td>
                    <td><?= e((string) $h['usuario']) ?></td>
                    <td class="quebra suave"><?php
                        $partes = [];
                        if (isset($det['antes'])) { $partes[] = 'antes: ' . $det['antes']; }
                        if (isset($det['grupo_antes'])) { $partes[] = 'grupo anterior: ' . $det['grupo_antes']; }
                        foreach (['desativados' => 'desativados por cobertura', 'desativadas' => 'desativadas', 'cobertas' => 'já cobertos (entraram desativados)', 'invalidas' => 'inválidos (ignorados)', 'absorvidas' => 'regras de ruído absorvidas'] as $k => $rot) {
                            if (!empty($det[$k])) { $partes[] = $rot . ': ' . implode(', ', (array) $det[$k]); }
                        }
                        echo e(implode(' · ', $partes));
                    ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$alteracoes): ?><tr><td colspan="6" class="vazio">Nenhuma edição registrada.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
