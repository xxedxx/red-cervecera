#!/bin/bash
set -euo pipefail
repo="$1"
target="$2"
private="$(dirname "$target")/.red-insumos"
public="$target/tienda/insumos"

# Configure the database and code outside the web root before enabling the frontend files.
php_bin=""
for candidate in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php /opt/cpanel/ea-php81/root/usr/bin/php /usr/local/bin/php; do
  if [ -x "$candidate" ] && "$candidate" -r 'exit(PHP_VERSION_ID >= 80100 && extension_loaded("pdo_sqlite") ? 0 : 1);'; then
    php_bin="$candidate"
    break
  fi
done
if [ -z "$php_bin" ]; then
  printf 'Insumos: PHP 8.1+ with PDO SQLite not found. Keeping the existing catalog entry.\n' >&2
  exit 0
fi
install -d -m 700 "$private" "$private/tools"
install -m 600 "$repo/shop/storage.php" "$repo/shop/catalog.json" "$private/"
install -m 600 "$repo/shop/tools/setup.php" "$private/tools/"
"$php_bin" "$private/tools/setup.php"
install -d -m 755 "$public"
for file in _bootstrap.php index.php admin.php checkout.php shop.css shop.js .htaccess; do
  install -m 644 "$repo/site/tienda/insumos/$file" "$public/$file.next"
  mv "$public/$file.next" "$public/$file"
done
