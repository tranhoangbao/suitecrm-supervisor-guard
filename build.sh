#!/usr/bin/env bash
# Build the Supervisor Guard Module Loader zip.
set -euo pipefail
cd "$(dirname "$0")"

VERSION=$(php -r 'include "manifest.php"; echo $manifest["version"];')
OUT="dist/SupervisorGuard_${VERSION}.zip"

for f in $(find manifest.php scripts files -name '*.php'); do
    php -l "$f" > /dev/null
done

mkdir -p dist
rm -f "$OUT"
zip -qr "$OUT" manifest.php scripts files README.md README.vi.md CHANGELOG.md LICENSE
echo "Built $OUT"
