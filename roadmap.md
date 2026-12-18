# Roadmap: Painel de gerenciamento do proxy (vhm-proxy)

Interface web para gerenciar a lista de sites liberados do Squid e consultar os logs de acesso.
Marque `[x]` ao concluir. Itens com **[confirmar]** dependem de verificação ou decisão antes de executar.

## Situação atual (levantada em 14/12/2026)

| Item | Estado |
|---|---|
| Servidor | VM Debian 13 (trixie), 1 vCPU, 967 MB de RAM, **sem swap**, disco 16 GB (9% usado) |
| Rede | `ens18` 192.168.5.140/24 (rede do cliente) e `embracore-vpn5` 172.16.130.87/17 (VPN Embracore) |
| Squid | 6.13, porta 3128, sem cache em disco (`cache deny all`) |
| Regra de acesso | Só a origem `filtrados.txt` (hoje `192.168.5.0/24`) navega, e só para `liberados.txt` (56 domínios em 8 grupos por comentário). Todo o resto é negado |
| Log | `/var/log/squid/access.log`, formato nativo `squid` (data em epoch, IP, código, bytes, método, URL). HTTPS aparece só como `CONNECT dominio:443`, sem caminho. Sem usuário (não há autenticação no proxy) |
| Rotação | logrotate diário, 90 dias, compactado; roda o SquidAnalyzer antes de rotacionar |
| Relatórios | SquidAnalyzer (cron de hora em hora) em `http://<vpn>/squidreport`, Apache com Basic Auth e restrito a `172.16.128.0/17` |
| Web | Apache 2 na porta 80 em **todas as interfaces**; a página padrão do Debian aparece para a rede do cliente |
| Firewall | **Nenhum** (nftables vazio). SSH na porta 4502 aberto também para a rede do cliente |
| Linguagens | Python 3.13 instalado; sem PHP (PHP 8.4 instalado na Fase 0) |
| Volume de log | ~850 linhas em 1h30 com 1 cliente ativo (192.168.5.142); 27% das requisições negadas |

### Pontos de atenção encontrados

1. **Sem firewall** (resolvido na Fase 0).
2. **Memória**: o Squid reserva 256 MB de `cache_mem` mesmo com `cache deny all`. Numa VM de 1 GB sem swap, isso é memória desperdiçada que o painel vai precisar.
3. **Sobreposição de domínios**: o Squid reclama (e descarta) quando um domínio já está coberto por outro (ex.: `www.google.com` e `.google.com`). O painel precisa validar antes de gravar, senão um erro de digitação derruba o `reconfigure`.
4. **Parte das negações é ruído do Windows** (`arc.msn.com`, `da.xboxservices.com`, `cdn.onenote.net`). Sem um jeito de ocultar esse ruído, a tela de negados perde utilidade.

## Decisões propostas

| Tema | Proposta | Motivo |
|---|---|---|
| Repositório | GitHub `delanora/proxymanager` (por enquanto) | Decisão do usuário em 14/12/2026 |
| Linguagem | **PHP 8.4 puro, sem framework**, mesma estrutura do captive-portal (`public/index.php` como único PHP, `src/`, `templates/`, `bin/`) | Mesmo padrão já mantido pela equipe; o PHP 8.4 é o nativo do Debian 13 (sem repositório sury) |
| Servidor web | **Manter o Apache** com PHP-FPM | Já está instalado e serve o SquidAnalyzer; trocar por nginx não traz ganho aqui |
| Banco | **SQLite** local (`/var/lib/proxy-painel/painel.db`) | Volume pequeno, uma VM só, sem serviço extra consumindo RAM |
| Fonte da verdade da lista | **O banco**; `liberados.txt` passa a ser gerado | Permite guardar grupo, observação, quem incluiu e quando, além do histórico |
| Aplicar mudanças | Utilitário root único (`/usr/local/sbin/proxy-aplicar`) chamado via `sudo` restrito | O PHP nunca roda como root nem escreve em `/etc/squid` |
| Acesso ao painel | VPN (`172.16.128.0/17`) e rede do cliente (`192.168.5.0/24`, desde 18/12/2026), login próprio do painel | Pedido do responsável; sem HTTPS, login trafega aberto na LAN |
| Visual | `docs/design.md` do captive-portal: tokens de cor, Inter, barra lateral de 240px, temas Claro/Escuro/Sistema (cookie `pm_tema`), ícones `icone()` | Pedido do usuário; reaproveitar `admin.css`, `admin.js` e `helpers.php` |
| Logs | Importador incremental para o SQLite (timer a cada 1 min), sem alterar o formato do log | Manter o formato `squid` não quebra o SquidAnalyzer |
| SquidAnalyzer | Manter durante as fases 1 a 4; decidir na fase 5 | Evita ficar sem relatório enquanto o painel amadurece |

## Fase 0: preparação e segurança da VM

- [x] Snapshot da VM antes de começar (14/12/2026)
- [x] Versionar `/etc/squid` com git local (autor "Suporte Embracore")
- [x] Fuso: já estava em `America/Sao_Paulo`, NTP sincronizado (ntp.br); PHP com `date.timezone` igual
- [x] Firewall nftables persistente (`deploy/nftables.conf`): painel (80) só pela VPN `172.16.128.0/17`; SSH (4502) pela VPN **e pela rede do cliente** (decisão de 14/12/2026); 3128 só da rede `192.168.5.0/24`; respostas DHCP liberadas. Aplicado com retorno automático e testado
- [x] Página padrão do Debian desativada (site `000-default` desligado), `ServerName`, `ServerTokens Prod`, `ServerSignature Off`. Backup em `/root/backup-pre-painel/`
- [x] Squid: `cache_mem 8 MB` (validado com `squid -k parse`; o restart causou ~2 s de interrupção)
- [x] Swap de 512 MB (`/swapfile`, `vm.swappiness=10`)
- [x] PHP 8.4.28 FPM do Debian (`sqlite3`, `mbstring`, `intl`, `opcache`) e Composer 2.8 (só autoload)
- [x] Pool PHP-FPM dedicado `proxymanager` (usuário sem shell, `open_basedir`, funções de shell desativadas, grupo `proxy` para ler o log); pool `www` desativado
- [x] Vhost Apache `proxymanager` (`deploy/apache/proxymanager.conf`): só `public/` exposta, só `index.php` executa PHP, dotfiles bloqueados, CSP/nosniff/DENY; `/squidreport` continua funcionando
- [x] Esqueleto da aplicação reaproveitando a base do captive-portal (roteador, `View`, `Config`, `Session`, `admin.css`, ícones), SQLite com migrations, `/health` (banco + Squid)
- [x] Processo de deploy (`bin/deploy.sh`): fast-forward, lint, testes, migrations como `proxymanager`, reload, `/health`. Desenvolvimento em `/root/proxymanager-dev`, produção em `/var/www/proxymanager`
- [x] Repositório no GitHub (`delanora/proxymanager`): chave da VM cadastrada, primeiro push e produção puxando do GitHub (14/12/2026)
- [x] IP da VM vem por DHCP, com reserva no roteador do cliente (confirmado pelo responsável em 15/12/2026)

## Fase 1: base do painel

- [x] Esqueleto copiado do captive-portal: roteador, `View`, `Config`, `Env`, `helpers.php` (`icone()`, `e()`), CSRF
- [x] Layout com barra lateral; os itens (Sites liberados, Redes autorizadas, Negados, Logs, Histórico, Configurações) entram no menu à medida que cada fase é entregue
- [x] `admin.css`/`admin.js` do captive com os mesmos tokens e alternador Claro/Escuro/Sistema (cookie `pm_tema`)
- [x] Login próprio (Argon2id, senha mínima de 8 caracteres), sessão `pm_sess` `HttpOnly`/`SameSite=Strict`, expiração por inatividade (30 min) e absoluta (8 h), 20 tentativas por IP a cada 15 min, bloqueio de 15 min após 5 senhas erradas, mesma resposta para e-mail inexistente
- [x] Troca de senha (`/conta/senha`), obrigatória no primeiro acesso
- [x] Usuários pelo console (`usuario:criar`, `usuario:listar`, `usuario:redefinir-senha`, `usuario:desbloquear`, `usuario:ativar`/`desativar`), com senha provisória gerada e exibida uma única vez; perfis `admin` e `leitura` já previstos no banco
- [x] Auditoria (`auditoria`): logins, falhas, bloqueios, troca de senha e ações do console
- [x] Início provisório: estado do Squid, total de sites liberados, último acesso registrado, % de negadas nas últimas 200 requisições, últimos 25 acessos e atalho para o SquidAnalyzer
- [x] Primeiro usuário criado pelo responsável (14/12/2026), para a senha provisória não passar por terceiros
- [x] HTTPS no painel: dispensado (decisão de 14/12/2026); o acesso é só pela VPN
- [x] Apache: só `public/` exposto, cabeçalhos de segurança (CSP, nosniff, DENY), `Require ip 172.16.128.0/17` (feito na Fase 0); a aplicação confere a rede de novo
- [x] Endpoint `/health` (banco acessível, Squid rodando); "última importação recente" entra junto com o importador (Fase 3)

## Fase 2: gerenciamento da lista de liberados

- [x] Migration `003_listas`: `grupos`, `dominios` (regra, grupo, observação, ativo, quem/quando), `redes`, `alteracoes` (cada edição) e `aplicacoes` (cada envio ao Squid, com o conteúdo exato)
- [x] Importar o `liberados.txt` e o `filtrados.txt` atuais (`listas:importar`): 57 domínios em 8 grupos e 1 rede, sem conflitos (14/12/2026)
- [x] Tela de sites: lista por grupo, busca, incluir, editar, desativar/reativar (sem apagar), observação, abrangência (com subdomínios / só o endereço)
- [x] Validação antes de salvar:
  - [x] formato (aceita URL colada, `*.dominio`, porta, maiúsculas, acentos via IDN; tira o `www` quando os subdomínios estão incluídos)
  - [x] sobreposição: regra já coberta é recusada informando qual cobre; regra mais ampla desativa sozinha as mais específicas. Evita o caso `a.com` + `.a.com`, que derruba o Squid (FATAL)
  - [x] domínios amplos demais recusados (`.com`, `.com.br`, `.net.br`...); TLDs de marca como `.bradesco` aceitos
- [x] Aplicador root sem sudo (`/usr/local/sbin/proxymanager-aplicar`, disparado por `proxymanager-aplicar.path`): o painel só grava um pedido na fila
  - [x] revalida cada linha (não confia no painel) e recusa lista vazia
  - [x] testa com `squid -k parse` numa cópia do `squid.conf` apontando para o candidato; qualquer WARNING/ERROR/FATAL recusa
  - [x] troca atômica, `squid -k reconfigure`, confere se o Squid continua ativo
  - [x] se falhar, restaura o arquivo anterior e recarrega
  - [x] commit no git de `/etc/squid` com o autor e o motivo
- [x] Mudanças ficam pendentes até **Revisar e aplicar**, com a lista do que entra e do que sai e aviso de entradas feitas à mão fora do painel
- [x] Histórico: aplicações (quem, quando, motivo, entram/saem, versão no git) e edições; **restaurar** uma versão carrega a lista no painel para revisar e aplicar
- [x] Tela de redes autorizadas (`filtrados.txt`): CIDR validado (início de rede, máscara mínima /16), cobertura entre redes, não permite desativar a última rede
- [x] Teste real: lista regravada no formato do painel com as mesmas 57 entradas (aplicação #1, commit `f4a0dea`), Squid ativo e cliente navegando
- [x] Perfil `leitura` já bloqueia as edições; cadastro de usuários pelo painel entregue na Fase 5

## Fase 3: logs

- [x] Importador incremental (`logs:importar`, `proxymanager-logs.timer` a cada 1 min, como `proxymanager`, com trava contra execução dupla):
  - [x] guarda inode, posição e assinatura da primeira linha: continua de onde parou, termina o `access.log.1` na rotação e recomeça se o arquivo for truncado
  - [x] só importa linhas completas (a linha sendo escrita fica para a próxima vez)
  - [x] extrai data, IP, resultado (`TCP_DENIED`, `TCP_TUNNEL`...), status, bytes, método, domínio, duração e URL (truncada)
- [x] Tabelas `acessos` (detalhe) e `acessos_hora` (resumo por hora, máquina, domínio e resultado), com índices por data, IP e domínio
- [x] Primeira importação: 1.291 linhas em 0,09 s (14/12/2026)
- [x] Retenção configurável: detalhe por 90 dias (mesmo prazo do logrotate), resumo por 400 dias. Prazo de 90 dias confirmado pelo responsável (14/12/2026)
- [x] Tela de logs: período (hoje, ontem, 7 e 30 dias, personalizado), máquina, domínio e resultado; resumo, domínios, máquinas e detalhe paginado; exportar CSV (abre certo no Excel)
- [x] **Filtro por computador** (pedido do usuário): no Início, seletor "Ver acessos" e tabela das máquinas do dia; nos logs, a máquina filtrada mostra os domínios que tentou acessar, liberados e negados, com atalho **Liberar** para os negados
- [x] "Ao vivo": últimas requisições a cada 5 s, direto do arquivo, com filtro por máquina e "só negados" (pausa com a aba em segundo plano)
- [x] Apelidos para IPs (ex.: "Recepção"), editáveis na tela da máquina, com aviso sobre DHCP sem reserva **[confirmar]** se o cliente usa IP fixo ou reserva
- [x] `/health` informa se a importação está atrasada (sem derrubar o deploy); o Início avisa se a importação parou

## Fase 4: início e tela de negados

- [x] Início com indicadores do dia: Squid, requisições e tráfego, bloqueios que importam (sem o ruído), máquinas, sites liberados
- [x] Gráfico de requisições por hora em barras empilhadas (liberadas, negadas, ruído ignorado), SVG gerado no servidor, com legenda, dica por barra e tabela alternativa; cores validadas para daltonismo nos temas claro e escuro
- [x] "Mais bloqueados hoje" (com Liberar/Ignorar) e "Mais acessados hoje" no início
- [x] **Tela de negados**: tentativas agrupadas por domínio-base (ex.: `arc.msn.com` e `assets.msn.com` em `msn.com`), com tentativas, endereços, máquinas e último acesso; abas Bloqueados, Ruído ignorado, Já liberados e Todos; filtro por período e máquina
  - [x] botão **Liberar** abre o cadastro com o domínio-base e os subdomínios marcados; **Liberar só este** abre com o endereço exato
  - [x] botão **Ignorar** marca ruído (domínio-base com subdomínios ou só o endereço): some dos negados e dos indicadores, continua bloqueado e no log; regras em `/negados/ignorados`, reversíveis
  - [x] endereços liberados depois das tentativas aparecem como "Liberado depois"; acesso direto por IP não oferece Liberar/Ignorar
- [x] Primeira liberação real pelo painel feita pelo responsável: `.bing.com`, aplicação #2 (14/12/2026)
- [ ] Alerta se o Squid parar, se a importação ficar mais de 10 min sem rodar ou se uma aplicação for recusada: **adiado** pelo responsável (14/12/2026); canal a definir (Zabbix ou e-mail). O `/health` já expõe esses estados para um monitor externo

## Fase 5: acabamento

- [x] SquidAnalyzer desativado (15/12/2026, decisão do responsável): cron e geração na rotação do log removidos; relatórios antigos seguem em `/squidreport` (VPN + senha). Cópia dos arquivos originais em `/root/backup-squidanalyzer` na VM
- [x] Perfis `admin` (altera, aplica e cadastra usuários) e `leitura` (vê tudo, não altera nada), com tela **Usuários** (só admin): criar, editar nome e perfil, redefinir senha, desbloquear, desativar (14/12/2026)
  - [x] senha provisória mostrada uma única vez, sem passar pela sessão; troca exigida no primeiro acesso
  - [x] nunca fica sem admin ativo; ninguém altera o próprio perfil nem se desativa; tudo na auditoria
- [ ] Acesso do próprio cliente ao painel (perfil `leitura`): hoje o painel só abre pela VPN Embracore **[confirmar]**
- [x] Testes automatizados: validação de domínios, parser do log, geração do arquivo, importador e consultas (34 testes, rodam em todo deploy)
- [x] Documentação em `docs/`: [operação](docs/operacao.md), [emergência](docs/emergencia.md) (incluir site e voltar versão pela linha de comando) e [restauração](docs/restauracao.md) (14/12/2026)
- [ ] Teste de restauração do backup da VM: roteiro pronto em `docs/restauracao.md`; depende de acesso ao hypervisor **[confirmar: ferramenta, frequência e retenção do backup]**

## Fase 6: hosts

- [x] Tela **Hosts** (15/12/2026): nome, IP, MAC e modo **Padrão** (segue as regras) ou **Liberado** (acessa qualquer site; os acessos continuam no log)
  - [x] host liberado exige IP e MAC juntos: o aplicador gera `/etc/squid/hosts-liberados.conf` com uma regra por host a partir de `hosts-liberados.txt` (o painel só envia dados)
  - [x] regra entra no `squid.conf` depois do bloqueio de portas e antes da lista de sites (só 80/443 continua valendo)
  - [x] substitui os apelidos de máquina; o nome dado na tela de logs vira um host padrão
  - [x] mostra o MAC que cada IP está usando agora (tabela ARP da VM), preenche o MAC no cadastro e avisa quando difere do cadastrado
  - [x] revisar e aplicar, histórico e restauração como nas outras listas; testado em produção com um host fictício (incluir e remover)
- [x] IPs dos hosts liberados com reserva no DHCP do firewall (decisão do responsável, 15/12/2026)
- [ ] Teste com uma máquina real em modo Liberado, depois que a rede obrigar o uso do proxy
- [ ] Bloquear a saída direta para a internet no firewall do cliente (hoje, em teste, as máquinas ainda navegam sem o proxy) **[confirmar data]**

## Fora do escopo por ora

- Inspeção de HTTPS (SSL bump): exigiria certificado instalado nas máquinas do cliente e traria risco jurídico e de quebra de bancos/certificado digital. O log seguirá mostrando só o domínio em HTTPS.
- Autenticação de usuário no proxy: sem ela, o log identifica a máquina (IP), não a pessoa.
- Gerenciar vários proxies num painel só: só faz sentido se houver outros clientes com o mesmo modelo **[confirmar]**.
