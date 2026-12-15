<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Painel\Rede;
use App\Services;

/**
 * Base do painel: restrição de rede, sessão (cookie pm_sess, SameSite=Strict), expiração por inatividade
 * e absoluta, troca de senha obrigatória, CSRF em todo POST e auditoria.
 *
 * Uso em cada ação:  if ($r = $this->guard()) return $r;      (GET)
 *                    if ($r = $this->guardPost()) return $r;  (POST)
 */
abstract class PainelController
{
    protected const INATIVIDADE = 1800;      // 30 min
    protected const DURACAO_MAXIMA = 28800;  // 8 h

    /** @var array<string, mixed>|null */
    protected ?array $user = null;

    public function __construct(protected readonly Services $app)
    {
        Session::start();
    }

    /** Rede permitida (defesa em profundidade; o Apache e o firewall também restringem). */
    protected function redePermitida(): bool
    {
        $redes = (array) $this->app->config->get('painel.allowed_networks', ['172.16.128.0/17', '127.0.0.1/32']);
        return Rede::permitido(Request::ip(), array_map('strval', $redes));
    }

    protected function guard(bool $permitirTrocaSenha = false): ?Response
    {
        if (!$this->redePermitida()) {
            return Response::html('Acesso negado.', 403);
        }

        $id = Session::get('usuario_id');
        $inicio = (int) Session::get('sessao_inicio', 0);
        $atividade = (int) Session::get('sessao_atividade', 0);
        $agora = time();

        if (!is_int($id) || $agora - $atividade > self::INATIVIDADE || $agora - $inicio > self::DURACAO_MAXIMA) {
            if (is_int($id)) {
                Session::destroy();
                Session::start();
                Session::flash('aviso', 'Sua sessão expirou. Entre novamente.');
            }
            return Response::redirect('/login');
        }

        $user = $this->app->usuarios()->find($id);
        if ($user === null || !(int) $user['ativo']) {
            Session::destroy();
            return Response::redirect('/login');
        }

        Session::set('sessao_atividade', $agora);
        $this->user = $user;

        if ((int) $user['trocar_senha'] && !$permitirTrocaSenha) {
            return Response::redirect('/conta/senha');
        }

        return null;
    }

    protected function guardPost(bool $permitirTrocaSenha = false): ?Response
    {
        if ($r = $this->guard($permitirTrocaSenha)) {
            return $r;
        }
        if (!Session::checkCsrf(Request::post('_csrf'))) {
            return Response::html('Requisição inválida (token expirado). Volte e tente novamente.', 403);
        }
        return null;
    }

    /** Alterar sites, hosts, ruído e nomes: admin e gerente. Use depois do guard()/guardPost(). */
    protected function exigirEdicao(): ?Response
    {
        if (!$this->podeEditar()) {
            Session::flash('erro', 'Seu perfil permite apenas consulta.');
            return Response::redirect('/');
        }
        return null;
    }

    /** Usuários e redes autorizadas: só admin. */
    protected function exigirAdmin(): ?Response
    {
        if (!$this->ehAdmin()) {
            Session::flash('erro', 'Essa área é só para administradores.');
            return Response::redirect('/');
        }
        return null;
    }

    /** Auditoria: admin e só consulta (o gerente não vê). */
    protected function exigirAuditoria(): ?Response
    {
        if (!$this->podeVerAuditoria()) {
            Session::flash('erro', 'Seu perfil não tem acesso à auditoria.');
            return Response::redirect('/');
        }
        return null;
    }

    protected function podeEditar(): bool
    {
        return in_array($this->user['perfil'] ?? '', ['admin', 'gerente'], true);
    }

    protected function ehAdmin(): bool
    {
        return ($this->user['perfil'] ?? '') === 'admin';
    }

    protected function podeVerAuditoria(): bool
    {
        return ($this->user['perfil'] ?? '') !== 'gerente';
    }

    protected function email(): string
    {
        return (string) ($this->user['email'] ?? 'desconhecido');
    }

    protected static function id(string $v): int
    {
        return ctype_digit($v) ? (int) $v : 0;
    }

    /** @param array<string, mixed> $vars */
    protected function render(string $template, array $vars = [], int $status = 200): Response
    {
        $html = $this->app->view()->render($template, $vars + [
            'usuario' => $this->user,
            'csrf'    => Session::csrfToken(),
            'flash'   => Session::takeFlash(),
            'menu'    => $vars['menu'] ?? '',
            'podeEditar' => $this->podeEditar(),
            'ehAdmin'    => $this->ehAdmin(),
            'podeVerAuditoria' => $this->podeVerAuditoria(),
            'nomeProxy' => (string) $this->app->config->get('app.nome', 'Proxy'),
        ], 'painel/layout');

        return Response::html($html, $status)->withHeader('X-Robots-Tag', 'noindex');
    }

    /** @param array<string, mixed> $detalhes */
    protected function audit(string $acao, ?string $alvo = null, array $detalhes = []): void
    {
        $this->app->auditoria()->log(
            $this->user !== null ? (int) $this->user['id'] : null,
            $this->user['email'] ?? null,
            $acao,
            $alvo,
            $detalhes,
            Request::ip(),
        );
    }
}
