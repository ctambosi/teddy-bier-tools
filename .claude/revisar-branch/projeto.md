# Review: verificações do Teddy Bier Tools

Soma ao `checklist.md` da skill global. Regras completas em `.claude/rules/*.md`; aqui só o que o revisor confere além delas e as severidades do projeto.

## Ambiente
- Container `bier-dev-app-1` (`/var/www`): lint, Pint, PHPUnit. Larastan não roda no preflight: rodar `docker exec -w /var/www bier-dev-app-1 php vendor/bin/phpstan analyse --no-progress --memory-limit=1G` e tratar erro novo como IMPORTANTE.
- Issue no **GitHub**, não no GitLab: o preflight não a busca. Ler com `gh issue view <n> --json title,body,labels` e, se existir, a spec `docs/specs/<n>-*.md` (spec aprovada = o requisito; divergência código × spec é achado da camada "pedido").

## Verificações fixas
- `round`/`floor`/`ceil`/`number_format`/`intval` sobre SG em PHP, ou reformatação de SG fora do `SgInput.vue`: BLOQUEANTE.
- Fórmula, coeficiente ou constante nova/alterada sem fonte na spec e sem linha atualizada em `.claude/rules/calculos.md`: BLOQUEANTE.
- Método de Service novo/alterado sem teste Unit, ou teste sem valor de referência da fonte: BLOQUEANTE.
- `POST` novo/alterado sem teste Feature cobrindo válido, obrigatório ausente e cada regra `geral`: IMPORTANTE.
- Regra de negócio, cálculo ou Model no Controller; validação fora do FormRequest: BLOQUEANTE.
- Service com estado ou método não `static`: BLOQUEANTE.
- `DB::table` ou join manual: BLOQUEANTE (vai para "Decisões do usuário" com a proposta Eloquent).
- Mensagem de validação sem PT-BR ou regra de `rules()` sem mensagem: IMPORTANTE.
- Ferramenta nova sem entrada no `ToolsMetadata`, ou texto de label/descrição escrito na página: IMPORTANTE.
- Página com cálculo no cliente, `useForm`/`router.post` para cálculo, ou campo decimal sem `useDecimalInput` sem motivo na spec: IMPORTANTE.
- Options API, `v-for` sem `:key`: IMPORTANTE.
- Erro novo empurrado para `phpstan-baseline.neon`: IMPORTANTE.
- Migration sem `down()` funcional: IMPORTANTE.
- `declare(strict_types=1)` ou tipo de parâmetro/retorno faltando: MENOR (`--corrigir` resolve).

## `--corrigir`
Mecânico, só nos arquivos do diff: Pint, `declare(strict_types=1)`, tipo de retorno/parâmetro óbvio, import faltante, `:key` com id disponível, remoção de `dd()`/`dump()`.
