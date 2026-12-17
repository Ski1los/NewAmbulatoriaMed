#!/usr/bin/env bash
# Бэкап WordPress на Jino: база + wp-content (без кэшей).
# Установка: crontab -e → 15 3 * * * /bin/bash ~/iaglobus.ru/stand-backups/backup.sh
set -euo pipefail

SITE_DIR="${SITE_DIR:-$HOME/iaglobus.ru/stand}"
BACKUP_DIR="${BACKUP_DIR:-$HOME/iaglobus.ru/stand-backups}"
KEEP_DAYS="${KEEP_DAYS:-14}"
STAMP="$(date +%Y%m%d-%H%M)"

mkdir -p "$BACKUP_DIR"

# --- 1. База ---------------------------------------------------------------
DB_NAME="$(php -r "include '$SITE_DIR/wp-config.php'; echo DB_NAME;")"
DB_USER="$(php -r "include '$SITE_DIR/wp-config.php'; echo DB_USER;")"
DB_PASS="$(php -r "include '$SITE_DIR/wp-config.php'; echo DB_PASSWORD;")"
DB_HOST="$(php -r "include '$SITE_DIR/wp-config.php'; echo DB_HOST;")"

mysqldump \
	--host="$DB_HOST" --user="$DB_USER" --password="$DB_PASS" \
	--single-transaction --quick --default-character-set=utf8mb4 \
	"$DB_NAME" | gzip -9 > "$BACKUP_DIR/db-$STAMP.sql.gz"

# --- 2. Файлы --------------------------------------------------------------
tar -czf "$BACKUP_DIR/files-$STAMP.tar.gz" \
	-C "$SITE_DIR" \
	--exclude='wp-content/cache' \
	--exclude='wp-content/upgrade' \
	--exclude='wp-content/ai1wm-backups' \
	wp-content/themes/ambulatoria-med \
	wp-content/mu-plugins \
	wp-content/uploads \
	wp-content/plugins \
	wp-config.php 2>/dev/null || true

# --- 3. Ротация ------------------------------------------------------------
find "$BACKUP_DIR" -name '*.gz' -mtime +"$KEEP_DAYS" -delete

echo "[$(date -Is)] бэкап готов: $BACKUP_DIR/db-$STAMP.sql.gz, files-$STAMP.tar.gz"
