#!/usr/bin/env bash
# Runs on the server, piped by deploy/deploy.sh: backup → switch TAG → up --wait → rollback on failure.
set -euo pipefail
unset COMPOSE_FILE   # a global COMPOSE_FILE on the host would override compose.yaml

DIR="$1"
TAG="$2"
cd "$DIR"

PREV="$(sed -n 's/^TAG=//p' .env 2>/dev/null || true)"

./backup.sh
echo "TAG=$TAG" > .env

if docker compose up -d --wait --wait-timeout 120; then
    echo "LIVE: syllables:$TAG (prev: ${PREV:-none})"
    # keep the 3 newest release images
    docker image ls syllables --format '{{.Tag}}' | grep -E '^[0-9]{12}$' | sort -r | tail -n +4 \
        | xargs -r -I{} docker rmi "syllables:{}" >/dev/null || true
    exit 0
fi

echo "FAILED: syllables:$TAG"
docker compose logs --tail=80 app || true

if [[ -n "$PREV" ]]; then
    echo "TAG=$PREV" > .env
    docker compose up -d --wait --wait-timeout 120 && echo "ROLLED BACK to syllables:$PREV"
    echo "If a migration already ran, restore the DB from the latest file in /opt/backups/syllables"
fi
exit 1
