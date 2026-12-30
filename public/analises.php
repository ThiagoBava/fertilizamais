<?php

declare(strict_types=1);

use FertilizaMais\Analises;
use FertilizaMais\Banco;
use FertilizaMais\Sessao;

require __DIR__ . '/../src/bootstrap.php';

$usuario = exigir_login();
$repositorio = new Analises(Banco::conexao(), $usuario['usuario']);

if (recebeu_post()) {
    if ($repositorio->excluir((int) post('excluir'))) {
        Sessao::avisar('Análise excluída.');
    }
    redirecionar('analises.php');
}

$busca = is_string($_GET['busca'] ?? null) ? trim($_GET['busca']) : '';
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
['itens' => $itens, 'total' => $total] = $repositorio->listar($busca, $pagina);
$paginas = (int) ceil($total / Analises::POR_PAGINA);

pagina('analises', 'Análises', compact('itens', 'busca', 'pagina', 'paginas'));
