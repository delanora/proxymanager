<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Response;

/** Página de configurações: atalhos para senha, usuários, redes autorizadas e auditoria. */
final class ConfiguracoesController extends PainelController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        return $this->render('painel/configuracoes', [
            'menu'   => 'configuracoes',
            'titulo' => 'Configurações',
        ]);
    }
}
