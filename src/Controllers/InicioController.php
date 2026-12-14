<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Response;

/** Página provisória até o login e o início da Fase 1. */
final class InicioController extends Controller
{
    public function index(): Response
    {
        return Response::html($this->app->view()->render('painel/em-construcao', [
            'usuario' => null,
            'csrf'    => '',
            'flash'   => [],
            'menu'    => 'inicio',
            'titulo'  => 'Painel em construção',
            'squid'   => $this->app->squid()->rodando(),
        ]));
    }
}
