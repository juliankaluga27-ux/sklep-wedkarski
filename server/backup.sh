#!/usr/bin/env bash
# Kopia zapasowa sklepu: baza MariaDB + wp-content (zdjęcia, wtyczki, szablon Flatsome) + server/.env.
# Kopie lądują POZA repozytorium (zawierają dane klientów, hasła i licencjonowany szablon).
# Użycie: bash server/backup.sh            (cron: codziennie 3:45, patrz wordpress.md)
# Odtworzenie: patrz komentarz na końcu pliku.
set -euo pipefail
DEST="${BACKUP_DIR:-/home/deploy/sklep-backup}"
KEEP_DAYS="${KEEP_DAYS:-14}"
STAMP="$(date +%Y-%m-%d_%H%M)"
OUT="$DEST/$STAMP"
umask 077
mkdir -p "$OUT"

# 1. Baza (spójny zrzut InnoDB bez blokowania sklepu)
docker exec sklep-db sh -c 'exec mariadb-dump --single-transaction --quick --routines -usklep -p"$MARIADB_PASSWORD" sklep' \
  | gzip -9 > "$OUT/baza.sql.gz"

# 2. wp-content (bez cache) – z wolumenu kontenera sklep-wp
#    Pliki zmieniane w trakcie (cache, logi) dają tylko ostrzeżenie: tar kod 1 = OK, 2 = prawdziwy błąd (2026-12-11 – wcześniej set -e przerywał
#    skrypt po tar: brak kopii .env, kontroli i rotacji).
docker exec sklep-wp tar -C /var/www/html --warning=no-file-changed --ignore-failed-read -czf - --exclude=wp-content/cache --exclude=wp-content/mu-plugins \
  wp-content wp-config.php > "$OUT/wp-content.tar.gz" || [ $? -eq 1 ]

# 3. Sekrety serwera (hasła bazy)
cp "$(dirname "$0")/.env" "$OUT/env"

# Kontrola: pusty zrzut = błąd
[ "$(gzip -dc "$OUT/baza.sql.gz" | grep -c 'CREATE TABLE')" -gt 10 ] || { echo "BŁĄD: zrzut bazy podejrzanie mały" >&2; exit 1; }

# Rotacja – TYLKO katalogi kopii (RRRR-MM-DD_GGMM); inne foldery w $DEST (np. zdjecia-oryginaly-2026-12-01) zostają
find "$DEST" -mindepth 1 -maxdepth 1 -type d -name '20[0-9][0-9]-[0-9][0-9]-[0-9][0-9]_[0-9][0-9][0-9][0-9]' -mtime +"$KEEP_DAYS" -exec rm -rf {} +
echo "$(date '+%F %T') OK $OUT $(du -sh "$OUT" | cut -f1)"

# --- Odtworzenie (ręcznie) ---
# gzip -dc baza.sql.gz | docker exec -i sklep-db sh -c 'exec mariadb -usklep -p"$MARIADB_PASSWORD" sklep'
# docker exec -i sklep-wp tar -C /var/www/html -xzf - < wp-content.tar.gz
