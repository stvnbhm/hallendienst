#!/usr/bin/env bash
# Per-boot startup for the Hallendienst Cloud Agent environment.
# Starts the Docker daemon and brings the Compose stack up, then waits until
# the web app answers before returning.
set -euo pipefail

cd "$(dirname "$0")/.."
# shellcheck source=.cursor/lib.sh
source .cursor/lib.sh

ensure_env
ensure_dockerd

echo "[start] Bringing up the Compose stack..."
sudo docker compose up -d --build

echo "[start] Waiting for the web app on http://localhost:8080 ..."
for _ in $(seq 1 60); do
  if curl -sf -o /dev/null http://localhost:8080/login.php; then
    echo "[start] Web app is up."
    exit 0
  fi
  sleep 2
done

echo "[start] Web app did not become ready in time; recent logs:" >&2
sudo docker compose logs --tail 50 >&2 || true
exit 1
