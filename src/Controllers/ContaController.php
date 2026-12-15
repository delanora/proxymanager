<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;

final class ContaController extends PainelController
{
    public function senhaForm(): Response
    {
        if ($r = $this->guard(permitirTrocaSenha: true)) {
            return $r;
        }
        return $this->render('painel/conta_senha', [
            'obrigatoria' => (bool) (int) $this->user['trocar_senha'],
            'titulo'      => 'Trocar senha',
            'menu'        => 'conta',
        ]);
    }

    public function senha(): Response
    {
        if ($r = $this->guardPost(permitirTrocaSenha: true)) {
            return $r;
        }

        $atual = Request::post('atual');
        $nova = Request::post('nova');
        $obrigatoria = (bool) (int) $this->user['trocar_senha'];
        $erro = null;

        if (!password_verify($atual, (string) $this->user['senha_hash'])) {
            $erro = 'Senha atual incorreta.';
            $this->audit('senha_troca_falha');
        } elseif ($nova !== Request::post('confirmacao')) {
            $erro = 'A confirmação não confere com a nova senha.';
        } elseif (hash_equals($atual, $nova)) {
            $erro = 'A nova senha deve ser diferente da atual.';
        } else {
            try {
                $this->app->usuarios()->setSenha((int) $this->user['id'], $nova, false);
                Session::regenerate();
                $this->audit('senha_alterada');
                Session::flash('ok', 'Senha alterada.');
                return Response::redirect('/');
            } catch (\InvalidArgumentException $e) {
                $erro = $e->getMessage();
            }
        }

        return $this->render('painel/conta_senha', ['obrigatoria' => $obrigatoria, 'erro' => $erro, 'titulo' => 'Trocar senha', 'menu' => 'conta'], 422);
    }
}
