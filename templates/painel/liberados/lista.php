<?php
/** @var array<string, list<array<string, mixed>>> $porGrupo */
/** @var string $busca */
/** @var bool $inativos */
/** @var int $total */
/** @var array{entram: list<string>, saem: list<string>}|null $pendencias */
/** @var bool $andamento */
/** @var bool $podeEditar */
/** @var string $csrf */
$qtdPend = $pendencias ? count($pendencias['entram']) + count($pendencias['saem']) : 0;
$voltar = '/liberados' . ($busca !== '' || $inativos ? '?' . http_build_query(array_filter(['q' => $busca, 'inativos' => $inativos ? '1' : ''])) : '');
?>
<div class="titulo-acoes">
    <h1>Sites liberados</h1>
    <?php if ($podeEditar): ?>
        <a class="botao" href="/liberados/novo"><?= icone('mais') ?><span>Incluir site</span></a>
    <?php endif; ?>
</div>

<?php if ($pendencias === null): ?>
    <div class="aviso aviso-erro" role="alert"><?= icone('alerta') ?><span>Não foi possível ler a lista em uso pelo proxy.</span></div>
<?php elseif ($qtdPend > 0): ?>
    <div class="aviso aviso-aviso faixa-pendencias" role="status">
        <?= icone('alerta') ?>
        <span><strong><?= e((string) $qtdPend) ?> mudança(s) ainda não aplicada(s)</strong>:
            <?= e((string) count($pendencias['entram'])) ?> entra(m), <?= e((string) count($pendencias['saem'])) ?> sai(em). O proxy segue com a lista anterior até você aplicar.</span>
        <?php if ($podeEditar): ?><a class="botao" href="/aplicar/liberados">Revisar e aplicar</a><?php endif; ?>
    </div>
<?php endif; ?>
<?php if ($andamento): ?>
    <div class="aviso aviso-aviso" role="status"><?= icone('relogio') ?><span>Há uma aplicação em andamento.</span></div>
<?php endif; ?>

<form method="get" action="/liberados" class="filtros">
    <label class="filtros-busca">Buscar
        <span class="campo-com-icone"><?= icone('busca', 16) ?><input type="search" name="q" value="<?= e($busca) ?>" placeholder="Domínio, grupo ou observação"></span>
    </label>
    <label class="checkbox"><input type="checkbox" name="inativos" value="1"<?= $inativos ? ' checked' : '' ?>> Mostrar desativados</label>
    <div class="filtros-acoes">
        <button type="submit" class="botao-secundario">Filtrar</button>
        <?php if ($busca !== '' || $inativos): ?><a class="botao-fantasma" href="/liberados">Limpar</a><?php endif; ?>
    </div>
</form>

<p class="suave resumo-lista"><?= e((string) $total) ?> regra(s) ativa(s) no painel.</p>

<?php foreach ($porGrupo as $grupo => $itens): ?>
    <details class="painel bloco-grupo grupo-recolhivel"<?= $busca !== '' ? ' open' : '' ?>>
        <summary class="painel-cabecalho">
            <span><?= e($grupo) ?> <span class="suave">· <?= e((string) count($itens)) ?></span></span>
            <span class="alternar-grupo" aria-hidden="true"><span class="icone-expandir"><?= icone('mais', 16) ?></span><span class="icone-recolher"><?= icone('menos', 16) ?></span></span>
        </summary>
        <div class="tabela-interna">
            <table>
                <thead><tr><th>Domínio</th><th>Abrangência</th><th>Observação</th><th>Atualizado</th><?php if ($podeEditar): ?><th></th><?php endif; ?></tr></thead>
                <tbody>
                <?php foreach ($itens as $d): $sub = str_starts_with((string) $d['regra'], '.'); ?>
                    <tr<?= (int) $d['ativo'] ? '' : ' class="linha-inativa"' ?>>
                        <td class="mono"><?= e(ltrim((string) $d['regra'], '.')) ?><?php if (!(int) $d['ativo']): ?> <span class="pill">Desativado</span><?php endif; ?></td>
                        <td><?= $sub ? '<span class="pill pill-info">Com subdomínios</span>' : '<span class="pill">Só este endereço</span>' ?></td>
                        <td class="quebra"><?= e($d['observacao'] ?? '') ?></td>
                        <td class="suave"><?= e(date('d/m/Y', strtotime((string) $d['atualizado_em']))) ?> · <?= e((string) $d['atualizado_por']) ?></td>
                        <?php if ($podeEditar): ?>
                            <td class="acoes">
                                <a class="link" href="/liberados/<?= e((string) $d['id']) ?>">Editar</a>
                                <form method="post" action="/liberados/<?= e((string) $d['id']) ?>/ativo">
                                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="voltar" value="<?= e($voltar) ?>">
                                    <input type="hidden" name="ativo" value="<?= (int) $d['ativo'] ? '0' : '1' ?>">
                                    <button type="submit" class="link"><?= (int) $d['ativo'] ? 'Desativar' : 'Reativar' ?></button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </details>
<?php endforeach; ?>
<?php if (!$porGrupo): ?>
    <section class="painel"><p class="vazio"><?= $busca !== '' ? 'Nenhum domínio encontrado para essa busca.' : 'Nenhum domínio cadastrado.' ?></p></section>
<?php endif; ?>
