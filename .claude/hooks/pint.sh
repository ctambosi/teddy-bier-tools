#!/usr/bin/env bash
# PostToolUse: formata com Pint o .php que acabou de ser editado.
set -u

arquivo="$(python3 -c 'import json,sys; d=json.load(sys.stdin); print((d.get("tool_input") or {}).get("file_path",""))' 2>/dev/null)"
case "$arquivo" in *.php) ;; *) exit 0 ;; esac

raiz="${CLAUDE_PROJECT_DIR:-$(git rev-parse --show-toplevel 2>/dev/null)}"
rel="${arquivo#"$raiz"/}"
[ "$rel" != "$arquivo" ] && [ -f "$arquivo" ] || exit 0
case "$rel" in vendor/*|storage/*|bootstrap/cache/*) exit 0 ;; esac

cd "$raiz" || exit 0
if ! saida="$(docker compose exec -T app php vendor/bin/pint "$rel" 2>&1)"; then
    echo "Pint falhou em $rel (container 'app' no ar?): $saida" >&2
fi
exit 0
