<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Listas\Cidr;
use InvalidArgumentException;

final class RedesController extends PainelController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        try {
            $pend = $this->app->aplicador()->pendencias('filtrados', $this->app->redes()->ativas());
        } catch (\RuntimeException) {
            $pend = null;
        }

        return $this->render('painel/redes/lista', [
            'menu'       => 'redes',
            'titulo'     => 'Redes autorizadas',
            'redes'      => $this->app->redes()->listar(),
            'pendencias' => $pend,
            'andamento'  => $this->app->aplicador()->emAndamento(),
        ]);
    }

    public function nova(): Response
    {
        if (($r = $this->guard()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        return $this->form(['id' => null, 'cidr' => '', 'descricao' => '']);
    }

    public function criar(): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $dados = ['id' => null, 'cidr' => Request::post('cidr'), 'descricao' => Request::post('descricao')];
        try {
            $cidr = Cidr::normalizar($dados['cidr']);
            $res = $this->app->redes()->incluir($cidr, $dados['descricao'], $this->email());
        } catch (InvalidArgumentException $e) {
            return $this->form($dados, $e->getMessage());
        }
        $this->audit('rede_incluida', $cidr);
        Session::flash('ok', "{$cidr} incluída. Aplique para valer no proxy."
            . ($res['desativadas'] ? ' Desativadas por já estarem dentro dela: ' . implode(', ', $res['desativadas']) . '.' : ''));

        return Response::redirect('/redes');
    }

    public function editar(string $id): Response
    {
        if (($r = $this->guard()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $rede = $this->app->redes()->find(self::id($id));
        if ($rede === null) {
            return Response::redirect('/redes');
        }
        return $this->form(['id' => (int) $rede['id'], 'cidr' => $rede['cidr'], 'descricao' => (string) ($rede['descricao'] ?? '')]);
    }

    public function salvar(string $id): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        try {
            $this->app->redes()->editarDescricao(self::id($id), Request::post('descricao'), $this->email());
        } catch (InvalidArgumentException $e) {
            Session::flash('erro', $e->getMessage());
        }
        return Response::redirect('/redes');
    }

    public function ativo(string $id): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $ativo = Request::post('ativo') === '1';
        try {
            $res = $this->app->redes()->setAtivo(self::id($id), $ativo, $this->email());
            $cidr = (string) ($this->app->redes()->find(self::id($id))['cidr'] ?? '');
            $this->audit($ativo ? 'rede_reativada' : 'rede_desativada', $cidr);
            Session::flash('ok', ($ativo ? "{$cidr} reativada." : "{$cidr} desativada.") . ' Aplique para valer no proxy.'
                . ($res['desativadas'] ? ' Desativadas por já estarem dentro dela: ' . implode(', ', $res['desativadas']) . '.' : ''));
        } catch (InvalidArgumentException $e) {
            Session::flash('erro', $e->getMessage());
        }
        return Response::redirect('/redes');
    }

    /** @param array<string, mixed> $dados */
    private function form(array $dados, ?string $erro = null): Response
    {
        return $this->render('painel/redes/form', [
            'menu'   => 'redes',
            'titulo' => $dados['id'] ? 'Editar rede' : 'Incluir rede',
            'dados'  => $dados,
            'erro'   => $erro,
        ], $erro ? 422 : 200);
    }
}
