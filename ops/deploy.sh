#!/bin/bash
set -euo pipefail
export PATH=/usr/local/cpanel/3rdparty/lib/path-bin:/usr/local/bin:/usr/bin:/bin
repo="$(cd "$(dirname "$0")/.." && pwd)"
target=/home/redcervecera/public_html
test -f "$target/index.php"
test -f "$repo/site/index.html"
# Keep the legacy application's directories, PHP entry point and rewrite rules.
cp -a "$repo/site/assets" "$target/"
install -m 644 "$repo/site/favicon.ico" "$target/favicon.ico.next"
mv "$target/favicon.ico.next" "$target/favicon.ico"
cp "$repo/site/styles.css" "$repo/site/layout.css" "$repo/site/brewery.css" "$repo/site/app.js" "$target/"
cp "$repo/site/robots.txt" "$target/robots.txt"
mkdir -p "$target/tienda"
cp "$repo/site/tienda/index.php" "$repo/site/tienda/.htaccess" "$target/tienda/"
install -d "$target/tienda/insumos"
install -m 644 "$repo/site/tienda/insumos/index.html" "$target/tienda/insumos/index.html"
bash "$repo/ops/deploy-insumos.sh" "$repo" "$target"
for folder in css fonts images js libraries libs storage svgs; do
  if [ -d "$target/$folder" ] && [ ! -e "$target/tienda/$folder" ]; then
    ln -s "../$folder" "$target/tienda/$folder"
  fi
done
if ! grep -q '^# Red Cervecera landing' "$target/.htaccess"; then
  { printf '# Red Cervecera landing\nDirectoryIndex index.html index.php\n'; cat "$target/.htaccess"; } > "$target/.htaccess.landing-new"
  mv "$target/.htaccess.landing-new" "$target/.htaccess"
fi
install -d "$target/demo2"
install -m 644 "$repo/site/demo2/"*.{woff2,jpeg,webp,css,js} "$target/demo2/"
install -m 644 "$repo/site/demo2/index.html" "$target/demo2/index.html.next"
mv "$target/demo2/index.html.next" "$target/demo2/index.html"
# Publish the entry point last so assets are ready before switching the home page.
cp "$repo/site/index.html" "$target/index.html.next"
mv "$target/index.html.next" "$target/index.html"
git -C "$repo" rev-parse HEAD > "$repo/.deployed-commit"
printf 'Published commit %s\n' "$(cat "$repo/.deployed-commit")"
