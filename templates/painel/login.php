<?php
/** @var string $csrf */
/** @var string $email */
?>
<section class="caixa-login">
    <img class="logo" src="/assets/logo.png" alt="" width="48" height="48">
    <h1>Bem-vindo de volta</h1>
    <p class="subtitulo">Entre para gerenciar o proxy.</p>
    <?php if (!empty($erro)): ?>
        <div class="aviso aviso-erro" role="alert"><?= icone('alerta') ?><span><?= e($erro) ?></span></div>
    <?php endif; ?>
    <form method="post" action="/login">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <label for="email">Usuário ou e-mail</label>
        <input id="email" name="email" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="190" value="<?= e($email) ?>" required autofocus>
        <label for="senha">Senha</label>
        <input id="senha" name="senha" type="password" autocomplete="current-password" required>
        <button type="submit" class="botao">Entrar</button>
    </form>
</section>
