#!/usr/bin/env bash
# Instalacja sklepu na VPS (uruchamiać jako użytkownik deploy, z katalogu /opt/sklep/server).
# Użycie: bash install.sh mojadomena.pl admin@mojadomena.pl
set -eu
DOMAIN="${1:?Podaj domenę, np. sklep.pl}"; EMAIL="${2:?Podaj e-mail administratora}"
cd "$(dirname "$0")"

# sieć Dockera, w której działa Caddy z projektu Allegro
CADDY=$(docker ps --format '{{.Names}}' | grep -i caddy | head -1)
[ -n "$CADDY" ] || { echo "Nie znaleziono kontenera Caddy"; exit 1; }
NET=$(docker inspect "$CADDY" -f '{{range $k,$v := .NetworkSettings.Networks}}{{$k}} {{end}}' | awk '{print $1}')
echo "Caddy: $CADDY, sieć: $NET"

if [ ! -f .env ]; then
  umask 077
  printf 'DOMAIN=%s\nDB_PASSWORD=%s\nDB_ROOT_PASSWORD=%s\nPROXY_NETWORK=%s\n' \
    "$DOMAIN" "$(openssl rand -hex 24)" "$(openssl rand -hex 24)" "$NET" > .env
fi
docker compose up -d
echo "Czekam na WordPressa..."
for i in $(seq 1 30); do docker compose exec -T wp test -f /var/www/html/wp-config.php && break; sleep 3; done
docker compose exec -T wp test -f /var/www/html/wp-config.php || { echo "WordPress nie wystartował: docker compose logs wp"; exit 1; }

WP="docker compose run --rm cli wp"
if ! $WP core is-installed 2>/dev/null; then
  ADMIN_PASS=$(openssl rand -base64 18)
  $WP core install --url="https://$DOMAIN" --title="Sklep wędkarski" --admin_user=admin \
      --admin_password="$ADMIN_PASS" --admin_email="$EMAIL" --skip-email
  umask 077; echo "admin / $ADMIN_PASS" > ~/sklep_admin_haslo.txt
  echo "Hasło administratora zapisane w ~/sklep_admin_haslo.txt (zmień je po pierwszym logowaniu)."
fi
$WP core update                          # obraz Dockera może mieć starszego WordPressa
$WP core update-db
$WP language core install pl_PL --activate
$WP language core update || true
$WP plugin install woocommerce --activate
$WP language plugin install woocommerce pl_PL || true
$WP option update blog_public 0          # noindex na czas prac
$WP option update timezone_string Europe/Warsaw
$WP option update woocommerce_currency PLN
$WP option update woocommerce_default_country PL
$WP rewrite structure '/%postname%/' --hard
echo "GOTOWE: https://$DOMAIN/wp-admin (po dopisaniu domeny do Caddyfile)"
