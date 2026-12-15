<?php

declare(strict_types=1);

namespace App\Painel;

use PDO;

/**
 * Registro de quem fez o quê no painel. Nunca gravar senhas em "detalhes".
 */
final class Auditoria
{
    /** Nome de cada ação para a tela de auditoria. */
    public const ROTULOS = [
        'login_ok' => 'Entrou no painel', 'login_falha' => 'Tentativa de login recusada', 'login_bloqueado' => 'Login bloqueado (muitas tentativas)',
        'login_limite_ip' => 'Login barrado (excesso de tentativas do IP)', 'logout' => 'Saiu do painel',
        'senha_alterada' => 'Trocou a própria senha', 'senha_troca_falha' => 'Errou a senha atual ao trocar a senha',
        'usuario_criado' => 'Criou usuário', 'usuario_perfil' => 'Mudou o perfil de usuário', 'usuario_renomeado' => 'Renomeou usuário',
        'usuario_senha_redefinida' => 'Redefiniu a senha de usuário', 'usuario_desbloqueado' => 'Desbloqueou usuário',
        'usuario_desativado' => 'Desativou usuário', 'usuario_reativado' => 'Reativou usuário',
        'dominio_incluido' => 'Incluiu site', 'dominio_editado' => 'Editou site', 'dominio_desativado' => 'Desativou site', 'dominio_reativado' => 'Reativou site',
        'rede_incluida' => 'Incluiu rede', 'rede_desativada' => 'Desativou rede', 'rede_reativada' => 'Reativou rede',
        'host_incluido' => 'Cadastrou host', 'host_alterado' => 'Alterou host', 'host_excluido' => 'Removeu host',
        'lista_aplicada' => 'Aplicou lista no proxy', 'versao_restaurada' => 'Restaurou versão de lista',
        'ruido_ignorado' => 'Marcou ruído', 'ruido_removido' => 'Removeu regra de ruído',
        'maquina_apelido' => 'Deu nome a máquina', 'logs_exportados' => 'Exportou logs',
    ];

    /** Tipos para o filtro: rótulo => prefixos de ação. */
    public const GRUPOS = [
        'acesso'   => ['Acesso ao painel', ['login_', 'logout', 'senha_']],
        'usuarios' => ['Usuários', ['usuario_']],
        'listas'   => ['Sites, redes e hosts', ['dominio_', 'rede_', 'host_', 'lista_', 'versao_']],
        'outros'   => ['Ruído, nomes e exportações', ['ruido_', 'maquina_', 'logs_']],
    ];

    /** Ações que merecem destaque (tentativas recusadas e bloqueios). */
    public const ALERTAS = ['login_falha', 'login_bloqueado', 'login_limite_ip', 'senha_troca_falha'];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Registros do período [inicio, fim), do mais novo ao mais antigo.
     *
     * @return list<array<string, mixed>>
     */
    public function buscar(int $inicio, int $fim, string $email = '', string $grupo = '', int $limite = 50, int $offset = 0): array
    {
        [$where, $params] = $this->filtro($inicio, $fim, $email, $grupo);
        $stmt = $this->pdo->prepare("SELECT a.*, COALESCE(a.email, u.email) AS pessoa FROM auditoria a LEFT JOIN usuarios u ON u.id = a.usuario_id WHERE {$where} ORDER BY a.id DESC LIMIT " . max(1, $limite) . ' OFFSET ' . max(0, $offset));
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function contar(int $inicio, int $fim, string $email = '', string $grupo = ''): int
    {
        [$where, $params] = $this->filtro($inicio, $fim, $email, $grupo);
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM auditoria a LEFT JOIN usuarios u ON u.id = a.usuario_id WHERE {$where}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** E-mails que aparecem na auditoria (inclusive tentativas com e-mail inexistente). @return list<string> */
    public function pessoas(): array
    {
        return array_map('strval', $this->pdo->query(
            'SELECT DISTINCT COALESCE(a.email, u.email) AS p FROM auditoria a LEFT JOIN usuarios u ON u.id = a.usuario_id WHERE p IS NOT NULL ORDER BY p'
        )->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return array{0: string, 1: list<string|int>} */
    private function filtro(int $inicio, int $fim, string $email, string $grupo): array
    {
        $where = 'a.criado_em >= ? AND a.criado_em < ?';
        $params = [date('Y-m-d H:i:s', $inicio), date('Y-m-d H:i:s', $fim)];
        if ($email !== '') {
            $where .= ' AND COALESCE(a.email, u.email) = ?';
            $params[] = $email;
        }
        if (isset(self::GRUPOS[$grupo])) {
            $ors = [];
            foreach (self::GRUPOS[$grupo][1] as $prefixo) {
                $ors[] = "a.acao LIKE ? ESCAPE '\\'";
                $params[] = str_replace('_', '\\_', $prefixo) . '%';
            }
            $where .= ' AND (' . implode(' OR ', $ors) . ')';
        }
        return [$where, $params];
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
