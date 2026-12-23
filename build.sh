#!/usr/bin/env bash
# Sestaví instalační balíček dist/pkg_zkusebny.zip (komponenta + webservices plugin).
#
#   ./build.sh           jen sestaví balíček
#   ./build.sh release   navíc přepíše updates.xml (verze z package/pkg_zkusebny.xml,
#                        odkaz na GitHub release v<verze> a SHA-256 balíčku)
set -euo pipefail
cd "$(dirname "$0")"

REPO="Arpad70/com_zkusebny"

# Balíček je reprodukovatelný: ze stejného commitu vznikne vždy zip se stejným
# SHA-256. Soubory se kopírují do dočasné složky, dostanou čas posledního commitu
# a jednotná práva a do zipu jdou seřazené, bez adresářů a bez UID/GID (-X -D).
export TZ=UTC LC_ALL=C
STAMP=$(git log -1 --format=%ct 2>/dev/null || echo 0)

# zipdir <složka> <cílový zip>: zabalí obsah složky deterministicky
zipdir() {
    local src="$1" out
    out="$(realpath "$2")"
    find "$src" -type d -exec chmod 755 {} +
    find "$src" -type f -exec chmod 644 {} +
    find "$src" -exec touch -h -d "@${STAMP}" {} +
    (cd "$src" && find . -type f | sed 's#^\./##' | sort | zip -qX -D "$out" -@)
}

rm -rf dist && mkdir -p dist/tmp/com dist/tmp/plg dist/tmp/pkg

cp -r zkusebny.xml LICENSE administrator site api language media dist/tmp/com/
cp -r plugins/webservices/zkusebny/. dist/tmp/plg/
cp package/pkg_zkusebny.xml package/script.php dist/tmp/pkg/

zipdir dist/tmp/com dist/tmp/pkg/com_zkusebny.zip
zipdir dist/tmp/plg dist/tmp/pkg/plg_webservices_zkusebny.zip
zipdir dist/tmp/pkg dist/pkg_zkusebny.zip
rm -rf dist/tmp

echo "Hotovo: dist/pkg_zkusebny.zip"

if [[ "${1:-}" == "release" ]]; then
    VERSION=$(sed -n 's#.*<version>\(.*\)</version>.*#\1#p' package/pkg_zkusebny.xml | head -1)
    SHA256=$(sha256sum dist/pkg_zkusebny.zip | cut -d' ' -f1)

    cat > updates.xml <<XML
<?xml version="1.0" encoding="utf-8"?>
<!-- Aktualizační server Joomly. Generuje: ./build.sh release -->
<updates>
    <update>
        <name>Zkušebny</name>
        <description>Zkušebny – rezervace, ovládání osvětlení a REST API</description>
        <element>pkg_zkusebny</element>
        <type>package</type>
        <client>site</client>
        <version>${VERSION}</version>
        <infourl title="Zkušebny ${VERSION}">https://github.com/${REPO}/releases/tag/v${VERSION}</infourl>
        <downloads>
            <downloadurl type="full" format="zip">https://github.com/${REPO}/releases/download/v${VERSION}/pkg_zkusebny.zip</downloadurl>
        </downloads>
        <sha256>${SHA256}</sha256>
        <maintainer>Arpád Horák</maintainer>
        <maintainerurl>https://arpad-horak.cz</maintainerurl>
        <targetplatform name="joomla" version="6\.[0-9]+"/>
        <php_minimum>8.3</php_minimum>
    </update>
</updates>
XML
    echo "updates.xml: verze ${VERSION}, sha256 ${SHA256}"
    echo "Dál: commit updates.xml, merge do main a GitHub release v${VERSION} s přiloženým dist/pkg_zkusebny.zip."
fi
