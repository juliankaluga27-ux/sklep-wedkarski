#!/bin/bash
# Tygodniowy audyt pbfish.pl (SEO on-site, feed Google/Allegro, treści, wygląd) z mailem do właściciela.
# Cron: poniedziałek rano. Ręcznie: bash /opt/sklep/server/audyt.sh
set -u
cd /opt/sklep/server
OUT=/home/deploy/audyt
mkdir -p "$OUT" && chmod 777 "$OUT" && rm -f "$OUT"/*.jpg "$OUT"/raport.json
T=$(docker compose run --rm -T cli wp option get pbfish_feed_token 2>/dev/null)
docker run --rm -e PB_FEED_TOKEN="$T" -v /opt/sklep/server/audyt:/a:ro -v "$OUT":/out \
	mcr.microsoft.com/playwright/python:v1.49.0-jammy bash -c "pip -q install playwright==1.49.0 2>/dev/null; python3 -I /a/audyt.py"
docker compose run --rm -T -v "$OUT":/audyt:ro cli wp eval-file /setup/audyt-mail.php 2>&1 | grep -v Container
