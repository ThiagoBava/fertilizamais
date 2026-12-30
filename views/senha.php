<h1 class="h3 mb-3">Trocar senha</h1>
<?php if ($obrigatoria): ?><div class="alert alert-warning">Sua senha atual é curta demais. Crie uma nova para continuar.</div><?php endif; ?>
<?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= e($erro) ?></div><?php endif; ?>
<form method="post" class="formulario-curto">
    <?= campo_csrf() ?>
    <div class="mb-3">
        <label class="form-label" for="atual">Senha atual</label>
        <input class="form-control" type="password" id="atual" name="atual" autocomplete="current-password" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="nova">Nova senha</label>
        <input class="form-control" type="password" id="nova" name="nova" minlength="8" autocomplete="new-password" required>
        <div class="form-text">Mínimo de 8 caracteres.</div>
    </div>
    <button class="btn btn-success">Salvar nova senha</button>
</form>
