<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

/**
 * Aplica, em ordem, os arquivos database/migrations/NNN_nome.sql ainda não aplicados.
 * Cada migration roda numa transação; falha desfaz só aquela e interrompe as seguintes.
 */
final class Migrator
{
    public function __construct(private readonly PDO $pdo, private readonly string $dir)
    {
    }

    /** @return list<string> migrations aplicadas nesta execução */
    public function run(): array
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
            nome TEXT PRIMARY KEY,
            aplicada_em TEXT NOT NULL DEFAULT (datetime(\'now\', \'localtime\'))
        )');

        $feitas = $this->pdo->query('SELECT nome FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
        $arquivos = glob($this->dir . '/*.sql') ?: [];
        sort($arquivos, SORT_STRING);

        $aplicadas = [];
        foreach ($arquivos as $arquivo) {
            $nome = basename($arquivo, '.sql');
            if (in_array($nome, $feitas, true)) {
                continue;
            }
            $sql = (string) file_get_contents($arquivo);
            // "-- pm:sem-fk": recria tabela referenciada por outras (procedimento do SQLite: foreign_keys
            // desligado fora da transação e foreign_key_check antes do commit)
            $semFk = str_contains($sql, '-- pm:sem-fk');
            $fkAntes = $semFk && (int) $this->pdo->query('PRAGMA foreign_keys')->fetchColumn() === 1;
            if ($fkAntes) {
                $this->pdo->exec('PRAGMA foreign_keys = OFF');
            }
            $this->pdo->beginTransaction();
            try {
                $this->pdo->exec($sql);
                if ($semFk && $this->pdo->query('PRAGMA foreign_key_check')->fetch() !== false) {
                    throw new \RuntimeException('referências quebradas (foreign_key_check)');
                }
                $this->pdo->prepare('INSERT INTO schema_migrations (nome) VALUES (?)')->execute([$nome]);
                $this->pdo->commit();
            } catch (\Throwable $e) {
                $this->pdo->rollBack();
                throw new \RuntimeException("Falha na migration {$nome}: {$e->getMessage()}", 0, $e);
            } finally {
                if ($fkAntes) {
                    $this->pdo->exec('PRAGMA foreign_keys = ON');
                }
            }
            $aplicadas[] = $nome;
        }

        return $aplicadas;
    }
}
