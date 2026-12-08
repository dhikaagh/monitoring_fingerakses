#!/bin/sh
set -e

# APP_KEY kosong (misal .env baru di-copy) -> generate otomatis.
if [ -z "$APP_KEY" ]; then
    if ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
        php artisan key:generate --force
    fi
fi

# Tunggu MySQL siap, lalu jalankan migrasi (retry beberapa kali).
attempt=1
max_attempts=10

until php artisan migrate --force --no-interaction; do
    if [ "$attempt" -ge "$max_attempts" ]; then
        echo "Migrasi gagal setelah $max_attempts percobaan." >&2
        exit 1
    fi

    echo "Database belum siap (percobaan $attempt/$max_attempts), ulangi dalam 5 detik..." >&2
    attempt=$((attempt + 1))
    sleep 5
done

exec "$@"
