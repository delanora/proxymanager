<?php
/** @var bool $squid */
?>
<section class="caixa-login">
    <img class="logo" src="/assets/logo.png" alt="" width="48" height="48">
    <h1>Painel do proxy</h1>
    <p class="subtitulo">Em construção. O gerenciamento dos sites e os logs chegam nas próximas fases.</p>
    <?php if ($squid): ?>
        <div class="aviso aviso-ok" role="status"><?= icone('ok') ?><span>Squid em funcionamento.</span></div>
    <?php else: ?>
        <div class="aviso aviso-erro" role="alert"><?= icone('alerta') ?><span>O Squid não está respondendo.</span></div>
    <?php endif; ?>
</section>
