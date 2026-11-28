---
paths:
  - "app/**"
  - "tests/**"
---

# Testes

PHPUnit 12, rodando no container (`CLAUDE.md`). SQLite em memória; `tests/TestCase.php` já desliga o Vite.

## O que cada mudança exige

| Mudança | Teste | Onde |
|---|---|---|
| Método de Service novo ou alterado | Unit, escrito **antes** do código (TDD: **red** → green → refactor) | `tests/Unit/Services/<Service>Test.php` |
| `POST` novo ou com validação/contrato alterado | Feature | `tests/Feature/<Nome>Test.php` |
| Bug | Teste que reproduz o bug e fica **red** antes da correção | Na camada onde o bug mora |
| Refactor | Nenhum teste novo obrigatório; os existentes ficam verdes antes e depois. Sem teste cobrindo o trecho: escrever caracterização antes de mexer | |
| Só Vue/CSS | `npm run build` compila + conferência na tela (`http://localhost:8010`), registrada no resumo | |

## Unit de Service

- `PHPUnit\Framework\TestCase` puro (sem boot do Laravel), um `#[DataProvider]` com casos nomeados.
- Casos = valores de referência da fonte (`calculos.md`), com a fonte no nome do provider ou num comentário acima dele. Mais os limites (zero, mínimo e máximo que o Request aceita) e o caminho de erro, se o Service lança.
- Comparar float com `assertEqualsWithDelta($esperado, $obtido, $delta)`, delta da precisão da fonte (SG: `0.0005`). `assertSame` para inteiro e string.
- Caracterização (Service antigo sem fonte): casos tirados da saída atual, provider nomeado `caracterizacao`. Fixa o comportamento; não prova que está certo.

Modelo: `tests/Unit/Services/LeveduraServiceTest.php`.

## Feature de POST

Por ferramenta, no mínimo:
1. Payload válido → `assertOk()` + `assertJsonStructure` (e o valor de um caso de referência).
2. Cada campo obrigatório ausente → `assertStatus(422)` + `assertJsonValidationErrors` com a mensagem PT-BR do Request.
3. Cada regra de `withValidator` → 422 com erro em `geral`.

Usar `postJson(route('<chave>.calcular'), [...])`. `use RefreshDatabase` quando a rota passa pelos middlewares de contagem (`TrackPageView`, `TrackAcesso`).
