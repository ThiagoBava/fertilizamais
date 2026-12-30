<?php
/** Etiqueta com a classe de um parâmetro. A cor segue a nota; o texto sempre acompanha. */
return static function (?array $classe): string {
    if ($classe === null) {
        return '';
    }
    $cor = ['text-bg-danger', 'text-bg-warning', 'text-bg-info', 'text-bg-success'][$classe['nota']];

    return '<span class="badge ' . $cor . '">' . e($classe['classe']) . '</span>';
};
