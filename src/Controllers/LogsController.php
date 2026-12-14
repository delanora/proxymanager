<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Logs\Consulta;
use App\Logs\Periodo;

final class LogsController extends PainelController
{
    private const POR_PAGINA = 50;

    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        [$f, $periodo, $consulta] = $this->filtros();
        $pagina = max(1, (int) (ctype_digit(Request::query('pagina')) ? Request::query('pagina') : 1));
        $total = $consulta->totalDetalhe();
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina = min($pagina, $paginas);

        // Lista de máquinas do período para o seletor (sem os demais filtros)
        $maquinasPeriodo = $this->app->consulta($periodo)->maquinas();

        return $this->render('painel/logs/lista', [
            'menu'      => 'logs',
            'titulo'    => 'Logs',
            'f'         => $f,
            'periodo'   => $periodo,
            'resumo'    => $consulta->resumo(),
            'dominios'  => $consulta->dominios(100),
            'maquinas'  => $f['ip'] === '' ? $consulta->maquinas(100) : [],
            'seletor'   => $maquinasPeriodo,
            'apelido'   => $f['ip'] !== '' ? $this->app->maquinas()->apelido($f['ip']) : null,
            'detalhe'   => $consulta->detalhe(self::POR_PAGINA, ($pagina - 1) * self::POR_PAGINA),
            'total'     => $total,
            'pagina'    => $pagina,
            'paginas'   => $paginas,
            'query'     => array_filter($f, static fn ($v): bool => $v !== ''),
            'retencao'  => $this->app->retencaoDias(),
            'importacao' => $this->app->importador()->estado(),
        ]);
    }

    public function exportar(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        [$f, $periodo, $consulta] = $this->filtros();
        $this->audit('logs_exportados', null, $f);
        $nome = 'acessos-' . $periodo->de . ($periodo->de !== $periodo->ate ? '-a-' . $periodo->ate : '') . ($f['ip'] !== '' ? '-' . $f['ip'] : '') . '.csv';

        return Response::stream(static function () use ($consulta): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF"); // BOM: acentos corretos no Excel
            fputcsv($out, ['Data/hora', 'Máquina', 'Apelido', 'Método', 'Domínio', 'Resultado', 'Status', 'Bytes', 'Duração (ms)', 'URL'], ';', '"', '');
            foreach ($consulta->percorrer() as $l) {
                fputcsv($out, [
                    date('d/m/Y H:i:s', (int) $l['data']), $l['ip'], $l['apelido'] ?? '', $l['metodo'], $l['dominio'],
                    (int) $l['negado'] ? 'Negado' : 'Liberado', $l['status'], $l['bytes'], $l['duracao_ms'], $l['url'],
                ], ';', '"', '');
            }
            fclose($out);
        }, [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $nome) . '"',
        ]);
    }

    public function aoVivo(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        return $this->render('painel/logs/ao_vivo', [
            'menu'    => 'logs',
            'titulo'  => 'Ao vivo',
            'ip'      => self::ipValido(Request::query('ip')),
            'negados' => Request::query('negados') === '1',
            'seletor' => $this->app->consulta(Periodo::de('hoje'))->maquinas(),
        ]);
    }

    /** Últimas linhas do log, direto do arquivo (sem esperar o importador). */
    public function aoVivoJson(): Response
    {
        if ($r = $this->guard()) {
            return Response::json(['erro' => 'sessao'], 401);
        }
        $ip = self::ipValido(Request::query('ip'));
        $negados = Request::query('negados') === '1';
        $apelidos = $this->app->maquinas()->todos();
        $linhas = [];
        foreach ($this->app->accessLog()->ultimas(2000) as $l) {
            if (($ip !== '' && $l['ip'] !== $ip) || ($negados && !$l['negado'])) {
                continue;
            }
            $linhas[] = [
                'hora'    => date('H:i:s', (int) $l['data']),
                'ip'      => $l['ip'],
                'apelido' => $apelidos[$l['ip']] ?? '',
                'dominio' => $l['dominio'] !== '' ? $l['dominio'] : mb_substr($l['url'], 0, 120),
                'negado'  => $l['negado'],
                'bytes'   => bytes_legiveis($l['bytes']),
            ];
            if (count($linhas) >= 100) {
                break;
            }
        }
        return Response::json(['linhas' => $linhas, 'atualizado' => date('H:i:s')]);
    }

    public function apelido(): Response
    {
        if (($r = $this->guardPost()) || ($r = $this->exigirEdicao())) {
            return $r;
        }
        $ip = self::ipValido(Request::post('ip'));
        try {
            $this->app->maquinas()->definir($ip, Request::post('apelido'), $this->email());
            $this->audit('maquina_apelido', $ip, ['apelido' => Request::post('apelido')]);
            Session::flash('ok', trim(Request::post('apelido')) === '' ? "Nome removido de {$ip}." : "Nome de {$ip} salvo.");
        } catch (\InvalidArgumentException $e) {
            Session::flash('erro', $e->getMessage());
        }
        $volta = Request::post('voltar');
        return Response::redirect(str_starts_with($volta, '/logs') ? $volta : '/logs');
    }

    /** @return array{0: array<string, string>, 1: Periodo, 2: Consulta} */
    private function filtros(): array
    {
        $f = [
            'periodo'   => Request::query('periodo'),
            'de'        => Request::query('de'),
            'ate'       => Request::query('ate'),
            'ip'        => self::ipValido(Request::query('ip')),
            'dominio'   => mb_substr(trim(Request::query('dominio')), 0, 100),
            'resultado' => isset(Consulta::RESULTADOS[Request::query('resultado')]) ? Request::query('resultado') : '',
        ];
        $periodo = Periodo::de($f['periodo'], $f['de'], $f['ate'], null, $this->app->retencaoDias());
        $f['periodo'] = $periodo->tipo;
        if ($periodo->tipo === 'personalizado') {
            $f['de'] = $periodo->de;
            $f['ate'] = $periodo->ate;
        } else {
            $f['de'] = $f['ate'] = '';
        }

        return [$f, $periodo, $this->app->consulta($periodo, $f['ip'], $f['dominio'], $f['resultado'])];
    }

    private static function ipValido(string $ip): string
    {
        $ip = trim($ip);
        return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : '';
    }
}
