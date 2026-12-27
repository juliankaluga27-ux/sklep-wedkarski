#!/bin/bash
# IndexNow (Bing i inne): zgłasza nowe/zmienione adresy sklepu (setup/indexnow.php). Cron co 3 h; „test” = bez wysyłki.
cd /opt/sklep/server && docker compose run --rm -T cli wp eval-file /setup/indexnow.php ${1:-} 2>&1 | grep -v Container
