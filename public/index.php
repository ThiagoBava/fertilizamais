<?php

declare(strict_types=1);

use FertilizaMais\Analises;
use FertilizaMais\Banco;

require __DIR__ . '/../src/bootstrap.php';

$usuario = exigir_login();
$total = (new Analises(Banco::conexao(), $usuario['usuario']))->listar()['total'];
pagina('inicio', 'Início', compact('total'));
