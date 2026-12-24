#!/usr/bin/env bash
# Private MySQL server for this project only (127.0.0.1:3307, own data directory).
# It never reads the machine's my.cnf and never touches other databases.
#   bin/db.sh start | stop | status
# Overrides: MYSQL_BASE, SCHOOL_DB_DIR, SCHOOL_DB_PORT
set -euo pipefail
ROOT=$(cd "$(dirname "$0")/.." && pwd)
MYSQL_BASE=${MYSQL_BASE:-/usr/local/mysql}
DB_DIR=${SCHOOL_DB_DIR:-$ROOT/.tools/mysql}
PORT=${SCHOOL_DB_PORT:-3307}
SOCK="$DB_DIR/mysql.sock"
PIDFILE="$DB_DIR/mysqld.pid"

running() { [ -f "$PIDFILE" ] && kill -0 "$(cat "$PIDFILE")" 2>/dev/null; }

case "${1:-}" in
  start)
    if running; then echo "MySQL already running (port $PORT)"; exit 0; fi
    if (exec 3<>"/dev/tcp/127.0.0.1/$PORT") 2>/dev/null; then
      echo "Port $PORT is in use by another program. Set SCHOOL_DB_PORT." >&2; exit 1
    fi
    mkdir -p "$DB_DIR"
    if [ ! -d "$DB_DIR/data" ]; then
      "$MYSQL_BASE/bin/mysqld" --no-defaults --initialize-insecure \
        --basedir="$MYSQL_BASE" --datadir="$DB_DIR/data" --log-error="$DB_DIR/init.log"
    fi
    nohup "$MYSQL_BASE/bin/mysqld" --no-defaults --basedir="$MYSQL_BASE" --datadir="$DB_DIR/data" \
      --bind-address=127.0.0.1 --port="$PORT" --socket="$SOCK" --pid-file="$PIDFILE" \
      --mysqlx=0 --log-error="$DB_DIR/mysqld.log" >/dev/null 2>&1 &
    for _ in $(seq 1 60); do
      if [ -S "$SOCK" ] && running; then echo "MySQL started on 127.0.0.1:$PORT"; exit 0; fi
      sleep 0.5
    done
    echo "MySQL did not start; see $DB_DIR/mysqld.log" >&2; exit 1
    ;;
  stop)
    if ! running; then echo "MySQL is not running"; exit 0; fi
    PID=$(cat "$PIDFILE"); kill "$PID"
    for _ in $(seq 1 60); do kill -0 "$PID" 2>/dev/null || { echo "MySQL stopped"; exit 0; }; sleep 0.5; done
    echo "MySQL is still shutting down" >&2; exit 1
    ;;
  status)
    if running; then echo "running on 127.0.0.1:$PORT"; else echo "stopped"; fi
    ;;
  *) echo "usage: bin/db.sh start|stop|status" >&2; exit 2 ;;
esac
