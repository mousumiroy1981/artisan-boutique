#!/bin/bash
# Start the shop on this Mac for testing, using the artisan_dev TEST database.
# Double-click this file in Finder (or run ./start-local.command in Terminal).
# Close the Terminal window, or press Ctrl+C, to stop it.

PORT=8081
cd "$(dirname "$0")" || exit 1

if [ ! -f .env ]; then
    echo "No .env file found in $(pwd). It holds the database settings; see the README."
    read -r -p "Press Return to close." _
    exit 1
fi

set -a
. ./.env
set +a

# Safety: never let the local copy write to the live shop's database
if [ -z "$DEV_DB_NAME" ] || [ "$DEV_DB_NAME" = "$DB_NAME" ]; then
    echo "DEV_DB_NAME in .env must name the test database (artisan_dev), not the live one. Not starting."
    read -r -p "Press Return to close." _
    exit 1
fi
export DB_NAME="$DEV_DB_NAME"
export DB_SSL_CA="${DB_SSL_CA:-/etc/ssl/cert.pem}"

PHP=$(command -v php || echo /opt/homebrew/bin/php)
if [ ! -x "$PHP" ]; then
    echo "PHP is not installed. Install it with:  brew install php"
    read -r -p "Press Return to close." _
    exit 1
fi

if lsof -nP -iTCP:$PORT -sTCP:LISTEN >/dev/null 2>&1; then
    echo "Port $PORT is already in use; the local shop may already be running."
    open "http://localhost:$PORT"
    read -r -p "Press Return to close." _
    exit 0
fi

echo "Artisan & Co. (local test copy) - database: $DB_NAME"
echo "Opening http://localhost:$PORT ... (Ctrl+C or close this window to stop)"
[ -z "$NO_OPEN" ] && (sleep 1; open "http://localhost:$PORT") &
# Hide PHP 8.5+ deprecation notices (not relevant on Render's PHP 8.2)
# Serve only public/, like the live site
exec "$PHP" -S "127.0.0.1:$PORT" -t public -d display_errors=1 -d error_reporting=24575
