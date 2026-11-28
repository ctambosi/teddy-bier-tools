# #32 Corrigir CO₂ residual do priming conforme a fonte

Issue: https://github.com/ctambosi/teddy-bier-tools/issues/32 · Trilha: bug (troca de fórmula, spec registrada a pedido) · Status: aprovada

## Spec

### Objetivo
O priming estima o CO₂ que já está na cerveja com uma fórmula de fonte primária, coerente com a tabela da BYO e válida também na faixa de lager.

### Entradas
Sem mudança. `temp_fermentacao` em °C, de −5 a 35 (`PrimingRequest`).

### Cálculo
- `T = Tc + 273,15` (K)
- `K₀ = exp(A1 + A2·(100/T) + A3·ln(T/100))`, em mol/L·atm, solubilidade do CO₂ em água pura a 1 atm.
- `co2Residual = K₀ × VOLUME_MOLAR_GAS_IDEAL_L × FATOR_SOLUBILIDADE_CERVEJA` (vol de CO₂).
- Constantes:
  - `WEISS_A1 = −58,0931`, `WEISS_A2 = 90,5069`, `WEISS_A3 = 22,2940`.
  - `VOLUME_MOLAR_GAS_IDEAL_L = 22,414`.
  - `FATOR_SOLUBILIDADE_CERVEJA = 0,960`, a média da razão BYO/Weiss nos 13 pontos de 47–83 °F. A razão vai de 0,939 a 0,971.
- Fontes:
  - Weiss, R.F. (1974). *Carbon dioxide in water and seawater: the solubility of a non-ideal gas*. Marine Chemistry 2:203–215, eq. 12 e Tabela I (salinidade 0, mol/L·atm). Dados de −1 a 40 °C.
  - Fator: [Brew Your Own, Carbonation Priming Chart, seção B](https://byo.com/charts-calculators/carbonation-priming-chart/).
- Arredondamento: o JSON continua com 3 casas em `co2_residual` e `co2_adicional`. A tela passa a mostrar 3 casas, que é a precisão da tabela B da BYO, para evitar o arredondamento duplo (1,1547 → 1,155 → "1,16").

### Opções avaliadas
| Opção | Erro vs BYO (47–83 °F) | 0 °C | Por que não / por que sim |
|---|---|---|---|
| Fórmula antiga (`3,0378 − 0,050062·Tf + 0,00026555·Tf²`) | sempre +, até +0,057 | 1,708 | Sem fonte primária (Gera Tools); viés constante |
| A: exponencial ajustada à BYO | ≤ 0,004 | 1,562 | Extrapolação sem fonte; subestima o frio contra a física (água a 0 °C: 1,739) |
| van 't Hoff ajustada à BYO | ≤ 0,009 | 1,614 | Também extrapola sem dado medido |
| **Weiss × 0,960** | ≤ 0,015, sem sinal fixo | 1,669 | Dependência da temperatura medida de −1 a 40 °C; nível ancorado na BYO. **Escolhida** ("o mais preciso e abrangente") |
| Weiss puro (água) | +3 a +6% | 1,739 | Ignora que a cerveja dissolve menos CO₂ |

Também avaliado e descartado: descontar a pressão de vapor da água. A BYO não desconta, e incluir esse desconto dobra o erro contra ela (0,028).

### Valores de referência
| Caso | Entrada | Saída esperada | Origem |
|---|---|---|---|
| Tabela B BYO | 47, 50, … 83 °F (13 pontos) | 1,21 … 0,655 vol (±0,015) | BYO |
| Issue | 10 °C | 1,15 vol (obtido 1,1547) | BYO |
| Tabela II Weiss, S=0 | 0 / 10 / 20 / 30 / 34 °C | K₀ = 7,758 / 5,366 / 3,910 / 2,983 / 2,708 ·10⁻² → × 22,414 × 0,960 (±0,0005) | Weiss |
| Limites do Request | −5 / 35 °C | 2,051 / 0,569 vol | caracterização (−5 °C fica fora dos dados de Weiss) |

### Saída (JSON do POST)
Sem mudança de formato. Muda o valor, por exemplo a 20 °C, 2,4 vol, sacarose: `co2_residual` 0,861 → 0,841 e `gramas_por_litro` 5,94 → 6,02.

### Erros
Sem mudança.

### Tela
`priming`: "CO₂ residual" e "CO₂ a adicionar" passam a mostrar 3 casas.

### Fora do escopo
- `pressao-temperatura` continua com a própria curva, sem fonte (issue separada).
- Fonte de `FATORES_ACUCAR` e das concentrações do priming.

## Plan

- [x] 1. `tests/Unit/Services/CarbonacaoServiceTest.php`: referências BYO, Weiss e limites (red). Teste: `test_co2_residual_*`
- [x] 2. `app/Services/CarbonacaoService.php`: `co2Residual` com Weiss × fator. Teste: os mesmos, green
- [x] 3. Testes de caracterização da #30 (Unit + `tests/Feature/PrimingTest.php`) recalculados. Teste: suíte completa
- [x] 4. `.claude/rules/calculos.md`: linha do `co2Residual`
- [x] 5. `resources/js/Pages/Priming.vue`: CO₂ com 3 casas. Verificação: `npm run build` + tela
