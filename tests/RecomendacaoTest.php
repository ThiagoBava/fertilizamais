<?php

declare(strict_types=1);

namespace FertilizaMais\Tests;

use FertilizaMais\Parametros;
use FertilizaMais\Recomendacao;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RecomendacaoTest extends TestCase
{
    private static function amostra(array $valores): array
    {
        return $valores + array_fill_keys(array_keys(Parametros::TODOS), null);
    }

    private static function classes(string $p, string $k): array
    {
        return ['p' => ['classe' => $p, 'nota' => 0], 'k' => ['classe' => $k, 'nota' => 0]];
    }

    public static function doses(): array
    {
        return [
            'exemplo publicado: SMP 5,9' => [5.9, 'convencional', 100.0, 3.7],
            'SMP 5,5' => [5.5, 'convencional', 100.0, 6.1],
            'abaixo da tabela usa 4,4' => [4.0, 'convencional', 100.0, 21.0],
            'corrige pelo PRNT' => [5.5, 'convencional', 80.0, 7.625],
            'plantio direto usa um quarto' => [5.5, 'direto', 100.0, 1.525],
            'plantio direto limita a 5 t' => [4.4, 'direto', 100.0, 5.0],
        ];
    }

    #[DataProvider('doses')]
    public function testCalagem(float $smp, string $sistema, float $prnt, float $dose): void
    {
        $resultado = Recomendacao::calagem(self::amostra(['phH2O' => 5.0, 'smp' => $smp]), $sistema, $prnt);
        self::assertSame('aplicar', $resultado['situacao']);
        self::assertEqualsWithDelta($dose, $resultado['dose'], 0.0001);
    }

    public function testCalagemDispensada(): void
    {
        self::assertSame('dispensada', Recomendacao::calagem(self::amostra(['phH2O' => 5.5, 'smp' => 5.0]), 'convencional', null)['situacao']);
        $basesAltas = self::amostra(['phH2O' => 5.4, 'smp' => 6.0, 'ca' => 6, 'mg' => 2, 'k' => 39.1, 'ctc' => 10, 'al' => 0]);
        self::assertSame('dispensada', Recomendacao::calagem($basesAltas, 'direto', null)['situacao']);
        self::assertSame('dispensada', Recomendacao::calagem(self::amostra(['phH2O' => 5.4, 'smp' => 7.2]), 'convencional', null)['situacao']);
    }

    public function testCalagemIndefinidaSemDados(): void
    {
        foreach ([[[], 'direto'], [['phH2O' => 5.0], 'direto'], [['phH2O' => 5.0, 'smp' => 5.5], null]] as [$valores, $sistema]) {
            self::assertSame('indefinida', Recomendacao::calagem(self::amostra($valores), $sistema, null)['situacao']);
        }
    }

    public static function milho(): array
    {
        // Doses de P2O5 e K2O do 1º cultivo na Tabela 3.8 de MISOSUL 2024.
        return [['Muito baixo', 200, 140], ['Baixo', 140, 100], ['Médio', 130, 90], ['Alto', 90, 60], ['Muito alto', 0, 0]];
    }

    #[DataProvider('milho')]
    public function testAdubacaoDoMilhoReproduzATabela(string $classe, float $p, float $k): void
    {
        $doses = Recomendacao::adubacao('Milho', self::amostra([]), self::classes($classe, $classe), 6.0, null)['doses'];
        self::assertEquals(['min' => $p, 'max' => $p], $doses['P2O5']);
        self::assertEquals(['min' => $k, 'max' => $k], $doses['K2O']);
    }

    public function testNitrogenioDoMilho(): void
    {
        $classes = self::classes('Alto', 'Alto');
        $doses = Recomendacao::adubacao('milho', self::amostra(['mo' => 3.0]), $classes, 8.0, 'graminea')['doses'];
        self::assertEquals(['min' => 100, 'max' => 100], $doses['N']);
        self::assertEquals(120, $doses['P2O5']['max']);
        self::assertEquals(80, $doses['K2O']['max']);
        $rico = Recomendacao::adubacao('milho', self::amostra(['mo' => 6.0]), $classes, 6.0, 'leguminosa')['doses'];
        self::assertEquals(['min' => 0, 'max' => 40], $rico['N']);
    }

    public function testAdubacaoDaSoja(): void
    {
        $doses = Recomendacao::adubacao('Soja', self::amostra(['s' => 8.0]), self::classes('Alto', 'Muito alto'), 4.0, null)['doses'];
        self::assertEquals(['min' => 60, 'max' => 60], $doses['P2O5']);
        self::assertEquals(['min' => 0, 'max' => 100], $doses['K2O']);
        self::assertEquals(20, $doses['S']['max']);
        self::assertEquals(0, $doses['N']['max']);
    }

    public function testOutrasCulturasNaoRecebemDose(): void
    {
        self::assertSame([], Recomendacao::adubacao('Trigo', self::amostra([]), self::classes('Alto', 'Alto'), 3.0, null)['doses']);
    }
}
