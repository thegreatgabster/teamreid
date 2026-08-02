#!/usr/bin/env bash
# Build data/teamreid.sqlite from db/schema.sql + db/seed.sql.
# Refuses to clobber an existing database unless you pass --force.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DB="$ROOT/data/teamreid.sqlite"

if [[ -e "$DB" && "${1:-}" != "--force" ]]; then
  echo "Database already exists: $DB"
  echo "Re-run with --force to wipe and rebuild it."
  exit 1
fi

rm -f "$DB" "$DB-wal" "$DB-shm"

sqlite3 "$DB" < "$ROOT/db/schema.sql"
sqlite3 "$DB" < "$ROOT/db/seed.sql"

# Apache runs as _www and needs to write both the file and the directory
# (SQLite creates -wal and -shm sidecars next to it).
chmod 664 "$DB"

echo "Built $DB"
sqlite3 "$DB" "SELECT COUNT(*) || ' characters, ' || (SELECT COUNT(*) FROM quotes) || ' quotes' FROM characters;"
