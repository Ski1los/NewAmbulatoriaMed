#!/usr/bin/env bash
# Собирает один архив для скачивания и загрузки на хостинг:
#   release/ambulatoria-stand-package.zip
# Внутри: wp-content.zip (тема + mu-plugins), wp-config.php, htaccess-noindex.txt,
#         ПРОЧТИ-МЕНЯ.txt, ХОСТИНГ-ШАГ-ЗА-ШАГОМ.md
#
#   npm run package          # перед этим: SITE_URL=https://stand.iaglobus.ru npm run export
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIST="$ROOT/dist"
OUT_DIR="$ROOT/release"
OUT="$OUT_DIR/ambulatoria-stand-package.zip"

required=(wp-content.zip wp-config.php htaccess-noindex.txt "ПРОЧТИ-МЕНЯ.txt" "ХОСТИНГ-ШАГ-ЗА-ШАГОМ.md")
for f in "${required[@]}"; do
	if [[ ! -f "$DIST/$f" ]]; then
		echo "✗ нет dist/$f — сначала запустите: SITE_URL=https://stand.iaglobus.ru npm run export" >&2
		exit 1
	fi
done

mkdir -p "$OUT_DIR"
rm -f "$OUT"
( cd "$DIST" && zip -9 -n .zip "$OUT" "${required[@]}" >/dev/null )

mkdir -p "$OUT_DIR/site"
cp "$OUT" "$OUT_DIR/site/"
for f in "${required[@]}"; do cp "$DIST/$f" "$OUT_DIR/site/"; done

echo "▸ release/ambulatoria-stand-package.zip — $(du -h "$OUT" | cut -f1)"
echo "▸ release/site/ — те же файлы по отдельности"
unzip -l "$OUT" | sed -n '4,12p'
