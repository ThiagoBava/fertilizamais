<?php
use FertilizaMais\Analise;
use FertilizaMais\Interpretacao;
use FertilizaMais\Parametros;

$etiqueta = require __DIR__ . '/_classe.php';
$linhas = Parametros::TODOS;
$saturacao = ['v' => ['Saturação por bases (V), calculada', '%']];
$linhas = array_slice($linhas, 0, 11, true) + $saturacao + array_slice($linhas, 11, null, true);
foreach ($amostras as $etapa => $amostra) {
    $amostras[$etapa]['v'] = Interpretacao::saturacaoBases($amostra);
    $amostras[$etapa]['alValor'] = Interpretacao::saturacaoAluminio($amostra);
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h3 mb-1">Relatório da análise de solo</h1>
        <p class="text-secondary mb-0">Talhão <?= e($a['talhao']) ?>, grid <?= e($a['grid']) ?> · <?= data_br($a['dataAnalise']) ?></p>
    </div>
    <div class="d-print-none">
        <button type="button" class="btn btn-outline-secondary" data-imprimir><i class="bi bi-printer" aria-hidden="true"></i> Imprimir ou salvar PDF</button>
        <a class="btn btn-outline-secondary" href="analise.php?id=<?= (int) $a['id'] ?>">Editar</a>
    </div>
</div>
<dl class="row card-body border rounded bg-white mx-0 p-3 mb-4 dados">
    <?php foreach ([
        'Cultura' => $a['tipoCultura'],
        'Safra' => $a['periodo'] . ' ' . $a['anoAgricola'],
        'Sistema' => Analise::SISTEMAS[$a['sistemaManejo'] ?? ''] ?? null,
        'Tratamento' => trim((Analise::TRATAMENTOS[$a['tipoTratamento'] ?? ''] ?? '') . ' ' . $a['doseTratamento']),
        'Delineamento' => "{$a['numTratamentos']} tratamentos × {$a['numRepeticoes']} repetições ({$a['numParcelas']} parcelas)",
    ] as $rotulo => $valor): ?>
    <div class="col-sm-6 col-lg-4"><dt><?= $rotulo ?></dt><dd class="mb-2"><?= e($valor ?: '–') ?></dd></div>
    <?php endforeach; ?>
</dl>

<?php if ($impossivel): ?>
<div class="alert alert-warning">Esta análise tem valores impossíveis, como pH acima de 11. Eles aparecem como “–” e não entram na interpretação. Edite a análise para corrigir.</div>
<?php endif; ?>

<h2 class="h4">Recomendação</h2>
<?php if (!$suportada): ?>
<div class="alert alert-info">As tabelas do sistema valem para soja, milho, sorgo, trigo e feijão de sequeiro no RS e em SC. Para “<?= e($a['tipoCultura'] ?: 'cultura não informada') ?>”, o relatório mostra só os valores, sem interpretação.</div>
<?php else: ?>
<p class="text-secondary">Baseada na amostra de <strong><?= $etapaAtual === 'Depois' ? 'depois' : 'antes' ?></strong> do tratamento.</p>
<div class="row g-3 mb-4">
    <div class="col-md-6"><div class="card h-100"><div class="card-body">
        <h3 class="h5">Calagem</h3>
        <?php if ($calagem['situacao'] === 'aplicar'): ?><p class="display-6 mb-1"><?= numero($calagem['dose'], 1) ?> t/ha</p><?php endif; ?>
        <p class="mb-0"><?= e($calagem['mensagem']) ?></p>
    </div></div></div>
    <div class="col-md-6"><div class="card h-100"><div class="card-body">
        <h3 class="h5">Adubação no 1º cultivo</h3>
        <?php if ($adubacao['doses']): ?>
        <table class="table table-sm"><tbody>
        <?php foreach ($adubacao['doses'] as $nutriente => $dose): ?>
            <tr><th scope="row"><?= strtr($nutriente, ['2' => '<sub>2</sub>', '5' => '<sub>5</sub>']) ?></th>
            <td><?= $dose['min'] === $dose['max'] ? numero($dose['max'], 0) : numero($dose['min'], 0) . ' a ' . numero($dose['max'], 0) ?> kg/ha</td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
        <?php foreach ($adubacao['avisos'] as $aviso): ?><p class="small text-secondary mb-1"><?= e($aviso) ?></p><?php endforeach; ?>
    </div></div></div>
</div>
<?php endif; ?>

<h2 class="h4">Antes e depois</h2>
<div class="row g-3 mb-4">
<?php foreach (['phH2O', 'mo', 'p', 'k', 'ca', 'mg'] as $chave):
    $antes = $amostras['Antes'][$chave];
    $depois = $amostras['Depois'][$chave];
    if ($antes === null && $depois === null) {
        continue;
    }
    [$rotulo, $unidade] = Parametros::TODOS[$chave]; ?>
    <div class="col-sm-6 col-lg-4"><div class="card"><div class="card-body">
        <h3 class="h6"><?= e($rotulo . ($unidade ? " ($unidade)" : '')) ?></h3>
        <div class="grafico"><canvas role="img" aria-label="<?= e("$rotulo: antes " . numero($antes) . ', depois ' . numero($depois)) ?>" data-grafico="<?= e(json_encode([$antes, $depois])) ?>"></canvas></div>
    </div></div></div>
<?php endforeach; ?>
</div>
<div class="table-responsive mb-4">
    <table class="table table-sm align-middle">
        <thead class="table-success"><tr><th>Parâmetro</th><th>Antes</th><th>Depois</th><th>Diferença</th><th>Evolução</th></tr></thead>
        <tbody>
        <?php foreach ($linhas as $chave => [$rotulo, $unidade]):
            $antes = $amostras['Antes'][$chave];
            $depois = $amostras['Depois'][$chave];
            if ($antes === null && $depois === null) {
                continue;
            }
            $diferenca = $antes !== null && $depois !== null ? $depois - $antes : null;
            $evolucao = Interpretacao::evolucao($classes['Antes'][$chave] ?? null, $classes['Depois'][$chave] ?? null); ?>
            <tr>
                <th scope="row"><?= e($rotulo) ?> <small class="text-secondary"><?= e($unidade) ?></small></th>
                <td><?= numero($antes) ?> <?= $etiqueta($classes['Antes'][$chave] ?? null) ?></td>
                <td><?= numero($depois) ?> <?= $etiqueta($classes['Depois'][$chave] ?? null) ?></td>
                <td><?= $diferenca === null ? '–' : ($diferenca > 0 ? '+' : '') . numero($diferenca) ?></td>
                <td><?= ['melhorou' => 'Melhorou', 'piorou' => 'Piorou', 'igual' => 'Mesmo nível'][$evolucao] ?? '–' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($legenda): ?>
<h2 class="h4">Legenda do experimento</h2>
<div class="table-responsive mb-4">
    <table class="table table-sm">
        <thead class="table-success"><tr><th>Código</th><th>Tratamento</th><th>Dose</th><th>Parcelas</th></tr></thead>
        <tbody><?php foreach ($legenda as $item): ?>
            <tr><td><?= $item['codigo'] ?></td><td><?= e($item['nome']) ?></td><td><?= e($item['dose'] !== '' ? $item['dose'] : '–') ?></td><td><?= implode(', ', $item['parcelas']) ?></td></tr>
        <?php endforeach; ?></tbody>
    </table>
</div>
<?php endif; ?>
<p class="small text-secondary">Classes e doses: Manual de Calagem e Adubação para os Estados do RS e de SC (CQFS-RS/SC, 2004 e 2016). O resultado apoia a decisão e não substitui a orientação de um engenheiro agrônomo.</p>
<script src="assets/vendor/chartjs/chart.umd.js" defer></script>
<script src="assets/js/graficos.js" defer></script>
