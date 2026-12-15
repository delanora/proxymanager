<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Listas\ArquivoLista;
use App\Listas\Cidr;

/**
 * Revisão das diferenças entre o painel e o que o Squid está usando, e envio para o aplicador.
 */
final class AplicarController extends PainelController
{
    public const NOMES = ['liberados' => 'Sites liberados', 'filtrados' => 'Redes autorizadas', 'hosts' => 'Hosts liberados'];
    private const TELAS = ['liberados' => 'liberados', 'filtrados' => 'redes', 'hosts' => 'hosts'];

    public function revisar(string $lista): Response
    {
        if (($r = $this->guard()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        if (!isset(self::NOMES[$lista])) {
            return Response::redirect('/');
        }
        if ($lista === 'filtrados' && ($r = $this->exigirAdmin())) {
            return $r;
        }
        $desejadas = $this->desejadas($lista);
        $dif = $this->app->aplicador()->pendencias($lista, $desejadas);

        // Entradas que saem e nem existem no painel: foram incluídas à mão direto no arquivo
        $foraDoPainel = [];
        if ($lista === 'liberados') {
            foreach ($dif['saem'] as $s) {
                if ($this->app->liberadosRepo()->porRegra($s) === null) {
                    $foraDoPainel[] = $s;
                }
            }
        }

        return $this->render('painel/aplicar', [
            'menu'         => self::TELAS[$lista],
            'titulo'       => 'Aplicar ' . mb_strtolower(self::NOMES[$lista]),
            'lista'        => $lista,
            'nome'         => self::NOMES[$lista],
            'dif'          => $dif,
            'total'        => count($desejadas),
            'foraDoPainel' => $foraDoPainel,
            'andamento'    => $this->app->aplicador()->emAndamento(),
            'voltar'       => '/' . self::TELAS[$lista],
        ]);
    }

    public function aplicar(string $lista): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        if (!isset(self::NOMES[$lista])) {
            return Response::redirect('/');
        }
        if ($lista === 'filtrados' && ($r = $this->exigirAdmin())) {
            return $r;
        }
        $aplicador = $this->app->aplicador();
        $desejadas = $this->desejadas($lista);
        $dif = $aplicador->pendencias($lista, $desejadas);
        if ($dif['entram'] === [] && $dif['saem'] === []) {
            Session::flash('aviso', 'Nada a aplicar: o proxy já está igual ao painel.');
            return Response::redirect("/aplicar/{$lista}");
        }

        $estrutura = match ($lista) {
            'liberados' => $this->app->liberadosRepo()->estrutura(),
            'hosts'     => $this->app->hosts()->estrutura(),
            default     => ['' => $desejadas],
        };
        $conteudo = ArquivoLista::gerar($estrutura, $this->email(), date('d/m/Y H:i'));

        try {
            $id = $aplicador->pedir($lista, $conteudo, $this->email(), Request::post('mensagem'));
        } catch (\RuntimeException $e) {
            Session::flash('erro', $e->getMessage());
            return Response::redirect("/aplicar/{$lista}");
        }
        $a = $aplicador->aguardar($id);
        $this->audit('lista_aplicada', $lista, ['aplicacao' => $id, 'status' => $a['status'],
            'entram' => count($dif['entram']), 'saem' => count($dif['saem'])]);

        match ($a['status']) {
            'ok'    => Session::flash('ok', (string) $a['resultado']),
            'erro'  => Session::flash('erro', (string) $a['resultado']),
            default => Session::flash('aviso', 'A aplicação ainda está em processamento. Atualize esta página em instantes.'),
        };

        // Quem não vê a auditoria volta para a lista; o resultado fica no aviso
        return Response::redirect($this->podeVerAuditoria() ? "/historico/{$id}" : '/' . self::TELAS[$lista]);
    }

    /** @return list<string> */
    private function desejadas(string $lista): array
    {
        if ($lista === 'liberados') {
            return $this->app->liberadosRepo()->regrasAtivas();
        }
        if ($lista === 'hosts') {
            return $this->app->hosts()->entradasLiberadas();
        }
        $r = $this->app->redes()->ativas();
        usort($r, [Cidr::class, 'comparar']);
        return $r;
    }
}
