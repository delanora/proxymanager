<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Listas\Dominio;
use App\Logs\Negados;
use App\Logs\Periodo;
use InvalidArgumentException;

/**
 * Tentativas bloqueadas, agrupadas por domínio, para decidir rápido: liberar ou marcar como ruído.
 */
final class NegadosController extends PainelController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $periodoTipo = Request::query('periodo') !== '' ? Request::query('periodo') : '7d';
        $periodo = Periodo::de($periodoTipo, Request::query('de'), Request::query('ate'), null, $this->app->retencaoDias());
        $ip = filter_var(Request::query('ip'), FILTER_VALIDATE_IP) !== false ? Request::query('ip') : '';
        $mostrar = in_array(Request::query('mostrar'), ['todos', 'ignorados', 'liberados'], true) ? Request::query('mostrar') : 'pendentes';

        $grupos = Negados::agrupar(
            $this->app->consulta($periodo, $ip)->negadosPorDominioIp(),
            $this->app->ignorados()->regras(),
            $this->app->liberadosRepo()->regrasAtivas(),
        );
        $contagem = ['pendentes' => 0, 'ignorados' => 0, 'liberados' => 0];
        foreach ($grupos as $g) {
            foreach ($g['enderecos'] as $e) {
                $contagem[$e['situacao'] === 'pendente' ? 'pendentes' : $e['situacao'] . 's'] += $e['requisicoes'];
            }
        }
        $visiveis = array_values(array_filter($grupos, static fn (array $g): bool => match ($mostrar) {
            'pendentes' => $g['situacao'] === 'pendente',
            'ignorados' => in_array('ignorado', array_column($g['enderecos'], 'situacao'), true),
            'liberados' => in_array('liberado', array_column($g['enderecos'], 'situacao'), true),
            default     => true,
        }));

        return $this->render('painel/negados/lista', [
            'menu'     => 'negados',
            'titulo'   => 'Negados',
            'periodo'  => $periodo,
            'ip'       => $ip,
            'mostrar'  => $mostrar,
            'grupos'   => $visiveis,
            'contagem' => $contagem,
            'seletor'  => $this->app->consulta($periodo)->maquinas(),
            'apelidos' => $this->app->maquinas()->todos(),
        ]);
    }

    public function ignorarForm(): Response
    {
        if (($r = $this->guard()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $dominio = mb_strtolower(trim(Request::query('dominio')));
        return $this->formIgnorar($dominio, '.' . Dominio::base($dominio), '');
    }

    public function ignorar(): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $dominio = mb_strtolower(trim(Request::post('dominio')));
        $escolha = Request::post('regra');
        try {
            // Só aceita uma das duas opções oferecidas, normalizadas pelas mesmas regras dos liberados
            $regra = str_starts_with($escolha, '.')
                ? Dominio::normalizar(Dominio::base($dominio), true)
                : Dominio::normalizar($dominio, false);
            $absorvidas = $this->app->ignorados()->ignorar($regra, Request::post('motivo'), $this->email());
        } catch (InvalidArgumentException $e) {
            return $this->formIgnorar($dominio, $escolha, Request::post('motivo'), $e->getMessage());
        }
        $this->audit('ruido_ignorado', $regra);
        Session::flash('ok', "{$regra} marcado como ruído: não aparece mais nos negados nem nos indicadores (continua no log e bloqueado no proxy)."
            . ($absorvidas ? ' Regras absorvidas: ' . implode(', ', $absorvidas) . '.' : ''));
        $volta = Request::post('voltar');

        return Response::redirect(str_starts_with($volta, '/negados') ? $volta : '/negados');
    }

    public function ignorados(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        return $this->render('painel/negados/ignorados', [
            'menu'      => 'negados',
            'titulo'    => 'Ruído ignorado',
            'ignorados' => $this->app->ignorados()->listar(),
        ]);
    }

    public function remover(): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $regra = Request::post('regra');
        $this->app->ignorados()->remover($regra, $this->email());
        $this->audit('ruido_removido', $regra);
        Session::flash('ok', "{$regra} voltou a aparecer nos negados.");

        return Response::redirect('/negados/ignorados');
    }

    private function formIgnorar(string $dominio, string $escolha, string $motivo, ?string $erro = null): Response
    {
        if ($dominio === '') {
            return Response::redirect('/negados');
        }
        return $this->render('painel/negados/ignorar', [
            'menu'    => 'negados',
            'titulo'  => 'Marcar como ruído',
            'dominio' => $dominio,
            'base'    => Dominio::base($dominio),
            'escolha' => $escolha,
            'motivo'  => $motivo,
            'voltar'  => str_starts_with(Request::query('voltar'), '/negados') ? Request::query('voltar') : (Request::post('voltar') ?: '/negados'),
            'erro'    => $erro,
        ], $erro ? 422 : 200);
    }
}
