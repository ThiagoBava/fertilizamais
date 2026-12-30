<?php

declare(strict_types=1);

namespace FertilizaMais;

/** Catálogo único dos parâmetros do laudo: gera formulário, validação, banco e relatório. */
final class Parametros
{
    /**
     * chave => [rótulo, unidade, mínimo aceito, máximo aceito].
     * Os limites só barram erros de digitação; não são faixas agronômicas.
     */
    public const TODOS = [
        'argila' => ['Argila', '%', 0, 100],
        'phH2O' => ['pH em água', '', 2, 11],
        'smp' => ['Índice SMP', '', 3, 9],
        'mo' => ['Matéria orgânica', '%', 0, 100],
        'p' => ['Fósforo (P)', 'mg/dm³', 0, 5000],
        'k' => ['Potássio (K)', 'mg/dm³', 0, 5000],
        'ca' => ['Cálcio (Ca)', 'cmolc/dm³', 0, 100],
        'mg' => ['Magnésio (Mg)', 'cmolc/dm³', 0, 100],
        'al' => ['Alumínio (Al)', 'cmolc/dm³', 0, 100],
        'hal' => ['H + Al', 'cmolc/dm³', 0, 100],
        'ctc' => ['CTC a pH 7,0', 'cmolc/dm³', 0.1, 200],
        'alValor' => ['Saturação por Al (m)', '%', 0, 100],
        'camg' => ['Relação Ca/Mg', '', 0, 1000],
        'cak' => ['Relação Ca/K', '', 0, 1000],
        'mgk' => ['Relação Mg/K', '', 0, 1000],
        's' => ['Enxofre (S)', 'mg/dm³', 0, 5000],
        'cu' => ['Cobre (Cu)', 'mg/dm³', 0, 5000],
        'zn' => ['Zinco (Zn)', 'mg/dm³', 0, 5000],
        'b' => ['Boro (B)', 'mg/dm³', 0, 1000],
        'mn' => ['Manganês (Mn)', 'mg/dm³', 0, 5000],
        'fe' => ['Ferro (Fe)', 'mg/dm³', 0, 50000],
        'ce' => ['Condutividade elétrica', 'mS/cm', 0, 200],
    ];

    public const ETAPAS = ['Antes', 'Depois'];

    /** Converte texto do formulário ou do banco (aceita vírgula decimal). Null se vazio ou não numérico. */
    public static function numero(mixed $valor): ?float
    {
        $texto = str_replace(',', '.', trim((string) $valor));

        return preg_match('/^-?\d+(\.\d+)?$/', $texto) ? (float) $texto : null;
    }

    public static function dentroDoLimite(string $chave, float $valor): bool
    {
        [, , $minimo, $maximo] = self::TODOS[$chave];

        return $valor >= $minimo && $valor <= $maximo;
    }
}
