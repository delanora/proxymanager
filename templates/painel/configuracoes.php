<?php
/** @var array<string, mixed> $usuario */
/** @var bool $podeEditar */
$itens = [
    ['/conta/senha', 'senha', 'Trocar minha senha', 'Defina uma nova senha para o seu acesso ao painel.'],
];
if ($podeEditar) {
    $itens[] = ['/usuarios', 'usuarios', 'Usuários', 'Cadastre quem acessa o painel, defina o perfil, redefina senhas e desbloqueie acessos.'];
}
$itens[] = ['/redes', 'redes', 'Redes autorizadas', 'Redes e máquinas que podem usar o proxy.'];
$itens[] = ['/historico', 'auditoria', 'Auditoria', 'Cada mudança feita no painel e cada aplicação no proxy, com quem fez e quando.'];
?>
<h1>Configurações</h1>
<p class="suave resumo-lista">Conectado como <strong><?= e((string) $usuario['nome']) ?></strong> (<?= e((string) $usuario['email']) ?>) · <?= $podeEditar ? 'Administrador' : 'Só consulta' ?></p>

<div class="cartoes-config">
    <?php foreach ($itens as [$href, $ic, $nome, $desc]): ?>
        <a class="painel cartao-config" href="<?= e($href) ?>">
            <span class="cartao-config-icone"><?= icone($ic) ?></span>
            <span class="cartao-config-texto">
                <strong><?= e($nome) ?></strong>
                <span class="suave"><?= e($desc) ?></span>
            </span>
            <span class="cartao-config-seta"><?= icone('proxima', 18) ?></span>
        </a>
    <?php endforeach; ?>
</div>
