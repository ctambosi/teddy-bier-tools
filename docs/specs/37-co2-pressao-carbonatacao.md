# #37 Alinhar CO₂ da pressão de carbonatação com a solubilidade do priming

Issue: https://github.com/ctambosi/teddy-bier-tools/issues/37 · Trilha: bug (troca de fórmula, spec registrada como na #32) · Status: aprovada

## Spec

### Objetivo
A pressão de carbonatação usa a mesma solubilidade de CO₂ do priming (Weiss × fator de cerveja), e as duas calculadoras passam a dar o mesmo CO₂ para a mesma cerveja a 0 bar.

### Entradas
Sem mudança. `volume_co2` em vol, de 0,5 a 5; `temperatura` em °C, de −5 a 50 (`PressaoTemperaturaRequest`).

### Cálculo
- Lei de Henry: o CO₂ dissolvido é proporcional à pressão absoluta de CO₂.
- `vol = co2Residual(Tc) × P_abs`, com `P_abs` em atm e `co2Residual` sendo o método do priming (#32), que é o CO₂ a 1 atm.
- Resolvido para a pressão manométrica: `bar = (vol / co2Residual(Tc) − 1) × BAR_POR_ATM` e `psi = bar × PSI_POR_BAR`.
- Constante nova: `BAR_POR_ATM = 1,01325` (definição da atmosfera padrão).
- Fontes:
  - Weiss (1974), *Marine Chemistry* 2:203–215, eq. 12 e Tabela I (S=0).
  - Fator 0,960: [BYO, Carbonation Priming Chart, seção B](https://byo.com/charts-calculators/carbonation-priming-chart/).
  - Ambas já registradas em `calculos.md`.
- Simplificações, as mesmas do priming:
  - Não há correção de fugacidade nem de pressão de vapor.
  - O fator de cerveja é extrapolado fora de 8–28 °C, e de 40 a 50 °C o cálculo sai dos dados de Weiss.
- Arredondamento: sem mudança. O JSON volta sem arredondar e a tela mostra bar com 2 casas e psi inteiro.

### Opções avaliadas
| Opção | 2,5 vol a 4 °C | 0 bar a 0 °C | Por que não / por que sim |
|---|---|---|---|
| Curva atual: `(psig + 14,695)·(0,01821 + 0,090115·e^(−(°F−32)/43,11)) − 0,003342` | 0,814 bar | 1,588 vol | Ajuste de fórum ao gráfico ASBC/Zahm & Nagel. A origem dos dados é desconhecida e não há tabela para tirar referências. Discorda do priming no frio |
| **Weiss × 0,960 × P_abs** | 0,757 bar | 1,669 vol | Fonte primária e igual ao priming. Concorda com a curva atual entre 8 e 28 °C (2,2 vol a 20 °C: 1,636 contra 1,638 bar). **Escolhida** |
| Levar o priming para a curva ASBC | — | 1,588 vol | Reabriria a decisão da #32 |

### Valores de referência
| Caso | Entrada | Saída esperada (bar) | Origem |
|---|---|---|---|
| Equilíbrio sem pressão | `co2Residual(T)` vol a 0 / 10 / 20 °C | 0 (±1e-9) | consistência com o priming (issue) |
| Henry com 1 atm manométrica | `2·co2Residual(T)` vol a 0 / 10 / 20 °C | 1,01325 | lei de Henry + Weiss |
| Issue | 1,669 vol a 0 °C | ≈ 0 (±0,001) | issue |
| Tela padrão | 2,5 vol a 4 °C | 0,7571 (psi 10,980) | caracterização nova |
| Exemplo | 2,4 vol a 10 °C | 1,0928 | caracterização nova |
| Limites do Request | 0,5 vol a −5 °C / 5 vol a 50 °C | −0,7662 / 11,0416 | caracterização (fora dos dados de Weiss) |

### Saída (JSON do POST)
Sem mudança de formato (`bar`, `psi`). Muda o valor, por exemplo 2,5 vol a 4 °C: `bar` 0,814 → 0,757.

### Erros
Sem mudança. A pressão negativa abaixo do equilíbrio continua, e a tela já trata `barRaw < 0`.

### Tela
Sem mudança.

### Fora do escopo
- Correção de fugacidade e pressão de vapor nas duas ferramentas.
- Fonte de `FATORES_ACUCAR`.

## Plan

- [x] 1. `tests/Unit/Services/CarbonacaoServiceTest.php`: equilíbrio, Henry, caso da issue e caracterização nova (red). Teste: `test_pressao_de_carbonatacao_*`, `test_calcula_pressao_de_carbonatacao`
- [x] 2. `app/Services/CarbonacaoService.php`: `calcularPressaoCarbonatacao` sobre `co2Residual` e `BAR_POR_ATM`. Teste: os mesmos, green
- [x] 3. `tests/Feature/PressaoTemperaturaTest.php`: valor do payload da tela recalculado. Teste: suíte completa
- [x] 4. `.claude/rules/calculos.md`: linha da `pressao-temperatura`
