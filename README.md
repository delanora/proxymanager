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
