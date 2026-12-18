# Operação do Proxy Manager

Guia do dia a dia para o suporte. Instalação e deploy estão no [README](../README.md).

## Acesso

- Painel: `http://172.16.130.87/` pela VPN Embracore (172.16.128.0/17) ou `http://192.168.5.140/` pela rede do cliente (192.168.5.0/24, liberado em 18/12/2026). Sem HTTPS, por decisão do responsável: na rede do cliente, login e senha trafegam sem criptografia.
- SSH: `ssh vhm-proxy` (porta 4502), liberado pela VPN e pela rede do cliente 192.168.5.0/24.
- SquidAnalyzer: desativado em 15/12/2026. Os relatórios gerados até essa data seguem em `http://172.16.130.87/squidreport/` (VPN e usuário/senha do Apache). Para reativar, volte os arquivos de `/root/backup-squidanalyzer` para `/etc/cron.d/squidanalyzer` e `/etc/logrotate.d/squid`.

## Perfis

| Perfil | Pode |
|---|---|
| Administrador | tudo: sites, hosts, redes, aplicar no proxy, restaurar versões, ruído, nomes de máquina, usuários e auditoria |
| Gerente | incluir e alterar sites e hosts, aplicar essas listas, marcar ruído e dar nome a máquinas; não vê a auditoria, não cadastra usuários e só consulta as redes autorizadas |
| Só consulta | ver tudo (início, listas, negados, logs, auditoria), sem alterar nada |

O painel não deixa desativar nem rebaixar o último administrador ativo, e ninguém altera o próprio perfil.

## Usuários

Pelo painel, em **Configurações → Usuários** (só administradores):

- **Novo usuário**: gera uma senha provisória mostrada uma única vez. Entregue por um canal seguro; a pessoa troca no primeiro acesso.
- **Redefinir senha**: gera outra senha provisória; a anterior deixa de valer.
- **Desbloquear**: depois de 5 senhas erradas o login fica bloqueado por 15 minutos.
- **Desativar**: encerra a sessão aberta na próxima página que a pessoa abrir.

Pela linha de comando (sempre como `proxymanager`, nunca como root):

```bash
cd /var/www/proxymanager
runuser -u proxymanager -- php bin/console.php usuario:listar
runuser -u proxymanager -- php bin/console.php usuario:criar --usuario=fulano --nome="Fulano" --perfil=admin
runuser -u proxymanager -- php bin/console.php usuario:redefinir-senha fulano
runuser -u proxymanager -- php bin/console.php usuario:desbloquear fulano
runuser -u proxymanager -- php bin/console.php usuario:ativar fulano
```

O login pode ser um nome de usuário (`fulano`, `joao.silva`) ou um e-mail.

O console é a saída quando ninguém consegue entrar no painel (por exemplo, o único administrador esqueceu a senha).

## Liberar um site

1. **Negados** mostra o que foi bloqueado, agrupado por domínio. **Liberar** abre o cadastro já preenchido.
2. Ou **Sites liberados → Incluir site**. Escolha o grupo e se os subdomínios entram (`.exemplo.com.br`).
3. O site fica pendente até **Revisar e aplicar**. A aplicação testa a configuração antes de trocar; se o Squid recusar, volta a lista anterior e a auditoria mostra o motivo.
4. O resultado aparece em **Configurações → Auditoria**, com o commit correspondente no git de `/etc/squid`.

Cuidados:

- Liberar `.exemplo.com.br` já cobre `www.exemplo.com.br` e `exemplo.com.br`: o painel recusa a entrada repetida (o Squid travaria com `a.com` e `.a.com` juntos).
- Sufixos amplos (`.com.br`, `.gov.br`, um TLD inteiro) são recusados de propósito.
- HTTPS aparece no log só com o domínio, nunca com a página.

## Hosts

Em **Hosts** você dá nome a uma máquina (aparece nos logs e nos negados) e escolhe o modo:

- **Padrão**: segue as regras do proxy, como uma máquina não cadastrada.
- **Liberado**: acessa qualquer site. Continua passando pelo proxy e aparecendo no log, e continua limitado às portas 80 e 443.

Para um host liberado:

1. Reserve o IP no DHCP do firewall.
2. Cadastre IP e MAC. Abrindo o cadastro pelo IP (`/hosts/novo?ip=...`), o MAC visto na rede vem preenchido.
3. **Revisar e aplicar**. O proxy só reconhece o host quando o IP **e** o MAC conferem.

Se a placa de rede mudar de MAC (troca de placa, VM recriada, MAC aleatório do Windows), o host deixa de ser reconhecido e volta às regras padrão. A lista de hosts mostra em vermelho quando o MAC "na rede" não é o cadastrado.

## Ruído

**Ignorar** em Negados marca um domínio como ruído (ex.: telemetria do Windows). Ele continua **bloqueado** e no log; só sai da tela de negados e dos indicadores. As regras ficam em **Negados → Ruído ignorado** e podem ser removidas.

## Logs

- Importação a cada minuto (`proxymanager-logs.timer`). O Início avisa se ela parar.
- Detalhe guardado por 90 dias; resumo por hora, 400 dias.
- **Logs** filtra por período, máquina, domínio e resultado, e exporta CSV.
- **Ao vivo** lê direto do `access.log` (as últimas requisições, a cada 5 s).
- O nome da máquina (ex.: "Recepção") vem do cadastro de hosts e vale enquanto o IP for o mesmo. Sem reserva de DHCP, o nome pode passar a apontar para outra máquina.

## Verificações rápidas

```bash
systemctl status squid --no-pager
systemctl list-timers proxymanager-logs.timer --no-pager
journalctl -t proxymanager-aplicar -n 20 --no-pager
curl -s http://127.0.0.1/health
```

O `/health` responde 200 com o estado do banco, do Squid e da importação (`ok`, `atrasada` ou `nunca`). Serve para um monitor externo quando os alertas forem definidos.

## Onde ficam os arquivos

| Caminho | Conteúdo |
|---|---|
| `/etc/squid/liberados.txt` | sites liberados em uso (gerado pelo painel) |
| `/etc/squid/filtrados.txt` | redes autorizadas em uso (gerado pelo painel) |
| `/etc/squid/hosts-liberados.txt` | hosts liberados em uso, "IP MAC" (gerado pelo painel) |
| `/etc/squid/hosts-liberados.conf` | regras do Squid geradas a partir do arquivo acima (incluído no `squid.conf`) |
| `/etc/squid` (git) | histórico de todas as versões aplicadas |
| `/var/lib/proxymanager/proxymanager.db` | banco do painel (listas, usuários, auditoria, logs importados) |
| `/etc/proxymanager/config.php` | configuração do painel |
| `/var/log/squid/access.log` | log do Squid (rotação diária, 90 arquivos) |
| `/var/log/proxymanager` | erros do PHP |
