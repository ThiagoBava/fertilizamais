<?php

declare(strict_types=1);

namespace FertilizaMais;

/** Campos de uma análise, com validação do formulário. */
final class Analise
{
    public const SISTEMAS = [
        'convencional' => 'Convencional ou implantação do plantio direto',
        'direto' => 'Plantio direto consolidado, sem restrição de 10 a 20 cm',
    ];
    public const ANTERIORES = [
        'leguminosa' => 'Leguminosa',
        'consorcio' => 'Consorciação ou pousio',
        'graminea' => 'Gramínea',
    ];
    public const TRATAMENTOS = [
        'testemunha' => 'Testemunha (sem adubação)',
        'npk' => 'Fertilizante NPK',
        'organico' => 'Composto orgânico',
        'organomineral' => 'Organomineral',
    ];

    /** Campos de texto obrigatórios: chave => rótulo. */
    private const TEXTOS = [
        'periodo' => 'Período',
        'anoAgricola' => 'Ano agrícola',
        'talhao' => 'Talhão',
        'grid' => 'Grid',
        'tipoCultura' => 'Cultura',
    ];
    private const INTEIROS = [
        'numTratamentos' => 'Número de tratamentos',
        'numRepeticoes' => 'Número de repetições',
    ];
    private const OPCOES = [
        'sistemaManejo' => self::SISTEMAS,
        'culturaAnterior' => self::ANTERIORES,
        'tipoTratamento' => self::TRATAMENTOS,
    ];

    /** @return array<string,string> coluna => tipo SQLite */
    public static function colunas(): array
    {
        $colunas = array_fill_keys(
            [...array_keys(self::TEXTOS), 'dataAnalise', ...array_keys(self::OPCOES), 'doseTratamento', 'tratamentos'],
            'TEXT'
        );
        $colunas += array_fill_keys([...array_keys(self::INTEIROS), 'numParcelas'], 'INTEGER');
        $colunas += ['prnt' => 'REAL', 'produtividade' => 'REAL'];
        foreach (Parametros::ETAPAS as $etapa) {
            foreach (array_keys(Parametros::TODOS) as $chave) {
                $colunas[$chave . $etapa] = 'REAL';
            }
        }

        return $colunas;
    }

    /**
     * @param array<string,mixed> $entrada
     * @return array{0:array<string,mixed>,1:array<string,string>} dados normalizados e erros por campo
     */
    public static function validar(array $entrada): array
    {
        $dados = array_fill_keys(array_keys(self::colunas()), null);
        $erros = [];
        $ler = static fn (string $campo): string => is_scalar($entrada[$campo] ?? null) ? trim((string) $entrada[$campo]) : '';

        foreach (self::TEXTOS as $campo => $rotulo) {
            $dados[$campo] = $ler($campo);
            if ($dados[$campo] === '') {
                $erros[$campo] = "$rotulo é obrigatório.";
            } elseif (mb_strlen($dados[$campo]) > 60) {
                $erros[$campo] = "$rotulo deve ter no máximo 60 caracteres.";
            }
        }

        $dados['dataAnalise'] = $ler('dataAnalise');
        $data = \DateTimeImmutable::createFromFormat('!Y-m-d', $dados['dataAnalise']);
        if (!$data || $data->format('Y-m-d') !== $dados['dataAnalise']) {
            $erros['dataAnalise'] = 'Informe uma data válida.';
        }

        foreach (self::INTEIROS as $campo => $rotulo) {
            $dados[$campo] = $ler($campo);
            $valor = filter_var($dados[$campo], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
            if ($valor === false) {
                $erros[$campo] = "$rotulo deve ser um inteiro de 1 a 100.";
            } else {
                $dados[$campo] = $valor;
            }
        }
        if (!isset($erros['numTratamentos'], $erros['numRepeticoes'])
            && is_int($dados['numTratamentos']) && is_int($dados['numRepeticoes'])) {
            $dados['numParcelas'] = $dados['numTratamentos'] * $dados['numRepeticoes'];
        }

        foreach (self::OPCOES as $campo => $opcoes) {
            $dados[$campo] = $ler($campo) ?: null;
            if ($dados[$campo] !== null && !isset($opcoes[$dados[$campo]])) {
                $erros[$campo] = 'Opção inválida.';
            }
        }

        $dados['doseTratamento'] = $ler('doseTratamento') ?: null;
        if (mb_strlen((string) $dados['doseTratamento']) > 60) {
            $erros['doseTratamento'] = 'A dose deve ter no máximo 60 caracteres.';
        }
        $dados['tratamentos'] = $ler('tratamentos') ?: null;
        if (mb_strlen((string) $dados['tratamentos']) > 5000) {
            $erros['tratamentos'] = 'A lista de tratamentos está longa demais.';
        } elseif (is_int($dados['numTratamentos'])
            && count(Delineamento::linhas($dados['tratamentos'])) > $dados['numTratamentos']) {
            $erros['tratamentos'] = 'Há mais linhas do que o número de tratamentos.';
        }

        self::lerNumero($ler, $dados, $erros, 'prnt', 'PRNT', 1, 150);
        self::lerNumero($ler, $dados, $erros, 'produtividade', 'Produtividade esperada', 0.1, 30);

        $informados = 0;
        foreach (Parametros::ETAPAS as $etapa) {
            foreach (Parametros::TODOS as $chave => [$rotulo, , $minimo, $maximo]) {
                self::lerNumero($ler, $dados, $erros, $chave . $etapa, "$rotulo (" . mb_strtolower($etapa) . ')', $minimo, $maximo);
                $informados += $dados[$chave . $etapa] !== null ? 1 : 0;
            }
        }
        if ($informados === 0) {
            $erros['geral'] = 'Informe ao menos um resultado do laudo.';
        }

        return [$dados, $erros];
    }

    private static function lerNumero(
        \Closure $ler,
        array &$dados,
        array &$erros,
        string $campo,
        string $rotulo,
        float $minimo,
        float $maximo
    ): void {
        $texto = $ler($campo);
        if ($texto === '') {
            return;
        }
        $valor = Parametros::numero($texto);
        // Mantém o texto digitado quando há erro, para o usuário poder corrigir.
        $dados[$campo] = $valor ?? $texto;
        if ($valor === null || $valor < $minimo || $valor > $maximo) {
            $erros[$campo] = sprintf('%s deve estar entre %s e %s.', $rotulo, numero($minimo), numero($maximo));
        }
    }

    /**
     * Valores de uma etapa prontos para interpretar. Ignora os impossíveis (comuns em dados da versão 1.0).
     *
     * @return array<string,float|null>
     */
    public static function amostra(array $analise, string $etapa): array
    {
        $amostra = [];
        foreach (array_keys(Parametros::TODOS) as $chave) {
            $valor = Parametros::numero($analise[$chave . $etapa] ?? null);
            $amostra[$chave] = $valor !== null && Parametros::dentroDoLimite($chave, $valor) ? $valor : null;
        }

        return $amostra;
    }

    public static function temValorImpossivel(array $analise): bool
    {
        foreach (Parametros::ETAPAS as $etapa) {
            foreach (array_keys(Parametros::TODOS) as $chave) {
                $valor = Parametros::numero($analise[$chave . $etapa] ?? null);
                if ($valor !== null && !Parametros::dentroDoLimite($chave, $valor)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Etapa usada nas recomendações: a mais recente que tenha algum resultado. */
    public static function etapaAtual(array $analise): string
    {
        return array_filter(self::amostra($analise, 'Depois'), 'is_float') ? 'Depois' : 'Antes';
    }
}
