<?php

declare(strict_types=1);

namespace FertilizaMais;

/** Calagem e adubação para grãos de sequeiro no RS e SC. Fontes em docs/fontes-agronomicas.md. */
final class Recomendacao
{
    /**
     * Calcário (t/ha, PRNT 100%) para elevar o pH em água a 6,0 na camada de 0 a 20 cm, por índice SMP x 10.
     * CQFS-RS/SC (2016), reproduzida em MISOSUL 2024, Tabela 3.1.
     */
    private const SMP_PH6 = [
        44 => 21.0, 45 => 17.3, 46 => 15.1, 47 => 13.3, 48 => 11.9, 49 => 10.7, 50 => 9.9, 51 => 9.1, 52 => 8.3,
        53 => 7.5, 54 => 6.8, 55 => 6.1, 56 => 5.4, 57 => 4.8, 58 => 4.2, 59 => 3.7, 60 => 3.2, 61 => 2.7,
        62 => 2.2, 63 => 1.8, 64 => 1.4, 65 => 1.1, 66 => 0.8, 67 => 0.5, 68 => 0.3, 69 => 0.2, 70 => 0.0,
    ];

    /** Adubação de correção no 1º cultivo após a análise (kg/ha). Já inclui a regra dos 2/3 em "muito baixo" e "baixo". */
    private const CORRECAO = [
        'Muito baixo' => ['p' => 110, 'k' => 80],
        'Baixo' => ['p' => 50, 'k' => 40],
        'Médio' => ['p' => 40, 'k' => 30],
        'Alto' => ['p' => 0, 'k' => 0],
    ];

    /** Rendimento de referência (t/ha) e manutenção (kg por t de grão). */
    private const MANUTENCAO = [
        'soja' => ['referencia' => 3.0, 'p' => 15, 'k' => 25],
        'milho' => ['referencia' => 6.0, 'p' => 15, 'k' => 10],
    ];

    /** N para milho com rendimento de 6 t/ha: matéria orgânica (baixa, média, alta) por cultura anterior. */
    private const NITROGENIO_MILHO = [
        'leguminosa' => [70, 50, 40],
        'consorcio' => [80, 60, 40],
        'graminea' => [90, 70, 50],
    ];

    /**
     * @param array<string,float|null> $amostra
     * @return array{situacao:string,dose:?float,mensagem:string} situacao: aplicar, dispensada ou indefinida
     */
    public static function calagem(array $amostra, ?string $sistema, ?float $prnt): array
    {
        $ph = $amostra['phH2O'];
        if ($ph === null) {
            return self::resultado('indefinida', null, 'Informe o pH em água para avaliar a calagem.');
        }
        if ($ph >= 5.5) {
            return self::resultado('dispensada', null, 'pH em água igual ou maior que 5,5: calagem não indicada.');
        }
        $v = Interpretacao::saturacaoBases($amostra);
        $m = Interpretacao::saturacaoAluminio($amostra);
        if ($v !== null && $m !== null && $v >= 65 && $m < 10) {
            return self::resultado('dispensada', null, 'Apesar do pH abaixo de 5,5, V ≥ 65% e saturação por Al < 10% dispensam a calagem.');
        }
        if ($amostra['smp'] === null) {
            return self::resultado('indefinida', null, 'pH abaixo de 5,5 indica calagem. Informe o índice SMP para calcular a dose.');
        }
        if ($sistema === null) {
            return self::resultado('indefinida', null, 'pH abaixo de 5,5 indica calagem. Informe o sistema de manejo para calcular a dose.');
        }

        $chave = max(44, min(70, (int) round($amostra['smp'] * 10)));
        $dose = self::SMP_PH6[$chave];
        $modo = 'incorporado até 20 cm';
        if ($sistema === 'direto') {
            $dose = min($dose / 4, 5.0);
            $modo = 'aplicado na superfície (¼ da dose SMP, limitada a 5 t/ha)';
        }
        if ($dose <= 0) {
            return self::resultado('dispensada', null, 'O índice SMP indica dose zero de calcário.');
        }
        $prnt ??= 100.0;

        return self::resultado(
            'aplicar',
            $dose * 100 / $prnt,
            sprintf('Calcário com PRNT de %s%%, %s, para pH de referência 6,0.', numero($prnt), $modo)
        );
    }

    /**
     * Doses para o 1º cultivo após a análise.
     *
     * @param array<string,array{classe:string,nota:int}> $classes
     * @return array{doses:array<string,array{min:float,max:float}>,avisos:list<string>}
     */
    public static function adubacao(string $cultura, array $amostra, array $classes, ?float $produtividade, ?string $anterior): array
    {
        $cultura = Cultura::normalizar($cultura);
        $manutencao = self::MANUTENCAO[$cultura] ?? null;
        if ($manutencao === null) {
            return ['doses' => [], 'avisos' => ['As doses de adubação estão disponíveis para soja e milho.']];
        }

        $doses = [];
        $avisos = [];
        // As tabelas partem do rendimento de referência; não há desconto para metas menores.
        $rendimento = max($produtividade ?? 0.0, $manutencao['referencia']);
        if ($produtividade === null || $produtividade < $manutencao['referencia']) {
            $avisos[] = sprintf('Doses calculadas para o rendimento de referência, de %s t/ha.', numero($manutencao['referencia']));
        }

        foreach (['p' => ['P2O5', 'fósforo e argila'], 'k' => ['K2O', 'potássio e CTC']] as $chave => [$nutriente, $faltando]) {
            $classe = $classes[$chave]['classe'] ?? null;
            if ($classe === null) {
                $avisos[] = "Informe $faltando para calcular a dose de $nutriente.";
                continue;
            }
            $reposicao = $manutencao[$chave] * $rendimento;
            if ($classe === 'Muito alto') {
                // Milho: zero no 1º cultivo. Soja: a fonte admite só a manutenção, tratada aqui como teto.
                $doses[$nutriente] = ['min' => 0.0, 'max' => $cultura === 'soja' ? $reposicao : 0.0];
                continue;
            }
            $dose = $reposicao + self::CORRECAO[$classe][$chave];
            $doses[$nutriente] = ['min' => $dose, 'max' => $dose];
        }

        if ($cultura === 'soja') {
            $doses['N'] = ['min' => 0.0, 'max' => 0.0];
            $avisos[] = 'A soja dispensa adubação nitrogenada quando inoculada.';
            if ($amostra['s'] !== null && $amostra['s'] <= 10) {
                $doses['S'] = ['min' => 20.0, 'max' => 20.0];
            }
        } elseif ($amostra['mo'] === null || $anterior === null) {
            $avisos[] = 'Informe a matéria orgânica e a cultura anterior para calcular a dose de N.';
        } else {
            $faixa = $amostra['mo'] <= 2.5 ? 0 : ($amostra['mo'] <= 5 ? 1 : 2);
            $adicional = 15 * ($rendimento - $manutencao['referencia']);
            $dose = self::NITROGENIO_MILHO[$anterior][$faixa] + $adicional;
            // Com mais de 5% de matéria orgânica, a tabela traz a dose como limite máximo.
            $doses['N'] = ['min' => $faixa === 2 ? $adicional : $dose, 'max' => $dose];
        }

        return ['doses' => $doses, 'avisos' => $avisos];
    }

    private static function resultado(string $situacao, ?float $dose, string $mensagem): array
    {
        return compact('situacao', 'dose', 'mensagem');
    }
}
