# Emergência

Situações em que o painel não ajuda ou não está disponível. Todos os comandos rodam como root via `ssh vhm-proxy`.

## Liberar um site sem o painel

Use só quando o painel estiver fora do ar. Com o painel funcionando, prefira ele: valida a entrada e guarda o histórico.

```bash
cd /etc/squid
cp liberados.txt /root/liberados.txt.antes
echo '.exemplo.com.br' >> liberados.txt
squid -k parse 2>&1 | grep -iE 'fatal|error|warning'
squid -k reconfigure
git add liberados.txt && git commit -m 'emergência: libera .exemplo.com.br'
```

- Se o `squid -k parse` mostrar `FATAL` ou `ERROR`, **não** rode o `reconfigure`: volte o arquivo (`cp /root/liberados.txt.antes liberados.txt`).
- Não inclua `exemplo.com.br` se já existir `.exemplo.com.br` (ou o contrário): o Squid trava.
- Quando o painel voltar, a tela de aplicar avisa que a entrada foi **incluída direto no arquivo, fora do painel**. Inclua-a no painel, ou ela sai na próxima aplicação.

## Tirar um host liberado sem o painel

```bash
cd /etc/squid
cp hosts-liberados.conf /root/hosts-liberados.conf.antes
echo '# desativado em emergência' > hosts-liberados.conf
squid -k parse && squid -k reconfigure
git commit -am 'emergência: hosts liberados desativados'
```

Com isso nenhum host fica liberado. O painel volta a gerar o arquivo na próxima aplicação de hosts: antes disso, ajuste o cadastro em **Hosts**.

## Voltar uma versão anterior da lista

Pelo painel: **Configurações → Auditoria → aplicação desejada → Restaurar esta versão no painel** e depois aplicar.

Sem o painel:

```bash
cd /etc/squid
git log --oneline -- liberados.txt | head
git show <commit>:liberados.txt > liberados.txt
squid -k parse && squid -k reconfigure
git commit -am 'emergência: volta liberados.txt para <commit>'
```

## O Squid não sobe

```bash
systemctl status squid --no-pager
journalctl -u squid -n 50 --no-pager
squid -k parse
```

O erro mais provável é uma entrada repetida (`a.com` com `.a.com`) ou uma linha inválida numa lista editada à mão. Corrija ou volte a versão anterior pelo git, como acima.

## Ninguém consegue entrar no painel

- Senha esquecida ou login bloqueado: use o console (veja [operação](operacao.md#usuários)).
- Página não abre: confira a VPN, depois `systemctl status apache2 php8.4-fpm` e `curl -s http://127.0.0.1/health` na VM.
- Erros do PHP ficam em `/var/log/proxymanager/`.

## Uma aplicação ficou presa

Se o painel mostrar "aplicação em andamento" por mais de um minuto:

```bash
systemctl status proxymanager-aplicar.path proxymanager-aplicar.service --no-pager
journalctl -t proxymanager-aplicar -n 20 --no-pager
ls -la /var/lib/proxymanager/aplicar/
```

O pedido em `/var/lib/proxymanager/aplicar/pedido` é apagado ao fim de cada execução. Se ele ficou lá, rode `systemctl start proxymanager-aplicar.service` e confira o resultado em Configurações → Auditoria.

## A importação dos logs parou

```bash
systemctl list-timers proxymanager-logs.timer --no-pager
journalctl -u proxymanager-logs -n 30 --no-pager
runuser -u proxymanager -- php /var/www/proxymanager/bin/console.php logs:importar
```

O importador retoma de onde parou, inclusive depois de uma rotação do log. Se o banco ficou fora por mais de um dia, as linhas que já estavam em `access.log.1` ainda entram; as mais antigas (já compactadas) não são importadas.
