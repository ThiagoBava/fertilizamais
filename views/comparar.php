<?php
use FertilizaMais\Analise;
use FertilizaMais\Interpretacao;
use FertilizaMais\Parametros;

$etiqueta = require __DIR__ . '/_classe.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Comparação entre tratamentos</h1>
    <a class="btn btn-outline-secondary d-print-none" href="analises.php">Voltar às análises</a>
</div>
<p class="text-secondary">Cada célula mostra antes → depois, com a classe final e a diferença. A comparação é descritiva: não há teste estatístico.</p>
<div class="table-responsive">
    <table class="table table-bordered table-sm align-middle">
        <thead class="table-success"><tr><th>Parâmetro</th>
        <?php foreach ($colunas as $c): ?>
            <th><a href="relatorio.php?id=<?= (int) $c['analise']['id'] ?>"><?= e(Analise::TRATAMENTOS[$c['analise']['tipoTratamento'] ?? ''] ?? 'Tratamento não informado') ?></a>
                <div class="small fw-normal"><?= e(implode(' · ', array_filter([$c['analise']['doseTratamento'], 'Talhão ' . $c['analise']['talhao'], $c['analise']['tipoCultura']]))) ?><br><?= data_br($c['analise']['dataAnalise']) ?></div></th>
        <?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach (Parametros::TODOS as $chave => [$rotulo, $unidade]):
            $temValor = false;
            foreach ($colunas as $c) {
                $temValor = $temValor || $c['antes'][$chave] !== null || $c['depois'][$chave] !== null;
            }
            if (!$temValor) {
                continue;
            } ?>
            <tr><th scope="row"><?= e($rotulo) ?> <small class="text-secondary"><?= e($unidade) ?></small></th>
            <?php foreach ($colunas as $c):
                $antes = $c['antes'][$chave];
                $depois = $c['depois'][$chave];
                $diferenca = $antes !== null && $depois !== null ? $depois - $antes : null; ?>
                <td><?= numero($antes) ?> → <?= numero($depois) ?> <?= $etiqueta($c['classes'][$chave] ?? null) ?>
                    <?php if ($diferenca !== null): ?><div class="small text-secondary"><?= ($diferenca > 0 ? '+' : '') . numero($diferenca) ?></div><?php endif; ?></td>
            <?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
