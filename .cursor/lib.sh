#!/usr/bin/env bash
# Shared helpers for the Hallendienst Cloud Agent environment.
#
# The app ships as a Docker Compose stack (MySQL 8.4 + PHP-Apache). These
# helpers install and drive that stack inside the nested Cloud Agent VM.

# Absolute path to the repository root, regardless of where the script is run.
repo_root() {
  cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd
}

# Create the local .env used by docker-compose if it is missing.
# .env is git-ignored, so a freshly checked-out agent will not have one.
# The committed .env.example binds to a specific LAN IP; inside the VM we
# bind to 0.0.0.0 so the forwarded port works.
ensure_env() {
  local root
  root="$(repo_root)"
  if [ ! -f "$root/.env" ]; then
    cat > "$root/.env" <<'EOF'
MYSQL_IMAGE=mysql:8.4.9
MYSQL_ROOT_PASSWORD=rootsecret
DB_USERNAME=hallendienst
DB_PASSWORD=hallendienst
APP_BIND_IP=0.0.0.0
APP_PORT=8080
EOF
  fi
}

# Start the Docker daemon if it is not already running and apply the network
# tweaks required for docker-compose to work inside the nested VM.
ensure_dockerd() {
  if ! sudo docker info >/dev/null 2>&1; then
    sudo mkdir -p /var/log /etc/docker
    if [ ! -f /etc/docker/daemon.json ]; then
      echo '{ "storage-driver": "fuse-overlayfs" }' | sudo tee /etc/docker/daemon.json >/dev/null
    fi
    sudo bash -c 'nohup dockerd >/var/log/dockerd.log 2>&1 &'
    for _ in $(seq 1 60); do
      sudo docker info >/dev/null 2>&1 && break
      sleep 1
    done
  fi

  # In this nested VM, forcing same-bridge container traffic through netfilter
  # makes web<->db TCP hang. Let intra-bridge frames pass at L2 instead.
  # Safe and idempotent to run on every boot.
  sudo sysctl -w net.bridge.bridge-nf-call-iptables=0 >/dev/null 2>&1 || true
  sudo sysctl -w net.bridge.bridge-nf-call-ip6tables=0 >/dev/null 2>&1 || true
}
