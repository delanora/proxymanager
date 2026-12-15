<?php
/** @var list<array<string, mixed>> $usuarios */
/** @var int $meuId */
/** @var string $csrf */
use App\Painel\UsuarioRepository;

$rotuloPerfil = UsuarioRepository::ROTULOS;
?>
<div class="titulo-acoes">
    <h1>Usuários</h1>
    <a class="botao" href="/usuarios/novo"><?= icone('mais') ?><span>Novo usuário</span></a>
</div>
<p class="suave resumo-lista"><strong>Administrador</strong> faz tudo. <strong>Gerente</strong> cadastra sites, hosts e ruído e aplica no proxy, sem acesso a auditoria, usuários e redes autorizadas. <strong>Só consulta</strong> vê tudo, sem alterar nada. Sempre sobra pelo menos um administrador ativo.</p>

<section class="painel">
    <div class="tabela-interna">
        <table>
            <thead><tr><th>Nome</th><th>Usuário</th><th>Perfil</th><th>Situação</th><th>Último acesso</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($usuarios as $u): ?>
                <?php
                $id = (int) $u['id'];
                $proprio = $id === $meuId;
                $bloqueado = UsuarioRepository::bloqueado($u);
                ?>
                <tr<?= (int) $u['ativo'] ? '' : ' class="linha-inativa"' ?>>
                    <td><?= e($u['nome']) ?><?= $proprio ? ' <span class="suave">(você)</span>' : '' ?></td>
                    <td class="mono"><?= e($u['email']) ?></td>
                    <td><?= e($rotuloPerfil[$u['perfil']] ?? $u['perfil']) ?></td>
                    <td>
                        <?php if (!(int) $u['ativo']): ?><span class="pill">Desativado</span>
                        <?php else: ?><span class="pill pill-ok">Ativo</span><?php endif; ?>
                        <?php if ($bloqueado): ?><span class="pill pill-erro">Bloqueado</span><?php endif; ?>
                        <?php if ((int) $u['trocar_senha']): ?><span class="pill pill-aviso">Senha provisória</span><?php endif; ?>
                    </td>
                    <td class="suave"><?= $u['ultimo_login_em'] ? e(date('d/m/Y H:i', strtotime((string) $u['ultimo_login_em']))) : 'Nunca' ?></td>
                    <td class="acoes">
                        <a class="link" href="/usuarios/<?= e((string) $id) ?>">Editar</a>
                        <?php if ($bloqueado): ?>
                            <form method="post" action="/usuarios/<?= e((string) $id) ?>/desbloquear">
                                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                                <button type="submit" class="link">Desbloquear</button>
                            </form>
                        <?php endif; ?>
                        <?php if (!$proprio): ?>
                            <form method="post" action="/usuarios/<?= e((string) $id) ?>/senha">
                                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                                <button type="submit" class="link" data-confirmar="Gerar uma senha provisória nova para <?= e($u['email']) ?>? A senha atual deixa de valer.">Redefinir senha</button>
                            </form>
                            <form method="post" action="/usuarios/<?= e((string) $id) ?>/ativo">
                                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                                <input type="hidden" name="ativo" value="<?= (int) $u['ativo'] ? '0' : '1' ?>">
                                <button type="submit" class="link"><?= (int) $u['ativo'] ? 'Desativar' : 'Reativar' ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
