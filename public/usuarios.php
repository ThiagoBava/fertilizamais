<?php

declare(strict_types=1);

use FertilizaMais\Banco;
use FertilizaMais\Sessao;
use FertilizaMais\Usuarios;

require __DIR__ . '/../src/bootstrap.php';

$idAtual = (int) exigir_admin()['id'];
$repositorio = new Usuarios(Banco::conexao());
$erro = null;

if (recebeu_post()) {
    try {
        if (post('acao') === 'excluir') {
            $repositorio->excluir((int) post('id'), $idAtual);
            Sessao::avisar('Usuário excluído.');
        } else {
            $repositorio->criar(post('usuario'), (string) ($_POST['senha'] ?? ''), post('perfil'));
            Sessao::avisar('Usuário criado.');
        }
        redirecionar('usuarios.php');
    } catch (DomainException $excecao) {
        $erro = $excecao->getMessage();
    }
}

pagina('usuarios', 'Usuários', ['usuarios' => $repositorio->todos(), 'idAtual' => $idAtual, 'erro' => $erro]);
