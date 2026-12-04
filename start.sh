#!/usr/bin/env sh
set -e
php artisan app:bootstrap
export PHP_CLI_SERVER_WORKERS=${PHP_CLI_SERVER_WORKERS:-4}
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
