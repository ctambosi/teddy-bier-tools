#!/usr/bin/env bash
# Deploy de produção do Teddy Bier Tools. Uso: ./deploy.sh [--sem-backup]
# Passo a passo e alternativa manual: DEPLOY.md.
set -euo pipefail

ENV_FILE=".env.production"
BACKUP_DIR="$HOME/backups"
BACKUP_PREFIXO="teddy-bier-tools"
COMPOSE=(docker compose --env-file "$ENV_FILE" -f compose.yaml -f compose.prod.yaml)

info() { printf '\n>>> %s\n' "$*"; }
aviso() { printf 'AVISO: %s\n' "$*" >&2; }
erro() {
    printf '\nERRO: %s\n' "$*" >&2
    exit 1
}

uso() {
    cat <<'EOF'
Uso: ./deploy.sh [--sem-backup]

  --sem-backup  Pula o backup do banco. Só para o primeiro deploy, quando o
                container mysql ainda não existe.
EOF
}

# Lê uma chave do .env.production sem fazer `source`, para que nenhuma outra
# variável (senhas) entre no shell do script. Aceita `export`, aspas e
# comentário no fim de valor sem aspas, como o parser do compose.
ler_env() {
    local linha valor
    linha=$(grep -E "^[[:space:]]*(export[[:space:]]+)?$1[[:space:]]*=" "$ENV_FILE" | tail -n 1 | tr -d '\r' || true)
    valor="${linha#*=}"
    [[ "$linha" == *=* ]] || valor=""
    valor="${valor#"${valor%%[![:space:]]*}"}"
    case "$valor" in
        \"*) valor="${valor#\"}" && valor="${valor%%\"*}" ;;
        \'*) valor="${valor#\'}" && valor="${valor%%\'*}" ;;
        *) valor="${valor%%[[:space:]]#*}" && valor="${valor%"${valor##*[![:space:]]}"}" ;;
    esac
    printf '%s' "$valor"
}

mostrar_logs_app() {
    printf '\n--- Últimas 50 linhas de log do app ---\n' >&2
    "${COMPOSE[@]}" logs --tail 50 app >&2 || true
}

# Falha depois do git pull: o código já avançou e a stack pode estar no meio.
erro_pos_pull() {
    mostrar_logs_app
    printf '\nO código já está em %s; o commit anterior era %s.\n' "$(git log -1 --format='%h')" "${COMMIT_ANTES%% *}" >&2
    [[ -n "$BACKUP_ARQ" ]] && printf 'Backup do banco: %s\n' "$BACKUP_ARQ" >&2
    erro "$1 Para voltar, ver 'Reverter para commit anterior' no DEPLOY.md."
}

# Tudo roda dentro de main: o git pull pode reescrever este arquivo, e o bash
# precisa ter lido o script inteiro antes disso.
main() {
    local SEM_BACKUP=false arg
    for arg in "$@"; do
        case "$arg" in
            --sem-backup) SEM_BACKUP=true ;;
            -h | --help)
                uso
                exit 0
                ;;
            *)
                uso >&2
                erro "Argumento desconhecido: $arg"
                ;;
        esac
    done

    # a. Pré-checagens -----------------------------------------------------
    info "Conferindo o clone"

    cd "$(dirname "$(readlink -f "${BASH_SOURCE[0]}")")"
    local RAIZ
    RAIZ=$(git rev-parse --show-toplevel 2>/dev/null) ||
        erro "O script não está dentro de um clone git. Ele deve rodar de ~/srv/teddy-bier-tools."
    cd "$RAIZ"

    if [[ -n "$(git status --porcelain)" ]]; then
        git status --short >&2
        erro "A árvore de trabalho tem alterações locais. Faça commit, descarte ou guarde (git stash) antes do deploy."
    fi

    local BRANCH
    BRANCH=$(git symbolic-ref --short -q HEAD || true)
    [[ "$BRANCH" == "main" ]] ||
        erro "A branch atual é '${BRANCH:-HEAD destacado}'. O deploy só roda na main (git switch main)."

    [[ -f "$ENV_FILE" ]] ||
        erro "$ENV_FILE não encontrado em $RAIZ. Crie a partir do .env.example (ver DEPLOY.md)."

    local APP_URL RUN_MIGRATIONS
    APP_URL=$(ler_env APP_URL)
    [[ "$APP_URL" =~ ^https?://[^/[:space:]]+ ]] ||
        erro "APP_URL ausente ou inválida em $ENV_FILE (esperado algo como https://tools.teddybier.com.br)."
    RUN_MIGRATIONS=$(ler_env RUN_MIGRATIONS)

    COMMIT_ANTES=$(git log -1 --format='%h %s')
    echo "Clone: $RAIZ | Commit atual: $COMMIT_ANTES"

    # b. Backup do banco ---------------------------------------------------
    BACKUP_ARQ=""
    if [[ "$SEM_BACKUP" == true ]]; then
        aviso "Backup pulado (--sem-backup)."
    else
        info "Backup do banco"
        mkdir -p "$BACKUP_DIR"

        local servicos
        servicos=$("${COMPOSE[@]}" ps --status running --services 2>/dev/null || true)
        grep -qx mysql <<<"$servicos" ||
            erro "O container mysql não está rodando, então não há como fazer backup. Suba a stack ou, no primeiro deploy, use --sem-backup."

        BACKUP_ARQ="$BACKUP_DIR/${BACKUP_PREFIXO}_$(date +%Y%m%d_%H%M%S).sql"
        # Ctrl-C no meio do dump não pode deixar um arquivo parcial com cara de backup.
        trap 'rm -f "$BACKUP_ARQ"; exit 130' INT TERM
        # As aspas simples fazem as MYSQL_* expandirem dentro do container; a
        # senha vai por variável de ambiente, nunca pela linha de comando do host.
        # shellcheck disable=SC2016
        if ! (umask 077 && "${COMPOSE[@]}" exec -T mysql sh -c \
            'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump -u"$MYSQL_USER" --single-transaction --no-tablespaces --routines --triggers "$MYSQL_DATABASE"' \
            >"$BACKUP_ARQ"); then
            rm -f "$BACKUP_ARQ"
            erro "mysqldump falhou. Deploy interrompido antes de qualquer alteração."
        fi
        trap - INT TERM

        if [[ ! -s "$BACKUP_ARQ" ]]; then
            rm -f "$BACKUP_ARQ"
            erro "O backup saiu vazio. Deploy interrompido antes de qualquer alteração."
        fi
        echo "Backup: $BACKUP_ARQ ($(du -h "$BACKUP_ARQ" | cut -f1))"
    fi

    # c. Atualização do código ---------------------------------------------
    info "Atualizando o código (somente fast-forward)"
    git fetch origin main || erro "git fetch falhou. Nada foi alterado."

    git merge-base --is-ancestor HEAD origin/main ||
        erro "A main local divergiu de origin/main (não é fast-forward). Nada foi alterado; resolva à mão."

    git pull --ff-only origin main || erro "git pull --ff-only falhou. Nada foi alterado."
    local COMMIT_DEPOIS
    COMMIT_DEPOIS=$(git log -1 --format='%h %s')

    # d. Build e subida ----------------------------------------------------
    info "Build das imagens"
    "${COMPOSE[@]}" build || erro_pos_pull "O build falhou; os containers antigos seguem rodando."

    info "Subindo a stack"
    "${COMPOSE[@]}" up -d || erro_pos_pull "docker compose up -d falhou."
    # O nginx resolve o host `app` só ao iniciar; com o app recriado (IP novo),
    # sem reiniciar ele continuaria apontando para o container antigo (502).
    "${COMPOSE[@]}" restart nginx || erro_pos_pull "Não foi possível reiniciar o nginx."

    # e. Migrations --------------------------------------------------------
    if [[ "$RUN_MIGRATIONS" == "true" ]]; then
        info "Migrations (RUN_MIGRATIONS=true)"

        # O entrypoint também migra com a flag ligada; esperar ele terminar (PID 1
        # vira php-fpm) evita duas migrações ao mesmo tempo.
        local pronto=false cmd
        for _ in $(seq 1 30); do
            cmd=$("${COMPOSE[@]}" exec -T app cat /proc/1/cmdline 2>/dev/null | tr '\0' ' ' || true)
            if [[ "$cmd" == *php-fpm* ]]; then
                pronto=true
                break
            fi
            sleep 3
        done

        [[ "$pronto" == true ]] ||
            erro_pos_pull "O app não terminou de iniciar em 90s; migrations não executadas pelo script."

        "${COMPOSE[@]}" exec -T app php artisan migrate --force ||
            erro_pos_pull "As migrations falharam."

        aviso "Volte RUN_MIGRATIONS para false no $ENV_FILE e rode ./deploy.sh (ou up -d) de novo; o script não altera o arquivo."
    fi

    # f. Teste do site -----------------------------------------------------
    info "Testando $APP_URL"
    # Redirect só conta se for para https no mesmo host do APP_URL; um 302 para
    # página de erro ou de outro domínio não prova que o deploy subiu.
    local host="${APP_URL#*://}"
    host="${host%%/*}"
    local site_ok=false status="" location="" headers tentativa
    for tentativa in $(seq 1 10); do
        headers=$(curl -sI --max-time 10 "$APP_URL" 2>/dev/null | tr -d '\r' || true)
        status=$(awk 'NR==1 {print $2}' <<<"$headers")
        location=$(awk 'tolower($1) == "location:" {print $2; exit}' <<<"$headers")

        if [[ "$status" == "200" ]]; then
            site_ok=true
        elif [[ "$status" =~ ^30[1278]$ && ("$location" == "https://$host" || "$location" == "https://$host/"*) ]]; then
            site_ok=true
        fi

        if [[ "$site_ok" == true ]]; then
            echo "HTTP $status${location:+ -> $location}"
            break
        fi
        echo "Tentativa $tentativa/10: HTTP ${status:-sem resposta}${location:+ -> $location}"
        sleep 3
    done

    [[ "$site_ok" == true ]] ||
        erro_pos_pull "O site não respondeu 200 nem redirect para https://$host (último status: ${status:-sem resposta})."

    # g. Resumo ------------------------------------------------------------
    info "Resumo"
    echo "Commit antes:  $COMMIT_ANTES"
    echo "Commit depois: $COMMIT_DEPOIS"
    if [[ -n "$BACKUP_ARQ" ]]; then
        echo "Backup:        $BACKUP_ARQ"
    fi
    echo
    "${COMPOSE[@]}" ps --format 'table {{.Service}}\t{{.State}}\t{{.Status}}'

    if [[ "$RUN_MIGRATIONS" == "true" ]]; then
        echo
        aviso "Lembrete: RUN_MIGRATIONS=true continua no $ENV_FILE. Volte para false e recrie o app (./deploy.sh ou up -d)."
    fi
}

COMMIT_ANTES=""
BACKUP_ARQ=""
main "$@"
exit
