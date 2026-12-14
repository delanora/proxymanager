<?php
/** @var string $ip */
/** @var bool $negados */
/** @var list<array<string, mixed>> $seletor */
?>
<div class="titulo-acoes">
    <h1>Ao vivo</h1>
    <a class="botao-fantasma" href="/logs<?= $ip !== '' ? '?ip=' . e(urlencode($ip)) : '' ?>">Voltar aos logs</a>
</div>

<form method="get" action="/logs/ao-vivo" class="filtros" data-ao-vivo-filtros>
    <label>Máquina
        <select name="ip" data-enviar-ao-mudar>
            <option value="">Todas</option>
            <?php foreach ($seletor as $m): ?>
                <option value="<?= e($m['ip']) ?>"<?= $ip === $m['ip'] ? ' selected' : '' ?>><?= e($m['ip']) ?><?= $m['apelido'] ? ' · ' . e($m['apelido']) : '' ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label class="checkbox"><input type="checkbox" name="negados" value="1"<?= $negados ? ' checked' : '' ?> data-enviar-ao-mudar> Só negados</label>
    <noscript><button type="submit" class="botao-secundario">Filtrar</button></noscript>
</form>

<section class="painel" data-ao-vivo="/logs/ao-vivo.json?<?= e(http_build_query(array_filter(['ip' => $ip, 'negados' => $negados ? '1' : '']))) ?>">
    <div class="painel-cabecalho cabecalho-com-acao">
        <h2>Últimas requisições</h2>
        <span class="suave" data-ao-vivo-status>Atualiza a cada 5 segundos</span>
    </div>
    <div class="tabela-interna">
        <table>
            <thead><tr><th>Horário</th><th>Máquina</th><th>Domínio</th><th>Resultado</th><th class="num">Tráfego</th></tr></thead>
            <tbody data-ao-vivo-linhas>
                <tr><td colspan="5" class="vazio">Carregando…</td></tr>
            </tbody>
        </table>
    </div>
    <noscript><p class="vazio">Esta tela precisa de JavaScript. Use a tela de logs.</p></noscript>
</section>
