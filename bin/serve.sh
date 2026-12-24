#!/usr/bin/env bash
# Development server on http://localhost:8080 (PORT to change) with several workers, so that
# concurrent requests really do run concurrently.
ROOT=$(cd "$(dirname "$0")/.." && pwd)
cd "$ROOT"
export PHP_CLI_SERVER_WORKERS=${PHP_CLI_SERVER_WORKERS:-4}
exec bin/php -S "localhost:${PORT:-8080}" -t public vendor/codeigniter4/framework/system/rewrite.php
