<?php

declare(strict_types=1);

use App\Controllers\AplicarController;
use App\Controllers\AuthController;
use App\Controllers\ConfiguracoesController;
use App\Controllers\ContaController;
use App\Controllers\HealthController;
use App\Controllers\HistoricoController;
use App\Controllers\HostsController;
use App\Controllers\InicioController;
use App\Controllers\LiberadosController;
use App\Controllers\LogsController;
use App\Controllers\NegadosController;
use App\Controllers\RedesController;
use App\Controllers\UsuariosController;

/** @var App\Http\Router $router */

$router->get('/health', [HealthController::class, 'index']);

$router->get('/login', [AuthController::class, 'form']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

$router->get('/', [InicioController::class, 'index']);

$router->get('/configuracoes', [ConfiguracoesController::class, 'index']);

$router->get('/conta/senha', [ContaController::class, 'senhaForm']);
$router->post('/conta/senha', [ContaController::class, 'senha']);

// Sites liberados (liberados.txt)
$router->get('/liberados', [LiberadosController::class, 'index']);
$router->get('/liberados/novo', [LiberadosController::class, 'novo']);
$router->post('/liberados', [LiberadosController::class, 'criar']);
$router->get('/liberados/{id}', [LiberadosController::class, 'editar']);
$router->post('/liberados/{id}', [LiberadosController::class, 'salvar']);
$router->post('/liberados/{id}/ativo', [LiberadosController::class, 'ativo']);

// Redes autorizadas (filtrados.txt)
$router->get('/redes', [RedesController::class, 'index']);
$router->get('/redes/nova', [RedesController::class, 'nova']);
$router->post('/redes', [RedesController::class, 'criar']);
$router->get('/redes/{id}', [RedesController::class, 'editar']);
$router->post('/redes/{id}', [RedesController::class, 'salvar']);
$router->post('/redes/{id}/ativo', [RedesController::class, 'ativo']);

// Revisar e aplicar no Squid
$router->get('/aplicar/{lista}', [AplicarController::class, 'revisar']);
$router->post('/aplicar/{lista}', [AplicarController::class, 'aplicar']);

$router->get('/historico', [HistoricoController::class, 'index']);
$router->get('/historico/{id}', [HistoricoController::class, 'ver']);
$router->post('/historico/{id}/restaurar', [HistoricoController::class, 'restaurar']);

// Logs de acesso
$router->get('/logs', [LogsController::class, 'index']);
$router->get('/logs/exportar', [LogsController::class, 'exportar']);
$router->get('/logs/ao-vivo', [LogsController::class, 'aoVivo']);
$router->get('/logs/ao-vivo.json', [LogsController::class, 'aoVivoJson']);
$router->post('/maquinas/apelido', [LogsController::class, 'apelido']);

// Negados e ruído ignorado
$router->get('/negados', [NegadosController::class, 'index']);
$router->get('/negados/ignorar', [NegadosController::class, 'ignorarForm']);
$router->post('/negados/ignorar', [NegadosController::class, 'ignorar']);
$router->get('/negados/ignorados', [NegadosController::class, 'ignorados']);
$router->post('/negados/ignorados/remover', [NegadosController::class, 'remover']);

// Usuários do painel (só admin)
$router->get('/usuarios', [UsuariosController::class, 'index']);
$router->get('/usuarios/novo', [UsuariosController::class, 'novo']);
$router->post('/usuarios', [UsuariosController::class, 'criar']);
$router->get('/usuarios/{id}', [UsuariosController::class, 'editar']);
$router->post('/usuarios/{id}', [UsuariosController::class, 'salvar']);
$router->post('/usuarios/{id}/ativo', [UsuariosController::class, 'ativo']);
$router->post('/usuarios/{id}/senha', [UsuariosController::class, 'senha']);
$router->post('/usuarios/{id}/desbloquear', [UsuariosController::class, 'desbloquear']);

// Hosts (nome por IP e modo Padrão/Liberado)
$router->get('/hosts', [HostsController::class, 'index']);
$router->get('/hosts/novo', [HostsController::class, 'novo']);
$router->post('/hosts', [HostsController::class, 'criar']);
$router->get('/hosts/{id}', [HostsController::class, 'editar']);
$router->post('/hosts/{id}', [HostsController::class, 'salvar']);
$router->post('/hosts/{id}/excluir', [HostsController::class, 'excluir']);
