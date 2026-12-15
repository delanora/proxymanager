<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Listas\ArquivoLista;
use App\Logs\Periodo;
use App\Painel\Auditoria;

final class HistoricoController extends PainelController
{
    public function index(): Response
    {
        if (($r = $this->guard()) || ($r = $this->exigirAuditoria())) {
            return $r;
        }
        if (Request::query('aba') === 'painel') {
            return $this->acoesPainel();
        }
        $lista = Request::query('lista');
        $lista = isset(AplicarController::NOMES[$lista]) ? $lista : '';
        $this->atualizarPendentes();
        $h = $this->app->historico();

        return $this->render('painel/historico/lista', [
            'menu'       => 'historico',
            'titulo'     => 'Auditoria',
            'aba'        => 'listas',
            'lista'      => $lista,
            'nomes'      => AplicarController::NOMES,
            'aplicacoes' => $h->aplicacoes($lista, 50),
            'alteracoes' => $h->alteracoes($lista, 50),
        ]);
    }

    public function ver(string $id): Response
    {
        if (($r = $this->guard()) || ($r = $this->exigirAuditoria())) {
            return $r;
        }
        $id = self::id($id);
        if ($this->app->historico()->aplicacao($id) === null) {
            return Response::redirect('/historico');
        }
        $a = $this->app->aplicador()->atualizar($id);

        return $this->render('painel/historico/ver', [
            'menu'   => 'historico',
            'titulo' => 'Aplicação #' . $id,
            'a'      => $a,
            'nome'   => AplicarController::NOMES[$a['lista']] ?? $a['lista'],
        ]);
    }

    /** Carrega no painel o conteúdo de uma versão aplicada; o usuário revisa e aplica depois. */
    public function restaurar(string $id): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirAdmin())) {
            return $r;
        }
        $a = $this->app->historico()->aplicacao(self::id($id));
        if ($a === null || $a['status'] !== 'ok') {
            Session::flash('erro', 'Só versões aplicadas com sucesso podem ser restauradas.');
            return Response::redirect('/historico');
        }
        $motivo = "restaurado da aplicação #{$a['id']}";
        if ($a['lista'] === 'liberados') {
            $res = $this->app->liberadosRepo()->substituir(ArquivoLista::grupos((string) $a['conteudo']), $this->email(), $motivo);
        } elseif ($a['lista'] === 'hosts') {
            $res = $this->app->hosts()->substituirLiberados(ArquivoLista::grupos((string) $a['conteudo'], ''), $this->email(), $motivo);
        } else {
            $res = $this->app->redes()->substituir(ArquivoLista::entradas((string) $a['conteudo']), $this->email(), $motivo);
        }
        $this->audit('versao_restaurada', $a['lista'], ['aplicacao' => (int) $a['id']]);
        Session::flash('ok', "Versão de {$a['criado_em']} carregada no painel ({$res['ativas']} entradas). Revise e aplique para valer no proxy.");

        return Response::redirect('/aplicar/' . $a['lista']);
    }

    private const POR_PAGINA = 50;

    /** Aba "Ações no painel": logins, usuários, senhas, listas, ruído e exportações. */
    private function acoesPainel(): Response
    {
        $periodo = Periodo::de(Request::query('periodo') ?: '7d', Request::query('de'), Request::query('ate'), null, 400);
        $aud = $this->app->auditoria();
        $pessoas = $aud->pessoas();
        $email = in_array(Request::query('pessoa'), $pessoas, true) ? Request::query('pessoa') : '';
        $grupo = isset(Auditoria::GRUPOS[Request::query('tipo')]) ? Request::query('tipo') : '';

        $total = $aud->contar($periodo->inicio, $periodo->fim, $email, $grupo);
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina = min($paginas, max(1, ctype_digit(Request::query('pagina')) ? (int) Request::query('pagina') : 1));

        return $this->render('painel/historico/painel', [
            'menu'      => 'historico',
            'titulo'    => 'Auditoria',
            'aba'       => 'painel',
            'periodo'   => $periodo,
            'f'         => ['periodo' => $periodo->tipo, 'de' => Request::query('de'), 'ate' => Request::query('ate'), 'pessoa' => $email, 'tipo' => $grupo],
            'pessoas'   => $pessoas,
            'registros' => $aud->buscar($periodo->inicio, $periodo->fim, $email, $grupo, self::POR_PAGINA, ($pagina - 1) * self::POR_PAGINA),
            'total'     => $total,
            'pagina'    => $pagina,
            'paginas'   => $paginas,
        ]);
    }

    private function atualizarPendentes(): void
    {
        foreach ($this->app->historico()->pendentes() as $p) {
            $this->app->aplicador()->atualizar((int) $p['id']);
        }
    }
}
