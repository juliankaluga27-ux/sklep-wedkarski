# Sklep wędkarski WooCommerce – kontekst

Rozmawiaj po polsku. Nie proś o wklejanie haseł do czatu – sekrety tylko w plikach .env na serwerze.

## Serwer
- VPS projektu „Narzędzie do aukcji Allegro” (allegro.molly.pl → 217.154.223.138), użytkownik `deploy`.
  Tam działa Docker: Postgres + aplikacja Allegro + Caddy (porty 80/443, certyfikaty HTTPS).
- Sklep = osobny projekt Dockera w /opt/sklep (server/docker-compose.yml): MariaDB 11 + WordPress (PHP 8.3).
  Kontener `sklep-wp` dołączony do sieci Caddy; domenę dopisuje się do Caddyfile Allegro (server/Caddyfile.snippet).
- Repozytorium molly-allegro (konto syna) służy TYLKO do Allegro – kodu sklepu tam nie trzymamy.
- Stary plan (hosting Grand Media 94.152.148.35, pokiju.molly.pl) – porzucony na rzecz VPS Allegro.

## Feed produktowy
- feed/build_feed.py + feed/seo.py → CSV do importera WooCommerce (41 produktów, faktura Straideris STR 20262163).
  Uruchomienie: `python3 feed/build_feed.py faktura.xlsx wynik.csv` (wymaga openpyxl i pliku faktury).
- Ceny: EUR × 4,5 × 1,23 = zakup brutto PLN; sprzedaż = × 2, zaokrąglone do x4,90 / x9,90.
- Zdjęcia jako linki do straideris.lt – do zrobienia: dodatkowe zdjęcia z azukle.lt.
- Uwagi do danych: patrz PODSUMOWANIE_z_chatu.md (BL-RC07SGR, VIB-042C, MEZ-S2SPOT28, SWD-2627551 45/55 cm).

## Do zrobienia
1. Kupić domenę, rekordy A (@ i www) → 217.154.223.138.
2. Dopisać blok domeny do Caddyfile Allegro.
3. Na serwerze: `bash /opt/sklep/server/install.sh domena.pl email`.
4. Szablon (szukany: Woodmart / Kadence / Blocksy), import CSV, płatności, wysyłka, regulamin, RODO.
