<?php

declare(strict_types=1);

// Ponto de entrada comum a todas as páginas de public/.

use FertilizaMais\Sessao;

require __DIR__ . '/autoload.php';
require __DIR__ . '/funcoes.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('America/Sao_Paulo');

set_exception_handler(static function (Throwable $erro): void {
    error_log((string) $erro);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo 'Ocorreu um erro inesperado. Tente novamente ou consulte o log do servidor.';
});

header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

Sessao::iniciar();
