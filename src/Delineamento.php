<?php

declare(strict_types=1);

namespace FertilizaMais;

/** Legenda do experimento: tratamentos, doses e parcelas. */
final class Delineamento
{
    /** @return list<string> */
    public static function linhas(?string $texto): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $texto) ?: [])));
    }

    /**
     * Cada linha do texto é "nome; dose". As parcelas são numeradas por repetição: 101, 102… 201, 202…
     *
     * @return list<array{codigo:string,nome:string,dose:string,parcelas:list<int>}>
     */
    public static function legenda(int $tratamentos, int $repeticoes, ?string $texto): array
    {
        $linhas = self::linhas($texto);
        // Com 100 tratamentos ou mais, a numeração passa a usar milhares para não repetir parcelas.
        $base = $tratamentos >= 100 ? 1000 : 100;
        $legenda = [];
        for ($t = 1; $t <= $tratamentos; $t++) {
            [$nome, $dose] = array_map('trim', explode(';', ($linhas[$t - 1] ?? '') . ';', 3));
            $legenda[] = [
                'codigo' => 'T' . $t,
                'nome' => $nome !== '' ? $nome : 'Tratamento ' . $t,
                'dose' => $dose,
                'parcelas' => array_map(static fn (int $r): int => $r * $base + $t, range(1, $repeticoes)),
            ];
        }

        return $legenda;
    }
}
