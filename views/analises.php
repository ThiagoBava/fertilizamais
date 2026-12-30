<?php
use FertilizaMais\Analise;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Minhas análises</h1>
    <a class="btn btn-success" href="analise.php"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nova análise</a>
</div>
<form method="get" class="input-group mb-3" role="search">
    <input class="form-control" type="search" name="busca" value="<?= e($busca) ?>" placeholder="Buscar por talhão, cultura, período ou ano" aria-label="Buscar análises">
    <button class="btn btn-outline-success">Buscar</button>
</form>
<?php if (!$itens): ?>
    <div class="alert alert-info"><?= $busca !== '' ? 'Nenhuma análise encontrada para essa busca.' : 'Nenhuma análise cadastrada ainda.' ?></div>
<?php else: ?>
<form method="get" action="comparar.php" id="comparar"></form>
<div class="table-responsive">
    <table class="table table-striped align-middle">
        <thead class="table-success"><tr><th><span class="visually-hidden">Comparar</span></th><th>Data</th><th>Talhão</th><th>Grid</th><th>Cultura</th><th>Período</th><th>Tratamento</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($itens as $item): ?>
            <tr>
                <td><input class="form-check-input" type="checkbox" form="comparar" name="ids[]" value="<?= (int) $item['id'] ?>" aria-label="Comparar análise <?= (int) $item['id'] ?>"></td>
                <td><?= data_br($item['dataAnalise']) ?></td>
                <td><?= e($item['talhao']) ?></td>
                <td><?= e($item['grid']) ?></td>
                <td><?= e($item['tipoCultura'] ?: '–') ?></td>
                <td><?= e($item['periodo'] . ' ' . $item['anoAgricola']) ?></td>
                <td><?= e(Analise::TRATAMENTOS[$item['tipoTratamento'] ?? ''] ?? '–') ?></td>
                <td class="text-nowrap">
                    <a class="btn btn-outline-success btn-sm" href="relatorio.php?id=<?= (int) $item['id'] ?>">Ver</a>
                    <a class="btn btn-outline-secondary btn-sm" href="analise.php?id=<?= (int) $item['id'] ?>">Editar</a>
                    <form method="post" class="d-inline" data-confirmar="Excluir esta análise? Não é possível desfazer.">
                        <?= campo_csrf() ?><input type="hidden" name="excluir" value="<?= (int) $item['id'] ?>">
                        <button class="btn btn-outline-danger btn-sm">Excluir</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="d-flex justify-content-between align-items-center">
    <button class="btn btn-outline-success" form="comparar">Comparar selecionadas (2 a 4)</button>
    <?php if ($paginas > 1): ?>
    <nav aria-label="Páginas"><ul class="pagination mb-0">
        <?php for ($p = 1; $p <= $paginas; $p++): ?>
        <li class="page-item<?= $p === $pagina ? ' active' : '' ?>"><a class="page-link" href="?<?= e(http_build_query(['busca' => $busca, 'pagina' => $p])) ?>"><?= $p ?></a></li>
        <?php endfor; ?>
    </ul></nav>
    <?php endif; ?>
</div>
<?php endif; ?>
