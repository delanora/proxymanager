<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Painel\UsuarioRepository;

final class AuthController extends PainelController
{
    private const LIMITE_IP = [20, 900]; // 20 tentativas por IP a cada 15 min

    public function form(): Response
    {
        if (!$this->redePermitida()) {
            return Response::html('Acesso negado.', 403);
        }
        if (is_int(Session::get('usuario_id'))) {
            return Response::redirect('/');
        }
        return $this->render('painel/login', ['email' => '', 'titulo' => 'Entrar']);
    }

    public function login(): Response
    {
        if (!$this->redePermitida()) {
            return Response::html('Acesso negado.', 403);
        }

        $email = mb_strtolower(trim(Request::post('email')));
        $senha = Request::post('senha');
        $erro = 'E-mail ou senha incorretos.';
        $tela = fn (string $msg, int $status): Response
            => $this->render('painel/login', ['email' => $email, 'erro' => $msg, 'titulo' => 'Entrar'], $status);

        if (!Session::checkCsrf(Request::post('_csrf'))) {
            Session::flash('erro', 'A página expirou. Tente novamente.');
            return Response::redirect('/login');
        }

        if (!$this->app->rateLimiter()->hit('login:' . Request::ip(), ...self::LIMITE_IP)) {
            $this->app->auditoria()->log(null, $email, 'login_limite_ip', null, [], Request::ip());
            return $tela('Muitas tentativas. Aguarde alguns minutos.', 429);
        }

        $repo = $this->app->usuarios();
        $u = $email !== '' ? $repo->findByEmail($email) : null;

        if ($u === null || !(int) $u['ativo']) {
            // Mesmo custo de uma verificação real, para não revelar se o e-mail existe
            password_verify($senha, UsuarioRepository::hash('senha-inexistente-' . $email));
            $this->app->auditoria()->log(null, $email, 'login_falha', null, ['motivo' => $u ? 'inativo' : 'inexistente'], Request::ip());
            return $tela($erro, 401);
        }

        if (UsuarioRepository::bloqueado($u)) {
            $this->app->auditoria()->log((int) $u['id'], $email, 'login_bloqueado', null, [], Request::ip());
            return $tela('Acesso temporariamente bloqueado por excesso de tentativas. Aguarde '
                . UsuarioRepository::BLOQUEIO_MINUTOS . ' minutos.', 423);
        }

        if (!password_verify($senha, (string) $u['senha_hash'])) {
            $repo->registrarFalha((int) $u['id']);
            $this->app->auditoria()->log((int) $u['id'], $email, 'login_falha', null, ['motivo' => 'senha'], Request::ip());
            return $tela($erro, 401);
        }

        $novoHash = password_needs_rehash((string) $u['senha_hash'], PASSWORD_ARGON2ID) ? UsuarioRepository::hash($senha) : null;
        $repo->registrarLogin((int) $u['id'], $novoHash);

        Session::regenerate();
        Session::set('usuario_id', (int) $u['id']);
        Session::set('sessao_inicio', time());
        Session::set('sessao_atividade', time());
        $this->app->auditoria()->log((int) $u['id'], $email, 'login_ok', null, [], Request::ip());

        return Response::redirect((int) $u['trocar_senha'] ? '/conta/senha' : '/');
    }

    public function logout(): Response
    {
        if (Session::checkCsrf(Request::post('_csrf')) && is_int($id = Session::get('usuario_id'))) {
            $this->app->auditoria()->log($id, $this->app->usuarios()->find($id)['email'] ?? null, 'logout', null, [], Request::ip());
        }
        Session::destroy();
        return Response::redirect('/login');
    }
}
