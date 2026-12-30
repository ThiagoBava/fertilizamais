<?php

declare(strict_types=1);

use FertilizaMais\Analise;
use FertilizaMais\Analises;
use FertilizaMais\Banco;
use FertilizaMais\Cultura;
use FertilizaMais\Interpretacao;
use FertilizaMais\Sessao;

require __DIR__ . '/../src/bootstrap.php';

$usuario = exigir_login();
$ids = array_unique(array_map('intval', array_filter((array) ($_GET['ids'] ?? []), 'is_string')));
if (count($ids) < 2 || count($ids) > 4) {
    Sessao::avisar('Selecione de 2 a 4 análises para comparar.', 'warning');
    redirecionar('analises.php');
}

$repositorio = new Analises(Banco::conexao(), $usuario['usuario']);
$colunas = [];
foreach ($ids as $id) {
    $analise = $repositorio->buscar($id) ?? nao_encontrado('Uma das análises não foi encontrada.');
    $cultura = (string) $analise['tipoCultura'];
    $depois = Analise::amostra($analise, 'Depois');
    $colunas[] = [
        'analise' => $analise,
        'antes' => Analise::amostra($analise, 'Antes'),
        'depois' => $depois,
        'classes' => Cultura::suportada($cultura) ? Interpretacao::classificar($depois, $cultura) : [],
    ];
}

pagina('comparar', 'Comparação', compact('colunas'));
