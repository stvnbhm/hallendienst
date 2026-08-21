#!/usr/bin/env bash
# Idempotent dependency setup for the Hallendienst Cloud Agent environment.
# Installs the Docker engine + Compose, configures the daemon for the nested
# VM, and warms the image cache so later boots start quickly.
set -euo pipefail

cd "$(dirname "$0")/.."
# shellcheck source=.cursor/lib.sh
source .cursor/lib.sh

echo "[install] Installing Docker engine and tooling..."
export DEBIAN_FRONTEND=noninteractive
sudo apt-get update -y
sudo apt-get install -y -o Dpkg::Options::=--force-confold --no-install-recommends \
  docker.io docker-compose-v2 fuse-overlayfs fuse3 nftables ca-certificates curl

echo "[install] Configuring Docker daemon (fuse-overlayfs storage driver)..."
sudo mkdir -p /etc/docker
echo '{ "storage-driver": "fuse-overlayfs" }' | sudo tee /etc/docker/daemon.json >/dev/null

ensure_env
ensure_dockerd

echo "[install] Warming image cache (pull db image, build web image)..."
sudo docker compose pull db
sudo docker compose build web

echo "[install] Done."
