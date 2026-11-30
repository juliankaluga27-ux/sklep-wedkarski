# Kontekst projektu – sklep wędkarski WooCommerce (pokiju.molly.pl)

## Stan
- VPS w Grand Media (panel grand-media), IP 94.152.148.35, dostęp FTP.
- Subdomena techniczna pokiju.molly.pl – rekord A ustawiony w DNS.
- PHP ustawia się na poziomie domeny molly.pl (subdomena dziedziczy). Cel: PHP 8.3.
- Do zrobienia: dodać subdomenę w Usługi → Domeny (własny katalog), baza danych,
  instalacja WordPress (pl_PL) + WooCommerce + szablon, noindex na czas prac.

## Feed produktowy (gotowy)
- Plik: woocommerce_iron_wolf_STR20262163.csv – 41 produktów z faktury Straideris STR 20262163
  (Iron Wolf: balansery, blachy, VIB, wędki, kołowrotek, pudełka), format importera WooCommerce,
  bez zarządzania stanem, zdjęcia jako linki ze straideris.lt (Nanocristal z ox.ee).
- Ceny: EUR × 4,5 × 1,23 = zakup brutto PLN; sprzedaż = × 2, zaokrąglone do najbliższego x4,90 / x9,90.
- SEO: nazwy z frazą + ryba docelowa, opisy HTML z cechami, specyfikacją i FAQ,
  meta Yoast i Rank Math, tagi.
- Generator: build_feed.py + seo.py
  uruchomienie: python3 build_feed.py faktura.xlsx wynik.csv
- Do zrobienia: dodatkowe zdjęcia z azukle.lt (wyszukiwarka sklepu po SKU, obrazki *-large_default).

## Uwagi do danych
- BL-RC07SGR = Rock 7 g/48 mm (faktura błędnie: Rumba).
- VIB-042C = Zander Master 63 mm 9,5 g (faktura: Pike Master).
- MEZ-S2SPOT28 = S2-Spot 28"/71 cm (faktura: S-Spot 29").
- SWD-2627551 Ice Doctor Light – faktura 45 cm, w hurtowni też 55 cm → sprawdzić.
