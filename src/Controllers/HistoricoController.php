<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Listas\ArquivoLista;

final class HistoricoController extends PainelController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $lista = Request::query('lista');
        $lista = isset(AplicarController::NOMES[$lista]) ? $lista : '';
        $this->atualizarPendentes();
        $h = $this->app->historico();

        return $this->render('painel/historico/lista', [
            'menu'       => 'historico',
            'titulo'     => 'Auditoria',
            'lista'      => $lista,
            'nomes'      => AplicarController::NOMES,
            'aplicacoes' => $h->aplicacoes($lista, 50),
            'alteracoes' => $h->alteracoes($lista, 50),
        ]);
    }

    public function ver(string $id): Response
    {
        if ($r = $this->guard()) {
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
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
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

    private function atualizarPendentes(): void
    {
        foreach ($this->app->historico()->pendentes() as $p) {
            $this->app->aplicador()->atualizar((int) $p['id']);
        }
    }
}
