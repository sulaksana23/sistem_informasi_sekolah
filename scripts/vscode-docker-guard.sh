#!/usr/bin/env bash
# Menyalakan container saat project dibuka di VSCode dan menghentikannya
# (docker compose stop, data tetap aman) saat jendela VSCode terakhir untuk
# project ini ditutup. Dijalankan otomatis oleh .vscode/tasks.json.
set -u
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
STATE_DIR="${XDG_RUNTIME_DIR:-/tmp}/sis-vscode-guard"
mkdir -p "$STATE_DIR"
LOG="$STATE_DIR/guard.log"
echo $$ > "$STATE_DIR/$$.pid"

echo "[guard] Menyalakan container..."
"$ROOT/docker.sh" up

# Watcher terpisah (lepas dari terminal VSCode) yang memantau proses ini.
# Saat VSCode ditutup, proses ini mati; watcher lalu menghentikan container
# kalau tidak ada jendela VSCode lain untuk project ini yang masih terbuka.
setsid nohup bash -c '
    guard=$1; root=$2; dir=$3
    while kill -0 "$guard" 2>/dev/null; do sleep 5; done
    rm -f "$dir/$guard.pid"
    sleep 10   # beri waktu bila VSCode hanya di-reload
    for f in "$dir"/*.pid; do
        [ -e "$f" ] || continue
        if kill -0 "$(cat "$f")" 2>/dev/null; then exit 0; fi
        rm -f "$f"
    done
    echo "$(date "+%F %T") VSCode ditutup, menghentikan container" >> "$dir/guard.log"
    "$root/docker.sh" stop >> "$dir/guard.log" 2>&1
' _ "$$" "$ROOT" "$STATE_DIR" >/dev/null 2>&1 < /dev/null &

echo "[guard] Container jalan. Biarkan terminal ini terbuka; container berhenti otomatis saat VSCode ditutup."
echo "[guard] Log: $LOG"
trap 'exit 0' HUP TERM INT
while true; do sleep 3600 & wait $!; done
