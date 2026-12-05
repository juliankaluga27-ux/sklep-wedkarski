#!/usr/bin/env bash
# Wdrożenie zmian sklepu z repozytorium (strony, menu, wygląd, poprawki).
# Użycie na serwerze:  cd /opt/sklep && git pull && bash server/apply.sh
set -eu
cd "$(dirname "$0")"
WP="docker compose run --rm -T cli wp"

echo "== Kontenery (nowe katalogi: mu-plugins, setup)"
docker compose up -d

echo "== Wygląd, strony, menu, stopka"
$WP eval-file /setup/design.php

echo "== Warianty wagi (łączenie przynęt)"
$WP eval-file /setup/warianty.php
$WP eval-file /setup/kolory.php
$WP eval-file /setup/tresci.php

echo "== SEO i poradnik"
$WP eval-file /setup/seo.php
$WP eval-file /setup/marki.php
$WP eval-file /setup/zgody.php

echo "== Magazyn (stany, wagi, feed Allegro)"
$WP eval-file /setup/magazyn.php

echo "== Wysyłka i płatności"
$WP eval-file /setup/shipping.php
$WP eval-file /setup/apaczka.php

echo "== Miniatury bez przycinania (przeliczanie zdjęć, kilka minut)"
$WP media regenerate --yes 2>&1 | tail -n 2

$WP cache flush >/dev/null 2>&1 || true
echo "GOTOWE: https://pbfish.pl"
