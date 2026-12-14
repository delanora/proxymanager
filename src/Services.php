<?php

declare(strict_types=1);

namespace App;

use App\Database\Database;
use App\Squid\SquidStatus;
use PDO;

/**
 * Montagem dos serviços da aplicação, criados sob demanda (uma instância por requisição).
 */
final class Services
{
    private ?PDO $db = null;

    public function __construct(public readonly Config $config)
    {
    }

    public function db(): PDO
    {
        return $this->db ??= Database::connect($this->dbPath());
    }

    public function dbPath(): string
    {
        return (string) $this->config->get('database.path', '/var/lib/proxymanager/proxymanager.db');
    }

    public function squid(): SquidStatus
    {
        return new SquidStatus(
            (string) $this->config->get('squid.pid_file', '/run/squid.pid'),
            (string) $this->config->get('squid.access_log', '/var/log/squid/access.log'),
        );
    }

    public function view(): View
    {
        return new View(dirname(__DIR__) . '/templates');
    }
}
