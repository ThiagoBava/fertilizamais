<?php

declare(strict_types=1);

use FertilizaMais\Banco;
use FertilizaMais\Sessao;
use FertilizaMais\Usuarios;

require __DIR__ . '/../src/bootstrap.php';

if (Sessao::usuario()) {
    redirecionar('index.php');
}

$usuarios = new Usuarios(Banco::conexao());
// Sem nenhuma conta, a tela de login vira a criação do primeiro administrador.
$instalacao = !$usuarios->existeAlgum();
$nome = post('usuario');
$erro = null;

if (recebeu_post()) {
    $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
    try {
        if ($instalacao) {
            $usuarios->criar($nome, $senha, 'admin');
        }
        $registro = $usuarios->autenticar($nome, $senha, $_SERVER['REMOTE_ADDR'] ?? '');
        if ($registro) {
            Sessao::entrar($registro, Usuarios::senhaFraca($senha));
            redirecionar('index.php');
        }
        $erro = 'Usuário ou senha inválidos.';
    } catch (DomainException $excecao) {
        $erro = $excecao->getMessage();
    }
}

pagina('acesso', 'Entrar', compact('instalacao', 'nome', 'erro'));
