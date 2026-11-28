# Fluxo de trabalho

## Trilhas

Toda tarefa começa classificada em uma trilha, dita ao usuário em uma linha antes de qualquer edição.

| Trilha | Quando | Passos |
|---|---|---|
| `feature` | Ferramenta nova, comportamento novo, fórmula nova ou alterada | issue → grilling → spec (**gate**) → plan (**gate**) → TDD → review |
| `bug` | Resultado errado, erro, quebra | issue → `mattpocock-skills:diagnosing-bugs` → teste de regressão **red** → correção → review |
| `ajuste` | Texto, label, layout, estilo, sem mudar cálculo nem contrato | issue → código → review |
| `refactor` | Estrutura muda, comportamento não | issue → plan (**gate**) → código com testes verdes antes e depois → review |

- Ajuste que acaba tocando fórmula, validação ou contrato do JSON é `feature` ou `bug`: reclassificar e avisar.
- Dúvida entre duas trilhas: a mais pesada.

## Gates

Gate = parar, mostrar o artefato e esperar aprovação explícita. Aprovação de um gate não vale para o seguinte.

- **Spec** e **plan**: nos pontos da tabela.
- **Ação externa**: criar ou editar issue, label, PR ou comentário no GitHub; push; commit. Commit, push e PR só quando o usuário pedir.
- **Decisão fora da spec** (fórmula sem fonte, mudança de contrato não prevista, nova dependência, `DB::table`): parar e perguntar com a proposta e o porquê.

## Artefatos

- Issue (GitHub, label = trilha) diz **o quê e por quê**: problema, critérios de aceite. Legível para quem não programa.
- Spec + plan em `docs/specs/<issue>-<slug>.md` (modelo em `.claude/skills/tarefa/spec.md`) dizem **o como**: fórmulas, fontes, contrato, tela, passos. Só na trilha `feature` (plan também em `refactor`). Versionada na branch da tarefa.
- Spec aprovada é o contrato: mudou o entendimento durante o código, atualizar a spec e avisar antes de seguir.

## Git

- Branch `<issue>-<slug>` a partir de `origin/main` atualizado. Infraestrutura sem issue: `chore/<slug>`.
- Commits Conventional em PT-BR: `feat:`, `fix:`, `refactor:`, `test:`, `docs:`, `chore:` + frase no imperativo, como `feat: Implementa contador de acessos`.
- PR para `main` com `.github/pull_request_template.md` preenchido e `Closes #<issue>`.

## Pronto

Uma tarefa está pronta quando, nesta ordem:
1. Todo critério de aceite da issue tem teste ou verificação manual registrada.
2. `phpunit`, `pint --test` e `phpstan` verdes no container (comandos no `CLAUDE.md`); `npm run build` compila se tocou `resources/`.
3. `/revisar-branch --corrigir` rodou e não restou achado BLOQUEANTE nem IMPORTANTE sem decisão do usuário.
4. Resumo ao usuário: o que mudou, testes, achados do review, decisões pendentes.
