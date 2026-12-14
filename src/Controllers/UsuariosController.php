<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Painel\UsuarioRepository;
use InvalidArgumentException;

/**
 * Cadastro de usuários do painel (só admin). A senha provisória aparece uma única vez, na própria resposta
 * do POST (não passa por flash nem fica na sessão), e a troca é exigida no primeiro acesso.
 * Ninguém altera o próprio perfil, desativa a si mesmo ou redefine a própria senha por aqui
 * (a própria senha se troca em /conta/senha).
 */
final class UsuariosController extends PainelController
{
    public function index(): Response
    {
        if (($r = $this->guard()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        return $this->render('painel/usuarios/lista', [
            'menu'     => 'usuarios',
            'titulo'   => 'Usuários',
            'usuarios' => $this->app->usuarios()->all(),
            'meuId'    => (int) $this->user['id'],
        ]);
    }

    public function novo(): Response
    {
        if (($r = $this->guard()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        return $this->form(['id' => null, 'nome' => '', 'email' => '', 'perfil' => 'leitura']);
    }

    public function criar(): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $dados = ['id' => null, 'nome' => Request::post('nome'), 'email' => Request::post('email'), 'perfil' => Request::post('perfil')];
        $senha = UsuarioRepository::senhaProvisoria($dados['email']);
        try {
            $id = $this->app->usuarios()->create($dados['nome'], $dados['email'], $senha, $dados['perfil'], true);
        } catch (InvalidArgumentException $e) {
            return $this->form($dados, $e->getMessage());
        }
        $u = $this->app->usuarios()->find($id);
        $this->audit('usuario_criado', (string) $u['email'], ['perfil' => $u['perfil']]);

        return $this->senhaGerada($u, 'Usuário criado', $senha);
    }

    public function editar(string $id): Response
    {
        if (($r = $this->guard()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $u = $this->app->usuarios()->find(self::id($id));
        if ($u === null) {
            return Response::redirect('/usuarios');
        }
        return $this->form($u);
    }

    public function salvar(string $id): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $repo = $this->app->usuarios();
        $u = $repo->find(self::id($id));
        if ($u === null) {
            return Response::redirect('/usuarios');
        }
        $nome = Request::post('nome');
        $perfil = $this->proprio($u) ? (string) $u['perfil'] : Request::post('perfil');
        try {
            $repo->setNome((int) $u['id'], $nome);
            if ($perfil !== $u['perfil']) {
                $repo->setPerfil((int) $u['id'], $perfil);
                $this->audit('usuario_perfil', (string) $u['email'], ['de' => $u['perfil'], 'para' => $perfil]);
            }
        } catch (InvalidArgumentException $e) {
            return $this->form(['nome' => $nome, 'perfil' => $perfil] + $u, $e->getMessage());
        }
        if (trim($nome) !== $u['nome']) {
            $this->audit('usuario_renomeado', (string) $u['email']);
        }
        Session::flash('ok', 'Usuário ' . $u['email'] . ' atualizado.');
        return Response::redirect('/usuarios');
    }

    public function ativo(string $id): Response
    {
        $u = $this->alvo($id);
        if ($u instanceof Response) {
            return $u;
        }
        $ativo = Request::post('ativo') === '1';
        try {
            $this->app->usuarios()->alterarAtivo((int) $u['id'], $ativo);
            $this->audit($ativo ? 'usuario_reativado' : 'usuario_desativado', (string) $u['email']);
            Session::flash('ok', $ativo ? "{$u['email']} reativado." : "{$u['email']} desativado. Se houver uma sessão aberta, ela foi encerrada.");
        } catch (InvalidArgumentException $e) {
            Session::flash('erro', $e->getMessage());
        }
        return Response::redirect('/usuarios');
    }

    public function senha(string $id): Response
    {
        $u = $this->alvo($id);
        if ($u instanceof Response) {
            return $u;
        }
        $senha = UsuarioRepository::senhaProvisoria((string) $u['email']);
        $this->app->usuarios()->setSenha((int) $u['id'], $senha, true);
        $this->audit('usuario_senha_redefinida', (string) $u['email']);
        return $this->senhaGerada($this->app->usuarios()->find((int) $u['id']), 'Senha redefinida', $senha);
    }

    public function desbloquear(string $id): Response
    {
        $u = $this->alvo($id, permitirProprio: true);
        if ($u instanceof Response) {
            return $u;
        }
        $this->app->usuarios()->desbloquear((int) $u['id']);
        $this->audit('usuario_desbloqueado', (string) $u['email']);
        Session::flash('ok', "{$u['email']} desbloqueado.");
        return Response::redirect('/usuarios');
    }

    /**
     * Valida o POST e devolve o usuário-alvo, ou a Response de recusa (inclusive usuário inexistente).
     *
     * @return array<string, mixed>|Response
     */
    private function alvo(string $id, bool $permitirProprio = false): array|Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $u = $this->app->usuarios()->find(self::id($id));
        if ($u === null) {
            return Response::redirect('/usuarios');
        }
        if (!$permitirProprio && $this->proprio($u)) {
            Session::flash('erro', 'Essa ação não vale para o seu próprio usuário. Para trocar sua senha, use o menu da sua conta.');
            return Response::redirect('/usuarios');
        }
        return $u;
    }

    /** @param array<string, mixed> $u */
    private function proprio(array $u): bool
    {
        return (int) $u['id'] === (int) $this->user['id'];
    }

    /** @param array<string, mixed> $u */
    private function senhaGerada(array $u, string $titulo, string $senha): Response
    {
        return $this->render('painel/usuarios/senha', [
            'menu'   => 'usuarios',
            'titulo' => $titulo,
            'alvo'   => $u,
            'senha'  => $senha,
        ])->withHeader('Cache-Control', 'no-store');
    }

    /** @param array<string, mixed> $dados */
    private function form(array $dados, ?string $erro = null): Response
    {
        return $this->render('painel/usuarios/form', [
            'menu'    => 'usuarios',
            'titulo'  => $dados['id'] ? 'Editar usuário' : 'Novo usuário',
            'dados'   => $dados,
            'erro'    => $erro,
            'proprio' => $dados['id'] !== null && (int) $dados['id'] === (int) $this->user['id'],
        ], $erro ? 422 : 200);
    }
}
