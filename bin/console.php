#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Comandos de administração pela linha de comando.
 * Rodar SEMPRE como o usuário da aplicação (o banco pertence a ele):
 *
 *   runuser -u proxymanager -- php bin/console.php <comando>
 *
 *   migrate
 *   usuario:criar --usuario=... --nome="..." [--perfil=admin|gerente|leitura]
 *        O login pode ser um nome (joao.silva) ou um e-mail; --email=... também é aceito.
 *        Gera uma senha provisória (exibida uma única vez); a troca é exigida no primeiro acesso.
 *   usuario:listar
 *   usuario:redefinir-senha <login>     nova senha provisória, troca exigida no próximo acesso
 *   usuario:desbloquear <login>
 *   usuario:ativar <login> | usuario:desativar <login>
 *   logs:importar [--silencioso]
 *        Importa as linhas novas do access.log (roda a cada minuto pelo proxymanager-logs.timer).
 *   listas:importar [--forcar]
 *        Carrega no painel o liberados.txt e o filtrados.txt em uso (só se o painel estiver vazio,
 *        a menos que --forcar). Comentários "# Grupo" viram grupos.
 */

use App\Config;
use App\Listas\ArquivoLista;
use App\Database\Migrator;
use App\Painel\UsuarioRepository;
use App\Services;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__) . '/vendor/autoload.php';

$fail = static function (string $msg): never {
    fwrite(STDERR, "ERRO: {$msg}\n");
    exit(1);
};

if (function_exists('posix_geteuid') && posix_geteuid() === 0 && getenv('PROXYMANAGER_PERMITIR_ROOT') !== '1') {
    $fail('não rode como root (o banco passaria a ter arquivos do root). Use: runuser -u proxymanager -- php bin/console.php ...');
}

$app = new Services(Config::load(getenv('PROXYMANAGER_CONFIG') ?: '/etc/proxymanager/config.php'));
date_default_timezone_set((string) $app->config->get('app.timezone', 'America/Sao_Paulo'));

$cmd = $argv[1] ?? '';
$args = [];
$pos = [];
foreach (array_slice($argv, 2) as $a) {
    if (preg_match('/^--([a-z-]+)=(.*)$/s', $a, $m)) {
        $args[$m[1]] = $m[2];
    } else {
        $pos[] = $a;
    }
}

$usuarioPorEmail = static function (string $email) use ($app, $fail): array {
    return $app->usuarios()->findByEmail($email) ?? $fail("usuário não encontrado: {$email}");
};

$registrar = static function (string $acao, ?int $id, string $email) use ($app): void {
    $app->auditoria()->log(null, null, $acao, $email, ['origem' => 'console', 'usuario_id' => $id]);
};

try {
    switch ($cmd) {
        case 'migrate':
            $done = (new Migrator($app->db(), dirname(__DIR__) . '/database/migrations'))->run();
            echo $done ? 'Aplicadas: ' . implode(', ', $done) . "\n" : "Nenhuma migration pendente.\n";
            break;

        case 'usuario:criar':
            $email = $args['usuario'] ?? $args['email'] ?? $fail('--usuario obrigatório');
            $nome = $args['nome'] ?? $fail('--nome obrigatório');
            $perfil = $args['perfil'] ?? 'admin';
            $senha = UsuarioRepository::senhaProvisoria(mb_strtolower(trim($email)));
            $id = $app->usuarios()->create($nome, $email, $senha, $perfil, true);
            $registrar('usuario_criado', $id, $email);
            echo "Usuário criado (id {$id}, perfil {$perfil}).\n";
            echo "Senha provisória (exibida só agora; a troca será exigida no primeiro acesso):\n\n    {$senha}\n\n";
            break;

        case 'usuario:listar':
            foreach ($app->usuarios()->all() as $u) {
                printf(
                    "%3d  %-30s %-28s %-8s %s%s%s  último acesso: %s\n",
                    $u['id'], $u['email'], mb_strimwidth((string) $u['nome'], 0, 28), $u['perfil'],
                    (int) $u['ativo'] ? 'ativo' : 'INATIVO',
                    (int) $u['trocar_senha'] ? ', troca de senha pendente' : '',
                    UsuarioRepository::bloqueado($u) ? ', BLOQUEADO' : '',
                    $u['ultimo_login_em'] ?? 'nunca',
                );
            }
            break;

        case 'usuario:redefinir-senha':
            $u = $usuarioPorEmail($pos[0] ?? $fail('informe o usuário'));
            $senha = UsuarioRepository::senhaProvisoria((string) $u['email']);
            $app->usuarios()->setSenha((int) $u['id'], $senha, true);
            $registrar('senha_redefinida', (int) $u['id'], (string) $u['email']);
            echo "Senha provisória (exibida só agora; a troca será exigida no próximo acesso):\n\n    {$senha}\n\n";
            break;

        case 'usuario:desbloquear':
            $u = $usuarioPorEmail($pos[0] ?? $fail('informe o usuário'));
            $app->usuarios()->desbloquear((int) $u['id']);
            $registrar('usuario_desbloqueado', (int) $u['id'], (string) $u['email']);
            echo "Desbloqueado.\n";
            break;

        case 'usuario:ativar':
        case 'usuario:desativar':
            $u = $usuarioPorEmail($pos[0] ?? $fail('informe o usuário'));
            $ativo = $cmd === 'usuario:ativar';
            $app->usuarios()->setAtivo((int) $u['id'], $ativo);
            $registrar($ativo ? 'usuario_ativado' : 'usuario_desativado', (int) $u['id'], (string) $u['email']);
            echo $ativo ? "Ativado.\n" : "Desativado.\n";
            break;

        case 'logs:importar':
            $trava = fopen(dirname($app->dbPath()) . '/importador.lock', 'c');
            if ($trava === false || !flock($trava, LOCK_EX | LOCK_NB)) {
                $fail('outra importação está em andamento.');
            }
            $r = $app->importador()->executar();
            if (!in_array('--silencioso', $pos, true) || $r['ignoradas'] > 0 || $r['rotacao']) {
                echo "Importadas: {$r['linhas']}; ignoradas: {$r['ignoradas']}; removidas pela retenção: {$r['removidas']}"
                    . ($r['rotacao'] ? '; rotação do log detectada' : '') . "\n";
            }
            break;

        case 'listas:importar':
            $forcar = in_array('--forcar', $pos, true) || isset($args['forcar']);
            $arquivos = $app->arquivosSquid();
            $lib = $app->liberadosRepo();
            if ($lib->total() > 0 && !$forcar) {
                echo "Sites liberados: o painel já tem dados; nada importado (use --forcar para substituir).\n";
            } else {
                $c = file_get_contents($arquivos['liberados']) ?: $fail('não foi possível ler ' . $arquivos['liberados']);
                $r = $lib->substituir(ArquivoLista::grupos($c), 'importacao', 'importado');
                echo "Sites liberados: {$r['ativas']} ativos importados.\n";
                if ($r['cobertas']) {
                    echo '  Entraram desativados por já estarem cobertos por outra regra: ' . implode(', ', $r['cobertas']) . "\n";
                }
                if ($r['invalidas']) {
                    echo '  Ignorados por formato inválido: ' . implode(', ', $r['invalidas']) . "\n";
                }
            }
            $redes = $app->redes();
            if ($redes->total() > 0 && !$forcar) {
                echo "Redes: o painel já tem dados; nada importado.\n";
            } else {
                $c = file_get_contents($arquivos['filtrados']) ?: $fail('não foi possível ler ' . $arquivos['filtrados']);
                $r = $redes->substituir(ArquivoLista::entradas($c), 'importacao', 'importado');
                echo "Redes: {$r['ativas']} ativas importadas.\n";
                if ($r['invalidas']) {
                    echo '  Ignoradas por formato inválido: ' . implode(', ', $r['invalidas']) . "\n";
                }
            }
            break;

        default:
            $fail("comando desconhecido: '{$cmd}'. Veja o cabeçalho de bin/console.php.");
    }
} catch (InvalidArgumentException $e) {
    $fail($e->getMessage());
} catch (Throwable $e) {
    $fail($e::class . ': ' . $e->getMessage());
}
