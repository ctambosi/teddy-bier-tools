# #28 Migrar do Node 20 para o Node 26 LTS

Issue: https://github.com/ctambosi/teddy-bier-tools/issues/28 · Trilha: refactor · Status: aprovada

## Plan

- [x] 1. Linha de base no Node 20 (scratchpad, não versionado): `node -v` nos containers `node` e `app`; `phpunit`, `pint --test` e `phpstan` verdes; `npm run build` no container `node` com a lista de arquivos de `public/build/manifest.json`; HMR: `/@vite/client` responde 200 em `:5173`, `public/hot` existe e um `touch` num `.vue` gera `hmr update` no log do `node`. Teste: todos os itens registrados como OK.
- [x] 2. `compose.override.yaml`: serviço `node` `node:20-alpine` → `node:26-alpine`; `docker compose up -d --force-recreate node`. Teste: `node -v` = v26.x; `npm install` do comando do serviço não altera `package-lock.json` (`git diff --exit-code`); `/@vite/client` 200, `public/hot` presente, `hmr update` no log após o `touch` num `.vue`; `http://localhost:8010` carrega sem erro no console.
- [x] 3. `Dockerfile` estágio `dev`: `setup_20.x` → `setup_26.x`; `docker compose build app && docker compose up -d app`. Teste: `docker compose exec app node -v` = v26.x; `http://localhost:8010` responde 200.
- [x] 4. `Dockerfile` estágio `assets`: `node:20-alpine` → `node:26-alpine`. Teste: `docker build --target assets .` termina com `npm ci` e `npm run build` OK.
- [ ] 5. `.github/workflows/ci.yml`: `node-version: '20'` → `'26'`; actions que rodam no runtime node20 sobem para versões em node24 (`checkout@v4` → `@v7`, `cache@v4` → `@v6`, `setup-node@v4` → `@v7`; incluído após o review, aprovado pelo usuário). Teste: o job `frontend` do CI verde no PR (rodado no GitHub após o push).
- [x] 6. Verificações finais: `grep -rn "node:20\|setup_20\|node-version: '20'"` vazio nos arquivos do escopo; `phpunit`, `pint --test`, `phpstan` verdes; `npm run build` compila e o manifest tem as mesmas entradas da linha de base.
- [x] 7. `/revisar-branch 28 --corrigir`.

Arquivos alterados: `compose.override.yaml`, `Dockerfile`, `.github/workflows/ci.yml`, este arquivo. Se o Node 26 exigir mudança em `package.json`, `package-lock.json` ou no código, parar e trazer a decisão.

Critérios de aceite → passos: sem Node 20 → 6; build no container e na imagem → 2, 4, 6; HMR → 1, 2; app com Node 26 → 3; lock inalterado e verificações → 2, 6.
