# Proxy Manager

Painel web para gerenciar o proxy Squid do cliente (sites liberados, redes autorizadas) e consultar os logs de acesso.
Acompanhamento em [roadmap.md](roadmap.md). Padrão visual em [docs/design.md](docs/design.md) (o mesmo do portal cativo).

## Stack

- PHP 8.4 puro (Debian 13), sem framework; Composer só para o autoload
- Apache 2 + PHP-FPM (pool `proxymanager`, usuário sem shell, `open_basedir`)
- SQLite em `/var/lib/proxymanager/proxymanager.db`

## Pastas no servidor

| Caminho | Conteúdo |
|---|---|
| `/var/www/proxymanager` | produção (clone do repositório; só `public/` é exposta) |
| `/root/proxymanager-dev` | desenvolvimento (commit e push daqui) |
| `/etc/proxymanager/config.php` | configuração (root:proxymanager, 640), modelo em `config/config.example.php` |
| `/var/lib/proxymanager` | banco e sessões |
| `/var/log/proxymanager` | erros do PHP |
| `/etc/squid` | configuração do Squid, versionada com git local |

## Aplicador (root)

O painel não tem privilégios. Para mudar o Squid ele grava um pedido em `/var/lib/proxymanager/aplicar/`;
o `proxymanager-aplicar.path` (systemd) dispara `/usr/local/sbin/proxymanager-aplicar`, que valida, testa com
`squid -k parse`, troca o arquivo, recarrega, volta a versão anterior se algo falhar e devolve o resultado em
`/var/lib/proxymanager-resultados/`. Esses arquivos **não** são instalados pelo deploy:

```bash
install -m 755 deploy/sbin/proxymanager-aplicar /usr/local/sbin/
install -m 644 deploy/systemd/proxymanager-aplicar.* /etc/systemd/system/
systemctl daemon-reload && systemctl enable --now proxymanager-aplicar.path
```

Logs do aplicador: `journalctl -t proxymanager-aplicar`.

## Importação dos logs

`proxymanager-logs.timer` roda `bin/console.php logs:importar` a cada minuto como `proxymanager`
(lê o `access.log` pelo grupo `proxy`). Também não é instalado pelo deploy:

```bash
install -m 644 deploy/systemd/proxymanager-logs.* /etc/systemd/system/
systemctl daemon-reload && systemctl enable --now proxymanager-logs.timer
```

Acompanhar: `systemctl list-timers proxymanager-logs.timer` e `journalctl -u proxymanager-logs`.

## Emergência (sem o painel)

Edite `/etc/squid/liberados.txt`, rode `squid -k parse` e `squid -k reconfigure`. Depois, no painel, a tela de
aplicar mostra a entrada como "feita fora do painel": inclua-a no painel para não ser removida na próxima aplicação.

## Deploy

```bash
cd /root/proxymanager-dev && git push origin main
/var/www/proxymanager/bin/deploy.sh
```

O deploy recusa alterações locais em produção, só avança por fast-forward, valida a sintaxe, roda os testes,
aplica migrations e confere o `/health`.

## Testes

```bash
php tests/run.php
```
