#!/usr/bin/env bash
# Production руу код байршуулах — rsync зөвхөн өөрчлөгдсөн файлуудыг илгээнэ (агуулгаар нь харьцуулна).
# Хуулахгүй файлууд: .deployignore. SSH холболт: .env-ийн TUNNELER_SSH_* (tunnel.sh-тэй ижил).
# Ашиглах:
#   bin/deploy.sh                 — dry-run: юу хуулагдахыг харуулна, юу ч илгээхгүй
#   bin/deploy.sh --go            — бодитоор хуулна
#   bin/deploy.sh --go --vendor   — vendor/ болон bootstrap/cache/-г хамт (composer өөрчлөгдсөн үед)
# Анхаар: локал дээр устгасан файлыг серверээс устгахгүй (--delete ашиглаагүй).
# Frontend өөрчлөгдсөн бол эхлээд: npm run production
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
ENV_FILE="$ROOT/.env"
[ -f "$ENV_FILE" ] || { echo ".env олдсонгүй: $ENV_FILE" >&2; exit 1; }

while IFS='=' read -r key value; do
    key="${key%%[[:space:]]*}"
    case "$key" in TUNNELER_*|DEPLOY_*) ;; *) continue ;; esac
    value="${value%\"}"; value="${value#\"}"; value="${value%\'}"; value="${value#\'}"
    export "$key=$value"
done < <(grep -E '^[[:space:]]*(TUNNELER_|DEPLOY_)' "$ENV_FILE" || true)

SSH_USER="${TUNNELER_SSH_USER:?TUNNELER_SSH_USER .env-д байхгүй}"
SSH_HOST="${TUNNELER_SSH_HOST:?TUNNELER_SSH_HOST .env-д байхгүй}"
SSH_PORT="${TUNNELER_SSH_PORT:-22}"
PASSWORD="${TUNNELER_SSH_PASSWORD:-}"
REMOTE_PATH="${DEPLOY_REMOTE_PATH:-/home/bits/web/car-health.mn/public_html}"

GO=0
VENDOR=0
for arg in "$@"; do
    case "$arg" in
        --go) GO=1 ;;
        --vendor) VENDOR=1 ;;
        *) echo "Үл мэдэгдэх флаг: $arg" >&2; exit 1 ;;
    esac
done

RSYNC_OPTS=(-rltz --checksum --itemize-changes --exclude-from="$ROOT/.deployignore")
if [ "$VENDOR" -eq 0 ]; then
    RSYNC_OPTS+=(--exclude=/vendor/ --exclude='/bootstrap/cache/*.php')
fi
[ "$GO" -eq 1 ] || RSYNC_OPTS+=(--dry-run)

SSH_CMD="ssh -p $SSH_PORT -o StrictHostKeyChecking=accept-new"
[ -n "$PASSWORD" ] && SSH_CMD="$SSH_CMD -o PreferredAuthentications=password,keyboard-interactive -o PubkeyAuthentication=no"

if [ "$GO" -eq 1 ]; then
    echo "Хуулж байна: $ROOT/ → $SSH_USER@$SSH_HOST:$REMOTE_PATH/"
else
    echo "DRY-RUN (юу ч илгээхгүй) — бодитоор хуулах бол: bin/deploy.sh --go"
fi

if [ -n "$PASSWORD" ]; then
    SSHPASS="$PASSWORD" sshpass -e rsync "${RSYNC_OPTS[@]}" -e "$SSH_CMD" "$ROOT/" "$SSH_USER@$SSH_HOST:$REMOTE_PATH/"
else
    rsync "${RSYNC_OPTS[@]}" -e "$SSH_CMD" "$ROOT/" "$SSH_USER@$SSH_HOST:$REMOTE_PATH/"
fi
