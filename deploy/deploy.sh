#!/usr/bin/env bash
# Быстрая выкладка темы и mu-plugins на сервер по SSH/rsync.
# Использование:
#   SSH_HOST=user@host SSH_PATH=~/iaglobus.ru/stand/wp-content ./deploy/deploy.sh
set -euo pipefail

SSH_HOST="${SSH_HOST:?Укажите SSH_HOST=логин@хост}"
SSH_PATH="${SSH_PATH:?Укажите SSH_PATH=~/iaglobus.ru/stand/wp-content}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"

echo "▸ Выкладываю тему…"
rsync -avz --delete \
	--exclude 'screenshot.png' \
	"$ROOT/wordpress/wp-content/themes/ambulatoria-med/" \
	"$SSH_HOST:$SSH_PATH/themes/ambulatoria-med/"

echo "▸ Выкладываю mu-plugins…"
rsync -avz \
	"$ROOT/wordpress/wp-content/mu-plugins/" \
	"$SSH_HOST:$SSH_PATH/mu-plugins/"

echo "▸ Сбрасываю кэш (если есть WP-CLI)…"
ssh "$SSH_HOST" "cd '$SSH_PATH/..' && wp cache flush 2>/dev/null || true"

echo "✅ Готово. Проверьте сайт в приватном окне."
