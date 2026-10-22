#!/usr/bin/env bash
# Production DB рүү SSH түнэл (нууц үгээр). .env-ийн TUNNELER_* утгуудыг уншина.
#   TUNNELER_SSH_USER / TUNNELER_SSH_HOST / TUNNELER_SSH_PORT — SSH сервер
#   TUNNELER_LOCAL_PORT → TUNNELER_BIND_HOST:TUNNELER_BIND_PORT — локал порт → серверийн MySQL
#   TUNNELER_SSH_PASSWORD — байвал sshpass-аар автоматаар оруулна, хоосон бол ssh нууц үг асууна
# Ашиглах: bin/tunnel.sh          (foreground, Ctrl+C-ээр унтраана)
#          bin/tunnel.sh --check  (аль хэдийн асаалттай эсэхийг шалгана)
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
ENV_FILE="$ROOT/.env"
[ -f "$ENV_FILE" ] || { echo ".env олдсонгүй: $ENV_FILE" >&2; exit 1; }

# .env-ээс зөвхөн TUNNELER_ мөрүүдийг уншина (бусад утгыг shell-д оруулахгүй)
while IFS='=' read -r key value; do
    key="${key%%[[:space:]]*}"
    case "$key" in TUNNELER_*) ;; *) continue ;; esac
    value="${value%\"}"; value="${value#\"}"; value="${value%\'}"; value="${value#\'}"
    export "$key=$value"
done < <(grep -E '^[[:space:]]*TUNNELER_' "$ENV_FILE" || true)

SSH_USER="${TUNNELER_SSH_USER:?TUNNELER_SSH_USER .env-д байхгүй}"
SSH_HOST="${TUNNELER_SSH_HOST:?TUNNELER_SSH_HOST .env-д байхгүй}"
SSH_PORT="${TUNNELER_SSH_PORT:-22}"
LOCAL_PORT="${TUNNELER_LOCAL_PORT:-3307}"
BIND_HOST="${TUNNELER_BIND_HOST:-127.0.0.1}"
BIND_PORT="${TUNNELER_BIND_PORT:-3306}"
PASSWORD="${TUNNELER_SSH_PASSWORD:-}"

if lsof -nP -iTCP:"$LOCAL_PORT" -sTCP:LISTEN >/dev/null 2>&1; then
    echo "Түнэл аль хэдийн асаалттай: localhost:$LOCAL_PORT → $SSH_HOST:$BIND_PORT"
    [ "${1:-}" = "--check" ] && exit 0
    exit 0
fi
[ "${1:-}" = "--check" ] && { echo "Түнэл асаагүй (порт $LOCAL_PORT сул)"; exit 1; }

SSH_OPTS=(
    -N
    -o ServerAliveInterval=30
    -o ServerAliveCountMax=3
    -o ExitOnForwardFailure=yes
    -o StrictHostKeyChecking=accept-new
    -o PreferredAuthentications=password,keyboard-interactive
    -o PubkeyAuthentication=no
    -p "$SSH_PORT"
    -L "$LOCAL_PORT:$BIND_HOST:$BIND_PORT"
    "$SSH_USER@$SSH_HOST"
)

echo "Түнэл: localhost:$LOCAL_PORT → $SSH_USER@$SSH_HOST → $BIND_HOST:$BIND_PORT"
if [ -n "$PASSWORD" ]; then
    command -v sshpass >/dev/null 2>&1 || { echo "sshpass суугаагүй: brew install sshpass" >&2; exit 1; }
    # Нууц үгийг command line-д биш орчны хувьсагчаар дамжуулна (ps-д харагдахгүй)
    SSHPASS="$PASSWORD" exec sshpass -e ssh "${SSH_OPTS[@]}"
else
    echo "TUNNELER_SSH_PASSWORD хоосон — ssh нууц үг асууна."
    exec ssh "${SSH_OPTS[@]}"
fi
