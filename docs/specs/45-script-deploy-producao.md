# #45 Criar script de deploy de produção

Issue: https://github.com/ctambosi/teddy-bier-tools/issues/45 · Trilha: feature (infra, sem cálculo) · Status: aprovada

## Spec

### Objetivo
Fazer o deploy de produção com um comando (`./deploy.sh`), com backup e verificação do site.

### Entradas
- Flag opcional `--sem-backup`, só para o primeiro deploy.
- Do `.env.production`, só `APP_URL` e `RUN_MIGRATIONS`, lidos com `grep` na linha da chave, sem `source` (aceita `export`, aspas e comentário no fim, como o compose). As senhas nunca entram no shell.

### Comportamento (em ordem)
0. O corpo do script fica em `main()`, para o bash ler tudo antes do `git pull` reescrever o arquivo.
1. Pré-checagens: `cd` para a pasta do script, `git rev-parse --show-toplevel` e `cd` para a raiz; `git status --porcelain` vazio; branch atual `main`; `.env.production` existe.
2. Backup: `mkdir -p ~/backups`. Mysql parado sem `--sem-backup`: para. O dump roda no container com `MYSQL_PWD="$MYSQL_PASSWORD" mysqldump -u"$MYSQL_USER" --single-transaction --no-tablespaces --routines "$MYSQL_DATABASE"`, expandido dentro do container (aspas simples). Arquivo vazio ou dump com falha: apaga o arquivo e para. Nome: `~/backups/teddy-bier-tools_AAAAMMDD_HHMMSS.sql`.
3. Código: `git fetch origin main`; `git merge-base --is-ancestor HEAD origin/main`, senão para sem alterar nada; `git pull --ff-only origin main`.
4. `docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml build`, depois `up -d` e `restart nginx` (o nginx resolve `app` só ao iniciar). Falha aqui ou depois: mostra logs, commit anterior e backup.
5. `RUN_MIGRATIONS=true`: espera o PID 1 do app virar `php-fpm` (timeout de 90s, para não concorrer com a migração do entrypoint), roda `exec -T app php artisan migrate --force` e avisa para voltar a flag a `false`.
6. `curl -sI --max-time 10 "$APP_URL"`, até 10 tentativas a cada 3s; aceita 200 ou 301/302/307/308 com `Location: https://<host do APP_URL>`. Falhou: `logs --tail 50 app` e `exit 1`.
7. Resumo: commit antes e depois (hash curto + assunto) e `ps` com serviço, estado e status.

### Outros arquivos
- `.gitignore`: sem mudança (`~/backups` fica fora de `~/srv/teddy-bier-tools`).
- `DEPLOY.md`: seção do `./deploy.sh`; passo manual como alternativa; `~/srv/teddy-bier-tools`; `--env-file .env.production` em todos os comandos; backup manual com a mesma técnica, em `~/backups`; `MYSQL_*` no exemplo de `.env.production`.

### Fora do escopo
Executar o deploy, alterar o entrypoint ou containers, editar `.env` real, rollback automático.

## Plan

- [x] 1. `deploy.sh`: script completo, `chmod +x`, LF. Teste: `bash -n`, `shellcheck` (se disponível), `git ls-files -s` com modo 100755.
- [x] 2. Pré-checagens do `deploy.sh` num clone temporário no scratchpad: árvore suja, branch errada, sem `.env.production`. Teste: o script para com a mensagem certa antes de qualquer docker.
- [x] 3. `.gitignore`: conferir que `~/backups` está fora do repositório. Sem alteração.
- [x] 4. `DEPLOY.md`: atualizar conforme a seção "Outros arquivos". Teste: `grep` mostra que todo `docker compose` tem `--env-file .env.production` e que não sobrou `/srv/` sem `~`.
- [x] 5. `phpunit`, `pint --test` e `phpstan` no container (nada quebrou).
- [x] 6. `/revisar-branch 45 --corrigir`.
