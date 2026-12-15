<?php

declare(strict_types=1);

namespace App\Painel;

use PDO;

/**
 * Usuários do painel. Perfis: 'admin' (tudo), 'gerente' (sites, hosts e ruído; sem auditoria, usuários
 * nem redes autorizadas) e 'leitura' (só consulta).
 *
 * Login: um nome de usuário (ex.: joao.silva) ou um e-mail. Fica na coluna "email" (nome histórico), única e
 * em minúsculas.
 *
 * Regra de segurança: sempre sobra ao menos um admin ativo (não dá para desativar nem rebaixar o último).
 */
final class UsuarioRepository
{
    public const MAX_FALHAS = 5;
    public const BLOQUEIO_MINUTOS = 15;
    public const SENHA_MIN = 8;
    public const PERFIS = ['admin', 'gerente', 'leitura'];
    public const ROTULOS = ['admin' => 'Administrador', 'gerente' => 'Gerente', 'leitura' => 'Só consulta'];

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
        if (!self::loginValido($email)) {
            throw new \InvalidArgumentException('Usuário inválido. Use de 3 a 32 letras sem acento, números, ponto, hífen ou sublinhado (ex.: joao.silva), ou um e-mail.');
        }
        if (trim($nome) === '') {
            throw new \InvalidArgumentException('Informe o nome.');
        }
        if (!in_array($perfil, self::PERFIS, true)) {
            throw new \InvalidArgumentException('Perfil inválido.');
        }
        if ($this->findByEmail($email) !== null) {
            throw new \InvalidArgumentException('Já existe um usuário com esse login.');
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

    public function setNome(int $id, string $nome): void
    {
        $nome = trim($nome);
        if ($nome === '' || mb_strlen($nome) > 120) {
            throw new \InvalidArgumentException('Informe o nome (até 120 caracteres).');
        }
        $this->pdo->prepare('UPDATE usuarios SET nome = ? WHERE id = ?')->execute([$nome, $id]);
    }

    public function setPerfil(int $id, string $perfil): void
    {
        if (!in_array($perfil, self::PERFIS, true)) {
            throw new \InvalidArgumentException('Perfil inválido.');
        }
        $u = $this->find($id) ?? throw new \InvalidArgumentException('Usuário não encontrado.');
        if ($perfil !== 'admin' && $this->ultimoAdminAtivo($u)) {
            throw new \InvalidArgumentException('Este é o único administrador ativo. Promova outro antes de mudar este perfil.');
        }
        $this->pdo->prepare('UPDATE usuarios SET perfil = ? WHERE id = ?')->execute([$perfil, $id]);
    }

    /** Ativa ou desativa respeitando a regra do último admin (o console usa setAtivo direto, para emergência). */
    public function alterarAtivo(int $id, bool $ativo): void
    {
        $u = $this->find($id) ?? throw new \InvalidArgumentException('Usuário não encontrado.');
        if (!$ativo && $this->ultimoAdminAtivo($u)) {
            throw new \InvalidArgumentException('Este é o único administrador ativo e não pode ser desativado.');
        }
        $this->setAtivo($id, $ativo);
    }

    public function adminsAtivos(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM usuarios WHERE perfil = 'admin' AND ativo = 1")->fetchColumn();
    }

    /** @param array<string, mixed> $u */
    private function ultimoAdminAtivo(array $u): bool
    {
        return $u['perfil'] === 'admin' && (int) $u['ativo'] === 1 && $this->adminsAtivos() <= 1;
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

    /** Nome de usuário (3 a 32: a-z, 0-9, ponto, hífen, sublinhado; começa com letra ou número) ou e-mail. */
    public static function loginValido(string $login): bool
    {
        return str_contains($login, '@')
            ? filter_var($login, FILTER_VALIDATE_EMAIL) !== false
            : preg_match('/^[a-z0-9][a-z0-9._-]{2,31}$/D', $login) === 1;
    }

    public static function assertSenha(string $senha, string $email): void
    {
        if (mb_strlen($senha) < self::SENHA_MIN) {
            throw new \InvalidArgumentException('A senha deve ter pelo menos ' . self::SENHA_MIN . ' caracteres.');
        }
        if (mb_strlen($senha) > 200) {
            throw new \InvalidArgumentException('Senha longa demais.');
        }
        $local = mb_strtolower(str_contains($email, '@') ? (string) strstr($email, '@', true) : trim($email));
        if ($local !== '' && str_contains(mb_strtolower($senha), $local)) {
            throw new \InvalidArgumentException('A senha não pode conter o usuário.');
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
