<h1 class="visually-hidden">Início</h1>
<div id="banner" class="carousel slide rounded overflow-hidden mb-4" data-bs-ride="carousel">
    <div class="carousel-inner">
        <?php for ($i = 1; $i <= 3; $i++): ?>
        <div class="carousel-item<?= $i === 1 ? ' active' : '' ?>">
            <img src="assets/img/banner<?= $i ?>.webp" class="d-block w-100" width="1600" height="524" alt=""<?= $i > 1 ? ' loading="lazy"' : '' ?>>
        </div>
        <?php endfor; ?>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#banner" data-bs-slide="prev"><span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Anterior</span></button>
    <button class="carousel-control-next" type="button" data-bs-target="#banner" data-bs-slide="next"><span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Próximo</span></button>
</div>
<div class="row g-4">
    <?php foreach ([
        ['analise.php', 'nova-analise', 'Cadastrar uma nova análise', 'Informe o laudo e receba a interpretação do solo.'],
        ['analises.php', 'analises-existentes', 'Análises existentes', $total === 1 ? '1 análise cadastrada.' : "$total análises cadastradas."],
    ] as [$destino, $imagem, $rotulo, $texto]): ?>
    <div class="col-md-6">
        <div class="card h-100 shadow-sm">
            <img src="assets/img/<?= $imagem ?>.webp" class="card-img-top" width="620" height="160" alt="">
            <div class="card-body text-center">
                <h2 class="h5"><?= $rotulo ?></h2>
                <p class="text-secondary"><?= e($texto) ?></p>
                <a class="btn btn-success stretched-link" href="<?= $destino ?>">Acessar</a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
