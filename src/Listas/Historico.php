<?php

declare(strict_types=1);

namespace App\Listas;

use PDO;

/**
 * Registro das edições feitas no painel (antes de aplicar) e consulta das aplicações no Squid.
 */
final class Historico
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @param array<string, mixed> $detalhes */
    public function registrar(string $lista, string $acao, string $valor, ?string $usuario, array $detalhes = []): void
    {
        $this->pdo->prepare(
            'INSERT INTO alteracoes (lista, acao, valor, detalhes, usuario, criado_em) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $lista, $acao, mb_substr($valor, 0, 255),
            $detalhes ? json_encode($detalhes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            $usuario, date('Y-m-d H:i:s'),
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function alteracoes(string $lista = '', int $limite = 50): array
    {
        $sql = 'SELECT * FROM alteracoes' . ($lista !== '' ? ' WHERE lista = ?' : '') . ' ORDER BY id DESC LIMIT ' . max(1, $limite);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($lista !== '' ? [$lista] : []);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function aplicacoes(string $lista = '', int $limite = 50): array
    {
        $sql = 'SELECT id, lista, entradas, adicionados, removidos, mensagem, status, resultado, commit_squid, usuario, criado_em, concluido_em
                  FROM aplicacoes' . ($lista !== '' ? ' WHERE lista = ?' : '') . ' ORDER BY id DESC LIMIT ' . max(1, $limite);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($lista !== '' ? [$lista] : []);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function aplicacao(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM aplicacoes WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> */
    public function pendentes(): array
    {
        return $this->pdo->query("SELECT * FROM aplicacoes WHERE status = 'pendente'")->fetchAll();
    }
}
