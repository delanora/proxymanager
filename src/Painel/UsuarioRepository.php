<?php

declare(strict_types=1);

namespace App\Painel;

use PDO;

/**
 * Usuários do painel. Perfis: 'admin' (altera e aplica) e 'leitura' (só consulta, a partir da Fase 5).
 */
final class UsuarioRepository
{
    public const MAX_FALHAS = 5;
    public const BLOQUEIO_MINUTOS = 15;
    public const SENHA_MIN = 12;
    public const PERFIS = ['admin', 'leitura'];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM usuarios WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM usuarios WHERE email = ?');
        $stmt->execute([self::normalizarEmail($email)]);
        return $stmt->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->pdo->query(
            'SELECT id, nome, email, perfil, ativo, trocar_senha, bloqueado_ate, ultimo_login_em, criado_em
               FROM usuarios ORDER BY nome'
        )->fetchAll();
    }

    public function create(string $nome, string $email, string $senha, string $perfil, bool $trocarSenha): int
    {
        $email = self::normalizarEmail($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('E-mail inválido.');
        }
        if (trim($nome) === '') {
            throw new \InvalidArgumentException('Informe o nome.');
        }
        if (!in_array($perfil, self::PERFIS, true)) {
            throw new \InvalidArgumentException('Perfil inválido.');
        }
        if ($this->findByEmail($email) !== null) {
            throw new \InvalidArgumentException('Já existe um usuário com esse e-mail.');
        }
        self::assertSenha($senha, $email);

        $this->pdo->prepare(
            'INSERT INTO usuarios (nome, email, senha_hash, perfil, trocar_senha, criado_em) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([trim($nome), $email, self::hash($senha), $perfil, (int) $trocarSenha, self::agora()]);

        return (int) $this->pdo->lastInsertId();
    }

    public function setSenha(int $id, string $senha, bool $trocarSenha): void
    {
        $u = $this->find($id) ?? throw new \RuntimeException('Usuário não encontrado');
        self::assertSenha($senha, (string) $u['email']);

        $this->pdo->prepare(
            'UPDATE usuarios SET senha_hash = ?, trocar_senha = ?, falhas_login = 0, bloqueado_ate = NULL WHERE id = ?'
        )->execute([self::hash($senha), (int) $trocarSenha, $id]);
    }

    public function setAtivo(int $id, bool $ativo): void
    {
        $this->pdo->prepare('UPDATE usuarios SET ativo = ? WHERE id = ?')->execute([(int) $ativo, $id]);
    }

    /** Ao atingir o limite de falhas, bloqueia por alguns minutos e zera o contador. */
    public function registrarFalha(int $id): void
    {
        $u = $this->find($id);
        if ($u === null) {
            return;
        }
        $falhas = (int) $u['falhas_login'] + 1;
        if ($falhas >= self::MAX_FALHAS) {
            $ate = date('Y-m-d H:i:s', time() + self::BLOQUEIO_MINUTOS * 60);
            $this->pdo->prepare('UPDATE usuarios SET falhas_login = 0, bloqueado_ate = ? WHERE id = ?')->execute([$ate, $id]);
            return;
        }
        $this->pdo->prepare('UPDATE usuarios SET falhas_login = ? WHERE id = ?')->execute([$falhas, $id]);
    }

    public function registrarLogin(int $id, ?string $novoHash): void
    {
        $sql = 'UPDATE usuarios SET falhas_login = 0, bloqueado_ate = NULL, ultimo_login_em = ?'
            . ($novoHash !== null ? ', senha_hash = ?' : '') . ' WHERE id = ?';
        $params = $novoHash !== null ? [self::agora(), $novoHash, $id] : [self::agora(), $id];
        $this->pdo->prepare($sql)->execute($params);
    }

    public function desbloquear(int $id): void
    {
        $this->pdo->prepare('UPDATE usuarios SET falhas_login = 0, bloqueado_ate = NULL WHERE id = ?')->execute([$id]);
    }

    /** @param array<string, mixed> $u */
    public static function bloqueado(array $u): bool
    {
        return !empty($u['bloqueado_ate']) && strtotime((string) $u['bloqueado_ate']) > time();
    }

    public static function hash(string $senha): string
    {
        return password_hash($senha, PASSWORD_ARGON2ID);
    }

    public static function assertSenha(string $senha, string $email): void
    {
        if (mb_strlen($senha) < self::SENHA_MIN) {
            throw new \InvalidArgumentException('A senha deve ter pelo menos ' . self::SENHA_MIN . ' caracteres.');
        }
        if (mb_strlen($senha) > 200) {
            throw new \InvalidArgumentException('Senha longa demais.');
        }
        $local = mb_strtolower((string) strstr($email, '@', true));
        if ($local !== '' && str_contains(mb_strtolower($senha), $local)) {
            throw new \InvalidArgumentException('A senha não pode conter o e-mail.');
        }
        if (count(array_unique(mb_str_split($senha))) < 5) {
            throw new \InvalidArgumentException('A senha é repetitiva demais.');
        }
    }

    /** Senha provisória legível (sem caracteres ambíguos), usada na criação e na redefinição. */
    public static function senhaProvisoria(string $email = ''): string
    {
        $alfabeto = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        do {
            $s = '';
            for ($i = 0; $i < 16; $i++) {
                $s .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
            }
            $s = implode('-', str_split($s, 4));
        } while (count(array_unique(str_split($s))) < 8 || !self::senhaValida($s, $email));

        return $s;
    }

    private static function senhaValida(string $senha, string $email): bool
    {
        try {
            self::assertSenha($senha, $email);
            return true;
        } catch (\InvalidArgumentException) {
            return false;
        }
    }

    private static function normalizarEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private static function agora(): string
    {
        return date('Y-m-d H:i:s');
    }
}
