<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Response;
use App\Logs\Periodo;

/**
 * Início: estado do Squid, números de hoje e as máquinas do dia com atalho para ver o que cada uma acessou.
 * Gráficos e top domínios chegam na Fase 4.
 */
final class InicioController extends PainelController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $squid = $this->app->squid();
        $hoje = $this->app->consulta(Periodo::de('hoje'));
        $estado = $this->app->importador()->estado();

        return $this->render('painel/inicio', [
            'menu'      => 'inicio',
            'titulo'    => 'Início',
            'rodando'   => $squid->rodando(),
            'idadeLog'  => $squid->idadeDoLog(),
            'liberados' => count($this->app->liberadosRepo()->regrasAtivas()),
            'resumo'    => $hoje->resumo(),
            'maquinas'  => $hoje->maquinas(50),
            'importacaoIdade' => $estado ? max(0, time() - (int) $estado['executado_em']) : null,
            'recentes'  => array_slice($this->app->accessLog()->ultimas(15), 0, 15),
            'apelidos'  => $this->app->maquinas()->todos(),
        ]);
    }
}
