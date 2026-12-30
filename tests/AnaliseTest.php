<?php

declare(strict_types=1);

namespace FertilizaMais\Tests;

use FertilizaMais\Analise;
use FertilizaMais\Delineamento;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AnaliseTest extends TestCase
{
    public const VALIDA = [
        'periodo' => 'Verão', 'anoAgricola' => '2026/27', 'talhao' => '4', 'grid' => '3', 'tipoCultura' => 'Soja',
        'dataAnalise' => '2026-10-08', 'numTratamentos' => '3', 'numRepeticoes' => '4', 'phH2OAntes' => '5,2',
    ];

    public function testAceitaVirgulaECalculaParcelas(): void
    {
        [$dados, $erros] = Analise::validar(self::VALIDA);
        self::assertSame([], $erros);
        self::assertSame(5.2, $dados['phH2OAntes']);
        self::assertSame(12, $dados['numParcelas']);
        self::assertNull($dados['pAntes']);
    }

    public static function invalidos(): array
    {
        return [
            'pH impossível' => ['phH2OAntes', '59'],
            'texto no lugar de número' => ['pAntes', 'abc'],
            'negativo' => ['kDepois', '-1'],
            'data inexistente' => ['dataAnalise', '2026-02-30'],
            'talhão vazio' => ['talhao', ' '],
            'tratamentos zero' => ['numTratamentos', '0'],
            'opção desconhecida' => ['sistemaManejo', 'outro'],
            'vetor no lugar de texto' => ['talhao', ['x']],
            'mais nomes que tratamentos' => ['tratamentos', "a\nb\nc\nd"],
        ];
    }

    #[DataProvider('invalidos')]
    public function testRejeita(string $campo, mixed $valor): void
    {
        [, $erros] = Analise::validar([$campo => $valor] + self::VALIDA);
        self::assertSame([$campo], array_keys($erros));
    }

    public function testExigeAoMenosUmResultado(): void
    {
        [, $erros] = Analise::validar(['phH2OAntes' => ''] + self::VALIDA);
        self::assertArrayHasKey('geral', $erros);
    }

    public function testLegenda(): void
    {
        $legenda = Delineamento::legenda(2, 2, "Testemunha; 0\nComposto orgânico; 5 t/ha");
        self::assertSame(['codigo' => 'T2', 'nome' => 'Composto orgânico', 'dose' => '5 t/ha', 'parcelas' => [102, 202]], $legenda[1]);
        self::assertSame('0', $legenda[0]['dose']);
        self::assertSame('Tratamento 1', Delineamento::legenda(1, 1, null)[0]['nome']);
    }
}
