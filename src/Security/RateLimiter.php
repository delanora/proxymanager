<?php

declare(strict_types=1);

namespace App\Security;

use PDO;

/**
 * Limite de tentativas por janela fixa, guardado no banco (compartilhado entre os workers do PHP-FPM).
 */
final class RateLimiter
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** Registra uma tentativa e informa se ainda está dentro do limite. */
    public function hit(string $key, int $max, int $windowSeconds): bool
    {
        $hash = hash('sha256', $key);
        $agora = time();

        $this->pdo->prepare('DELETE FROM rate_limits WHERE chave = ? AND reset_at <= ?')->execute([$hash, $agora]);
        $this->pdo->prepare(
            'INSERT INTO rate_limits (chave, hits, reset_at) VALUES (?, 1, ?)
             ON CONFLICT (chave) DO UPDATE SET hits = hits + 1'
        )->execute([$hash, $agora + $windowSeconds]);

        $stmt = $this->pdo->prepare('SELECT hits FROM rate_limits WHERE chave = ?');
        $stmt->execute([$hash]);

        return (int) $stmt->fetchColumn() <= $max;
    }

    public function purgeExpired(): void
    {
        $this->pdo->prepare('DELETE FROM rate_limits WHERE reset_at <= ?')->execute([time()]);
    }
}
