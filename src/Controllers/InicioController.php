<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Response;

/**
 * Início provisório (Fase 1): estado do Squid e últimos acessos lidos direto do log.
 * Os indicadores completos (por hora, top domínios, máquinas) chegam com o importador de logs (Fases 3 e 4).
 */
final class InicioController extends PainelController
{
    private const AMOSTRA = 200;

    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $squid = $this->app->squid();
        $ultimas = $this->app->accessLog()->ultimas(self::AMOSTRA);
        $negadas = count(array_filter($ultimas, static fn (array $l): bool => $l['negado']));

        return $this->render('painel/inicio', [
            'menu'       => 'inicio',
            'titulo'     => 'Início',
            'rodando'    => $squid->rodando(),
            'idadeLog'   => $squid->idadeDoLog(),
            'liberados'  => $this->app->liberados()->total(),
            'amostra'    => count($ultimas),
            'negadas'    => $negadas,
            'recentes'   => array_slice($ultimas, 0, 25),
        ]);
    }
}
