#!/usr/bin/env bash
# Đóng gói Supervisor Guard thành file zip cài qua Module Loader.
set -euo pipefail
cd "$(dirname "$0")"

VERSION=$(php -r 'include "manifest.php"; echo $manifest["version"];')
OUT="dist/SupervisorGuard_${VERSION}.zip"

for f in $(find manifest.php scripts files -name '*.php'); do
    php -l "$f" > /dev/null
done

mkdir -p dist
rm -f "$OUT"
zip -qr "$OUT" manifest.php scripts files README.md CHANGELOG.md
echo "Đã tạo $OUT"
