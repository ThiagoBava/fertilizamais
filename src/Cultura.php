<?php

declare(strict_types=1);

namespace FertilizaMais;

final class Cultura
{
    /** Grãos de sequeiro com pH de referência 6,0, cobertos pelas tabelas usadas no sistema. */
    public const SUPORTADAS = [
        'soja' => 'Soja',
        'milho' => 'Milho',
        'sorgo' => 'Sorgo',
        'trigo' => 'Trigo',
        'feijao' => 'Feijão',
    ];

    public static function normalizar(string $nome): string
    {
        return strtr(mb_strtolower(trim($nome)), ['ã' => 'a', 'á' => 'a', 'é' => 'e', 'ê' => 'e', 'ç' => 'c', 'õ' => 'o', 'ó' => 'o']);
    }

    public static function suportada(string $nome): bool
    {
        return isset(self::SUPORTADAS[self::normalizar($nome)]);
    }
}
