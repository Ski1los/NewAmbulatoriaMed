#!/usr/bin/env bash
# Скачать медиатеку старого сайта ambulatoriamed.ru в wp-content/uploads.
# Используется, если при импорте XML не подтянулись картинки.
#
#   ./deploy/migrate-media.sh /путь/к/uploads
set -euo pipefail

TARGET="${1:?Укажите каталог uploads, например ./wordpress/wp-content/uploads}"
BASE="https://ambulatoriamed.ru"
LIST="$(dirname "$0")/media-urls.txt"

mkdir -p "$TARGET"

if [ ! -f "$LIST" ]; then
	echo "Нет списка URL: $LIST"
	echo "Получите его на старом сайте: find sites/default/files -type f > media-urls.txt"
	exit 1
fi

while read -r path; do
	[ -z "$path" ] && continue
	rel="${path#sites/default/files/}"
	dest="$TARGET/$(dirname "$rel")"
	mkdir -p "$dest"
	if [ ! -f "$TARGET/$rel" ]; then
		curl -sSL --fail --retry 2 --max-time 60 "$BASE/$path" -o "$TARGET/$rel" || echo "✗ $path"
	fi
done < "$LIST"

echo "Готово. Файлов в uploads: $(find "$TARGET" -type f | wc -l)"
