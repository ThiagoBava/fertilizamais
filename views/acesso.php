<?php // Formulário de login e de criação do primeiro administrador. ?>
<div class="cartao-acesso card shadow-sm mx-auto">
    <div class="card-body p-4">
        <img src="assets/img/logo.webp" alt="FertilizaMais" class="d-block mx-auto mb-3" width="200" height="200">
        <h1 class="h5 text-center mb-3"><?= $instalacao ? 'Crie a conta do administrador' : 'Entrar' ?></h1>
        <?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= e($erro) ?></div><?php endif; ?>
        <form method="post">
            <?= campo_csrf() ?>
            <div class="mb-3">
                <label class="form-label" for="usuario">Usuário</label>
                <input class="form-control" id="usuario" name="usuario" value="<?= e($nome) ?>" autocomplete="username" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="senha">Senha</label>
                <input class="form-control" id="senha" name="senha" type="password" autocomplete="<?= $instalacao ? 'new-password' : 'current-password' ?>" required>
                <?php if ($instalacao): ?><div class="form-text">Mínimo de 8 caracteres.</div><?php endif; ?>
            </div>
            <button class="btn btn-success w-100"><?= $instalacao ? 'Criar conta' : 'Entrar' ?></button>
        </form>
    </div>
</div>
