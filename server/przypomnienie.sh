#!/bin/bash
# Przypomnienie (lista do zrobienia) mailem – cron co godzinę 3–6 UTC, wysyłka tylko o 6:00 czasu polskiego co 2 dni (setup/przypomnienie.php).
cd /opt/sklep/server && docker compose run --rm -T -e PB_TEST="${1:-}" -v /home/deploy/przypomnienia:/przyp:ro cli wp eval-file /setup/przypomnienie.php 2>&1 | grep -v Container
