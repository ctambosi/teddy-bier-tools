---
paths:
  - "resources/**"
---

# Frontend

Página de referência: `resources/js/Pages/Levedura.vue` (formulário simples) e `Densimetro.vue` (decimal + SG).

## Página de ferramenta

- `<script setup>` sempre. Estado: `reactive()` para o form, `ref()` para `resultado`, `erroGeral`, `loading`.
- Título e descrição vêm de `usePage().props.meta` (`label`, `description`) e entram em `<Head :title>` e no `CalculadoraCard` (`titulo`, `descricao`). Texto da ferramenta fica no `ToolsMetadata`, não na página.
- Layout: `AppLayout` envolvendo `CalculadoraCard`.
- Cálculo sempre `axios.post(route('<chave>.calcular'), payload)` com resposta JSON. Sem `useForm`/`router.post` do Inertia, sem cálculo no cliente.
- Erro: `erroGeral = erros.geral?.[0] ?? Object.values(erros)[0]?.[0] ?? 'Erro ao calcular. Verifique os valores informados.'`, exibido no bloco vermelho do topo do card.
- `limpar()` volta form, inputs decimais (`reset()`), `resultado` e `erroGeral` ao estado inicial.
- `v-for` com `:key` estável (id, não índice, quando houver id).

## Inputs

| Dado | Use | Como |
|---|---|---|
| SG | `SgInput.vue` (`v-model` string; `1048` → `1.048`) | Envia a string; o backend trata como float. Nunca arredondar nem reformatar SG na página |
| Decimal PT-BR | `useDecimalInput({ casas, negativo })` de `@/composables/useDecimalInput` | `display` → `:value`, `onInput` → `@input`, `numeric` → payload, `reset()` no `limpar()`, `set(v)` para mostrar resultado no input. `casas`: 0, 1 (padrão) ou 2 |
| Exibir número | `formatarPtBr(valor, casas)` | Só no template/computed de exibição |
| Inteiro simples | `<input type="text" inputmode="numeric">` | |

Campo decimal novo sem `useDecimalInput` precisa de motivo na spec.

## Estado e estilo

- Estado persistente do usuário: store Pinia com `useLocalStorage('bier_<nome>_v<n>', …)`, como `stores/panelas.js`. Mudou a forma do dado → nova versão da chave.
- Tailwind 4 por utilitários no template; classe dinâmica por `:class`. CSS próprio só em `resources/css/app.css`.
- Mobile primeiro: toda página nova conferida em largura de celular.
