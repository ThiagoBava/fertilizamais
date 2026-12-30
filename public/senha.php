<?php

declare(strict_types=1);

use FertilizaMais\Banco;
use FertilizaMais\Sessao;
use FertilizaMais\Usuarios;

require __DIR__ . '/../src/bootstrap.php';

$usuario = exigir_login(permitirSenhaFraca: true);
$obrigatoria = Sessao::deveTrocarSenha();
$erro = null;

if (recebeu_post()) {
    try {
        (new Usuarios(Banco::conexao()))->trocarSenha((int) $usuario['id'], (string) ($_POST['atual'] ?? ''), (string) ($_POST['nova'] ?? ''));
        Sessao::senhaTrocada();
        Sessao::avisar('Senha alterada.');
        redirecionar('index.php');
    } catch (DomainException $excecao) {
        $erro = $excecao->getMessage();
    }
}

pagina('senha', 'Trocar senha', compact('obrigatoria', 'erro'));
