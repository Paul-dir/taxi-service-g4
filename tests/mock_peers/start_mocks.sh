#!/usr/bin/env bash
set -euo pipefail

# Starts lightweight local Mock Peer Services matching database/seed.sql URLs:
#   G1 Tour       -> http://127.0.0.1:8081/api/v1
#   G2 Hotel      -> http://127.0.0.1:8082/api/v1
#   G3 Restaurant -> http://127.0.0.1:8083/api/v1
#   G8 Taxi Peer  -> http://127.0.0.1:8088/api/v1
#
# Press Ctrl+C to stop all 4 mock servers cleanly.

PHP_BIN="${PHP_BIN:-/opt/lampp/bin/php}"
if [ ! -x "$PHP_BIN" ]; then
  PHP_BIN="php"
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROUTER="${SCRIPT_DIR}/router.php"
PIDS=()

cleanup() {
  echo -e "\nStopping mock peer services..."
  for pid in "${PIDS[@]:-}"; do
    kill "$pid" 2>/dev/null || true
  done
  wait 2>/dev/null || true
  echo "All mock peers stopped."
}
trap cleanup EXIT INT TERM

launch() {
  local grp="$1"
  local port="$2"
  MOCK_GROUP="$grp" "$PHP_BIN" -S "127.0.0.1:${port}" "$ROUTER" >/dev/null 2>&1 &
  PIDS+=("$!")
  echo "  [UP] ${grp} mock -> http://127.0.0.1:${port}/api/v1  (PID $!)"
}

echo "Starting local Mock Peer Services for Group 4 consumer testing..."
launch G1 8081
launch G2 8082
launch G3 8083
launch G8 8088
echo "All 4 mocks running. Open Provider -> Peer Services or /tourist/ to test! (Ctrl+C to stop)"
wait
