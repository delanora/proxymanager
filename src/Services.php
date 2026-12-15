<?php

declare(strict_types=1);

namespace App;

use App\Database\Database;
use App\Listas\Aplicador;
use App\Listas\Historico;
use App\Listas\Ignorados;
use App\Listas\LiberadosRepository;
use App\Listas\RedesRepository;
use App\Logs\Consulta;
use App\Logs\Importador;
use App\Logs\Maquinas;
use App\Logs\Periodo;
use App\Painel\Auditoria;
use App\Painel\UsuarioRepository;
use App\Security\RateLimiter;
use App\Squid\AccessLog;
use App\Squid\ListaLiberados;
use App\Squid\SquidStatus;
use PDO;

/**
 * Montagem dos serviços da aplicação, criados sob demanda (uma instância por requisição).
 */
final class Services
{
    private ?PDO $db = null;

    public function __construct(public readonly Config $config, ?PDO $db = null)
    {
        $this->db = $db;
    }

    public function db(): PDO
    {
        return $this->db ??= Database::connect($this->dbPath());
    }

    public function dbPath(): string
    {
        return (string) $this->config->get('database.path', '/var/lib/proxymanager/proxymanager.db');
    }

    public function usuarios(): UsuarioRepository
    {
        return new UsuarioRepository($this->db());
    }

    public function auditoria(): Auditoria
    {
        return new Auditoria($this->db());
    }

    public function rateLimiter(): RateLimiter
    {
        return new RateLimiter($this->db());
    }

    public function squid(): SquidStatus
    {
        return new SquidStatus(
            (string) $this->config->get('squid.pid_file', '/run/squid.pid'),
            (string) $this->config->get('squid.access_log', '/var/log/squid/access.log'),
        );
    }

    public function accessLog(): AccessLog
    {
        return new AccessLog((string) $this->config->get('squid.access_log', '/var/log/squid/access.log'));
    }

    public function liberados(): ListaLiberados
    {
        return new ListaLiberados((string) $this->config->get('squid.liberados', '/etc/squid/liberados.txt'));
    }

    public function historico(): Historico
    {
        return new Historico($this->db());
    }

    public function liberadosRepo(): LiberadosRepository
    {
        return new LiberadosRepository($this->db(), $this->historico());
    }

    public function ignorados(): Ignorados
    {
        return new Ignorados($this->db(), $this->historico());
    }

    public function hosts(): \App\Listas\HostsRepository
    {
        return new \App\Listas\HostsRepository($this->db(), $this->historico());
    }

    public function arp(): \App\Painel\Arp
    {
        return new \App\Painel\Arp();
    }

    public function redes(): RedesRepository
    {
        return new RedesRepository($this->db(), $this->historico());
    }

    /** Caminhos das listas em uso pelo Squid. @return array<string, string> */
    public function arquivosSquid(): array
    {
        return [
            'liberados' => (string) $this->config->get('squid.liberados', '/etc/squid/liberados.txt'),
            'filtrados' => (string) $this->config->get('squid.filtrados', '/etc/squid/filtrados.txt'),
            'hosts'     => (string) $this->config->get('squid.hosts', '/etc/squid/hosts-liberados.txt'),
        ];
    }

    public function aplicador(): Aplicador
    {
        return new Aplicador(
            $this->db(),
            (string) $this->config->get('aplicar.fila', '/var/lib/proxymanager/aplicar'),
            (string) $this->config->get('aplicar.resultados', '/var/lib/proxymanager-resultados'),
            $this->arquivosSquid(),
        );
    }

    public function retencaoDias(): int
    {
        return max(1, (int) $this->config->get('logs.retencao_dias', 90));
    }

    public function importador(): Importador
    {
        return new Importador(
            $this->db(),
            (string) $this->config->get('squid.access_log', '/var/log/squid/access.log'),
            $this->retencaoDias(),
            max(1, (int) $this->config->get('logs.retencao_resumo_dias', 400)),
        );
    }

    public function consulta(Periodo $periodo, string $ip = '', string $dominio = '', string $resultado = ''): Consulta
    {
        return new Consulta($this->db(), $periodo, $ip, $dominio, $resultado);
    }

    public function maquinas(): Maquinas
    {
        return new Maquinas($this->db());
    }

    public function view(): View
    {
        return new View(dirname(__DIR__) . '/templates');
    }
}
