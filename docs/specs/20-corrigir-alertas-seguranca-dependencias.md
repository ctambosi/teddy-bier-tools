# #20 Corrigir alertas de segurança das dependências

Issue: https://github.com/ctambosi/teddy-bier-tools/issues/20 · Trilha: refactor · Status: aprovada

## Plan

- [x] 1. Linha de base (scratchpad, não versionado): script que grava o status HTTP das 19 páginas GET e o JSON de um POST válido por ferramenta (17 POST, payload tirado das `rules()` de cada Request). Também grava `composer audit`, `npm audit` e `composer show`/`npm ls` antes. Teste: o script roda duas vezes seguidas sem diferença (determinístico).
- [x] 2. `composer.lock`: `composer update laravel/framework guzzlehttp/guzzle guzzlehttp/psr7 league/commonmark league/flysystem symfony/http-foundation symfony/http-kernel symfony/mailer symfony/mime symfony/routing --with-dependencies`, com `--with guzzlehttp/guzzle:^7.15.2 --with guzzlehttp/psr7:^2.12.3` e `--with guzzlehttp/uri-template:^1.0 --with brick/math:^0.14` (dependências indiretas que o update também subiria de versão maior) para segurar a versão maior só nesta execução (o `composer.json` não muda). Teste: `composer audit` limpo; diff do lock sem versão maior alterada; `phpunit`, `pint --test`, `phpstan` verdes; script da linha de base sem diferença.
- [x] 3. Commit `chore: Atualiza dependências PHP com alertas de segurança`.
- [x] 4. `package-lock.json`: `npm audit fix` (sem `--force`) no container `node`. Teste: `npm audit --audit-level=high` limpo; diff do lock sem versão maior alterada; `npm run build` compila; páginas abertas em `http://localhost:8010` (desktop e celular) sem erro no console; script sem diferença.
- [x] 5. Commit `chore: Atualiza dependências JS com alertas de segurança`.
- [x] 6. `/revisar-branch 20 --corrigir`.

Arquivos alterados: `composer.lock`, `package-lock.json`, este arquivo. Se algum passo exigir mudança em `composer.json`, `package.json` ou no código, parar e trazer a decisão.

Exceção aprovada pelo usuário: `@oxc-project/types` 0.133.0 → 0.160.0 (troca de linha em 0.x). Exigido exatamente (`=0.160.0`) pelo `rolldown` 1.3.4, bundler interno do Vite 8.4.0 que corrige os alertas; pacote só de tipos, usado só no build.

Critérios de aceite → passos: audit composer → 2; audit npm → 4; sem versão maior → 2, 4; GET/POST idênticos → 1, 2, 4; verificações e CI → 2, 4, PR.
