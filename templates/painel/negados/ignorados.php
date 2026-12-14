<?php
/** @var list<array<string, mixed>> $ignorados */
/** @var bool $podeEditar */
/** @var string $csrf */
?>
<div class="titulo-acoes">
    <h1>Regras de ruído</h1>
    <a class="botao-fantasma" href="/negados">Voltar aos negados</a>
</div>
<p class="suave resumo-lista">Domínios bloqueados que não aparecem na tela de negados nem nos indicadores. Continuam bloqueados no proxy e registrados no log.</p>
<section class="painel">
    <div class="tabela-interna">
        <table>
            <thead><tr><th>Regra</th><th>Abrangência</th><th>Motivo</th><th>Criada</th><?php if ($podeEditar): ?><th></th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($ignorados as $i): ?>
                <tr>
                    <td class="mono"><?= e(ltrim((string) $i['regra'], '.')) ?></td>
                    <td><?= str_starts_with((string) $i['regra'], '.') ? '<span class="pill pill-info">Com subdomínios</span>' : '<span class="pill">Só este endereço</span>' ?></td>
                    <td class="quebra"><?= e($i['motivo'] ?? '') ?></td>
                    <td class="suave"><?= e(date('d/m/Y', strtotime((string) $i['criado_em']))) ?> · <?= e((string) $i['criado_por']) ?></td>
                    <?php if ($podeEditar): ?>
                        <td class="acoes">
                            <form method="post" action="/negados/ignorados/remover">
                                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                                <input type="hidden" name="regra" value="<?= e($i['regra']) ?>">
                                <button type="submit" class="link">Deixar de ignorar</button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (!$ignorados): ?><tr><td colspan="5" class="vazio">Nenhuma regra de ruído. Use "Ignorar" na tela de negados.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
