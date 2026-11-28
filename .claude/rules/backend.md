---
paths:
  - "app/**"
  - "routes/**"
  - "database/**"
  - "bootstrap/**"
  - "config/**"
---

# Backend

## Camadas

`Route` → `Controller` (orquestra) → `Service` (lógica) → `Model` (só quando há persistência). Sem Repository neste projeto.

| Camada | Deve | Pode | Não deve |
|---|---|---|---|
| Rota (`routes/web.php`) | Par plano por ferramenta: `GET /<chave>` → `show` (nome `<chave>`), `POST /<chave>` → `calcular` (nome `<chave>.calcular`) | Rota só GET para página sem cálculo (`contador`) | Prefixo ou grupo de rota |
| Controller | 1 por ferramenta; `show(): Response` com `Inertia::render('<Pagina>', ['meta' => ToolsMetadata::get('<chave>')])`; `calcular(<X>Request $request): JsonResponse` que lê `validated()`, faz o cast, chama o Service e devolve `response()->json()` | Montar o array de argumentos com `?? null` para campos opcionais | `if`/laço de regra de negócio, cálculo, acesso a Model, `validate()` inline, `view()` |
| FormRequest | Toda entrada do POST; `rules()` + `messages()` em PT-BR para cada regra; regra de negócio que depende de vários campos → `withValidator()` adicionando o erro na chave `geral` | `*.numeric` como mensagem coringa | Validação no Controller ou no Service |
| Service | Métodos `public static`, nomeados `calcular*`, `converter*` ou `corrigir*`; retorno `array` associativo ou escalar; constantes com nome de domínio (`CELULAS_POR_GRAMA`) | Métodos `private static` auxiliares; Model nos Services de persistência (`AcessoService`) | Estado (propriedade não-const), `Request`, `response()`, formatação de exibição, arredondamento de SG |
| Model | Eloquent; dado relacionado via relationship (criar o relationship se faltar) | Scopes | `DB::table()`, join manual. Caso extremo: parar e pedir decisão ao usuário com a justificativa |

## PHP

- `declare(strict_types=1)` no topo de todo arquivo.
- Tipos em todo parâmetro, retorno e propriedade; nullable explícito (`?float`); array documentado (`@return array{gramas: int}`) quando a forma importa.
- Estilo = Pint (preset Laravel); o hook do projeto formata cada `.php` editado. Larastan nível 5 limpo (`phpstan-baseline.neon` só encolhe; erro novo se corrige, não vai para o baseline).
- Sem `dd()`, `dump()`, `var_dump()`, `exit`; sem `Log::` de dado do usuário além do IP já registrado pelo contador.
- Migration com `down()` que desfaz exatamente o `up()`.

## Ferramenta nova (como)

A chave (`ibu`, `volume-mosto`) é a mesma na rota, no `ToolsMetadata` e no nome da página.

1. `app/Data/ToolsMetadata.php`: entrada `<chave>` com `label`, `description`, `categoria` (uma das existentes). O menu e a home leem daqui; textos da ferramenta vivem só aqui.
2. Service: método novo no Service do domínio cervejeiro (`DensidadeService`, `CarbonacaoService`, `AlcoolService`, `LeveduraService`, `ExtracaoService`, `EquipamentoService`, `TemperaturaService`, `CorService`). Service novo só para domínio novo. Fórmula conforme `calculos.md`, escrito em TDD (`testes.md`).
3. `app/Http/Requests/<Nome>Request.php`.
4. `app/Http/Controllers/<Nome>Controller.php` (`show` + `calcular`).
5. Par de rotas em `routes/web.php`.
6. Página em `resources/js/Pages/<Nome>.vue` (`frontend.md`).
7. Teste Feature do POST (`testes.md`).
