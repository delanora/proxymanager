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

    // Gráfico do início: o SVG estica com a largura; mantém o texto dos eixos no tamanho do resto da página
    document.querySelectorAll('svg.grafico-horas').forEach(function (svg) {
        var largura = svg.viewBox && svg.viewBox.baseVal ? svg.viewBox.baseVal.width : 0;
        if (!largura) return;
        var ajustar = function () {
            var escala = svg.getBoundingClientRect().width / largura;
            if (escala > 0) svg.style.setProperty('--escala-grafico', String(Math.max(escala, 1)));
        };
        ajustar();
        if (window.ResizeObserver) new ResizeObserver(ajustar).observe(svg);
        else window.addEventListener('resize', ajustar);
    });

    // Máscara de MAC: só hexadecimais, em minúsculas, com ":" a cada 2 dígitos (aceita colar com "-", "." ou espaços).
    // Mantém o cursor no mesmo dígito ao editar no meio. O servidor valida de novo.
    document.querySelectorAll('[data-mascara-mac]').forEach(function (campo) {
        var formatar = function () {
            var antes = campo.value;
            var pos = campo.selectionStart === null ? antes.length : campo.selectionStart;
            var digitosAntes = antes.slice(0, pos).replace(/[^0-9a-f]/gi, '').length;
            var hex = antes.replace(/[^0-9a-f]/gi, '').toLowerCase().slice(0, 12);
            var novo = (hex.match(/.{1,2}/g) || []).join(':');
            if (novo === antes) return;
            campo.value = novo;
            var p = digitosAntes + Math.max(0, Math.ceil(digitosAntes / 2) - 1);
            if (digitosAntes > 0 && digitosAntes % 2 === 0 && digitosAntes < hex.length) p++;
            if (document.activeElement === campo) campo.setSelectionRange(p, p);
        };
        campo.addEventListener('input', formatar);
        formatar();
    });

    // Botões com data-confirmar pedem confirmação antes de enviar o formulário
    document.querySelectorAll('[data-confirmar]').forEach(function (botao) {
        botao.addEventListener('click', function (ev) {
            if (!window.confirm(botao.getAttribute('data-confirmar'))) ev.preventDefault();
        });
    });

    // data-copiar="id": copia o valor do campo indicado
    document.querySelectorAll('[data-copiar]').forEach(function (botao) {
        botao.addEventListener('click', function () {
            var campo = document.getElementById(botao.getAttribute('data-copiar'));
            if (!campo) return;
            campo.select();
            var ok = function () { botao.textContent = 'Copiada'; };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(campo.value).then(ok);
            } else if (document.execCommand('copy')) {
                ok();
            }
        });
    });
})();

// Logs ao vivo: busca as últimas requisições a cada 5 s e monta a tabela só com textContent (sem HTML vindo do servidor)
(function () {
    'use strict';
    var painel = document.querySelector('[data-ao-vivo]');
    if (!painel) return;
    var corpo = painel.querySelector('[data-ao-vivo-linhas]');
    var status = painel.querySelector('[data-ao-vivo-status]');
    var url = painel.getAttribute('data-ao-vivo');

    function celula(tr, texto, classe) {
        var td = document.createElement('td');
        if (classe) td.className = classe;
        td.textContent = texto;
        tr.appendChild(td);
        return td;
    }

    function atualizar() {
        if (document.hidden) return;
        fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) {
                if (r.status === 401) { window.location.href = '/login'; throw new Error('sessão'); }
                return r.json();
            })
            .then(function (dados) {
                corpo.textContent = '';
                if (!dados.linhas.length) {
                    var tr = document.createElement('tr');
                    var td = celula(tr, 'Nenhuma requisição recente com esses filtros.', 'vazio');
                    td.colSpan = 5;
                    corpo.appendChild(tr);
                }
                dados.linhas.forEach(function (l) {
                    var tr = document.createElement('tr');
                    celula(tr, l.hora, 'mono');
                    celula(tr, l.ip + (l.apelido ? ' · ' + l.apelido : ''), 'mono');
                    celula(tr, l.dominio, 'quebra');
                    var td = document.createElement('td');
                    var pill = document.createElement('span');
                    pill.className = 'pill ' + (l.negado ? 'pill-erro' : 'pill-ok');
                    pill.textContent = l.negado ? 'Negado' : 'Liberado';
                    td.appendChild(pill);
                    tr.appendChild(td);
                    celula(tr, l.bytes, 'num');
                    corpo.appendChild(tr);
                });
                status.textContent = 'Atualizado às ' + dados.atualizado;
            })
            .catch(function () { status.textContent = 'Sem conexão com o painel; tentando de novo…'; });
    }

    atualizar();
    setInterval(atualizar, 5000);
})();

// Painel de filtros (details/summary): fecha ao clicar fora ou com Esc; "De/Até" só no período Personalizado.
(function () {
    document.querySelectorAll('[data-popover]').forEach(function (d) {
        document.addEventListener('click', function (ev) {
            if (d.open && !d.contains(ev.target)) d.open = false;
        });
        d.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && d.open) { d.open = false; d.querySelector('summary').focus(); }
        });
    });
    document.querySelectorAll('[data-periodo]').forEach(function (sel) {
        var datas = sel.form.querySelectorAll('[data-so-personalizado]');
        var atualizar = function () {
            datas.forEach(function (el) { el.hidden = sel.value !== 'personalizado'; });
        };
        sel.addEventListener('change', atualizar);
        atualizar();
    });
})();
