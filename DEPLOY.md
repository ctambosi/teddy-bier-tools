# Guia de Deploy - Teddy Bier Tools

Produção roda num notebook Linux (WSL2), em `~/srv/teddy-bier-tools`, que é um clone deste repositório. A stack usa `compose.yaml` (base) e `compose.prod.yaml` (produção, projeto `bier-prod`, nginx na rede externa `web` e Traefik por labels).

> **Sempre use `--env-file .env.production`.** As variáveis `MYSQL_*` do compose são interpoladas a partir dele; sem o `--env-file`, o compose lê o `.env` (ou nada) e o MySQL sobe com credenciais vazias ou erradas.

## Pré-requisitos no Servidor

- Docker Engine 20.10+
- Docker Compose 2.0+
- Rede Docker externa `web` criada:
  ```bash
  docker network create web
  ```
- Traefik em execução e conectado à rede `web`
- Cloudflare Tunnel (cloudflared) já configurado

## Deploy com `./deploy.sh` (recomendado)

```bash
cd ~/srv/teddy-bier-tools
./deploy.sh
```

O script, nesta ordem:

1. Confere que está num clone git, na branch `main`, sem alterações locais, e que o `.env.production` existe.
2. Faz backup do banco em `~/backups/teddy-bier-tools_AAAAMMDD_HHMMSS.sql`, pelo container `mysql` e com as credenciais `MYSQL_*` do próprio container (nenhuma senha passa pela linha de comando do host). Para se o mysql não estiver rodando ou se o arquivo sair vazio.
3. `git fetch` e `git pull --ff-only origin main`. Se a `main` local divergiu, para sem alterar nada.
4. `build` e `up -d` da stack de produção, e `restart nginx` (o nginx só resolve o endereço do `app` ao iniciar).
5. Se `RUN_MIGRATIONS=true` no `.env.production`, espera o app iniciar e roda `php artisan migrate --force`. O script **não** altera o `.env.production`: ao final, volte a flag para `false` à mão e rode o deploy de novo (ver [Executar migrações](#executar-migrações-após-deploy)).
6. Testa `APP_URL` com `curl -sI` (até 10 tentativas) e exige HTTP 200 ou redirect para `https://` no mesmo host. Se falhar, mostra as últimas 50 linhas de log do app e sai com erro.

Se o `build` ou o `up -d` falhar depois do `git pull`, o script avisa que o código já avançou e mostra o commit anterior e o backup, para reverter.

O script pode ser chamado de qualquer pasta (`~/srv/teddy-bier-tools/deploy.sh`): ele sempre trabalha no clone onde está.
7. Imprime o commit antes e depois e o status dos containers.

Opções:

| Opção | Uso |
|---|---|
| `--sem-backup` | Pula o backup. Só para o primeiro deploy, quando o container mysql ainda não existe. |
| `-h`, `--help` | Mostra o uso. |

Se o script parar:

- **Alterações locais**: `git status`; descarte (`git restore .`) ou guarde (`git stash`) e rode de novo. Produção não deve ter alterações locais.
- **Não é fast-forward**: a `main` local tem commit que não está em `origin/main`. Investigue com `git log origin/main..main` antes de qualquer coisa.
- **Site não respondeu**: veja a seção [Troubleshooting](#troubleshooting). O backup do passo 2 fica em `~/backups` para restauração, se preciso.

`~/backups` fica fora do repositório, por isso não está no `.gitignore`.

## Primeira Implantação

### 1. Clonar o repositório

```bash
mkdir -p ~/srv
git clone git@github.com:ctambosi/teddy-bier-tools.git ~/srv/teddy-bier-tools
cd ~/srv/teddy-bier-tools
```

### 2. Criar arquivo `.env.production`

Crie o arquivo baseado no `.env.example`:

```bash
cp .env.example .env.production
nano .env.production
```

**Variáveis críticas:**
- `APP_KEY`: gere como no passo 3
- `DB_PASSWORD` e `MYSQL_PASSWORD`: a mesma senha forte para o usuário MySQL `bier`
- `MYSQL_ROOT_PASSWORD`: senha forte do root do MySQL
- `MYSQL_USER`, `MYSQL_DATABASE`: iguais a `DB_USERNAME` e `DB_DATABASE`
- `REDIS_PASSWORD`: opcional, mas recomendado em produção
- `APP_URL`: deve ser `https://tools.teddybier.com.br` (o `deploy.sh` testa esta URL)
- `RUN_MIGRATIONS`: `true` **apenas** quando houver migração a rodar

### 3. Gerar APP_KEY

Se não tiver Laravel instalado localmente, use Docker:

```bash
docker run -it --rm -v ~/srv/teddy-bier-tools:/app -w /app php:8.4-fpm \
  php artisan key:generate --show
```

Copie o valor gerado e insira em `.env.production`:

```
APP_KEY=base64:xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx=
```

### 4. Primeiro deploy

Com `RUN_MIGRATIONS=true` no `.env.production`:

```bash
cd ~/srv/teddy-bier-tools
./deploy.sh --sem-backup
```

Depois volte `RUN_MIGRATIONS=false`.

Alternativa manual:

```bash
cd ~/srv/teddy-bier-tools
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml build
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml up -d
```

**Aguarde** alguns segundos para os containers iniciarem. O entrypoint de produção aguardará MySQL e Redis antes de iniciar o PHP-FPM.

### 5. Verificar status

```bash
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml ps
```

Verifique que todos os containers estão com `Up` ou `healthy`.

### 6. Acompanhar logs

```bash
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml logs -f app
```

Procure por mensagens de sucesso como:
```
>>> Cache de configuração...
>>> Cache de rotas...
>>> Cache de views...
>>> Iniciando php-fpm...
```

## Deploys Subsequentes

Use `./deploy.sh` (seção acima). O passo manual equivalente:

### Atualização de código (manual)

```bash
cd ~/srv/teddy-bier-tools
mkdir -p ~/backups
(umask 077 && docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump -u"$MYSQL_USER" --single-transaction --no-tablespaces --routines --triggers "$MYSQL_DATABASE"' \
  > ~/backups/teddy-bier-tools_$(date +%Y%m%d_%H%M%S).sql)
ls -lh ~/backups | tail -1    # confira que o backup não saiu vazio antes de seguir
git fetch origin main
git pull --ff-only origin main
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml build
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml up -d
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml restart nginx
curl -sI https://tools.teddybier.com.br
```

A imagem será reconstruída com o código novo e o container `app` recriado. O `restart nginx` é necessário porque o nginx resolve o endereço do `app` só ao iniciar; sem ele, o site pode dar 502 apontando para o container antigo.

### Executar migrações após deploy

Se houve mudanças no schema, edite `.env.production`:

```bash
RUN_MIGRATIONS=true
```

Rode `./deploy.sh`: o entrypoint do app migra ao iniciar e o script roda `php artisan migrate --force` em seguida, mostrando o resultado. Manualmente:

```bash
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml up -d
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml exec -T app php artisan migrate --force
```

Depois de confirmar que a migração completou, **volte** `RUN_MIGRATIONS=false` no `.env.production` e recrie o app (`./deploy.sh` de novo, ou o `up -d` acima). O container guarda as variáveis do momento em que foi criado: sem recriar, a flag continua `true` nele e, com `restart: always`, cada reinício (reboot do notebook, queda do app) roda `migrate --force` de novo.

## Troubleshooting

### "Cannot find module" ou "vendor not found"

A imagem de produção não inclui node_modules nem vendor no contexto de build por motivos de segurança. Se os arquivos não foram instalados:

```bash
cd ~/srv/teddy-bier-tools
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml build --no-cache
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml up -d
```

### Site retorna erro 502 Bad Gateway

O Nginx está rodando mas PHP-FPM não respondeu a tempo. Verifique:

```bash
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml logs app
```

Procure por:
- Erros de conexão com MySQL (`SQLSTATE[HY000]`)
- Erros de configuração do Laravel
- Problemas de permissão em `storage/` ou `bootstrap/cache`

Se o container está morto:

```bash
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml restart app
```

### Mixed Content (site via HTTPS, assets via HTTP)

O Traefik envia `X-Forwarded-Proto: https` mas o Laravel não está reconhecendo. Verifique que o middleware `TrustProxies` está ativo nos logs:

```bash
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml logs app | grep -i proxy
```

Se não aparecer, a imagem pode estar desatualizada. Force rebuild:

```bash
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml build --no-cache
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml up -d
```

### Reverter para commit anterior

Se algo crítico quebrou:

```bash
cd ~/srv/teddy-bier-tools
git log --oneline | head -10    # Localize o commit seguro
git checkout <commit-hash>
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml build
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml up -d
```

O `deploy.sh` só roda na `main`; volte com `git switch main` depois de corrigir. Investigue o commit problemático num branch separado.

## Manutenção

### Backup do banco de dados

O `deploy.sh` já faz backup a cada deploy. Para um backup avulso:

```bash
cd ~/srv/teddy-bier-tools
mkdir -p ~/backups
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump -u"$MYSQL_USER" --single-transaction --no-tablespaces --routines --triggers "$MYSQL_DATABASE"' \
  > ~/backups/teddy-bier-tools_$(date +%Y%m%d_%H%M%S).sql
```

As aspas simples fazem as variáveis expandirem dentro do container: a senha não aparece na linha de comando do host.

Restaurar:

```bash
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -u"$MYSQL_USER" "$MYSQL_DATABASE"' \
  < ~/backups/teddy-bier-tools_AAAAMMDD_HHMMSS.sql
```

### Limpeza de logs do container

```bash
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml exec app php artisan log:clear
```

### Cache de view/config expirado

Se o site ficar desfazido após um deploy manual:

```bash
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml exec app php artisan view:clear
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml exec app php artisan config:clear
docker compose --env-file .env.production -f compose.yaml -f compose.prod.yaml restart app
```

## Arquivo de Exemplo `.env.production`

```bash
APP_NAME="Teddy Bier Tools"
APP_ENV=production
APP_KEY=base64:XXXXX...
APP_DEBUG=false
APP_URL=https://tools.teddybier.com.br

APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=pt_BR
APP_FAKER_LOCALE=pt_BR

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=notice

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=teddy_bier_tools
DB_USERNAME=bier
DB_PASSWORD=SENHA_FORTE_AQUI
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci

# Interpolação do compose (--env-file .env.production). MYSQL_PASSWORD = DB_PASSWORD.
MYSQL_ROOT_PASSWORD=SENHA_ROOT_FORTE_AQUI
MYSQL_USER=bier
MYSQL_PASSWORD=SENHA_FORTE_AQUI
MYSQL_DATABASE=teddy_bier_tools

SESSION_DRIVER=redis
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=redis

CACHE_STORE=redis

REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PORT=6379
REDIS_PASSWORD=null

MAIL_MAILER=log

VITE_APP_NAME="${APP_NAME}"
GOOGLE_ANALYTICS_ID=

RUN_MIGRATIONS=false
PHP_OPCACHE_ENABLE=1
```
