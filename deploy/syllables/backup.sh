#!/usr/bin/env bash
# Online SQLite backup from the running container → /opt/backups/syllables (gzip, keeps $KEEP).
# Cron (daily 03:17):  17 3 * * * /opt/apps/syllables/backup.sh >/dev/null
set -euo pipefail

DEST="${BACKUP_DIR:-/opt/backups/syllables}"
KEEP="${KEEP:-14}"
STAMP="$(date +%Y%m%d-%H%M%S)"

if [[ "$(docker inspect -f '{{.State.Running}}' syllables 2>/dev/null)" != "true" ]]; then
    echo "backup: container syllables is not running, skipped"
    exit 0
fi

mkdir -p "$DEST"

docker exec syllables php -r '
    $src = new SQLite3(getenv("DB_DATABASE"), SQLITE3_OPEN_READONLY);
    $dst = new SQLite3("/tmp/backup.sqlite");
    exit($src->backup($dst) ? 0 : 1);'
docker cp syllables:/tmp/backup.sqlite "$DEST/database-$STAMP.sqlite"
docker exec syllables rm -f /tmp/backup.sqlite
gzip "$DEST/database-$STAMP.sqlite"

ls -1t "$DEST"/database-*.sqlite.gz | tail -n +$((KEEP + 1)) | xargs -r rm --
echo "backup: $DEST/database-$STAMP.sqlite.gz"
