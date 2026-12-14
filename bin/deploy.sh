#!/usr/bin/env bash
# Deploy da branch main no servidor de produção.
# Uso (como root no vhm-proxy): /var/www/proxymanager/bin/deploy.sh
#
# 1. Recusa se houver alteração local não commitada (produção não se edita à mão)
# 2. Atualiza para origin/main somente se for fast-forward
# 3. Instala dependências sem pacotes de desenvolvimento
# 4. Valida a sintaxe de todo o PHP, roda os testes e aplica migrations pendentes
#    (o banco pertence ao usuário proxymanager: migrations rodam como ele)
# 5. Valida Apache/PHP-FPM, recarrega (limpa o opcache) e confere o /health

set -euo pipefail

APP_DIR=/var/www/proxymanager
APP_USER=proxymanager
BRANCH=main
HEALTH_URL=http://127.0.0.1/health

cd "$APP_DIR"

if [[ -n "$(git status --porcelain)" ]]; then
    echo "ERRO: há alterações locais em $APP_DIR. Produção não deve ser editada diretamente." >&2
    git status --short >&2
    exit 1
fi

if [[ "${1:-}" == "--pos-atualizacao" ]]; then
    # Reexecução após o git trazer uma versão nova deste script
    before="$2"
else
    before=$(git rev-parse --short HEAD)
    git fetch --quiet origin "$BRANCH"
    git merge --ff-only --quiet "origin/$BRANCH"

    # O bash lê o script aos poucos: se ele mudou no merge, reexecuta a versão nova
    if ! git diff --quiet "$before" HEAD -- bin/deploy.sh; then
        exec "$APP_DIR/bin/deploy.sh" --pos-atualizacao "$before"
    fi
fi
after=$(git rev-parse --short HEAD)

COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-interaction --no-progress --quiet --optimize-autoloader

echo "Validando sintaxe PHP..."
find src bootstrap config public templates bin tests -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null

echo "Rodando testes..."
php tests/run.php

echo "Aplicando migrations..."
runuser -u "$APP_USER" -- php bin/console.php migrate

apache2ctl configtest 2>/dev/null
php-fpm8.4 -t 2>/dev/null

systemctl reload php8.4-fpm
systemctl reload apache2

code=$(curl -s -o /dev/null -w '%{http_code}' "$HEALTH_URL" || true)
if [[ "$code" != "200" ]]; then
    echo "ATENÇÃO: /health respondeu $code após o deploy ($before -> $after)." >&2
    echo "Para voltar: git -C $APP_DIR reset --hard $before && $0" >&2
    exit 1
fi

echo "Deploy concluído: $before -> $after (/health 200)"
