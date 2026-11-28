---
paths:
  - "app/Services/**"
  - "tests/**"
  - "docs/specs/**"
---

# Cálculos

## Fonte obrigatória

Fórmula, coeficiente ou constante nova ou alterada só entra com:
1. **Fonte** citada na spec (URL ou livro + página/seção) e na tabela abaixo.
2. **Pelo menos 2 valores de referência** tirados da fonte (entrada → saída esperada), que viram casos do teste Unit.
3. Unidade de cada entrada e saída explícita no nome ou na spec (°C, °F, L, g, bar).

Sem fonte, ou com fontes que divergem: parar e trazer ao usuário as opções, cada uma com sua fonte. Coeficiente "ajustado" para bater um resultado esperado é uma fórmula nova e segue a mesma regra.

Constante de domínio vive no Service como `const` com nome de domínio; comentário só para a origem ou o raciocínio que a fonte não deixa óbvio.

## SG

- Backend trata SG como `float` com a precisão que chegou: nada de `round`, `floor`, `number_format` ou `intval` sobre SG em Service, Request ou Controller.
- Resultado que é SG volta sem arredondar; a página formata para 3 casas na exibição.
- Entrada de SG na tela é sempre `SgInput.vue` (`frontend.md`).
- Arredondar outra grandeza (gramas, litros) é decisão da spec, com o porquê.

## Registro de fórmulas

Fonte "—" = fórmula anterior a esta regra; os testes de caracterização travam o comportamento atual até alguém achar a fonte.

| Ferramenta | Método | Fórmula / constantes | Fonte |
|---|---|---|---|
| `densidade` | `DensidadeService::sgParaBrix` | `((182.4601×SG−775.6821)×SG+1262.7794)×SG−669.5622` | — |
| `densimetro` | `DensidadeService::corrigirDensimetro` | `SG×(fatorNBS(T)/fatorNBS(20 °C))` | NBS/NIST |
| `refratometro` | `DensidadeService::corrigirRefratometro` | `0.00628×CG−0.0025×OG+1.0013` | Novotný |
| `percentual-acucar` | `DensidadeService::calcularPercentualAcucar` | OG sem o açúcar dado o % | — |
| `correcao-mosto` | `DensidadeService::calcularCorrecaoMosto` | `POTENCIAL_ACUCAR_GU_KG_L=384` (46 PPG × 8,3454), `POTENCIAL_EXTRATO_GU_KG_L=367` (44 PPG × 8,3454) | PPG tradicional |
| `pressao` | `CarbonacaoService::calcularPressao` | `PSI_POR_BAR=14.5037738007` | — |
| `pressao-temperatura` | `CarbonacaoService::calcularPressaoCarbonatacao` | Lei de Henry sobre o `co2Residual` do priming: `bar = (vol / co2Residual(°C) − 1) × BAR_POR_ATM`, `BAR_POR_ATM=1.01325`. Sem correção de fugacidade nem de pressão de vapor. Extrapola de −5 a −1 °C e de 40 a 50 °C (fora dos dados de Weiss), e o fator de cerveja fora de 8–28 °C | as do `co2Residual`; atm padrão por definição |
| `priming` | `CarbonacaoService::co2Residual` | `K₀ = exp(WEISS_A1 + WEISS_A2×100/T + WEISS_A3×ln(T/100))` (T em K; −58.0931, 90.5069, 22.2940; mol/L·atm em água) × `VOLUME_MOLAR_GAS_IDEAL_L=22.414` × `FATOR_SOLUBILIDADE_CERVEJA=0.960` vol. Fator = média da razão BYO/Weiss em 47–83 °F (fica a ≤ 0,015 vol da tabela da BYO). Dados de Weiss: −1 a 40 °C; abaixo de −1 °C é extrapolação | Weiss (1974), *Marine Chemistry* 2:203–215, eq. 12 e Tabela I (S=0); fator: [Brew Your Own, Carbonation Priming Chart, seção B](https://byo.com/charts-calculators/carbonation-priming-chart/) |
| `priming` | `CarbonacaoService::calcularPriming` | `FATORES_ACUCAR` (g/L por volume de CO₂, densidade do CO₂ ~1,969 g/L/vol embutida): sacarose 3.86, dextrose mono 4.48, dextrose anidra 4.07, DME 5.25, mel 4.95. `CONCENTRACAO_MISTURA_G_POR_ML=0.5` (solução 1:1 antes de ferver, base do cálculo por Vi/Vf); `CONCENTRACAO_PADRAO_G_POR_ML=0.7` (sem Vi/Vf, fervura típica de 5-10 min; reconcilia 7 g/L com "1 ml de solução por 100 ml de cerveja") | — |
| `abv` | `AlcoolService::calcularAbv` | `(OG−FG)×131` | — |
| `diluicao-alcoolica` | `AlcoolService::calcularDiluicaoAlcoolica` | água para reduzir ABV | — |
| `adicao-alcoolica` | `AlcoolService::calcularAdicaoAlcoolica` | álcool para elevar ABV | — |
| `levedura` | `LeveduraService::calcularLevedura` | `ceil(células×CELULAS_POR_GRAMA/concentração)`, `CELULAS_POR_GRAMA=1.087` | — |
| `extracao-frio` | `ExtracaoService::calcularExtracaoFrio` | `1.9×g/454` L | — |
| `volume-mosto` | `EquipamentoService::calcularVolumeMosto` | `π×r²×h/1000 − perda` | geometria |
| `motor` | `EquipamentoService::calcularPolia` | `n₁×D₁ = n₂×D₂`, resolve o campo em branco | relação de polias |
| `temperatura` | `TemperaturaService` | `°F = 9×°C/5+32` | definição |
| `cor` | `CorService::calcularCor` | `EBC = SRM×1.97`, `SRM = EBC×0.508`, `Lov = (SRM+0.76)/1.3546` | — |

Mudou fórmula, constante ou fonte: atualizar a linha na mesma alteração.
