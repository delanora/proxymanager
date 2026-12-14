<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Response;
use App\Logs\Negados;
use App\Logs\Periodo;
use App\Painel\GraficoHoras;

/**
 * Início: estado do Squid, números de hoje (sem o ruído ignorado), gráfico por hora, o que mais foi
 * bloqueado e as máquinas do dia com atalho para ver o que cada uma acessou.
 */
final class InicioController extends PainelController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $squid = $this->app->squid();
        $periodo = Periodo::de('hoje');
        $hoje = $this->app->consulta($periodo);
        $estado = $this->app->importador()->estado();
        $ignorados = $this->app->ignorados()->regras();
        $liberadosRegras = $this->app->liberadosRepo()->regrasAtivas();

        $porHora = Negados::porHora($hoje->porHoraDominio(), $ignorados);
        $totais = ['liberadas' => 0, 'negadas' => 0, 'ruido' => 0];
        foreach ($porHora as $v) {
            foreach ($totais as $k => $_) {
                $totais[$k] += $v[$k];
            }
        }
        $bloqueados = array_values(array_filter(
            Negados::agrupar($hoje->negadosPorDominioIp(), $ignorados, $liberadosRegras),
            static fn (array $g): bool => $g['situacao'] === 'pendente',
        ));

        return $this->render('painel/inicio', [
            'menu'      => 'inicio',
            'titulo'    => 'Início',
            'rodando'   => $squid->rodando(),
            'idadeLog'  => $squid->idadeDoLog(),
            'liberados' => count($liberadosRegras),
            'resumo'    => $hoje->resumo(),
            'totais'    => $totais,
            'porHora'   => $porHora,
            'grafico'   => GraficoHoras::svg($porHora, $periodo->inicio),
            'inicioDia' => $periodo->inicio,
            'topLiberados' => (new \App\Logs\Consulta($this->app->db(), $periodo, '', '', 'liberado'))->dominios(8),
            'topBloqueados' => array_slice($bloqueados, 0, 8),
            'maquinas'  => $hoje->maquinas(50),
            'importacaoIdade' => $estado ? max(0, time() - (int) $estado['executado_em']) : null,
            'apelidos'  => $this->app->maquinas()->todos(),
        ]);
    }
}
