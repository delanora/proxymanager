# Restauração

Como recuperar o proxy a partir do backup da VM e como testar essa restauração.

## O que o backup precisa conter

Tudo está na própria VM. O código também está no GitHub (`delanora/proxymanager`), mas os dados não.

| Item | Onde | Se perder |
|---|---|---|
| Listas em uso e histórico | `/etc/squid` (com `.git`), inclusive `hosts-liberados.txt` e `.conf` | o proxy perde as regras |
| Banco do painel | `/var/lib/proxymanager/proxymanager.db` (e `-wal`, `-shm`) | perde usuários, grupos, auditoria e logs importados |
| Configuração do painel | `/etc/proxymanager/config.php` | refazer a partir de `config/config.example.php` |
| Logs brutos | `/var/log/squid` | perde o histórico de acessos ainda não importado |
| Serviços | `/usr/local/sbin/proxymanager-aplicar`, `/etc/systemd/system/proxymanager-*`, `/etc/apache2/sites-available/proxymanager.conf`, `/etc/php/8.4/fpm/pool.d/proxymanager.conf`, `/etc/nftables.conf` | reinstalar a partir de `deploy/` no repositório |

O backup da VM é feito no host **[confirmar: ferramenta, frequência e retenção]**.

## Teste de restauração (roteiro)

Fazer numa cópia isolada, sem ligar a rede do cliente, para não haver dois proxies com o mesmo IP.

1. Restaurar o backup mais recente como uma VM nova, **com a placa de rede desconectada** ou numa rede isolada.
2. Entrar pelo console do hypervisor e conferir:
   ```bash
   systemctl is-active squid apache2 php8.4-fpm proxymanager-aplicar.path proxymanager-logs.timer
   squid -k parse
   cd /etc/squid && git log --oneline | head -3
   curl -s http://127.0.0.1/health
   runuser -u proxymanager -- php /var/www/proxymanager/bin/console.php usuario:listar
   ```
3. Conferir que o último commit de `/etc/squid` e a contagem de sites batem com o painel em produção na data do backup.
4. Conferir a integridade do banco:
   ```bash
   runuser -u proxymanager -- php -r '$p=new PDO("sqlite:/var/lib/proxymanager/proxymanager.db"); echo $p->query("PRAGMA integrity_check")->fetchColumn(), "\n";'
   ```
   O esperado é `ok`.
5. Anotar a data do teste, o backup usado, o tempo até o proxy responder e qualquer passo manual que foi preciso.
6. Desligar e apagar a cópia.

## Restaurar de verdade

1. Desligar a VM com problema (para não haver conflito de IP).
2. Restaurar o backup e ligar.
3. Rodar as verificações do passo 2 acima.
4. Conferir se houve liberações depois do backup: elas não estão na cópia. O histórico do painel e o git de `/etc/squid` em produção mostram o que foi feito até a data do backup.
5. Testar a navegação a partir de uma máquina do cliente.

## Reinstalar do zero (sem backup)

Último recurso. O código vem do GitHub; as regras, só do que se tiver guardado.

1. Debian 13 com `squid`, `apache2`, `php8.4-fpm`, `php8.4-sqlite3`, `php8.4-mbstring`, `php8.4-intl`, `composer`, `git`.
2. Clonar o repositório em `/var/www/proxymanager` e seguir o [README](../README.md) (config, aplicador, timer, Apache, PHP-FPM, firewall).
3. Recriar o primeiro administrador pelo console.
4. Restaurar `liberados.txt` e `filtrados.txt` (de uma cópia guardada fora da VM, ou refazer) e rodar `listas:importar`.
