<?php

declare(strict_types=1);

use FertilizaMais\Analise;
use FertilizaMais\Analises;
use FertilizaMais\Banco;
use FertilizaMais\Cultura;
use FertilizaMais\Delineamento;
use FertilizaMais\Interpretacao;
use FertilizaMais\Parametros;
use FertilizaMais\Recomendacao;

require __DIR__ . '/../src/bootstrap.php';

$usuario = exigir_login();
$a = (new Analises(Banco::conexao(), $usuario['usuario']))->buscar((int) ($_GET['id'] ?? 0));
if (!$a) {
    nao_encontrado('Análise não encontrada.');
}

$cultura = (string) $a['tipoCultura'];
$suportada = Cultura::suportada($cultura);
$amostras = $classes = [];
foreach (Parametros::ETAPAS as $etapa) {
    $amostras[$etapa] = Analise::amostra($a, $etapa);
    $classes[$etapa] = $suportada ? Interpretacao::classificar($amostras[$etapa], $cultura) : [];
}
$etapaAtual = Analise::etapaAtual($a);
$atual = $amostras[$etapaAtual];
$calagem = Recomendacao::calagem($atual, $a['sistemaManejo'], Parametros::numero($a['prnt']));
$adubacao = Recomendacao::adubacao($cultura, $atual, $classes[$etapaAtual], Parametros::numero($a['produtividade']), $a['culturaAnterior']);
// Análises da versão 1.0 podem ter números absurdos de tratamentos; nelas a legenda é omitida.
[$t, $r] = [(int) $a['numTratamentos'], (int) $a['numRepeticoes']];
$legenda = $t >= 1 && $t <= 100 && $r >= 1 && $r <= 100 ? Delineamento::legenda($t, $r, $a['tratamentos']) : [];
$impossivel = Analise::temValorImpossivel($a);

pagina('relatorio', 'Relatório', compact(
    'a', 'suportada', 'amostras', 'classes', 'etapaAtual', 'calagem', 'adubacao', 'legenda', 'impossivel'
));
