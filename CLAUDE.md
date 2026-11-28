# Teddy Bier Tools

Calculadoras para cervejeiros artesanais. Laravel 13 + Inertia 3 + Vue 3 (`<script setup>`) + Tailwind 4 + Pinia. PHP 8.4, MySQL 8, Redis 7.

## Como trabalhar aqui

Toda tarefa entra por `/tarefa <issue | prompt>`, que classifica a trilha e conduz spec → plan → código → testes → review. As regras do fluxo (trilhas, gates, git, definição de pronto) estão em `.claude/rules/workflow.md`, sempre carregado.

| Regra | Arquivo | Carrega quando |
|---|---|---|
| Fluxo, gates, git | `.claude/rules/workflow.md` | sempre |
| Backend (camadas, FormRequest, Eloquent, ferramenta nova) | `.claude/rules/backend.md` | toca `app/`, `routes/`, `database/`, `bootstrap/` |
| Frontend (Vue, inputs, axios) | `.claude/rules/frontend.md` | toca `resources/` |
| Fórmulas, SG, fontes | `.claude/rules/calculos.md` | toca `app/Services/`, `tests/`, `docs/specs/` |
| Testes | `.claude/rules/testes.md` | toca `app/`, `tests/` |

Specs e plans: `docs/specs/<issue>-<slug>.md`. Review: `/revisar-branch` (config em `.claude/revisar-branch/`).

## Docker

Tudo roda no container `app` (nome real `bier-dev-app-1`); use `docker compose exec -T app <cmd>` a partir da raiz.

| Serviço | Porta host |
|---|---|
| nginx | 8010 |
| mysql | 3307 (interno: host `mysql`, porta `3306`) |
| redis | 6380 |
| node (Vite/HMR) | 5173 |

| O quê | Comando |
|---|---|
| Testes | `docker compose exec -T app php vendor/bin/phpunit` |
| Estilo | `docker compose exec -T app php vendor/bin/pint` (`--test` só verifica) |
| Análise estática | `docker compose exec -T app php vendor/bin/phpstan analyse --memory-limit=1G` |
| Migrations | `docker compose exec -T app php artisan migrate` |
| Limpar caches | `docker compose exec -T app php artisan optimize:clear` |

- Assets: com o `node` rodando, `.vue`/`.css` refletem via HMR. Build (`npm run build`) só para produção ou para conferir que compila.
- Página em branco = `public/hot` órfão (container node morto à força): `rm public/hot` ou `docker compose up -d node`.
- `.env`: `DB_HOST=mysql`, `DB_PORT=3306`. Testes usam SQLite em memória (`phpunit.xml`).

## Preferências

- Respostas, mensagens de validação, commits e docs em **português brasileiro**.
- Comentário de código só para o porquê não óbvio.
- `GOOGLE_ANALYTICS_ID` via `.env`.
