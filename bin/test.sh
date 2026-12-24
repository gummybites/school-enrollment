#!/usr/bin/env bash
ROOT=$(cd "$(dirname "$0")/.." && pwd)
cd "$ROOT"
exec bin/php vendor/bin/phpunit --no-coverage "$@"
