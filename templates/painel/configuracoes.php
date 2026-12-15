<?php
/** @var array<string, mixed> $usuario */
/** @var bool $ehAdmin */
/** @var bool $podeVerAuditoria */
use App\Painel\UsuarioRepository;
$itens = [
    ['/conta/senha', 'senha', 'Trocar minha senha', 'Defina uma nova senha de acesso.'],
];
if ($ehAdmin) {
    $itens[] = ['/usuarios', 'usuarios', 'Usuários', 'Quem acessa o painel, perfis e senhas.'];
}
$itens[] = ['/redes', 'redes', 'Redes autorizadas', 'Redes que podem usar o proxy.'];
if ($podeVerAuditoria) {
    $itens[] = ['/historico', 'auditoria', 'Auditoria', 'Quem fez o quê, e quando.'];
}
?>
<h1>Configurações</h1>
<p class="suave resumo-lista">Conectado como <strong><?= e((string) $usuario['nome']) ?></strong> (<?= e((string) $usuario['email']) ?>) · <?= e(UsuarioRepository::ROTULOS[$usuario['perfil']] ?? (string) $usuario['perfil']) ?></p>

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
