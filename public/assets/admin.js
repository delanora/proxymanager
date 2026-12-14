// Comportamentos do painel (sem dependências). A validação real é sempre feita no servidor.
(function () {
    'use strict';

    // Tema: Claro, Escuro ou Sistema. A escolha vai para o cookie pm_tema, que o servidor lê para já
    // entregar a página no tema certo (sem piscar). "Sistema" remove o cookie e segue o aparelho.
    var raiz = document.documentElement;
    document.querySelectorAll('[data-tema-opcao]').forEach(function (botao) {
        botao.addEventListener('click', function () {
            var tema = botao.getAttribute('data-tema-opcao');
            if (tema === 'sistema') {
                document.cookie = 'pm_tema=; Path=/; Max-Age=0; SameSite=Strict';
                raiz.removeAttribute('data-tema');
            } else {
                document.cookie = 'pm_tema=' + tema + '; Path=/; Max-Age=31536000; SameSite=Strict';
                raiz.setAttribute('data-tema', tema);
            }
            document.querySelectorAll('[data-tema-opcao]').forEach(function (b) {
                b.setAttribute('aria-pressed', b === botao ? 'true' : 'false');
            });
        });
    });

    // Selects marcados com data-enviar-ao-mudar enviam o próprio formulário (ex.: itens por página)
    document.querySelectorAll('[data-enviar-ao-mudar]').forEach(function (sel) {
        sel.addEventListener('change', function () { if (sel.form) sel.form.submit(); });
    });
})();
