<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Response;
use App\Services;

/**
 * Saúde da aplicação para o deploy e o monitoramento: 200 se banco e Squid estão ok, 503 caso contrário.
 * Não expõe caminhos nem mensagens de erro.
 */
final class HealthController
{
    public function __construct(private readonly Services $app)
    {
    }

    public function index(): Response
    {
        $banco = false;
        try {
            $banco = $this->app->db()->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn() !== false;
        } catch (\Throwable $e) {
            error_log('[proxymanager] health: banco indisponível: ' . $e->getMessage());
        }

        $squid = $this->app->squid()->rodando();
        $ok = $banco && $squid;

        // Importação de logs parada não derruba o /health (o deploy depende dele); só é informada
        $importacao = null;
        try {
            $estado = $banco ? $this->app->importador()->estado() : null;
            $importacao = $estado ? max(0, time() - (int) $estado['executado_em']) : null;
        } catch (\Throwable) {
        }

        return Response::json([
            'status'     => $ok ? 'ok' : 'falha',
            'banco'      => $banco,
            'squid'      => $squid,
            'importacao' => $importacao === null ? 'nunca' : ($importacao <= 600 ? 'ok' : 'atrasada'),
        ], $ok ? 200 : 503);
    }
}
