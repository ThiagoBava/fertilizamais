<?php

// Autoload próprio: o sistema roda no XAMPP sem precisar do Composer.
// O Composer só é necessário para executar os testes.
spl_autoload_register(static function (string $classe): void {
    $prefixo = 'FertilizaMais\\';
    if (!str_starts_with($classe, $prefixo)) {
        return;
    }
    $arquivo = __DIR__ . '/' . str_replace('\\', '/', substr($classe, strlen($prefixo))) . '.php';
    if (is_file($arquivo)) {
        require $arquivo;
    }
});
