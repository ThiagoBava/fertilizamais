<?php

declare(strict_types=1);

use FertilizaMais\Analise;
use FertilizaMais\Analises;
use FertilizaMais\Banco;
use FertilizaMais\Sessao;

require __DIR__ . '/../src/bootstrap.php';

$usuario = exigir_login();
$repositorio = new Analises(Banco::conexao(), $usuario['usuario']);
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$dados = $id !== null ? $repositorio->buscar($id) : ['dataAnalise' => date('Y-m-d')];
if ($dados === null) {
    nao_encontrado('Análise não encontrada.');
}
$erros = [];

if (recebeu_post()) {
    [$dados, $erros] = Analise::validar($_POST);
    if (!$erros) {
        $salvo = $repositorio->salvar($dados, $id);
        Sessao::avisar('Análise salva.');
        redirecionar('relatorio.php?id=' . $salvo);
    }
    http_response_code(422);
}

pagina('formulario', $id ? 'Editar análise' : 'Nova análise', compact('id', 'dados', 'erros'));
