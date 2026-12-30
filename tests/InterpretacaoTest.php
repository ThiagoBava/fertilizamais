<?php

declare(strict_types=1);

namespace FertilizaMais\Tests;

use FertilizaMais\Analise;
use FertilizaMais\Interpretacao;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InterpretacaoTest extends TestCase
{
    private static function amostra(array $valores): array
    {
        $analise = [];
        foreach ($valores as $chave => $valor) {
            $analise[$chave . 'Antes'] = $valor;
        }

        return Analise::amostra($analise, 'Antes');
    }

    public static function fosforo(): array
    {
        return [
            'argila 20 no limite' => [20, 10, 'Muito baixo'],
            'argila 21 muda de coluna' => [21, 10, 'Baixo'],
            'argila 40' => [40, 18, 'Médio'],
            'argila 60' => [60, 24, 'Alto'],
            'argila 61' => [61, 9.1, 'Alto'],
            'argiloso muito alto' => [70, 12.1, 'Muito alto'],
        ];
    }

    #[DataProvider('fosforo')]
    public function testFosforoDependeDaArgila(float $argila, float $p, string $esperado): void
    {
        $classes = Interpretacao::classificar(self::amostra(['argila' => $argila, 'p' => $p]));
        self::assertSame($esperado, $classes['p']['classe']);
    }

    public static function potassio(): array
    {
        return [[7.5, 60, 'Médio'], [7.6, 60, 'Baixo'], [15, 180, 'Alto'], [30, 241, 'Muito alto'], [31, 45, 'Muito baixo']];
    }

    #[DataProvider('potassio')]
    public function testPotassioDependeDaCtc(float $ctc, float $k, string $esperado): void
    {
        $classes = Interpretacao::classificar(self::amostra(['ctc' => $ctc, 'k' => $k]));
        self::assertSame($esperado, $classes['k']['classe']);
    }

    public function testSemArgilaOuCtcNaoInterpretaFosforoNemPotassio(): void
    {
        $classes = Interpretacao::classificar(self::amostra(['p' => 10, 'k' => 60]));
        self::assertSame([], $classes);
    }

    public function testLimitesDosDemaisParametros(): void
    {
        $classes = Interpretacao::classificar(self::amostra([
            'phH2O' => 5.5, 'mo' => 2.5, 'ca' => 4.1, 'mg' => 1.0, 'cu' => 0.2, 'zn' => 0.51, 'b' => 0.05, 'alValor' => 20.1, 's' => 6,
        ]), 'Milho');
        self::assertSame(
            ['mo' => 'Baixo', 'ca' => 'Alto', 'mg' => 'Médio', 's' => 'Alto', 'cu' => 'Médio', 'zn' => 'Alto', 'b' => 'Baixo', 'phH2O' => 'Médio', 'alValor' => 'Muito alto'],
            array_map(static fn (array $c): string => $c['classe'], $classes)
        );
    }

    public function testLeguminosaExigeMaisEnxofre(): void
    {
        $classes = Interpretacao::classificar(self::amostra(['s' => 6]), 'Feijão');
        self::assertSame('Médio', $classes['s']['classe']);
    }

    public function testCalculaSaturacoes(): void
    {
        $amostra = self::amostra(['ca' => 4, 'mg' => 1, 'k' => 391, 'hal' => 6, 'al' => 2]);
        self::assertEqualsWithDelta(12.0, Interpretacao::ctc($amostra), 0.001);
        self::assertEqualsWithDelta(50.0, Interpretacao::saturacaoBases($amostra), 0.001);
        self::assertEqualsWithDelta(25.0, Interpretacao::saturacaoAluminio($amostra), 0.001);
    }

    public function testNaoCalculaSaturacaoAcimaDe100(): void
    {
        self::assertNull(Interpretacao::saturacaoBases(self::amostra(['ca' => 20, 'mg' => 1, 'k' => 100, 'ctc' => 10])));
    }

    public function testValorImpossivelDaVersaoAntigaEhIgnorado(): void
    {
        self::assertNull(self::amostra(['phH2O' => '59'])['phH2O']);
    }

    public function testEvolucao(): void
    {
        self::assertSame('melhorou', Interpretacao::evolucao(['nota' => 1], ['nota' => 2]));
        self::assertSame('piorou', Interpretacao::evolucao(['nota' => 2], ['nota' => 1]));
        self::assertSame('igual', Interpretacao::evolucao(['nota' => 2], ['nota' => 2]));
        self::assertNull(Interpretacao::evolucao(null, ['nota' => 2]));
    }
}
