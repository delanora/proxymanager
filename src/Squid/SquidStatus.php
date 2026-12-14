<?php

declare(strict_types=1);

namespace App\Squid;

/**
 * Estado do Squid sem privilégios: processo vivo pelo PID e idade do último registro no log.
 */
final class SquidStatus
{
    public function __construct(private readonly string $pidFile, private readonly string $accessLog)
    {
    }

    public function rodando(): bool
    {
        $pid = is_readable($this->pidFile) ? (int) trim((string) file_get_contents($this->pidFile)) : 0;

        return $pid > 1 && posix_getpgid($pid) !== false;
    }

    /** Segundos desde a última escrita no access.log (null se não for possível ler). */
    public function idadeDoLog(): ?int
    {
        clearstatcache(true, $this->accessLog);
        $mtime = @filemtime($this->accessLog);

        return $mtime === false ? null : max(0, time() - $mtime);
    }
}
