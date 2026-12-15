<?php
/** @var string $content */
/** @var array<string, mixed>|null $usuario */
/** @var string $csrf */
/** @var list<array{tipo: string, msg: string}> $flash */
/** @var string $menu */
// Itens entram no menu conforme as fases são entregues (ver roadmap.md)
$itens = [
    'inicio'    => ['/', 'Início'],
    'liberados' => ['/liberados', 'Sites liberados'],
    'redes'     => ['/redes', 'Redes autorizadas'],
    'hosts'     => ['/hosts', 'Hosts'],
    'negados'   => ['/negados', 'Negados'],
    'logs'      => ['/logs', 'Logs'],
    'historico' => ['/historico', 'Histórico'],
];
if (!empty($podeEditar)) {
    $itens['usuarios'] = ['/usuarios', 'Usuários'];
}
$tema = tema_painel();
$assets = dirname(__DIR__, 2) . '/public/assets'; // ?v= muda a cada deploy que altera o arquivo
$iconeFlash = ['ok' => 'ok', 'erro' => 'alerta', 'aviso' => 'alerta', 'senha' => 'senha'];
?>
<!doctype html>
<html lang="pt-BR"<?= $tema ? ' data-tema="' . e($tema) . '"' : '' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="<?= $tema === 'claro' ? 'light' : ($tema === 'escuro' ? 'dark' : 'light dark') ?>">
    <title><?= isset($titulo) ? e($titulo) . ' | ' : '' ?><?= e($nomeProxy ?? 'Proxy') ?> | Embracore</title>
    <link rel="icon" type="image/png" href="/assets/favicon.png">
    <link rel="stylesheet" href="/assets/admin.css?v=<?= e((string) @filemtime($assets . '/admin.css')) ?>">
    <script src="/assets/admin.js?v=<?= e((string) @filemtime($assets . '/admin.js')) ?>" defer></script>
</head>
<body class="<?= $usuario ? 'com-menu' : 'sem-menu' ?>">
<?php if ($usuario): ?>
    <aside class="lateral-menu">
        <a class="marca" href="/">
            <img src="/assets/logo.png" alt="" width="28" height="28">
            <span><?= e($nomeProxy ?? 'Proxy') ?></span>
        </a>
        <nav class="menu" aria-label="Menu principal">
            <?php foreach ($itens as $chave => [$href, $rotulo]): ?>
                <a href="<?= e($href) ?>"<?= $menu === $chave ? ' class="ativo" aria-current="page"' : '' ?>>
                    <?= icone($chave) ?><span><?= e($rotulo) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="menu-rodape">
            <div class="seletor-tema" role="group" aria-label="Tema do painel">
                <button type="button" data-tema-opcao="claro" title="Tema claro" aria-pressed="<?= $tema === 'claro' ? 'true' : 'false' ?>"><?= icone('sol', 16) ?><span class="sr">Claro</span></button>
                <button type="button" data-tema-opcao="escuro" title="Tema escuro" aria-pressed="<?= $tema === 'escuro' ? 'true' : 'false' ?>"><?= icone('lua', 16) ?><span class="sr">Escuro</span></button>
                <button type="button" data-tema-opcao="sistema" title="Seguir o sistema" aria-pressed="<?= $tema === null ? 'true' : 'false' ?>"><?= icone('sistema', 16) ?><span class="sr">Sistema</span></button>
            </div>
            <a class="conta-link" href="/conta/senha" title="Trocar senha">
                <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $usuario['nome'], 0, 1))) ?></span>
                <span class="conta-nome"><?= e($usuario['nome']) ?></span>
            </a>
            <form method="post" action="/logout">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <button type="submit" class="menu-sair"><?= icone('sair') ?><span>Sair</span></button>
            </form>
        </div>
    </aside>
<?php endif; ?>
    <main class="conteudo<?= $usuario ? '' : ' conteudo-login' ?>">
        <?php foreach ($flash as $f): ?>
            <div class="aviso aviso-<?= e($f['tipo']) ?>" role="status"><?= icone($iconeFlash[$f['tipo']] ?? 'alerta') ?><span><?= e($f['msg']) ?></span></div>
        <?php endforeach; ?>
        <?= $content ?>
    </main>
</body>
</html>
