<h1 class="h3 mb-3">Usuários</h1>
<?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= e($erro) ?></div><?php endif; ?>
<form method="post" class="row g-3 align-items-end mb-4">
    <?= campo_csrf() ?>
    <input type="hidden" name="acao" value="criar">
    <div class="col-md-4"><label class="form-label" for="usuario">Novo usuário</label><input class="form-control" id="usuario" name="usuario" maxlength="40" autocomplete="off" required></div>
    <div class="col-md-3"><label class="form-label" for="senha">Senha</label><input class="form-control" id="senha" name="senha" type="password" minlength="8" autocomplete="new-password" required></div>
    <div class="col-md-3"><label class="form-label" for="perfil">Perfil</label>
        <select class="form-select" id="perfil" name="perfil"><option value="usuario">Usuário</option><option value="admin">Administrador</option></select></div>
    <div class="col-md-2"><button class="btn btn-success w-100">Adicionar</button></div>
</form>
<div class="table-responsive">
    <table class="table align-middle">
        <thead class="table-success"><tr><th>Usuário</th><th>Perfil</th><th>Análises</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($usuarios as $item): ?>
            <tr>
                <td><?= e($item['usuario']) ?></td>
                <td><?= $item['perfil'] === 'admin' ? 'Administrador' : 'Usuário' ?></td>
                <td><?= (int) $item['analises'] ?></td>
                <td>
                <?php if ((int) $item['id'] === $idAtual): ?>
                    <span class="text-secondary">Sua conta</span>
                <?php elseif ($item['analises'] > 0): ?>
                    <span class="text-secondary">Tem análises</span>
                <?php else: ?>
                    <form method="post" data-confirmar="Excluir o usuário <?= e($item['usuario']) ?>?">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <button class="btn btn-outline-danger btn-sm">Excluir</button>
                    </form>
                <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
