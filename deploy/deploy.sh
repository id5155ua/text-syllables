#!/usr/bin/env bash
# Local machine → server: test → build (linux/amd64) → ship over ssh → release (backup, up --wait, rollback).
# Usage: deploy/deploy.sh [--skip-tests]
# Config: deploy/deploy.env (git-ignored, see deploy/deploy.env.example) or environment variables.
set -euo pipefail

cd "$(dirname "$0")/.."

if [[ -f deploy/deploy.env ]]; then
    # shellcheck source=/dev/null
    source deploy/deploy.env
fi

HOST="${DEPLOY_HOST:?set DEPLOY_HOST (ssh host) in deploy/deploy.env}"
DIR="${DEPLOY_DIR:-/opt/apps/syllables}"
TAG="$(date +%Y%m%d%H%M)"

# stale compiled views (e.g. from an old project path) break tests
find storage/framework/views -mindepth 1 ! -name .gitignore -delete

[[ "${1:-}" == "--skip-tests" ]] || composer test

docker buildx build --platform linux/amd64 -t "syllables:$TAG" --load .
docker save "syllables:$TAG" | gzip | ssh "$HOST" 'gunzip | docker load'
ssh "$HOST" "bash -s -- '$DIR' '$TAG'" < deploy/syllables/release.sh
