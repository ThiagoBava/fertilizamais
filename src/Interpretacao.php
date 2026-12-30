<?php

declare(strict_types=1);

namespace FertilizaMais;

/**
 * Classes de disponibilidade para o RS e SC, válidas para grãos de sequeiro.
 *
 * Fontes (detalhes em docs/fontes-agronomicas.md):
 * - P e K: CQFS-RS/SC (2016), reproduzidas em MISOSUL 2024, Tabelas 3.6 e 3.7.
 * - pH, V, m, MO, Ca, Mg, S e micronutrientes: CQFS-RS/SC (2004), Tabelas 5.1, 5.2, 5.6 e 5.7.
 */
final class Interpretacao
{
    /** Massa de K (mg/dm³) equivalente a 1 cmolc/dm³. */
    private const K_POR_CMOLC = 391.0;

    /** Limites superiores (inclusivos) das quatro primeiras classes, por teor máximo de argila (%). */
    private const FOSFORO = [
        20 => [10, 20, 30, 60],
        40 => [6, 12, 18, 36],
        60 => [4, 8, 12, 24],
        100 => [3, 6, 9, 12],
    ];

    /** Limites superiores das quatro primeiras classes, por CTC máxima (cmolc/dm³). */
    private const POTASSIO = [
        ['ctc' => 7.5, 'limites' => [20, 40, 60, 120]],
        ['ctc' => 15.0, 'limites' => [30, 60, 90, 180]],
        ['ctc' => 30.0, 'limites' => [40, 80, 120, 240]],
        ['ctc' => INF, 'limites' => [45, 90, 135, 270]],
    ];

    /** Limites superiores (inclusivos) de "baixo" e "médio". */
    private const TRES_CLASSES = ['mo' => [2.5, 5.0], 'ca' => [2.0, 4.0], 'mg' => [0.5, 1.0], 's' => [2.0, 5.0]];

    /** Micronutrientes: "baixo" é menor que o primeiro limite; "médio" vai até o segundo, inclusive. */
    private const MICRONUTRIENTES = ['cu' => [0.2, 0.4], 'zn' => [0.2, 0.5], 'b' => [0.1, 0.3], 'mn' => [2.5, 5.0]];

    private const CINCO = ['Muito baixo', 'Baixo', 'Médio', 'Alto', 'Muito alto'];

    /**
     * @param array<string,float|null> $amostra
     * @return array<string,array{classe:string,nota:int}> nota de 0 (pior) a 3 (melhor)
     */
    public static function classificar(array $amostra, string $cultura = ''): array
    {
        $classes = [];
        $definir = static function (string $chave, string $classe, int $nota) use (&$classes): void {
            $classes[$chave] = ['classe' => $classe, 'nota' => $nota];
        };

        if ($amostra['p'] !== null && $amostra['argila'] !== null) {
            foreach (self::FOSFORO as $argilaMaxima => $limites) {
                if ($amostra['argila'] <= $argilaMaxima) {
                    $indice = self::indice($amostra['p'], $limites);
                    $definir('p', self::CINCO[$indice], min($indice, 3));
                    break;
                }
            }
        }
        $ctc = self::ctc($amostra);
        if ($amostra['k'] !== null && $ctc !== null) {
            foreach (self::POTASSIO as $faixa) {
                if ($ctc <= $faixa['ctc']) {
                    $indice = self::indice($amostra['k'], $faixa['limites']);
                    $definir('k', self::CINCO[$indice], min($indice, 3));
                    break;
                }
            }
        }

        $tresClasses = self::TRES_CLASSES;
        if (in_array(Cultura::normalizar($cultura), ['soja', 'feijao'], true)) {
            $tresClasses['s'] = [5.0, 10.0]; // Leguminosas precisam de mais de 10 mg/dm³ de S.
        }
        foreach ($tresClasses as $chave => $limites) {
            if ($amostra[$chave] !== null) {
                $indice = self::indice($amostra[$chave], $limites);
                $definir($chave, ['Baixo', 'Médio', 'Alto'][$indice], $indice + 1);
            }
        }
        foreach (self::MICRONUTRIENTES as $chave => [$baixo, $medio]) {
            if ($amostra[$chave] !== null) {
                $indice = $amostra[$chave] < $baixo ? 0 : ($amostra[$chave] <= $medio ? 1 : 2);
                $definir($chave, ['Baixo', 'Médio', 'Alto'][$indice], $indice + 1);
            }
        }

        if (($ph = $amostra['phH2O']) !== null) {
            // O pH de referência dos grãos é 6,0: por isso "Médio" (5,5 a 6,0) é a melhor nota.
            match (true) {
                $ph <= 5.0 => $definir('phH2O', 'Muito baixo', 0),
                $ph < 5.5 => $definir('phH2O', 'Baixo', 1),
                $ph <= 6.0 => $definir('phH2O', 'Médio', 3),
                default => $definir('phH2O', 'Alto', 2),
            };
        }
        if (($v = self::saturacaoBases($amostra)) !== null) {
            match (true) {
                $v < 45 => $definir('v', 'Muito baixo', 0),
                $v < 65 => $definir('v', 'Baixo', 1),
                $v <= 80 => $definir('v', 'Médio', 2),
                default => $definir('v', 'Alto', 3),
            };
        }
        if (($m = self::saturacaoAluminio($amostra)) !== null) {
            match (true) {
                $m < 1 => $definir('alValor', 'Baixo', 3),
                $m <= 10 => $definir('alValor', 'Médio', 2),
                $m <= 20 => $definir('alValor', 'Alto', 1),
                default => $definir('alValor', 'Muito alto', 0),
            };
        }

        return $classes;
    }

    /** Compara as notas de duas etapas: "melhorou", "piorou", "igual" ou null se não der para comparar. */
    public static function evolucao(?array $antes, ?array $depois): ?string
    {
        if ($antes === null || $depois === null) {
            return null;
        }

        return ['piorou', 'igual', 'melhorou'][($depois['nota'] <=> $antes['nota']) + 1];
    }

    /** CTC a pH 7,0 do laudo ou, na falta dela, Ca + Mg + K + (H + Al). */
    public static function ctc(array $amostra): ?float
    {
        if ($amostra['ctc'] !== null) {
            return $amostra['ctc'];
        }
        $bases = self::somaBases($amostra);
        $ctc = $bases !== null && $amostra['hal'] !== null ? $bases + $amostra['hal'] : 0.0;

        return $ctc > 0 ? $ctc : null;
    }

    /** V (%) = soma de bases / CTC a pH 7,0. Null se o resultado for impossível. */
    public static function saturacaoBases(array $amostra): ?float
    {
        $bases = self::somaBases($amostra);
        $ctc = self::ctc($amostra);
        if ($bases === null || $ctc === null || $bases > $ctc) {
            return null;
        }

        return $bases / $ctc * 100;
    }

    /** m (%) do laudo ou, na falta dele, Al / (soma de bases + Al). */
    public static function saturacaoAluminio(array $amostra): ?float
    {
        if ($amostra['alValor'] !== null) {
            return $amostra['alValor'];
        }
        $bases = self::somaBases($amostra);
        if ($bases === null || $amostra['al'] === null || $bases + $amostra['al'] <= 0) {
            return null;
        }

        return $amostra['al'] / ($bases + $amostra['al']) * 100;
    }

    private static function somaBases(array $amostra): ?float
    {
        if ($amostra['ca'] === null || $amostra['mg'] === null || $amostra['k'] === null) {
            return null;
        }

        return $amostra['ca'] + $amostra['mg'] + $amostra['k'] / self::K_POR_CMOLC;
    }

    private static function indice(float $valor, array $limites): int
    {
        foreach ($limites as $indice => $limite) {
            if ($valor <= $limite) {
                return $indice;
            }
        }

        return count($limites);
    }
}
