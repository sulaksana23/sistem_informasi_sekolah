#!/usr/bin/env bash
#
# Cadangan basis data MariaDB untuk Sistem Informasi Sekolah.
#
# Pemakaian:
#   ./scripts/backup.sh              # tulis ke $BACKUP_DIR (default storage/backups)
#   BACKUP_DIR=/mnt/backup ./scripts/backup.sh
#
# Hasil: satu berkas .sql.gz per eksekusi. Berkas terlama dihapus setelah
# jumlahnya melebihi $BACKUP_RETENTION (default 14).
#
# Jadwalkan lewat cron host, mis. tiap hari 02:00:
#   0 2 * * * cd /path/ke/proyek && ./scripts/backup.sh >> storage/logs/backup.log 2>&1
#
# Untuk produksi: salin hasilnya ke luar server (object storage / server lain).
set -euo pipefail

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROJECT_DIR"

# Ambil variabel yang dibutuhkan dari .env tanpa mengeksekusinya sebagai
# shell script (.env bisa memuat nama seperti UID yang readonly di bash).
env_value() {
    local key="$1" default="${2:-}"
    local line
    line="$(grep -E "^${key}=" .env 2>/dev/null | tail -n 1 || true)"
    if [[ -z "$line" ]]; then
        printf '%s' "$default"
        return
    fi
    local value="${line#*=}"
    value="${value%\"}"; value="${value#\"}"
    printf '%s' "$value"
}

BACKUP_DIR="${BACKUP_DIR:-$(env_value BACKUP_DIR storage/backups)}"
BACKUP_RETENTION="${BACKUP_RETENTION:-$(env_value BACKUP_RETENTION 14)}"
DB_DATABASE="${DB_DATABASE:-$(env_value DB_DATABASE app)}"
DB_USERNAME="${DB_USERNAME:-$(env_value DB_USERNAME root)}"
DB_PASSWORD="${DB_PASSWORD:-$(env_value DB_PASSWORD secret)}"
DB_HOST="${DB_HOST:-$(env_value DB_HOST mariadb)}"
DB_PORT="${DB_PORT:-$(env_value DB_PORT 3306)}"

CONTAINER="$(docker compose ps -q mariadb 2>/dev/null || true)"
if [[ -z "$CONTAINER" ]]; then
    echo "Kontainer mariadb tidak berjalan. Jalankan ./docker.sh up lebih dulu." >&2
    exit 1
fi

mkdir -p "$BACKUP_DIR"
STAMP="$(date -u +%Y%m%dT%H%M%SZ)"
TARGET="$BACKUP_DIR/school-${DB_DATABASE}-${STAMP}.sql.gz"
TMP_TARGET="${TARGET}.partial"

echo "[$(date -u +%FT%TZ)] Mulai cadangan ${DB_DATABASE} -> ${TARGET}"

# --single-transaction: konsisten untuk InnoDB tanpa mengunci tabel penulisan.
if ! docker exec -e MYSQL_PWD="$DB_PASSWORD" "$CONTAINER" \
    mariadb-dump --single-transaction --quick --no-tablespaces \
    --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USERNAME" "$DB_DATABASE" \
    | gzip -9 > "$TMP_TARGET"; then
    rm -f "$TMP_TARGET"
    echo "Cadangan GAGAL." >&2
    exit 1
fi

# Berkas kosong/rusak tidak boleh menggantikan cadangan lama.
if [[ ! -s "$TMP_TARGET" ]] || ! gzip -t "$TMP_TARGET" 2>/dev/null; then
    rm -f "$TMP_TARGET"
    echo "Cadangan GAGAL: berkas kosong atau gzip rusak." >&2
    exit 1
fi

mv "$TMP_TARGET" "$TARGET"
echo "[$(date -u +%FT%TZ)] Selesai: $(du -h "$TARGET" | cut -f1)"

# Retensi: sisakan $BACKUP_RETENTION berkas terbaru.
mapfile -t OLD < <(ls -1t "$BACKUP_DIR"/school-*.sql.gz 2>/dev/null | tail -n "+$((BACKUP_RETENTION + 1))")
for file in "${OLD[@]:-}"; do
    [[ -n "$file" ]] || continue
    rm -f "$file"
    echo "Hapus cadangan lama: $file"
done
