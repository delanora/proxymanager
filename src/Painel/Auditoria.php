<?php

declare(strict_types=1);

namespace App\Painel;

use PDO;

/**
 * Registro de quem fez o quê no painel. Nunca gravar senhas em "detalhes".
 */
final class Auditoria
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @param array<string, mixed> $detalhes */
    public function log(?int $usuarioId, ?string $email, string $acao, ?string $alvo = null, array $detalhes = [], ?string $ip = null): void
    {
        $this->pdo->prepare(
            'INSERT INTO auditoria (usuario_id, email, acao, alvo, detalhes, ip, criado_em) VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $usuarioId,
            $email !== null ? mb_substr($email, 0, 190) : null,
            $acao,
            $alvo !== null ? mb_substr($alvo, 0, 255) : null,
            $detalhes ? json_encode($detalhes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            $ip,
            date('Y-m-d H:i:s'),
        ]);
    }
}
