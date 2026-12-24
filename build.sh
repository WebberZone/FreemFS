#!/bin/sh
set -eu
cd "$(dirname "$0")"
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
php -r '
$manifest = json_decode(file_get_contents("module.json"), true);
if (($manifest["requiredAppVersion"] ?? "") !== "1.8.256") {
    fwrite(STDERR, "This update channel must remain compatible with FreeScout 1.8.256. Use a separate channel for a new minimum.\n");
    exit(1);
}
'
php Tests/run.php
mkdir "$work/FreemiusLite"
cp -R Tests Client.php Controller.php Providers Resources module.json LICENSE README.md CHANGELOG.md "$work/FreemiusLite/"
find "$work/FreemiusLite" -name '*.php' -print > "$work/files"
while IFS= read -r file; do
    php -l "$file"
done < "$work/files"
mkdir -p dist
(
    cd "$work"
    zip -qr FreemiusLite.zip FreemiusLite -x '*/.DS_Store'
)
unzip -tq "$work/FreemiusLite.zip"
mv "$work/FreemiusLite.zip" dist/
cp module.json dist/
