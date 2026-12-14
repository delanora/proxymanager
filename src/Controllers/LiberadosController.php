<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Listas\Dominio;
use InvalidArgumentException;

final class LiberadosController extends PainelController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $repo = $this->app->liberadosRepo();
        $busca = trim(Request::query('q'));
        $inativos = Request::query('inativos') === '1';

        $porGrupo = [];
        foreach ($repo->listar($busca, $inativos) as $d) {
            $porGrupo[(string) $d['grupo']][] = $d;
        }

        return $this->render('painel/liberados/lista', [
            'menu'       => 'liberados',
            'titulo'     => 'Sites liberados',
            'porGrupo'   => $porGrupo,
            'busca'      => $busca,
            'inativos'   => $inativos,
            'total'      => count($repo->regrasAtivas()),
            'pendencias' => $this->pendencias(),
            'andamento'  => $this->app->aplicador()->emAndamento(),
        ]);
    }

    public function novo(): Response
    {
        if (($r = $this->guard()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $sugestao = trim(Request::query('dominio'));

        return $this->form([
            'id' => null, 'dominio' => $sugestao, 'subdominios' => Request::query('sub') !== '0',
            'grupo_id' => 0, 'novo_grupo' => '', 'observacao' => '',
        ]);
    }

    public function criar(): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $dados = $this->dadosDoFormulario(null);
        try {
            $regra = Dominio::normalizar($dados['dominio'], $dados['subdominios']);
            $grupoId = $this->grupoDoFormulario($dados);
            $res = $this->app->liberadosRepo()->incluir($regra, $grupoId, $dados['observacao'], $this->email());
        } catch (InvalidArgumentException $e) {
            return $this->form($dados, $e->getMessage());
        }
        $this->audit('dominio_incluido', $regra);
        Session::flash('ok', "{$regra} incluído. Aplique para valer no proxy." . self::avisoDesativados($res['desativados']));

        return Response::redirect('/liberados');
    }

    public function editar(string $id): Response
    {
        if (($r = $this->guard()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $d = $this->app->liberadosRepo()->find(self::id($id));
        if ($d === null) {
            return Response::redirect('/liberados');
        }

        return $this->form([
            'id' => (int) $d['id'], 'dominio' => Dominio::nome((string) $d['regra']),
            'subdominios' => Dominio::comSubdominios((string) $d['regra']), 'grupo_id' => (int) $d['grupo_id'],
            'novo_grupo' => '', 'observacao' => (string) ($d['observacao'] ?? ''), 'ativo' => (int) $d['ativo'],
            'atualizado' => $d['atualizado_em'] . ' por ' . $d['atualizado_por'],
        ]);
    }

    public function salvar(string $id): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $id = self::id($id);
        $dados = $this->dadosDoFormulario($id);
        try {
            $regra = Dominio::normalizar($dados['dominio'], $dados['subdominios']);
            $grupoId = $this->grupoDoFormulario($dados);
            $res = $this->app->liberadosRepo()->editar($id, $regra, $grupoId, $dados['observacao'], $this->email());
        } catch (InvalidArgumentException $e) {
            return $this->form($dados, $e->getMessage());
        }
        $this->audit('dominio_editado', $regra);
        Session::flash('ok', "{$regra} atualizado. Aplique para valer no proxy." . self::avisoDesativados($res['desativados']));

        return Response::redirect('/liberados');
    }

    public function ativo(string $id): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $ativo = Request::post('ativo') === '1';
        try {
            $repo = $this->app->liberadosRepo();
            $res = $repo->setAtivo(self::id($id), $ativo, $this->email());
            $regra = (string) ($repo->find(self::id($id))['regra'] ?? '');
            $this->audit($ativo ? 'dominio_reativado' : 'dominio_desativado', $regra);
            Session::flash('ok', ($ativo ? "{$regra} reativado." : "{$regra} desativado.") . ' Aplique para valer no proxy.'
                . self::avisoDesativados($res['desativados']));
        } catch (InvalidArgumentException $e) {
            Session::flash('erro', $e->getMessage());
        }
        $volta = Request::post('voltar');

        return Response::redirect(str_starts_with($volta, '/liberados') ? $volta : '/liberados');
    }

    /** @param array<string, mixed> $dados */
    private function form(array $dados, ?string $erro = null): Response
    {
        return $this->render('painel/liberados/form', [
            'menu'   => 'liberados',
            'titulo' => $dados['id'] ? 'Editar site liberado' : 'Incluir site liberado',
            'dados'  => $dados,
            'grupos' => $this->app->liberadosRepo()->grupos(),
            'erro'   => $erro,
        ], $erro ? 422 : 200);
    }

    /** @return array<string, mixed> */
    private function dadosDoFormulario(?int $id): array
    {
        return [
            'id'          => $id,
            'dominio'     => Request::post('dominio'),
            'subdominios' => Request::post('subdominios') === '1',
            'grupo_id'    => self::id(Request::post('grupo_id')),
            'novo_grupo'  => Request::post('novo_grupo'),
            'observacao'  => Request::post('observacao'),
        ];
    }

    /** @param array<string, mixed> $dados */
    private function grupoDoFormulario(array $dados): int
    {
        $repo = $this->app->liberadosRepo();
        if (trim((string) $dados['novo_grupo']) !== '') {
            return $repo->grupoId((string) $dados['novo_grupo']);
        }
        if ($dados['grupo_id'] > 0 && $repo->grupoExiste((int) $dados['grupo_id'])) {
            return (int) $dados['grupo_id'];
        }
        throw new InvalidArgumentException('Escolha um grupo ou crie um novo.');
    }

    /** @return array{entram: list<string>, saem: list<string>}|null */
    private function pendencias(): ?array
    {
        try {
            return $this->app->aplicador()->pendencias('liberados', $this->app->liberadosRepo()->regrasAtivas());
        } catch (\RuntimeException) {
            return null;
        }
    }

    /** @param list<string> $desativados */
    private static function avisoDesativados(array $desativados): string
    {
        return $desativados ? ' Desativados por já estarem cobertos: ' . implode(', ', $desativados) . '.' : '';
    }
}
