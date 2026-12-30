<?php
use FertilizaMais\Analise;
use FertilizaMais\Cultura;
use FertilizaMais\Parametros;

$campo = static function (string $nome, string $rotulo, string $atributos = '', string $ajuda = '') use ($dados, $erros): void {
    $erro = $erros[$nome] ?? null;
    echo '<label class="form-label" for="' . $nome . '">' . e($rotulo) . '</label>';
    echo '<input class="form-control' . ($erro ? ' is-invalid' : '') . '" id="' . $nome . '" name="' . $nome . '" value="' . e($dados[$nome] ?? '') . '" ' . $atributos . '>';
    echo $erro ? '<div class="invalid-feedback">' . e($erro) . '</div>' : '';
    echo $ajuda !== '' ? '<div class="form-text">' . e($ajuda) . '</div>' : '';
};
$selecao = static function (string $nome, string $rotulo, array $opcoes) use ($dados): void {
    echo '<label class="form-label" for="' . $nome . '">' . e($rotulo) . '</label><select class="form-select" id="' . $nome . '" name="' . $nome . '"><option value="">Não informado</option>';
    foreach ($opcoes as $valor => $texto) {
        echo '<option value="' . $valor . '"' . (($dados[$nome] ?? null) === $valor ? ' selected' : '') . '>' . e($texto) . '</option>';
    }
    echo '</select>';
};
?>
<h1 class="h3 mb-3"><?= $id ? 'Editar análise' : 'Nova análise' ?></h1>
<?php if ($erros): ?>
<div class="alert alert-danger" role="alert">
    <strong>Revise os campos abaixo:</strong>
    <ul class="mb-0"><?php foreach ($erros as $mensagem): ?><li><?= e($mensagem) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>
<form method="post" novalidate>
    <?= campo_csrf() ?>
    <fieldset class="card card-body mb-4">
        <legend class="h5">Identificação</legend>
        <div class="row g-3">
            <div class="col-sm-6 col-lg-4"><?php $campo('talhao', 'Talhão', 'maxlength="60" required') ?></div>
            <div class="col-sm-6 col-lg-4"><?php $campo('grid', 'Grid', 'maxlength="60" required') ?></div>
            <div class="col-sm-6 col-lg-4"><?php $campo('dataAnalise', 'Data da análise', 'type="date" required') ?></div>
            <div class="col-sm-6 col-lg-4"><?php $campo('periodo', 'Período', 'maxlength="60" placeholder="Ex.: Verão" required') ?></div>
            <div class="col-sm-6 col-lg-4"><?php $campo('anoAgricola', 'Ano agrícola', 'maxlength="60" placeholder="Ex.: 2026/27" required') ?></div>
            <div class="col-sm-6 col-lg-4">
                <?php $campo('tipoCultura', 'Cultura', 'maxlength="60" list="culturas" required', 'Há interpretação para ' . mb_strtolower(implode(', ', Cultura::SUPORTADAS)) . '.') ?>
                <datalist id="culturas"><?php foreach (Cultura::SUPORTADAS as $nome): ?><option value="<?= $nome ?>"><?php endforeach; ?></datalist>
            </div>
        </div>
    </fieldset>
    <fieldset class="card card-body mb-4">
        <legend class="h5">Manejo <small class="text-secondary">(opcional, usado nas recomendações)</small></legend>
        <div class="row g-3">
            <div class="col-md-6"><?php $selecao('sistemaManejo', 'Sistema de manejo', Analise::SISTEMAS) ?></div>
            <div class="col-md-6"><?php $selecao('culturaAnterior', 'Cultura anterior', Analise::ANTERIORES) ?></div>
            <div class="col-md-6"><?php $campo('produtividade', 'Produtividade esperada (t/ha)', 'inputmode="decimal"') ?></div>
            <div class="col-md-6"><?php $campo('prnt', 'PRNT do calcário (%)', 'inputmode="decimal"', 'Sem valor, a dose considera PRNT de 100%.') ?></div>
        </div>
    </fieldset>
    <fieldset class="card card-body mb-4">
        <legend class="h5">Delineamento experimental</legend>
        <div class="row g-3">
            <div class="col-md-6"><?php $campo('numTratamentos', 'Número de tratamentos', 'type="number" min="1" max="100" required') ?></div>
            <div class="col-md-6"><?php $campo('numRepeticoes', 'Número de repetições', 'type="number" min="1" max="100" required', 'O número de parcelas é calculado: tratamentos × repetições.') ?></div>
            <div class="col-md-6"><?php $selecao('tipoTratamento', 'Tratamento desta amostra', Analise::TRATAMENTOS) ?></div>
            <div class="col-md-6"><?php $campo('doseTratamento', 'Dose aplicada nesta amostra', 'maxlength="60" placeholder="Ex.: 300 kg/ha"') ?></div>
            <div class="col-12">
                <label class="form-label" for="tratamentos">Lista de tratamentos para a legenda</label>
                <textarea class="form-control<?= isset($erros['tratamentos']) ? ' is-invalid' : '' ?>" id="tratamentos" name="tratamentos" rows="3" placeholder="Testemunha; 0&#10;Composto orgânico; 5 t/ha"><?= e($dados['tratamentos'] ?? '') ?></textarea>
                <div class="form-text">Opcional. Um tratamento por linha, no formato “nome; dose”.</div>
            </div>
        </div>
    </fieldset>
    <div class="card card-body mb-4">
        <h2 class="h5">Resultados do laudo</h2>
        <p class="text-secondary">Deixe em branco o que o laudo não trouxer. Vírgula e ponto são aceitos como decimal.</p>
        <div class="table-responsive">
            <table class="table table-sm align-middle tabela-laudo">
                <thead><tr><th>Parâmetro</th><th>Antes do tratamento</th><th>Depois do tratamento</th></tr></thead>
                <tbody>
                <?php foreach (Parametros::TODOS as $chave => [$rotulo, $unidade]): ?>
                    <tr>
                        <th scope="row"><?= e($rotulo) ?><?php if ($unidade): ?> <small class="text-secondary"><?= e($unidade) ?></small><?php endif; ?></th>
                        <?php foreach (Parametros::ETAPAS as $etapa): $nome = $chave . $etapa; $valor = $dados[$nome] ?? ''; ?>
                        <td><input class="form-control form-control-sm<?= isset($erros[$nome]) ? ' is-invalid' : '' ?>" name="<?= $nome ?>" inputmode="decimal" aria-label="<?= e("$rotulo, $etapa") ?>" value="<?= e(str_replace('.', ',', (string) $valor)) ?>"></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <button class="btn btn-success">Salvar e ver relatório</button>
    <a class="btn btn-outline-secondary" href="<?= $id ? 'relatorio.php?id=' . $id : 'analises.php' ?>">Cancelar</a>
</form>
