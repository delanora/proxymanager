<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Listas\Host;
use InvalidArgumentException;

/**
 * Hosts: nome por IP e modo de acesso (Padrão ou Liberado). Mudanças em hosts liberados só valem
 * depois de aplicadas (/aplicar/hosts), como as outras listas.
 */
final class HostsController extends PainelController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $repo = $this->app->hosts();
        try {
            $pend = $this->app->aplicador()->pendencias('hosts', $repo->entradasLiberadas());
        } catch (\RuntimeException) {
            $pend = null;
        }

        return $this->render('painel/hosts/lista', [
            'menu'       => 'hosts',
            'titulo'     => 'Hosts',
            'hosts'      => $repo->listar(),
            'arp'        => $this->app->arp()->tabela(),
            'pendencias' => $pend,
            'andamento'  => $this->app->aplicador()->emAndamento(),
        ]);
    }

    public function novo(): Response
    {
        if (($r = $this->guard()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $ip = trim(Request::query('ip'));
        $mac = filter_var($ip, FILTER_VALIDATE_IP) !== false ? (string) $this->app->arp()->mac($ip) : '';

        return $this->form(['id' => null, 'nome' => '', 'ip' => $ip, 'mac' => $mac, 'modo' => 'padrao', 'observacao' => '']);
    }

    public function criar(): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        return $this->gravar(null);
    }

    public function editar(string $id): Response
    {
        if (($r = $this->guard()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $h = $this->app->hosts()->find(self::id($id));
        if ($h === null) {
            return Response::redirect('/hosts');
        }
        return $this->form([
            'id' => (int) $h['id'], 'nome' => (string) $h['nome'], 'ip' => (string) $h['ip'],
            'mac' => (string) ($h['mac'] ?? ''), 'modo' => (string) $h['modo'], 'observacao' => (string) ($h['observacao'] ?? ''),
        ]);
    }

    public function salvar(string $id): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        if ($this->app->hosts()->find(self::id($id)) === null) {
            return Response::redirect('/hosts');
        }
        return $this->gravar(self::id($id));
    }

    public function excluir(string $id): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $h = $this->app->hosts()->find(self::id($id));
        if ($h !== null) {
            $this->app->hosts()->excluir((int) $h['id'], $this->email());
            $this->audit('host_excluido', (string) $h['ip'], ['nome' => $h['nome'], 'modo' => $h['modo']]);
            Session::flash('ok', "{$h['nome']} ({$h['ip']}) removido." . ($h['modo'] === 'liberado' ? ' Aplique para valer no proxy.' : ''));
        }
        return Response::redirect('/hosts');
    }

    private function gravar(?int $id): Response
    {
        $d = [
            'id' => $id, 'nome' => Request::post('nome'), 'ip' => Request::post('ip'), 'mac' => Request::post('mac'),
            'modo' => Request::post('modo'), 'observacao' => Request::post('observacao'),
        ];
        $repo = $this->app->hosts();
        $antes = $id !== null ? $repo->find($id) : null;
        try {
            $novoId = $repo->salvar($id, $d, $this->email());
        } catch (InvalidArgumentException $e) {
            return $this->form($d, $e->getMessage());
        }
        $h = $repo->find($novoId);
        $this->audit($id === null ? 'host_incluido' : 'host_alterado', (string) $h['ip'], ['nome' => $h['nome'], 'modo' => $h['modo'], 'mac' => $h['mac']]);

        $afetaProxy = $h['modo'] === 'liberado' || ($antes !== null && $antes['modo'] === 'liberado');
        Session::flash('ok', "{$h['nome']} ({$h['ip']}) salvo." . ($afetaProxy ? ' Aplique para valer no proxy.' : ''));
        if ($h['mac'] !== null && Host::macLocal((string) $h['mac'])) {
            Session::flash('aviso', "O MAC {$h['mac']} é administrado localmente: é o caso de VMs (costuma ser fixo) e do recurso de MAC aleatório do Windows e de celulares (pode mudar). Se mudar, o host deixa de ser reconhecido e volta às regras padrão.");
        }
        return Response::redirect('/hosts');
    }

    /** @param array<string, mixed> $dados */
    private function form(array $dados, ?string $erro = null): Response
    {
        $ip = (string) $dados['ip'];
        $visto = filter_var($ip, FILTER_VALIDATE_IP) !== false ? $this->app->arp()->mac($ip) : null;

        return $this->render('painel/hosts/form', [
            'menu'   => 'hosts',
            'titulo' => $dados['id'] ? 'Editar host' : 'Cadastrar host',
            'dados'  => $dados,
            'erro'   => $erro,
            'visto'  => $visto,
        ], $erro ? 422 : 200);
    }
}
