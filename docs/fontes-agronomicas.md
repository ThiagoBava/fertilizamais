# Fontes agronômicas

As tabelas valem para **grãos de sequeiro (soja, milho, sorgo, trigo e feijão) no RS e em SC**. Para outras culturas, o sistema mostra os valores sem interpretar.

## Fontes

1. **MISOSUL 2024**, capítulo 3, "Manejo do solo, adubação e calagem". Reproduz o Manual de Calagem e Adubação da CQFS-RS/SC (2016). <https://www.alice.cnptia.embrapa.br/alice/bitstream/doc/1168471/1/MANEJO-DO-SOLO-ADUBACAO-E-CALAGEM.pdf>
2. **CQFS-RS/SC (2004)**, Manual de Adubação e de Calagem para os Estados do RS e de SC. <https://www.sbcs-nrs.org.br/docs/manual_de_adubacao_2004_versao_internet.pdf>
3. **Indicações técnicas para a cultura da soja no RS e em SC**, safras 2022/2023 e 2023/2024, capítulo 2. <https://www.embrapa.br/documents/1355291/77681724/Indica%C3%A7%C3%B5es+T%C3%A9cnicas+para+a+cultura+da+soja+no+Rio+Grande+do+Sul+e+em+Santa+Catarina,+safras+2022-2023+e+2023-2024/59dc57b3-4122-de8a-1009-6f061aa8c47f>

## O que vem de onde

| Regra | Fonte | Código |
|---|---|---|
| Dose de calcário pelo SMP, pH 6,0 | 1, Tabela 3.1 | `Recomendacao::SMP_PH6` |
| Decisão de calagem (pH < 5,5; dispensa com V ≥ 65% e m < 10%) | 1 e 3 | `Recomendacao::calagem` |
| ¼ da dose no plantio direto consolidado, até 5 t/ha | 1 | `Recomendacao::calagem` |
| Classes de P por argila e de K por CTC | 1, Tabelas 3.6 e 3.7 | `Interpretacao::FOSFORO` e `POTASSIO` |
| Classes de pH, V e m | 2, Tabela 5.1 | `Interpretacao::classificar` |
| Classes de matéria orgânica | 2, Tabela 5.2 | `Interpretacao::TRES_CLASSES` |
| Classes de Ca, Mg e S | 2, Tabela 5.6 | `Interpretacao::TRES_CLASSES` |
| Classes de Cu, Zn, B e Mn | 2, Tabela 5.7 | `Interpretacao::MICRONUTRIENTES` |
| N, P₂O₅ e K₂O para milho | 1, Tabelas 3.3 e 3.8 | `Recomendacao::NITROGENIO_MILHO`, `CORRECAO` e `MANUTENCAO` |
| Manutenção de P₂O₅ e K₂O, N e S para soja | 3, seção 2.4 | `Recomendacao::MANUTENCAO` e `adubacao` |

## Escolhas que um agrônomo deve revisar

- **Correção de P e K na soja.** A tabela de doses da fonte 3 não pôde ser lida. A correção foi obtida subtraindo a manutenção das doses de milho (fonte 1, Tabela 3.8) e somada à manutenção da soja.
- **Soja em solo "muito alto".** A fonte 3 indica só a manutenção, sem correção. O sistema mostra de zero até a manutenção.
- **S em leguminosas.** O manual exige mais de 10 mg/dm³. A faixa "médio" de 5 a 10 mg/dm³ é uma adaptação deste sistema.
- **Ca, Mg, S, micronutrientes, pH, V, m e matéria orgânica** usam a edição de 2004, a única com acesso aberto. Confira com a de 2016.
- **Ferro e condutividade elétrica** não são interpretados, por falta de faixa aplicável a grãos de sequeiro.
- **"Melhorou" e "Piorou"** comparam as classes antes e depois. É um critério deste sistema, não do manual.
- **As faixas das Figuras 3 e 4 do TCC** não foram usadas, porque o texto não cita a origem delas.
