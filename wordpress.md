# Sklep wędkarski WooCommerce – kontekst

Rozmawiaj po polsku. Nie proś o wklejanie haseł do czatu – sekrety tylko w plikach .env na serwerze.

## Domena
- pbfish.pl – domena sklepu (DNS w home.pl: A @ i www → 217.154.223.138). W panelu home.pl pole Host zostawiamy PUSTE dla domeny głównej
  (wpisanie 'pbfish.pl' tworzy pbfish.pl.pbfish.pl).
- www.pbfish.pl i pokiju.molly.pl przekierowują (301) na https://pbfish.pl (Caddyfile Allegro, 2026-11-30).
- Po zmianie samego Caddyfile trzeba zrestartować Caddy: `cd /opt/allegro/app && docker compose restart caddy`
  (update.sh podmienia plik, a kontener widzi stary plik do restartu).

## Szablon
- Kandydat: Flatsome (ThemeForest). Alternatywy: Woodmart, Kadence, Blocksy.

## Serwer
- VPS projektu „Narzędzie do aukcji Allegro” (allegro.molly.pl → 217.154.223.138), użytkownik `deploy`.
  Tam działa Docker: Postgres + aplikacja Allegro + Caddy (porty 80/443, certyfikaty HTTPS).
- Sklep = osobny projekt Dockera w /opt/sklep (server/docker-compose.yml): MariaDB 11 + WordPress (PHP 8.3).
  Kontener `sklep-wp` jest tylko w sieci `sklep_proxy` (Caddy + sklep; tworzy ją docker-compose Allegro) – nie widzi aplikacji ani bazy Allegro.
  Blok domeny jest w Caddyfile repozytorium molly-allegro (zgoda właściciela 2026-11-30, tylko Caddy/sieć, bez zmian w aplikacji).
- Kod sklepu: github.com/juliankaluga27-ux/sklep-wedkarski. Repozytorium molly-allegro (konto syna) służy TYLKO do Allegro.
- Hosting Grand Media (94.152.148.35) porzucony; pokiju.molly.pl przekierowana na VPS Allegro.

## Feed produktowy
- CSV (z cenami zakupu) NIE jest w repozytorium (.gitignore), dopóki repo jest publiczne.
- feed/build_feed.py + feed/seo.py → CSV do importera WooCommerce (41 produktów, faktura Straideris STR 20262163).
  Uruchomienie: `python3 feed/build_feed.py faktura.xlsx wynik.csv` (wymaga openpyxl i pliku faktury).
- Ceny: EUR × 4,5 × 1,23 = zakup brutto PLN; sprzedaż = × 2, zaokrąglone do x4,90 / x9,90.
- Zdjęcia jako linki do straideris.lt – do zrobienia: dodatkowe zdjęcia z azukle.lt.
- Uwagi do danych: patrz PODSUMOWANIE_z_chatu.md (BL-RC07SGR, VIB-042C, MEZ-S2SPOT28, SWD-2627551 45/55 cm).

## Do zrobienia
1. Domena pbfish.pl – DNS ustawiony, Caddy skonfigurowany (2026-11-30).
2. Sklep działa pod https://pbfish.pl (2026-11-30): HTTPS, przekierowania www/pokiju, noindex włączony na czas prac.
3. WordPress + WooCommerce zainstalowane na serwerze 2026-11-30 (install.sh).
4. Szablon (Flatsome lub Woodmart), import CSV, płatności, wysyłka, regulamin, RODO.
