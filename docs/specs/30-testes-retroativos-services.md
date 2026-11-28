# #30 Criar testes retroativos dos Services e dos POSTs

Issue: https://github.com/ctambosi/teddy-bier-tools/issues/30 · Trilha: refactor · Status: aprovada

## Plan

Regras: `.claude/rules/testes.md`. Unit = `PHPUnit\Framework\TestCase` puro, `#[DataProvider]` com casos nomeados, float com `assertEqualsWithDelta` (SG `0.0005`; demais grandezas pela precisão da fonte ou `1e-9` na caracterização), `assertSame` para int/string. Caracterização: valores tirados da saída atual (rodando o código atual no container) e provider `caracterizacao`. Nenhum arquivo fora de `tests/` e `docs/specs/` muda. Teste que não bater com a fonte: parar e levar ao usuário.

### Unit (`tests/Unit/Services/`)

- [x] 1. `AlcoolServiceTest.php`: `calcularAbv`, `calcularDiluicaoAlcoolica`, `calcularAdicaoAlcoolica`. Sem fonte: `caracterizacao`, com os limites dos Requests (OG/FG 0,8–1,4; graduação 0,1–100; volume mínimo 0,001). Teste: arquivo verde.
- [x] 2. `CarbonacaoServiceTest.php`:
  - `calcularPressao` e `calcularPressaoCarbonatacao`: `caracterizacao` (bar→psi, psi→bar; CO₂ 0,5–5, temperatura −5–50 °C).
  - `co2Residual`: `caracterizacao`, com um comentário apontando a divergência com a tabela da BYO (#32).
  - `calcularPriming`: `caracterizacao` dos ramos modo `co2` (incluindo CO₂ adicional zerado quando o alvo é menor que o residual), modo `manual`, com e sem `volume_litros`, com e sem volumes antes/depois de ferver, e um caso por tipo de açúcar.
  - Teste: arquivo verde.
- [x] 3. `CorServiceTest.php`: `calcularCor` pelos três ramos (EBC, SRM, Lovibond), `caracterizacao`, incluindo zero. Teste: arquivo verde.
- [x] 4. `DensidadeServiceTest.php`:
  - `sgParaBrix`, `brixParaSg`, `sgParaPlato`, `platoParaSg`, `calcularDensidade` (três ramos), `calcularPercentualAcucar`: `caracterizacao`, com os limites (SG 0,8–1,4; Brix 0–100; Plato 0–80; % 0–100).
  - `corrigirDensimetro`, fonte NBS: provider `referencia_nbs` com 1,050 a 77 °F, calibrado a 68 °F → 1,051 (calculator.academy) e 1,048 a 80 °F, calibrado a 60 °F → 1,050 (Brewfather), delta 0,0005; mais `caracterizacao` com calibração 15/20 e temperaturas −10/100 °C.
  - `corrigirRefratometro`: `caracterizacao`, com um comentário apontando a divergência com Novotný e a falta do WCF (#31).
  - `calcularCorrecaoMosto`, fonte PPG tradicional: provider `referencia_ppg` com 1 lb (0,4536 kg) de sacarose em 1 gal (3,785 L) → +46 pontos e 1 lb de DME em 1 gal → +44 pontos (ramo fermentável); mais `caracterizacao` do ramo água (diluição).
  - Teste: arquivo verde.
- [x] 5. `EquipamentoServiceTest.php`:
  - `calcularVolumeMosto`, fonte geometria (π·r²·h): diâmetro 40 cm × altura 30 cm → 37,70 L; diâmetro 30 cm × altura 20 cm com perda 2 L → 12,14 L; perda maior que o volume → 0.
  - `calcularPolia`, fonte relação de polias (n₁·D₁ = n₂·D₂): motor de 1750 RPM com polia de 100 mm movendo polia de 200 mm → 875 RPM, um caso por campo em branco (n1, d1, n2, d2), com o arredondamento atual (RPM inteiro, mm com 1 casa).
  - Teste: arquivo verde.
- [x] 6. `ExtracaoServiceTest.php`: `calcularExtracaoFrio`, `caracterizacao` (1 g e 100.000 g, os limites do Request). Teste: arquivo verde.
- [x] 7. `LeveduraServiceTest.php` (já existe): mantém o provider atual e acrescenta `caracterizacao` com os limites (células 1; concentração 0,1 e 10). Teste: arquivo verde.
- [x] 8. `TemperaturaServiceTest.php`: `celsiusParaFahrenheit` e `fahrenheitParaCelsius`, fonte definição: 0 °C = 32 °F, 100 °C = 212 °F, −40 °C = −40 °F. `calcularTemperatura`: os dois ramos, `caracterizacao`. Teste: arquivo verde.
- [x] 9. `AcessoServiceTest.php`: estende `Tests\TestCase` com `RefreshDatabase` e `Carbon::setTestNow`, porque o Service usa o banco (exceção à regra do Unit puro, aprovada pelo usuário e registrada num comentário de uma linha). Casos de `registrar`: primeiro acesso grava; mesmo IP antes de 15 min não grava; mesmo IP com exatos 15 min ainda não grava (o código usa `>=`); depois de 15 min grava; IP diferente grava. Caso de `total`: conta os registros. Teste: arquivo verde.

### Feature (`tests/Feature/<Nome>Test.php`, um por POST)

Payload igual ao da tela: strings com ponto decimal, `''` para campo vazio (o Laravel converte em `null`), `null` no Motor, `perda` ausente no Volume do mosto quando vazio, payload do Priming montado como em `construirPayloadBase()`. Em cada arquivo:
- payload válido → `assertOk()` + `assertJsonStructure` + o valor de um caso (referência da fonte quando houver);
- cada campo obrigatório ausente → 422 + `assertJsonValidationErrors` com a mensagem em PT-BR do Request;
- cada regra de `withValidator` → 422 com a mensagem no campo em que o Request a coloca (`geral` em Cor, Correção do mosto, Densidade, Motor, Pressão e Temperatura; `graduacao_desejada` em Diluição e Adição).

Fica fora: payloads que a tela não monta (os 500 conhecidos em Cor/Motor; o app não é API).

- [x] 10. Álcool: `AbvTest`, `DiluicaoAlcoolicaTest`, `AdicaoAlcoolicaTest`. Teste: arquivos verdes.
- [x] 11. Carbonatação: `PressaoTest` (um campo preenchido, nenhum, os dois), `PressaoTemperaturaTest`, `PrimingTest` (modos `co2` e `manual`, volumes antes/depois de ferver, `required_if`, `required_with`, `lte`). Teste: arquivos verdes.
- [x] 12. Cor: `CorTest` (cada campo sozinho, nenhum, mais de um). Teste: arquivo verde.
- [x] 13. Densidade: `DensidadeTest`, `DensimetroTest` (calibração fora de 15/20), `RefratometroTest`, `PercentualAcucarTest`, `CorrecaoMostoTest` (densidade atual igual à desejada → `geral`). Teste: arquivos verdes.
- [x] 14. Equipamento: `VolumeMostoTest` (com e sem perda), `MotorTest` (um campo em branco por vez, nenhum em branco, dois em branco, polia em cm). Teste: arquivos verdes.
- [x] 15. `ExtracaoFrioTest`, `LeveduraTest`, `TemperaturaTest`. Teste: arquivos verdes.

### Fechamento

- [x] 16. `phpunit` completo, `pint --test` e `phpstan` verdes; `git diff --stat origin/main` só com `tests/` e `docs/specs/`.
- [x] 17. `/revisar-branch 30 --corrigir`.

Arquivos criados: os 8 `tests/Unit/Services/*Test.php` novos, os 17 `tests/Feature/*Test.php` e este arquivo. Alterado: `tests/Unit/Services/LeveduraServiceTest.php`.

Critérios de aceite → passos: todo método público com Unit → 1–9; fonte com 2 referências e caracterização com limites → 2, 4, 5, 8 (fonte) e 1–9 (caracterização); Feature por POST → 10–15; nada de produção alterado → 16; verificações → 16; bug revelado → divergências já levadas ao usuário (#31, #32) e regra do plan.
