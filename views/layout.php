<?php
$atual = basename($_SERVER['SCRIPT_NAME']);
$menu = [
    'index.php' => ['house', 'Início'],
    'analise.php' => ['plus-circle', 'Nova análise'],
    'analises.php' => ['clipboard-data', 'Análises'],
];
if (($usuario['perfil'] ?? '') === 'admin') {
    $menu['usuarios.php'] = ['people', 'Usuários'];
}
$menu['senha.php'] = ['key', 'Trocar senha'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · FertilizaMais</title>
    <link rel="icon" href="assets/img/logo.webp">
    <link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success d-print-none">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">FertilizaMais</a>
        <?php if ($usuario): ?>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Abrir menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                <?php foreach ($menu as $destino => [$icone, $rotulo]): ?>
                <li class="nav-item">
                    <a class="nav-link<?= $atual === $destino ? ' active' : '' ?>" href="<?= $destino ?>"<?= $atual === $destino ? ' aria-current="page"' : '' ?>>
                        <i class="bi bi-<?= $icone ?>" aria-hidden="true"></i> <?= $rotulo ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
            <form method="post" action="logout.php" class="d-flex align-items-center gap-2">
                <?= campo_csrf() ?>
                <span class="text-white small"><?= e($usuario['usuario']) ?></span>
                <button class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sair</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</nav>
<main class="container py-4">
    <?php foreach ($avisos as $aviso): ?>
        <div class="alert alert-<?= e($aviso['tipo']) ?> d-print-none" role="status"><?= e($aviso['mensagem']) ?></div>
    <?php endforeach; ?>
    <?= $conteudo ?>
</main>
<footer class="container text-secondary small py-3 border-top">FertilizaMais · Sistema de gestão de análises de solo</footer>
<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
