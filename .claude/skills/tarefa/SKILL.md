---
name: tarefa
description: Conduz uma tarefa do Teddy Bier Tools do início ao review, a partir de uma issue do GitHub (número) ou de um prompt que vira issue. Classifica a trilha (feature, bug, ajuste, refactor) e segue spec → plan → TDD → /revisar-branch com gates. Aceita também uma fase isolada ("só a spec", "só o plan", "só implementar", "só review"). Usar quando o usuário pedir "/tarefa", "começar a issue N", "cria uma issue para..." ou "nova ferramenta/calculadora".
argument-hint: "<número da issue | descrição da tarefa> [--fase spec|plan|codigo|review]"
---

# Tarefa

Regras do fluxo (trilhas, gates, git, pronto): `.claude/rules/workflow.md`. Esta skill é o passo a passo. Gate = parar e esperar aprovação explícita; nunca avançar dois gates numa resposta.

`--fase` ou pedido de fase isolada: pular direto para o passo da fase, conferindo só os pré-requisitos dela (spec aprovada para o plan, plan aprovado para o código).

## 1. Entrada

- **Número**: `gh issue view <n> --json number,title,body,labels,state`. Fechada: avisar e perguntar se segue.
- **Prompt**: ainda não existe issue. Ela nasce no passo 3.

Completo quando: o pedido está lido inteiro e se sabe se a issue existe.

## 2. Classificar e entender

1. Trilha pela tabela do `workflow.md` (label da issue, se tiver, é o ponto de partida, não a palavra final). Dizer a trilha em uma linha.
2. Ler o código que a tarefa toca (Service, Request, Controller, página, testes) e, em `feature`, o `calculos.md`.
3. **Grilling** com `mattpocock-skills:grilling`, perguntando só o que a issue ou o prompt não responde e o código não revela. Em `feature` cobre no mínimo: entradas e unidades, limites de validação, saídas e arredondamento, fonte da fórmula e valores de referência, casos de erro (`geral`), comportamento na tela. `bug`: passos para reproduzir e resultado esperado. `ajuste`/`refactor`: só o que for ambíguo; nada ambíguo = sem perguntas.
4. Fonte da fórmula: procurar (WebSearch) antes de perguntar ao usuário; trazer o achado para ele confirmar.

Completo quando: toda pergunta de cobertura da trilha tem resposta e nada foi assumido em silêncio.

## 3. Issue e spec (gate 1)

1. Rascunho da issue, se veio de prompt ou se a existente não tem critérios de aceite. Corpo no formato do template da trilha em `.github/ISSUE_TEMPLATE/<trilha>.yml`: um `### <label do campo>` por campo, na ordem do template. Título curto no infinitivo ("Implementar calculadora de IBU").
2. `feature`: rascunho da spec pelo modelo `spec.md` (nesta pasta), seções Spec preenchidas e Plan vazio.
3. Mostrar os rascunhos e parar. **Gate 1.**
4. Aprovado:
   - Issue nova: `gh issue create --title ... --body-file ... --label <trilha>`. Issue existente com corpo reescrito: `gh issue edit` só se o usuário aprovou essa edição.
   - Branch: working tree limpa e sem commit local não enviado, senão parar e perguntar. `git fetch origin && git switch -c <n>-<slug> origin/main` (slug ASCII, minúsculo, hífens, até ~5 palavras).
   - `feature`: gravar `docs/specs/<n>-<slug>.md`.

Completo quando: issue existe com label, branch criada, spec gravada (feature).

## 4. Plan (gate 2: `feature` e `refactor`)

Seção Plan do arquivo da spec (refactor sem spec: o arquivo só com Plan). Cada passo = um arquivo ou uma unidade testável, na ordem de execução, com o teste que prova o passo. Lista completa de arquivos criados/alterados; para ferramenta nova, a ordem de `backend.md` › Ferramenta nova. Mostrar e parar. **Gate 2.**

Completo quando: o usuário aprovou e todo critério de aceite aponta para pelo menos um passo.

## 5. Código

- `feature`: `mattpocock-skills:tdd` por passo do plan, **red** antes do código. Marcar `[x]` no plan a cada passo concluído.
- `bug`: `mattpocock-skills:diagnosing-bugs` até a causa; teste de regressão **red**; correção mínima; verde.
- `ajuste`: alteração direta.
- `refactor`: testes verdes antes (caracterização se faltar), refatorar, verdes depois.
- Toda trilha: regras de `backend.md`, `frontend.md`, `calculos.md`, `testes.md` já na primeira escrita. Mudou o entendimento: atualizar a spec e avisar.
- Fim: `phpunit`, `pint --test`, `phpstan` no container; `npm run build` se tocou `resources/`. Tocou tela: abrir `http://localhost:8010/<chave>` e conferir desktop e celular.

Completo quando: todos os passos do plan marcados e as quatro verificações verdes.

## 6. Review

`/revisar-branch <n> --corrigir`. Achado BLOQUEANTE/IMPORTANTE não mecânico: corrigir e rodar de novo; o que pedir decisão vai para o usuário.

## 7. Entrega

Resumo: trilha, issue, branch, arquivos, testes (comando + resultado), achados do review e decisões pendentes. Parar. Commit, push e PR só quando o usuário pedir; aí commit Conventional em PT-BR e PR com `.github/pull_request_template.md`, `Closes #<n>` e link da spec.
