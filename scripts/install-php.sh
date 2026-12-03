#!/usr/bin/env bash
# Unduh PHP statis dan Composer yang sudah dipin. Tidak ada kompilasi.
set -euo pipefail

PHP_VERSION="8.5.8"
PHP_BUNDLE="bulk"
PHP_SHA256="bfaa12e0f6f5788259bc20d0d3f08e1e851bce7f05d43e38fb77041e12a32663"

COMPOSER_VERSION="2.11.3"
COMPOSER_SHA256="04f8b003da4e3a2459056591fbfebd02b4dc3e5adeb158616b90cf55a65113ec"

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DEST="$ROOT/.php"
BIN="$DEST/bin/php"
COMPOSER_BIN="$DEST/bin/composer"
COMPOSER_PHAR="$DEST/composer.phar"

PHP_URL="https://dl.static-php.dev/static-php-cli/${PHP_BUNDLE}/php-${PHP_VERSION}-cli-linux-x86_64.tar.gz"
COMPOSER_URL="https://getcomposer.org/download/${COMPOSER_VERSION}/composer.phar"

command -v curl >/dev/null 2>&1 || {
    echo "curl tidak ditemukan; pasang curl lalu ulangi." >&2
    exit 1
}

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

if [ -x "$BIN" ] && "$BIN" -v 2>/dev/null | head -n 1 | grep -q "PHP ${PHP_VERSION} "; then
    echo "PHP ${PHP_VERSION} sudah terpasang."
else
    echo "Mengunduh PHP ${PHP_VERSION} (${PHP_BUNDLE}) dari dl.static-php.dev ..."
    curl -fsSL -o "$TMP/php.tar.gz" "$PHP_URL"

    echo "${PHP_SHA256}  ${TMP}/php.tar.gz" | sha256sum -c - >/dev/null || {
        echo "Checksum PHP tidak cocok. Unduhan dibatalkan." >&2
        exit 1
    }

    mkdir -p "$DEST/bin"
    tar -xzf "$TMP/php.tar.gz" -C "$DEST"

    if [ -f "$DEST/php" ]; then
        chmod +x "$DEST/php"
        ln -sfn ../php "$BIN"
    elif [ -f "$BIN" ]; then
        chmod +x "$BIN"
    else
        echo "Layout arsip tidak dikenal: tidak ada binary php." >&2
        exit 1
    fi

    echo "Terpasang: $("$BIN" -v | head -n 1)"
fi

if [ -f "$COMPOSER_PHAR" ] && "$BIN" "$COMPOSER_PHAR" --version 2>/dev/null | grep -q "Composer version ${COMPOSER_VERSION} "; then
    echo "Composer ${COMPOSER_VERSION} sudah terpasang."
else
    echo "Mengunduh Composer ${COMPOSER_VERSION} dari getcomposer.org ..."
    curl -fsSL -o "$TMP/composer.phar" "$COMPOSER_URL"

    echo "${COMPOSER_SHA256}  ${TMP}/composer.phar" | sha256sum -c - >/dev/null || {
        echo "Checksum Composer tidak cocok. Unduhan dibatalkan." >&2
        exit 1
    }

    mv "$TMP/composer.phar" "$COMPOSER_PHAR"
fi

# Shim supaya `composer` memakai PHP dari .php/bin, bukan PHP milik paket lain.
cat > "$COMPOSER_BIN" <<'SHIM'
#!/usr/bin/env bash
DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
exec "$DIR/php" "$DIR/../composer.phar" "$@"
SHIM
chmod +x "$COMPOSER_BIN"

echo "Composer: $("$COMPOSER_BIN" --version 2>/dev/null | head -n 1)"
