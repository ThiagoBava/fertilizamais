<?php

declare(strict_types=1);

use FertilizaMais\Sessao;

require __DIR__ . '/../src/bootstrap.php';

if (recebeu_post()) {
    Sessao::sair();
    redirecionar('login.php');
}
redirecionar('index.php');
