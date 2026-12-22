#!/usr/bin/env bash
# Sestaví instalační balíček dist/pkg_zkusebny.zip (komponenta + webservices plugin).
set -euo pipefail
cd "$(dirname "$0")"

rm -rf dist && mkdir -p dist/tmp

zip -qr dist/tmp/com_zkusebny.zip zkusebny.xml LICENSE administrator site api language media
(cd plugins/webservices/zkusebny && zip -qr ../../../dist/tmp/plg_webservices_zkusebny.zip .)
cp package/pkg_zkusebny.xml package/script.php dist/tmp/
(cd dist/tmp && zip -qr ../pkg_zkusebny.zip .)
rm -rf dist/tmp

echo "Hotovo: dist/pkg_zkusebny.zip"
