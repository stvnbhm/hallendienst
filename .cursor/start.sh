#!/usr/bin/env bash
# Per-boot startup for the Hallendienst Cloud Agent environment.
# Starts the Docker daemon and brings the Compose stack up, then waits until
# the web app answers before returning. Idempotent and safe to run more than
# once (guarded by a file lock in bring_up_stack).
set -euo pipefail

cd "$(dirname "$0")/.."
# shellcheck source=.cursor/lib.sh
source .cursor/lib.sh

bring_up_stack
