<?php

declare(strict_types=1);

// Único ponto de entrada PHP exposto pelo Apache.
$app = require dirname(__DIR__) . '/bootstrap/app.php';

$app->handle($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
