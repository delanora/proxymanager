<?php

// Modelo da configuração. A configuração real fica em /etc/proxymanager/config.php
// (root:proxymanager, permissão 640) e NUNCA é versionada.
// SEM SEGREDOS AQUI: segredos ficam em /etc/proxymanager/.env.

return [
    'app' => [
        'env'      => 'production',           // production | development
        'timezone' => 'America/Sao_Paulo',
        'nome'     => 'Proxy VHM',            // exibido no menu e no título
    ],

    'database' => [
        'path' => '/var/lib/proxymanager/proxymanager.db',
    ],

    'squid' => [
        'liberados'  => '/etc/squid/liberados.txt',
        'filtrados'  => '/etc/squid/filtrados.txt',
        'hosts'      => '/etc/squid/hosts-liberados.txt',
        'pid_file'   => '/run/squid.pid',
        'access_log' => '/var/log/squid/access.log',
    ],

    'logs' => [
        // Detalhe de cada requisição (tela de logs) e resumo por hora (gráficos e totais)
        'retencao_dias'        => 90,
        'retencao_resumo_dias' => 400,
    ],

    'aplicar' => [
        // Fila lida pelo aplicador root (proxymanager-aplicar.path) e pasta onde ele devolve o resultado
        'fila'       => '/var/lib/proxymanager/aplicar',
        'resultados' => '/var/lib/proxymanager-resultados',
    ],

    'painel' => [
        // Redes que podem acessar o painel (o Apache também restringe)
        'allowed_networks' => ['172.16.128.0/17', '192.168.5.0/24', '127.0.0.1/32'],
    ],
];
