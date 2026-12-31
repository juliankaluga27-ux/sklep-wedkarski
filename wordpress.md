# Sklep wędkarski WooCommerce – kontekst

Rozmawiaj po polsku. Nie proś o wklejanie haseł do czatu – sekrety tylko w plikach .env na serwerze.

ZASADA (właściciel 2026-12-12): po KAŻDEJ zmianie w sklepie sprawdzić punkt po punkcie, czy wszystko się zgadza – dane w bazie
I to, co widzi klient na żywej stronie (karta, wybór wariantu, koszyk, feed) – zanim zgłosisz, że zrobione. Fakty i linki podawane
właścicielowi też najpierw sprawdzić. To żywy sklep – błędy kosztują.

## Domena
- pbfish.pl – domena sklepu (DNS w home.pl: A @ i www → 217.154.223.138). W panelu home.pl pole Host zostawiamy PUSTE dla domeny głównej
  (wpisanie 'pbfish.pl' tworzy pbfish.pl.pbfish.pl).
- www.pbfish.pl i pokiju.molly.pl przekierowują (301) na https://pbfish.pl.
- Adresy sklepu w Caddy: plik caddy/sklep.caddy W TYM repozytorium (/opt/sklep/caddy/*.caddy, tylko rozszerzenie .caddy).
  Caddyfile Allegro dołącza je (montowane w kontenerze Caddy jako /etc/caddy/sites). NIE zmieniamy Caddyfile ani docker-compose.yml
  w molly-allegro (ani w /opt/allegro/app) – to należy do rozmowy o narzędziu Allegro (ustalenie 2026-11-30).
- Po zmianie pliku .caddy: `cd /opt/sklep && git pull` i przeładowanie (zły plik jest odrzucany, Caddy działa dalej na starym):
  `docker exec $(docker ps -q --filter label=com.docker.compose.service=caddy) caddy reload --config /etc/caddy/Caddyfile`
- Sieć sklep_proxy bez zmian (sklep-wp w niej).
- zielonelawki.pl (2026-12-21, osobny projekt, przeniesione z Grand Media/cyberFolks): /opt/zielonelawki (zielonelawki-db + zielonelawki-wp w sklep_proxy),
  caddy/zielonelawki.caddy (www → bez www). DNS w Cloudflare (DNS only); poczta zostaje na starym hostingu (MX mail.zielonelawki.pl → 94.152.153.4 – nie ruszać).
  Maile strony: WP Mail SMTP → Gmail API (zielonelawki@gmail.com). Flatsome zarejestrowany na domenę.

## Szablon
- Flatsome 3.20.13 (druga licencja, kupiona 2026-11-30; pierwsza jest na zielonelawki.pl) + motyw potomny flatsome-child (aktywny).
  Pliki szablonu NIE trafiają do repozytorium (licencja, repo publiczne). Strony Flatsome = shortcody UX Buildera (można generować tekstem).
- Kolory: granat #0b4f6c (primary), pomarańcz #e07a1f (secondary). Konfiguracja: server/setup_shop.sh (wp-cli, idempotentny).

## Serwer
- VPS projektu „Narzędzie do aukcji Allegro” (allegro.molly.pl → 217.154.223.138), użytkownik `deploy`.
  Tam działa Docker: Postgres + aplikacja Allegro + Caddy (porty 80/443, certyfikaty HTTPS).
- Sklep = osobny projekt Dockera w /opt/sklep (server/docker-compose.yml): MariaDB 11 + WordPress (PHP 8.3).
  Kontener `sklep-wp` jest tylko w sieci `sklep_proxy` (Caddy + sklep; tworzy ją docker-compose Allegro) – nie widzi aplikacji ani bazy Allegro.
  Adresy sklepu: caddy/sklep.caddy (patrz sekcja Domena).
- Kod sklepu: github.com/juliankaluga27-ux/sklep-wedkarski. Na serwerze: pull przez HTTPS, push przez SSH (alias `github-sklep`,
  klucz ~/.ssh/github_sklep = deploy key z zapisem w tym repo). Klucz ~/.ssh/github_deploy (host github.com) należy do molly-allegro – nie ruszać. Repozytorium molly-allegro (konto syna) służy TYLKO do Allegro.
- Claude Remote Control: tmux „claude” w /opt/sklep (+ od 2026-12-08 tmux „june” w /opt/june – osobny projekt przenosin june.pl), start sam po restarcie serwera i strażnik co 5 min (crontab deploy →
  /home/deploy/claude-rc-start.sh, log ~/claude-rc.log; 2026-12-04).
  Strażnik logowania (2026-12-28, po wylogowaniu 28.12 12:21 – Anthropic odrzucił odświeżenie tokenu): ten sam skrypt sprawdza `claude auth status` i NOWE komunikaty
  „Failed to refresh / Please use /login” w oknach tmux (stare w ~/.claude-auth-widziane) → mail „PB Fish – Claude na serwerze wylogowany” na Gmail (przez sklep, max raz/3 h). Logowanie w ~/.claude/.credentials.json – ponowne tylko gdy wygaśnie.
- Tygodniowy audyt (2026-12-13): poniedziałek 6:07 (cron deploy → server/audyt.sh → audyt/audyt.py w kontenerze Playwright → setup/audyt-mail.php),
  mail „PB Fish – audyt sklepu: OK / problemów: N” ZAWSZE, ze zrzutami (strona główna + karta produktu, telefon/komputer). Kontrole: adresy z mapy (200, tytuł ≤65,
  opis ≤165, duplikaty, H1, noindex, kanoniczny), mapa vs llms.txt, feed Google ↔ strony (cena/dostępność/czas wysyłki), marka, zdjęcia, warianty, typ Allegro
  „Blachy podlodowe”, zakazane słowa (inne ryby, rzeki/nurt/uciąg, „blacha”), robots.txt, czas odpowiedzi, wygląd (błędy JS, obrazki, szerokość, logo/menu/H1/
  cena/przycisk koszyka zasłonięty, CLS). Świadome wyjątki: WYJATKI w audyt.py (z datą końca). Wynik lokalnie: /home/deploy/audyt/.
- Przypomnienia dla właściciela (2026-12-06): mail „PB Fish – do zrobienia (N)” co 2 dni o 6:00 na Gmail właściciela, przez sklep (Brevo).
  Lista: /home/deploy/przypomnienia/lista.md (POZA repo; „# sekcja”, „- punkt”) – zmienia Claude na prośbę („dodaj do listy…”, „zrobione…”).
  Skrypt: server/przypomnienie.sh → setup/przypomnienie.php (cron 0 6 * * *, co 2 dni wg parzystości dnia; „test” = wyślij teraz).
- Hosting Grand Media (94.152.148.35) porzucony; pokiju.molly.pl przekierowana na VPS Allegro.

## Wdrażanie zmian na serwerze
- `cd /opt/sklep && git pull && bash server/apply.sh` – uruchamia server/setup/design.php (wp eval-file): kategorie, strony
  (server/setup/pages/*.html z polami {{...}}), menu, nagłówek/stopka Flatsome (theme_mods), widżety, banery (Unsplash), porządki.
  Dane firmy i e-mail: tablica $C na górze design.php. Idempotentne.
- Poczta (2026-12-02): sklep@pbfish.pl. Odbiór: ImprovMX (MX mx1/mx2.improvmx.com → Gmail właściciela). Wysyłka: Brevo
  (DKIM CNAME brevo1/brevo2._domainkey, DMARC p=none, SPF: v=spf1 include:spf.improvmx.com include:spf.brevo.com ~all – JEDEN rekord)
  przez wtyczkę FluentSMTP (Other SMTP, smtp-relay.brevo.com:587; klucz SMTP wpisany przez właściciela, bez wygasania).
  Nadawca WooCommerce: PB Fish <sklep@pbfish.pl>; powiadomienia o zamówieniach → admin_email (Gmail).
- server/mu-plugins/pbfish.php – poprawki PHP/CSS (montowane do wp-content/mu-plugins): bez zakładek Informacje dodatkowe/Opinie,
  bez znaczników (/tag/ → sklep), miniatury bez ucinania.
- Firma (z molly.pl): Online Trade Services Kamil Kaluga, Rybical 139, 11-520 Ryn, NIP 8451866705, REGON 280544036;
  zwroty: ul. K. Wallenroda 10 lok. 01/24, 11-520 Ryn; tel. +48 797 878 356. E-mail sklepu: sklep@pbfish.pl.
- Decyzje 2026-12-01: wysyłka w 24 h (CZAS_WYSYLKI); belka górna = ceny dostaw + telefon (nie dubluje paska zalet);
  stopka bez menu w dolnym pasku, bez ikon Stripe/PayPal (własne oznaczenia: BLIK, Przelewy24, Karta, Przelew, Pobranie, InPost),
  © bez nazwy firmy; kategoria: małe okruszki + tytuł H1, 3 kolumny, filtry z 1 opcją ukryte.
- Typografia (2026-12-01): Inter (teksty, nagłówki, menu) zamiast domyślnego Lato, czcionki z własnego serwera (RODO),
  tekst #2b3a42 zamiast szarego #777 Flatsome.
- Strona kategorii (2026-12-01): H1 + liczba produktów, chipsy podkategorii (lub siostrzanych), bez drzewa kategorii w panelu,
  filtry jako pola wyboru (Marka pierwsza; bez filtrów Kolor i Model – 2026-12-03), karty: jasny kafelek pod zdjęciem, marka zamiast kategorii, krótka nazwa (do „ – ”) w 2 liniach.
- Warianty wagi (decyzja 2026-12-01): kolor = osobny produkt, waga = wariant (przyciski). server/setup/warianty.php łączy proste
  produkty z kategorii przynęt o tym samym pa_model + pa_kolor i różnych wagach (Ice Loke NA/TN/TX 7+12 g, Deep Luster TG
  4/7/11 g → 36 produktów zamiast 41). Blachy: każdy kolor w jednej wadze (sprawdzone w fakturze) – bez wariantów.
  Warianty mają SKU z faktury; stare adresy → 301 (_wp_old_slug); lista: cena „od”. UWAGA przy ponownym imporcie CSV:
  importer dopasowuje po SKU (teraz SKU wariantów) – importować tylko nowe produkty, potem apply.sh dołączy je jako warianty.
- Kolory (2026-12-01, server/setup/kolory.php): opisy odczytane ze zdjęć zamiast kodów (NA → srebrno-niebieski (NA)); w nazwie
  produktu forma żeńska bez kodu, w parametrach „opis (KOD)”; kod zostaje w SKU. Bez filtra Kolor; warianty grupowane po slugach.
- Tylko okoń (2026-12-01, server/setup/tresci.php + feed/): spod lodu nie wolno łowić sandacza ani szczupaka – bez wzmianek
  o innych rybach w nazwach/opisach/SEO (także sielawa/sieja/palia). Muikko i S2-Spot opisane od nowa pod okonia ($NOWE w tresci.php,
  nowe adresy + 301). Muikko: ciężar wyrzutu NIEZNANY (brak u dostawcy i w sieci) – nie wpisywać liczby bez potwierdzenia.
  S2-Spot: przynęty do 4 g wg właściciela (dane dostawcy mówiły „test do 3 g”).
- Zdjęcia (2026-12-01): z 8 zdjęć wędek/kołowrotka/VIB zamalowane logo Iron Wolf, nazwy modeli i plakietki VENDACE/WHITEFISH
  (PERCH, UNIVERSAL, opisy cech zostają). Oryginały: /home/deploy/sklep-backup/zdjecia-oryginaly-2026-12-01.
- Zdjęcia oczyszczone wgrane jako nowe pliki z polskimi nazwami (stare z pamięci przeglądarek usunięte):
  server/setup/jednorazowe/zdjecia-nowe-nazwy-2026-12-01.php (jednorazowy).
- Wędki = najważniejsza kategoria (2026-12-01): pierwsza w menu, w kafelkach (term meta order) i jako pierwsza sekcja na stronie
  głównej; podkategorie marek wedki-iron-wolf, wedki-larus (z pa_marka) – BEZ podmenu w nagłówku (decyzja właściciela), marka w filtrach. Nanocristal = Iron Wolf (faktura).
  Nanocristal 75 L: ciężar wyrzutu 2–9 g (potwierdzone przez właściciela 2026-12-02).
  Ice Doctor Light (w fakturze SWD) i Bałałajka = Iron Wolf (decyzja właściciela 2026-12-01) – wszystkie 9 wędek to Iron Wolf.
  Przy ponownym imporcie CSV sprawdzić markę tych dwóch (feed może mieć Siweida/brak).
- Ręczne zmiany w panelu: ceny nigdy nie są nadpisywane przez skrypty (tylko ponowny import CSV z „aktualizuj”); opisy $NOWE i
  podtytuły ustawiane raz. Treść STRON (regulamin, dostawa, strona główna…) pochodzi z server/setup/pages – zmiany w repo.
- Baner 1 (2026-12-01): Jezioro Pamiątkowskie zimą (Wikimedia Commons, CC0) – IMG_BANER5 w design.php. Unsplash blokuje serwer
  („Checking your browser”) – nowe zdjęcia szukać w Wikimedia Commons (tylko CC0 / domena publiczna).
- Kafelki produktów (wszędzie): nazwa zawsze w 2 liniach (ucięta „…”), cena w jednej linii. Karta produktu bez liczby sztuk
  (woocommerce_stock_format = no_amount + ukryty komunikat „W magazynie”). Podobne produkty: siatka 4, bez karuzeli.
- Przyklejony pasek koszyka tylko na telefonie/tablecie. Kalkulator rat P24 wyłączany przełącznikiem 'P24' razem z bramką.
  Podtytuł wszystkich balansówek: „Do połowu okoni. Warstwa UV.”. Lista: bez chipsów kategorii; przynęty bez filtra ceny.
- Strona produktu (2026-12-01, mu-plugin + theme_mods w design.php): okruszki małe nad całą stroną; marka (pa_marka) nad nazwą;
  H1 = nazwa do „ – ”, podtytuł = pole „Podtytuł na karcie produktu” (_pb_podtytul) albo reszta nazwy, „-” = brak; bez krótkiego opisu; cena → dostępność → parametry
  (model/waga/długość/kolor/metoda) → koszyk → dostawa/zwroty → kod produktu; udostępnianie tylko Facebook; układ bez paska
  bocznego; przyklejony przycisk koszyka; w opisie ukryty powtórzony H2.
- Zmiany 2026-12-10 (po przeglądzie innego agenta): listy (sklep/kategorie/marki/szukanie) – dostępne przed wyprzedanymi (posts_clauses);
  plakietka „Brak w magazynie” mała w rogu + przyciemnione zdjęcie; karta wyprzedanego: ramka „Zapytaj o dostawę” (tel, mail z tematem) + 3 dostępne
  z tej samej kategorii (pbfish_wyprzedany_box). Strona główna: baner 1 „Dobierz przynętę na zimowe okonie”, przyciski Balansówki + Zestawy na start;
  sekcja „Zestawy na start – wędka + przynęty” (4 losowe, przed Wędkami). DO ZROBIENIA: baner w kategorii Wędki „Dobierz wędkę do przynęty”
  – artykuł jest od 2026-12-22 (/wedka-podlodowa-na-okonia/), baner czeka na decyzję właściciela.
- Przełącznik odmian między kartami (2026-12-14, pbfish.php pbfish_odmiany_grupy): wędki różniące się jednym parametrem zostają na osobnych kartach
  (adresy, historia), pod ceną przyciski z ceną do przełączenia: Ice Doctor 45/55 cm (z linijką różnicy), Larus Snowflake 70SUL/70XUL. Tylko wędki, nie zestawy.
  Nowa para = dopisać grupę (kody produktów => etykieta).
- Strona główna (2026-12-06): kafelki kategorii – 6 stałych (Wędki, Balansówki, Blachy, VIB, Kołowrotki, Pudełka; {{KAT_KAFELKI}} w design.php),
  6 w rzędzie / 3+3 / 3+3; sekcje Wędki i kołowrotki / Balansówki / Blachy – po 8 produktów (losowo, bez brakujących na stanie),
  komputer i tablet 4 × 2, telefon 2 × 2 (CSS .pb-home-prod) + przycisk „Zobacz wszystkie …” tylko na telefonie.
- Facebook PB Fish (2026-12-06): https://www.facebook.com/pbfishpl – tylko w istniejących miejscach: ikony „obserwuj” szablonu (menu boczne
  na telefonie; wzorcowe Twitter/Instagram/e-mail wyczyszczone, design.php) i Rank Math social_url_facebook (sameAs, article:publisher; seo.php).
- Akcesoria (2026-12-07): kategoria „Akcesoria wędkarskie” przemianowana na „Akcesoria” (adres bez zmian /kategoria/akcesoria-wedkarskie/),
  podkategorie Pudełka wędkarskie + Noże do świdrów (noze-do-swidrow); w menu i kafelkach strony głównej „Akcesoria” zamiast „Pudełka”.
  Menu: Akcesoria rozwija się na Pudełka wędkarskie + Noże do świdrów + Torby wędkarskie. Pudełka zachowują zaindeksowany adres /kategoria/pudelka-wedkarskie/
  (filtr term_link w pbfish.php; wersja /kategoria/akcesoria-wedkarskie/pudelka-wedkarskie/ → 301).
  Noże 130 mm lewe BF-S-130L (#853, opublikowane 2026-12-07): marka Fish2Fish (na blistrze – NIE oryginalne Akara; nazwa/opis: „pasują do Akara, Tonar
  i innych lewoskrętnych”, rozstaw 16 mm), EAN 4750701804761, zdjęcia z oferty Allegro 18343681465, GPSR: ostrzeżenie o ostrzach; producent Fish2Fish, 139 Wilbraham Road, M14 7DS Manchester, Wielka Brytania (dane od właściciela 2026-12-07, $PRODUCENCI w pbfish_gpsr).
- NAZEWNICTWO (decyzja właściciela 2026-12-13): „blaszka / błystka podlodowa”, NIGDY „blacha” (fraza prawie niewyszukiwana; „blaszki podlodowe”,
  „błystki podlodowe” – tak). Zmienione w całym sklepie: nazwy 28 produktów/wariantów, opisy, SEO, alty i tytuły zdjęć, kategoria „Blaszki podlodowe”,
  artykuły, strony, skrypty setup, mu-pluginy. ADRESY BEZ ZMIAN (/kategoria/…/blachy-podlodowe/, /blachy-podlodowe-na-okonia/, /produkt/blacha-…).
  Feed Allegro: product_type nadal „Wędkarstwo podlodowe > Blachy podlodowe” (zatwierdzony typ w narzędziu Allegro → kategoria Błystki; pbfish-feed.php).
  Nowe teksty (GPT, opisy) – pisać „blaszka”. Nie ruszane: feed/*.py (stary generator CSV), pbfish-hurt.php (grupy cennika), setup/jednorazowe.
- Decyzje 2026-11-30: „balansówki” zamiast „balansery” wszędzie; bez znaczników (tagów); bez opinii i zakładki Informacje dodatkowe;
  kategorie w menu pod nagłówkiem; tryb „Już wkrótce” WooCommerce włączony do startu (podgląd: link woo-share).

## SEO, GPSR, dostawa (2026-12-02)
- Merchant Center „wprowadzanie w błąd” (2026-12-08): usunięte ikony płatności szablonu (Visa/PayPal/Stripe/MasterCard/COD w mini-koszyku –
  nie obsługujemy; payment_icons_placement = []), nowa strona „O nas” (setup/pages/o-nas.html, link w stopce), feed Google: przedsprzedaż =
  availability preorder + availability_date; długie wędki (paczka >64 cm) g:shipping Kurier 17 zł / 0 od progu (MC: stała 15 zł, 0 od 199). Konto Merchant 5923665162 – po poprawkach właściciel prosi o weryfikację (może być wymagany dowód).
- Dane strukturalne oferty (mu-plugin, filtr rank_math/json_ld, 2026-12-03): shippingDetails (15 zł, długie wędki 17 zł, 0 od progu; 0–1 + 1–2 dni),
  hasMerchantReturnPolicy (14 dni, zwrot pocztą na koszt klienta), validFrom, logo sprzedawcy. Opinii brak (celowo).
- Rank Math (server/setup/seo.php): moduły sitemap, rich-snippet (Product z marką pa_marka, BreadcrumbList), woocommerce,
  redirections, 404; tytuły/opisy z pól rank_math_* produktów; mapa: /sitemap_index.xml. Filtry/sortowanie: noindex,follow (mu-plugin).
  Indeksowanie całej strony (blog_public=0) wyłączone do startu. Search Console: właściciel weryfikuje domenę wpisem TXT w home.pl.
- GPSR: zakładka „Bezpieczeństwo produktu” (mu-plugin, pbfish_gpsr): producent wg marki – Iron Wolf = UAB Iron Wolf, Gėlių g. 2,
  14184 Avižieniai (ulicę przyjęto jak w adresie Straideris – właściciel podał „g. 2”), kontakt: sprzedawca; ostrzeżenia wg kategorii.
  E-mail producenta: info@straideris.lt. Zakładka „Informacje o bezpieczeństwie” jako ostatnia (właściciel nie chce eksponować
  producenta – konkurencja). Pudełka DEZ = Iron Wolf. Feed: g:identifier_exists=no (brak EAN; Allegro wystawione bez EAN).
- Darmowa dostawa od 199 zł (zmiana z 99 zł 2026-12-03, by kupujący dokładali przynęty do wędek) (koszyk brutto po rabatach): Paczkomat i Kurier 0 zł, pobranie płatne ($DARMOWA_OD w shipping.php).
- Linki wewnętrzne (mu-plugin): sekcja „Pasuje do tego produktu” pod opisem – przynęta → wędki z pasującym pa_metoda + kołowrotek,
  wędka → balansówki/blachy wg pa_metoda + kołowrotek, kołowrotek → wędki; frazy w opisach → link (np. „Iron Wolf Ultra 800”).
  S2-Spot: metoda = balansówki, blaszki, mormyszka, beznasadki.
  Bałałajka: zintegrowany nawijak – bez kołowrotka w powiązaniach i nie pokazywana przy kołowrotku; w opisie FAQ o nawijaku (tresci.php).
- Opisy kategorii (teksty pisze właściciel): Produkty → Kategorie → Opis; wyświetlane POD produktami w ramce (.pb-cat-opis),
  dłuższe zwinięte z „Czytaj więcej”; pełny HTML dozwolony (wp_kses_post). Gotowe (2026-12-02, teksty właściciela): Wędki, Balansówki,
  Blachy, Przynęty VIB, Kołowrotki, Pudełka. Larus: „wkrótce” (brak w ofercie) – po dodaniu zmienić w Wędkach i Balansówkach.
- Nagłówek kategorii: wyśrodkowane okruszki i H1, bez licznika produktów, sortowanie w osobnym rzędzie po prawej.
- Zdjęcia (2026-12-02): polskie, zróżnicowane nazwy plików i alty (server/setup/obrazy-seo.php: główne = nazwa, co 3. produkt
  „na okonia”; galeria 2 „przynęta podlodowa na okonie” / „szczegóły”, 3 „zbliżenie”; wariant + waga). Jednorazowo:
  setup/jednorazowe/zdjecia-polskie-nazwy-2026-12-02.php (39 plików). tresci.php wypełnia puste alty tymi regułami.
- WebP: mu-plugin image_editor_output_format (miniatury i nowe zdjęcia w WebP; oryginał JPG/PNG zostaje jako original_image).
  Feed bierze wp_get_original_image_url (JPG/PNG). Cache stron: celowo BEZ wtyczki (TTFB 0,2–0,3 s; ryzyko starych stanów,
  feedu i trybu „Już wkrótce”). Caddy: Cache-Control 30 dni dla plików statycznych, kompresja zstd/gzip.
- Poradnik: 1. artykuł 2026-12-02 „Przynęty podlodowe na okonia” (/przynety-podlodowe-na-okonia/, tekst właściciela, [LINK:] → linki
  do kategorii/kołowrotka, obrazek: baner jezioro CC0). Artykuły bez paska bocznego, tekst 780 px.
- Logo marek (2026-12-10): Produkty → Marki → obrazek (term meta thumbnail_id): Iron Wolf #1005 (wektoryzowane z grafiki producenta, PNG/WebP
  z przezroczystością; SVG w scratchpadzie), Larus #1006 (161×107 od właściciela). Karta produktu: logo zamiast napisu marki nad nazwą (link do marki),
  strona marki: logo nad H1 (pbfish.php). Pliki logo NIE w repo (znaki towarowe), są w mediach WP.
- Strony marek (2026-12-05, setup/marki.php w apply.sh): WooCommerce Marki (product_brand), adresy /marka/iron-wolf/ (36) i /marka/larus/ (4),
  opisy właściciela (Larus: „Frost” → Winter Catch – takiego modelu nie mamy), tytuły/opisy Rank Math, mapa strony. Produkty przypisane wg pa_marka.
  Wygląd jak kategoria (H1, sortowanie, opis pod produktami). Marka nad nazwą produktu = link; pierwsza wzmianka marki w opisach kategorii
  i artykułach = link (pbfish_linkuj_marki); stopka: „Marki: Iron Wolf · Larus”.
  Dane strukturalne list (marki/kategorie): Rank Math dokładał produkty bez offers → błąd krytyczny GSC; filtr rank_math/json_ld (999)
  usuwa węzły Product bez oferty poza kartą produktu (2026-12-06).
- Poradnik: 2. artykuł 2026-12-05 „Gdzie szukać okoni zimą?” (/gdzie-szukac-okoni-zima/, #730, tekst właściciela + uzupełnienia:
  fraza „łowisko podlodowe”, pierwszy/ostatni lód, przepisy PL (otwory do 20 cm, zimowiska), sekcja „Jaka przynęta w którym miejscu?” z linkami).
  Źródło HTML: server/setup/poradnik/ (linki zewnętrzne nofollow). Obrazek: zdjęcie od właściciela (wędkarze na lodzie przy trzcinach, #731).
- Ramka „Z poradnika” (2026-12-05, mu-plugins/pbfish-poradnik.php): artykuł tylko przy kategoriach zaznaczonych w jego edycji
  (ramka „Pokaż przy kategoriach produktów”, meta _pb_kategorie_produktow); produkt max 2, kategoria/marka max 3, pod opisem.
  Przypisane: „Przynęty podlodowe” → balansówki/blachy/VIB; „Gdzie szukać okoni” → przynęty + wędki.
- Pingbacki wyłączone (2026-12-22, pbfish.php): sklep wysyłał je sam do siebie przy linkach między artykułami („Pingback: …” pod wpisami, maile o komentarzu);
  20 usuniętych, ping_status closed, pre_ping czyści listę, metody pingback w xmlrpc usunięte.
- Komentarze pod artykułami i stronami wyłączone (2026-12-22, decyzja właściciela; pbfish.php comments_open + default_comment_status closed). Opinie produktów bez zmian (link z maila).
- Kanały RSS (2026-12-07, pbfish.php): kanały kategorii/autora/komentarzy → 301 na główną, główny /feed/ z X-Robots-Tag noindex; strona autora
  (/author/admin/, ?author=1) → 301 (login ukryty), /wp-json/wp/v2/users tylko po zalogowaniu. Indeksowane: /sklep/, strony /page/N/.
- Przegląd adresów (2026-12-07): ?pa_* → noindex (pbfish_url_filtra), /embed/ → X-Robots noindex, strona główna /page/N/ → 301 na /,
  readme.html / license.txt / wp-config-sample.php / wp-admin/install.php → 404 (caddy/sklep.caddy). Reszta była poprawna (szukanie, koszyk,
  konto, filtry, sortowanie = noindex; załączniki, daty, ?product_cat → 301; feedy z tokenem noindex,nofollow).
- Strona sklepu WooCommerce „Shop” /shop/ → „Sklep” /sklep/ (seo.php, polski tytuł/opis), 301 z /shop/… w mu-plugin (pbfish.php).
  Moduł przekierowań Rank Math włączony, ale BEZ tabeli wp_rank_math_redirections – przekierowania robimy w mu-plugin.
- Zlecenia artykułów (2026-12-05): plan 15 tematów z researchu podpowiedzi Google (server/setup/poradnik/PLAN.md, skrypt frazy.py),
  zlecenia dla GPT w setup/poradnik/zlecenia/ (wzór: 01-jak-lowic-okonie-spod-lodu.md). Zaplanowane zadanie „Poradnik” (dawniej „Zlecenie artykułu
  do poradnika PB Fish”, trig_01CMVKyfESfXYrDCEhnz6U3N) co 2 dni o 8:23 (Warszawa) wysyła kolejne zlecenie do tej sesji.
  Właściciel zleca tekst w GPT → wkleja → Claude sprawdza i publikuje.
- Poradnik: 3. artykuł „Jak łowić okonie spod lodu?” (/jak-lowic-okonie-spod-lodu/, #735; tekst z GPT wg zlecenia 01, zdjęcie właściciela).
  Karty produktów w artykułach: shortcode [pb_produkt sku="…"] / [pb_produkt id="…"] (mu-plugins/pbfish-poradnik.php) – zdjęcie,
  nazwa, AKTUALNA cena, „chwilowo niedostępny”; 3–4 karty na artykuł przy akapitach o danej przynęcie/wędce.
- Poradnik: 4. artykuł „Balansówki na okonia” (/balansowki-na-okonia/, #851; zlecenie 02 z frazami „poziomka”; obrazek = zdjęcie balansówki ze sklepu).
- Filmy w artykułach (2026-12-07): shortcode [pb_wideo id=… tytul=… opis=… data=… czas=PT1M17S]podpis[/pb_wideo] (pbfish-poradnik.php) –
  pionowy YouTube 9:16 max 360 px + VideoObject w danych Rank Math. Pierwszy: Shorts tteXSTCE-KI w „Balansówki na okonia” po akapicie o poziomce/ósemce.
  Film 2 (2026-12-10): Shorts c3l66cfP5ls w „Blachy podlodowe na okonia” (po akapicie o balansówce vs blasze) + ramka na kartach wszystkich blach
  ($FILMY 'blachy-podlodowe'; pola krotko/link per film).
  Ten sam film na kartach WSZYSTKICH balansówek (próba 2026-12-07, $FILMY w pbfish_wideo_produktu): zwarta ramka pod opisem przed „Pasuje…”,
  miniatura + ▶, iframe dopiero po kliknięciu (szybkość), VideoObject na karcie. Do cofnięcia, jeśli się nie sprawdzi.
- S-Spot-C (2026-12-17, decyzja właściciela po opiniach z Allegro): przynęty 8–20 g (było 5–12 g) – nazwa „… Hi-Carbon 8–20 g”, opis, podtytuł, SEO,
  artykuł #1278 (plik + baza); adres bez zmian. Opinia 5★ z Allegro (m...1, 2.11.2026) dodana bez zmian (wzmianka o szczupaku – cytat klienta, zgoda właściciela).
- Film 4 (2026-12-18): animacja „Okonie na pierwszym lodzie” (revid.ai) jako MP4 Z SERWERA (#1460, miniatura #1461) w artykule #1340 po wstępie –
  [pb_wideo plik=… obraz=…] (nowa opcja shortcode, VideoObject z contentUrl). Bez filmu na kartach produktów (decyzja właściciela).
- Film 3 (2026-12-12): Shorts v2rxAkSBf74 „3 wędki podlodowe Iron Wolf” w artykule S-Spot #1278 (po tabeli porównania). Na kartach wędek BEZ filmu
  (decyzja właściciela) – karty S-Spot mają link do artykułu w ramce „Z poradnika”.
- Artykuły (2026-12-10): bez stopki „Ten wpis został opublikowany w…” (blog_single_footer_meta=0); ramka autora = „PB Fish” + favicon-192 + opis
  sklepu z linkami (filtry w pbfish-poradnik.php, bez Gravatara). Poradnik 5: „Blachy podlodowe na okonia” #1007 (/blachy-podlodowe-na-okonia/).
- Poradnik 7 (2026-12-13): „Okonie na pierwszym lodzie” #1340 (/okonie-na-pierwszym-lodzie/, zlecenie 06, GPT; grubość lodu 10–12 cm sprawdzona na stronie
  KM PSP Świnoujście). Obrazek #110 (Unsplash). Karty: Ice Loke #262, Swing BL-SW07CR, kiwok #1303, Ice Doctor 45. Ramka: balansówki, blachy, VIB
  (bez wędek – żeby nie zabrać kartom S-Spot linku do porównania; produkt pokazuje 1 najnowszy artykuł).
- Poradnik 8 (2026-12-17): „Jaki kołowrotek podlodowy” #1456 (/jaki-kolowrotek-podlodowy/, zlecenie 09, GPT). Obrazek #321 (Ultra 800). Karty: Ultra 800, FREE BRAKE,
  INLINE-X, Bałałajka. Ramka: tylko kołowrotki. Źródła z markami (Rapala, Shimano) usunięte; link do artykułu o żyłce dopisany 2026-12-22.
- Poradnik 9 (2026-12-19): „Kiwok do wędki podlodowej” #1466 (/kiwok-do-wedki-podlodowej/, zlecenie 10, GPT). Obrazek #1467 (Commons, domena publiczna, BLM Alaska). Karty: kiwok #1303,
  Bałałajka, Muikko, Snowflake 70SUL. Ramka: Akcesoria (kiwok; też rękawice i torba). Link do artykułu o mormyszce dopisany 2026-12-22.
- Poradnik 10 (2026-12-22): „Cykada na okonia spod lodu” #1474 (/cykada-na-okonia/, zlecenie 11, GPT). Obrazek #912 (zdjęcie cykady ze sklepu). Karty: VIB-042AA, Deep Master VIB-063H,
  VIB-042CC, wędka Ice VIB 64. „Wędki do cykad” = kategoria Wędki z filtrem ?filter_metoda=na-cykady-vib. Ramka: tylko Przynęty VIB (karty S-Spot zachowują artykuł porównawczy).
- Poradnik 11 (2026-12-22): „Wędka podlodowa na okonia” #1475 (/wedka-podlodowa-na-okonia/, zlecenie 04, GPT). Obrazek #1449 (Larus Platinum Spirit złożona). Karty: Ice VIB 64, Larus Ice Bee 60UL,
  Bałałajka, Ultra 800. Źródła ze sklepami (salmo.lt, eumer.fi, e-kalastus.ee) usunięte. Ramka: wędki (+ Iron Wolf, Larus). Ramka na karcie produktu (pbfish-poradnik.php)
  najpierw pokazuje artykuł, który opisuje ten produkt ([pb_produkt] lub link) – karty S-Spot dalej mają porównanie S-Spot, pozostałe wędki ten artykuł.
- Poradnik 12 (2026-12-22): „Jaka żyłka na okonia spod lodu” #1476 (/jaka-zylka-na-okonia-spod-lodu/, zlecenie 08, GPT). Obrazek #902 (Microlite 800). Karty: Bałałajka, S2-Spot, Ice VIB 64.
  „Multiplikator podlodowy” → artykuł o kołowrotku. Źródła sklepów i strony rosyjskie usunięte. Ramka: kołowrotki. Link z artykułu o kołowrotku #1456 dopisany.
- Poradnik 13 (2026-12-22): „Mormyszka na okonia” #1478 (/mormyszka-na-okonia/, zlecenie 07, GPT). Obrazek #1200 (zestaw LJ na mormyszkę). Karty: Bałałajka, Muikko, LJ122SET.
  Przepis o wiedźmach (max 2 haczyki pod lodem, § 2 ust. 4 rozp. DU 2023/1373) sprawdzony w tekście aktu. Źródła: sklep i strony rosyjskie usunięte.
  Ramka: bez kategorii (przy wędkach wyparłaby ogólny artykuł o wędce). Link z artykułu o kiwoku #1466 dopisany.
- Poradnik 14 (2026-12-26): „Na co łowić okonie zimą” #1519 (/na-co-lowic-okonie-zima/, zlecenie 13, GPT). Obrazek #494 (Swing). Karty: LJ122SET, Swing BL-SW07CR, Ice Loke #262, cykada #895.
  Źródła: usunięte fiński PDF (404) i DNR Minnesota (nie do sprawdzenia). Ramka: balansówki + blaszki (bez VIB – karty cykad zostają przy artykule o cykadzie).
  Film 5 (2026-12-28): Shorts 8BG4jyZ3c5Y (revid, kanał SoFish) po wstępie – [pb_wideo id=…], VideoObject; bez filmu na kartach produktów.
- Poradnik 15 (2026-12-27): „Sprzęt podlodowy na okonia” #1561 (/sprzet-podlodowy-na-okonia/, zlecenie 12, GPT). Obrazek #111 (wędkarz na lodzie). Karty: Bałałajka, kiwok #1303,
  noże BF-S-130L, torba EVA. Otwory do 20 cm i 1 m odstępu – sprawdzone w zasadach OM PZW 2026. Źródła: usunięte DNR Minnesota (403); PSP Włoszczowa → PSP Szczecin.
  Ramka: akcesoria (pudełka, noże, torby, rękawice). Reguła ramki: wśród artykułów opisujących produkt wygrywa ten, którego fraza główna zaczyna się słowem z nazwy
  produktu (kiwok → artykuł o kiwoku, nie o sprzęcie).
- Ramka „Z poradnika” na karcie produktu (2026-12-11, właściciel: strona za długa): NIE przy produktach z filmem (balansówki, blachy – film ma już
  link „Cały poradnik”), pozostałe produkty 1 artykuł (było 2). Kategorie/marki bez zmian (max 3).
- Konwersja (2026-12-11, mu-plugins/pbfish-kontakt.php): „Zamów do 12:00 – wyślemy dziś (zostało X h Y min)” pod przyciskiem koszyka i w koszyku
  (pon–pt bez świąt PL i Wigilii; po 12:00 „wyślemy jutro / w poniedziałek”; nie przy przedsprzedaży; dopisek o przelewie). Przycisk Messenger
  (m.me/pbfishpl – działa od 2026-12-11 po włączeniu wiadomości na stronie FB; ID strony 1783096659429802; zwykły link – bez skryptów FB) na karcie produktu i w koszyku; na telefonie nad przyklejonym paskiem koszyka.
- Poradnik: strona /poradnik/ (lista wpisów), kategoria Poradnik; w menu i stopce pojawi się, gdy będzie pierwszy opublikowany wpis.

## Święta 2026 (2026-12-12, server/mu-plugins/pbfish-swieta.php – po świętach usunąć)
- „🎄 Zamów do 21.12 – dostawa przed Wigilią” w górnym pasku i w ramce dostawy na karcie (do PBFISH_SWIETA_DO = 21.12 12:00, potem znika samo).
  Na karcie przedsprzedaży tylko, gdy dziś + dni przedsprzedaży ≤ 21.12. Właściciel: dostawy dojadą przed 21.12, wysyłka 21.12 → dostawa 22.12.
- Kupon SWIETA10 (#1317, jednorazowe/kupon-swieta10-2026.php): −10%, do 31.12.2026 23:59, bez zestawów (kategoria + _pb_zestaw), darmowa dostawa
  liczona PO rabacie (decyzja właściciela). Baner 1 na stronie głównej „Prezent dla wędkarza” (IMG_BANER6, Commons PD, jasny gradient .pb-baner-jasny)
  w [pb_kupon_aktywny kod="SWIETA10"] – widoczny tylko, gdy kupon aktywny: skrócenie/kosz kuponu w panelu chowa baner. Przetestowane w koszyku.

## Porzucone koszyki (2026-12-21, server/mu-plugins/pbfish-koszyki.php, wzór: june.pl)
- Koszyk zapisuje się (tabela wp_pbfish_koszyki), gdy klient wpisze e-mail w kasie (Store API update-customer) lub jest zalogowany.
  Mail 1 (przypomnienie) po 1 h bez zamówienia, mail 2 po 5 dniach od maila 1 z kodem PBFISH-XXXXXX: −10%, jednorazowy, tylko dla tego e-maila,
  ważny 7 dni, BEZ zestawów (jak SWIETA10; koszyk z samymi zestawami – mail 2 pomijany). Link w mailu przywraca koszyk (+ kod). „Nie wysyłaj więcej”
  (opcja pbfish_koszyki_wypisani). Bez spamu: mail 1 max raz/dobę na adres, kod max raz/30 dni. Zamówienie (także z innego urządzenia – cron po e-mailu)
  zatrzymuje maile; status „odzyskany” = kupił po mailu. Cron WP co 5 min (pbfish_koszyki_cron).
- Decyzja właściciela 2026-12-21: BEZ osobnej zgody w kasie (jak june.pl), z linkiem wypisania.
- 2026-12-31 (właściciel: najpierw rabat, 2 h później przypomnienie bez rabatu – dwa koszyki tego samego adresu): mail 1 nie idzie, dopóki ważny kod z maila 2
  innego koszyka tego adresu (7 dni); mail 2 czeka, gdy w ostatniej dobie poszło przypomnienie z innego koszyka. Test 3 scenariuszy (bez wysyłki).
- Panel: WooCommerce → Porzucone koszyki – komu i kiedy poszły maile, zawartość koszyka (nazwa, SKU, ilość), wartość, kod (+ czy użyty), status, zamówienie.
- Test 2026-12-21: Store API → wiersz, mail 1 i 2 wysłane (FluentSMTP sent), link z kodem → koszyk 279,80 zł, rabat −27,98 zł; dane testowe usunięte.

## Darmowa dostawa – zachęta (2026-12-07, server/mu-plugins/pbfish-koszyk.php)
- Pasek „Dorzuć jeszcze X zł, a dostawa będzie gratis” / „✓ Masz darmową dostawę – Paczkomat i Kurier za 0 zł”: koszyk (nad produktami),
  zamówienie (nad podsumowaniem), mini-koszyk w nagłówku. NA KARCIE PRODUKTU BEZ komunikatu (usunięty 2026-12-07 – mógł zniechęcać).
  Bez wzmianki o pobraniu (decyzja właściciela). Suma = produkty brutto po rabatach, jak w filtrze darmowej dostawy.
- Koszyk: „Dobierz do darmowej dostawy” (pod progiem) / „Pasuje do Twojego koszyka” – 4 produkty na stanie, dobrane do koszyka
  (wędka → przynęty wg pa_metoda + pudełka; przynęty → przynęty + pudełka; kołowrotek → wędki; Bałałajka bez kołowrotka) i do brakującej
  kwoty; „+ Dodaj” (proste, Store API) lub „Wybierz wagę” (warianty). Odświeżanie przy zmianie koszyka (admin-ajax pbfish_dobierz).
- „Pasuje do tego produktu” na karcie: miniatury + nazwa + cena, BEZ przycisku koszyka (decyzja: klient ogląda produkt przed zakupem).

## SEO z GSC (2026-12-11) – zmiany do porównania ok. 2027-01-08 (te same zapytania/adresy w GSC)
- Tytuły SEO (seo.php): Wędki „Wędki podlodowe na okonia – Larus i Iron Wolf”, podkategorie wędek przemianowane na „Wędki podlodowe Larus /
  Iron Wolf” (H1, tytuł, opis z frazą „litewskie wędki podlodowe”; adresy bez zmian), Balansówki „Balansówki na okonia – przynęty podlodowe” (H1 bez zmian).
- Opis kategorii Wędki: śródtytuł „Litewskie wędki podlodowe Iron Wolf i Larus” + linki do podkategorii (opis w panelu, nie w repo).
- Karty Snowflake 70SUL/70XUL: ramka „Snowflake 70SUL czy 70XUL?” (tabela różnic z danych producenta + link do drugiej wersji); właściciel może
  nagrać film porównawczy (osadzić na obu kartach).
- Strona główna: przy „Wędki i kołowrotki” linki „Wszystkie wędki · Wszystkie kołowrotki”.
- Kontrola: feed Allegro bez zmian (product_type bez podkategorii marek), kody 200, kanoniczne bez zmian.
- Frazy „litewskie wędki podlodowe”, „wędka podlodowa litewska” – są w podpowiedziach Google (mały ruch); „bałtyckie/z Łotwy/z Litwy” – brak.
  Litwa/Bałtyk = mocny argument sprzedażowy (opinia właściciela), nie fraza SEO.

## Koszt zakupu (2026-12-11) – WooCommerce „Koszt towarów” (COGS)
- Włączone (option woocommerce_feature_cost_of_goods_sold_enabled). Pole „Koszt” w edycji produktu/wariantu (tylko admin) = koszt zakupu BRUTTO PLN.
  Uzupełnione wszystkie 99 SKU: Straideris EUR×4,5×1,23 (faktury N-STR 20262163, STR 20262226/20262259), Larus – oferta 30.11 (brutto),
  Lucky John/Norfin – proforma LJE260923 (netto po rabacie 20 % ×1,23), noże Fish2Fish 28 zł, BL-DL04TGX jak DL04TG,
  zestawy = suma składników (stała; przy zmianie kosztów składników przeliczyć). Skrypt i ceny POZA repo (scratchpad/cogs). Nowe produkty → wpisać koszt.
- Kafelki: bez nazwy marki w tytule (marka jest nad nazwą), kolor przed wagą.

## Audyt 2026-12-13 (Merchant, roboty, SEO) – poprawki
- Dane strukturalne produktów z wagami: osobna oferta na wariant (sku, cena, dostępność z przedsprzedażą, url wariantu, handlingTime = dni przedsprzedaży),
  zamiast AggregateOffer/jednej oferty rodzica (pbfish.php, rank_math/json_ld 98 + 1001). Test: 106/106 pozycji feedu Google zgodnych ze stroną.
- GSC 2026-12-29 „Należy określić validThrough lub priceValidUntil” (Informacje o sprzedawcy): 4 karty z wariantami (Deep Luster PMW/TG/TGX/PMY) nie miały daty w ofertach wariantów –
  pbfish.php ($popraw, json_ld 99) dopisuje priceValidUntil = 31.12 przyszłego roku (jak Rank Math), gdy brak. 92/92 kart z datą.
- GSC 2026-12-19 „Nie podano identyfikatora globalnego (GTIN/marka)”: 5 zestawów nie miało brand w danych strukturalnych – filtr rank_math/json_ld (1002, pbfish.php) dodaje markę najdroższego składnika, jak feed. 91/91 kart z marką.
- Feed: zestawy dostają g:brand = marka najdroższego składnika (wędki); wariant bez _pb_waga bierze wagę z atrybutu wariantu; kiwok #1303 – _pb_waga/_pb_dlugosc.
- Szybkość: tła banerów Flatsome dostają srcset (Flatsome celowo go wyłącza) – strona główna na telefonie 1,9 MB → 0,9 MB, LCP ok. 1,2 s; emotki WP wyłączone.
- llms.txt (mu-plugins/pbfish-llms.php): /llms.txt generowany z bieżącej treści (firma, dostawa, płatności, kategorie, marki, artykuły, produkty z ceną i dostępnością),
  pamięć 1 h, czyszczona przy zmianie wpisu/produktu/stanu.
- SEO (seo.php, blok „Audyt 2026-12-13”): krótkie opisy kategorii (Rank Math brał cały tekst kategorii ~1600 zn.), tytuły z frazami (Blachy „błystki podlodowe”,
  Cykady VIB, Kołowrotki i multiplikatory, Pudełka, Wędkarstwo podlodowe), opisy stron informacyjnych i Poradnika, krótsze tytuły (Akcesoria, 2 artykuły,
  zestaw uniwersalny). Strony WooCommerce: Koszyk / Zamówienie / Moje konto (adresy bez zmian). Larus i strona główna – tytuły bez zmian (porównanie GSC).
- Paginacja (2026-12-13): strony /page/N/ indeksowane z własnym kanonicznym (zalecenie Google), tytuł „… – strona N | PB Fish”, opis „Strona N. …”,
  długi tekst kategorii tylko na stronie 1 (pbfish.php).
- H1 na stronach informacyjnych (filtr the_content) i na /poradnik/ (+ wstęp); /poradnik-kategoria/poradnik/ → 301 /poradnik/, mapa kategorii wpisów wyłączona.
- IndexNow (2026-12-27, prośba właściciela, wzór June): server/setup/indexnow.php zgłasza do Binga (api.indexnow.org) TYLKO nowe/zmienione adresy (produkty: nazwa,
  opis, cena, dostępność, zdjęcie; strony, wpisy, kategorie, marki; bez noindex i koszyka/kasy/konta). Stan w opcji pbfish_indexnow_stan, klucz pbfish_indexnow_klucz
  (publiczny, plik /<klucz>.txt – mu-plugins/pbfish-indexnow.php). Cron co 3 h (server/indexnow.sh, log ~/indexnow.log; „test” = bez wysyłki). Start: 133 adresy, odpowiedź 202.
  Moduł Instant Indexing w Rank Math WYŁĄCZONY (nie włączać – podwójne zgłoszenia). Google nie korzysta z IndexNow.
- Mapa strony: Rank Math nie odświeżał mapy po zapisie skryptem (brakowało 3 artykułów) – hook save_post czyści pamięć mapy (pbfish.php).

## Przegląd Lucky John (2026-12-11) – poprawki
- Dane strukturalne: przedsprzedaż → offers.availability = PreOrder (zgodnie z feedem Google „preorder”; pbfish-przedsprzedaz.php).
  GTIN: Rank Math sam podaje „gtin” z pola GTIN/EAN; filtr w pbfish.php dopisuje gtin13 tylko gdy brak.
- Telefon, karta produktu: przycisk Messengera (pbfish-kontakt.php) chowa się, gdy widać „Dodaj do koszyka” (IntersectionObserver, pbfish.php).
- Kafelki: nazwa „model KOLOR waga/długość” (kolor przed wagą – przy ucięciu do 2 linii kolor widoczny), tylko wyświetlanie – nazwy produktów bez zmian.

## Dostawa Straideris przyjęta (2026-12-11)
- Bez braków; Ice Doctor 45 cm × 50. Przedsprzedaż wyłączona (24 h) dla całej dostawy: #887–897, Muikko, Ultra 800 (stan 0 – sprzedane), Microlite.
- Nadwyżka w paczce (poza fakturami; zamknięte przez właściciela 2026-12-21): +5 BZ-4593TN (stan 20), 5 × BL-DL04TGX → #30 Deep Luster czarna
  z czerwoną głową zamieniona na produkt z wariantami 4 g (19,90, #1252) / 11 g (#1253), ADRES BEZ ZMIAN (jednorazowe/deep-luster-tgx-4g-2026-12-11.php).
  2026-12-14: naprawiony brak wyboru wagi (#30 – waga nie była „do wariantów”, warianty bez wagi; ten sam błąd co w warianty-dostawa). Audyt sprawdza teraz wybór wariantu na kartach.
  2026-12-14 (właściciel): 11 g wprowadzone błędnie – wariant BL-DL11TGX wyłączony (prywatny, stan 0; w feedzie Allegro stan 0, w Google brak), nowy 7 g BL-DL07TGX
  (#1401, 29,90 zł, 5 szt., 42 mm, koszt 9,46 jak DL07TG). Opis/parametry/SEO: 4 g i 7 g. Adres karty bez zmian (zawiera „11-g-50-mm”).
- Usunięte wzmianki o uciągu/ruchu wody (zasada „jeziora”) z 9 opisów balansówek Iron Wolf, artykułów #851 i #1007 i z tresci.php.

## Przedsprzedaż (2026-12-07, server/mu-plugins/pbfish-przedsprzedaz.php)
- Pole „Czas wysyłki” w edycji produktu (Magazyn): 24 h albo przedsprzedaż 3/6/10/14 dni (meta _pb_wysylka_dni na produkcie-rodzicu).
  Karta: „● Przedsprzedaż – wysyłka do N dni” + punkt w ramce zaufania; koszyk i pozycja zamówienia „Wysyłka: przedsprzedaż – do N dni”;
  mail „w realizacji” z czasem przedsprzedaży; handlingTime w danych Google; lista produktów w panelu – oznaczenie.
  Właściciel po przyjeździe towaru ustawia „24 h”. Dostawa z faktur STR 20262226 + 20262259 (wyjazd z Litwy 2026-12-08): przedsprzedaż 6 dni.
- „W drodze” (2026-12-12, „najpierw z półki, potem z dostawy”): meta _pb_w_drodze (szt.) + _pb_w_drodze_dni (domyślnie 7) na produkcie prostym/wariancie,
  backorders = yes. Stan > 0: karta „Dostępny – 24 h (od ręki: N szt., kolejne w drodze)”, w koszyku „X od ręki, Y z dostawy – całość do N dni”;
  stan 0 = przedsprzedaż. Limit ilości = stan + w drodze (pole ilości, Store API, kontrola koszyka). Feed: Google preorder gdy stan 0, ilość = stan + w drodze.
  Maile „brak na stanie / niski stan / zamówienie oczekujące” NIE idą, dopóki półka + w drodze > 0 (2026-12-15); „brak” dopiero przy wyczerpaniu dostawy.
  Przyjęcie dostawy: wp eval 'pbfish_w_drodze_przyjmij("SKU", ile);' (dodaje do stanu, kasuje meta, backorders = no). CENY i KOSZT (COGS) istniejących
  produktów przy dostawie NIE są zmieniane (decyzja właściciela 2026-12-12).
  PANEL (2026-12-12): Magazyn (produkt prosty) i Warianty → przy każdej wadze ramka „Towar w drodze”: W drodze (szt.), Dni wysyłki z dostawy (puste = 7),
  „Towar dojechał” (dodaje sztuki do stanu, czyści, backorders = no). Wpisanie „W drodze” włącza sprzedaż ponad stan. Przetestowane na kopiach w panelu.
  Korekta stanu +/− (2026-12-15, ta sama ramka): „+1” = anulowanie/zwrot (np. Allegro po zapłacie – narzędzie Allegro oddaje sztukę TYLKO przy anulowaniu
  przed zapłatą), „−1” = sprzedaż poza sklepem i Allegro; dodaje się do stanu z formularza, historia (meta _pb_korekty, ostatnie 20, 3 widoczne).
  Lista zamówień (2026-12-16): przy statusie „🚚 Przedsprzedaż” (dymek: które pozycje), dopóki towar z zamówienia czeka na dostawę – liczone na bieżąco
  (przedsprzedaż produktu albo pozycja „z dostawy” przy w drodze > 0 i stanie < 0); znika samo po „Towar dojechał” / 24 h (pbfish_zamowienie_czeka).
  Lista produktów w panelu: oba sposoby (czas wysyłki przy produkcie – Lucky John; „w drodze” – Iron Wolf) = „Przedsprzedaż N dni · w drodze: X szt.”.
  PRZYJĘTE 2026-12-16 (dotarło wcześniej): 20 pozycji pbfish_w_drodze_przyjmij – stany = półka + dostawa, wysyłka 24 h, feed Google in stock; Larus (Viva Fish) nadal w drodze.
  Zamówienie Iron Wolf (przyjazd ok. 18.12): SWD-275010X 10, RIT-UL080 10, BZ-4492NA/BL-DL04TG/BL-RC04SG/BL-RC04CS/BL-SW07CG 5, VIB-042C 3,
  BZ-4492TX/BL-RU07SC/MEZ-IWC2460ML 5 (stan 1), MEZ-IWP29730H 3, MEZ-S2SPOT28 3; nowe wagi jako warianty (jednorazowe/warianty-dostawa-2026-12-12.php):
  Rock SG #34 4/7 g (BL-RC07SG 5), Deep Luster PMW #778 4/7/11 g (4 i 7 g po 5, 11 g 3). BZ-4492TX – potwierdzone 17.12: przyszedł TX (zielono-żółty, jak dotychczasowy), stany bez zmian.
  Nowe (SZKICE 2026-12-12, jednorazowe/nowe-iron-wolf-2026-12-12.php + .json, opisy GPT): #1290 multiplikator INLINE-X 70 mm RT-IN070 269,90 (w drodze 2),
  #1296 FREE BRAKE 70 mm RT-FB070 229,90 (2) – kategoria Kołowrotki; #1303 kiwok MAGNESIUM 120 mm – Akcesoria, warianty 0,4/0,7 g
  (SR-ME12004/12007), SPRZEDAŻ NA SZTUKI 9,90 (paczka 10 szt. = 10 w drodze); główne zdjęcie = 1 kiwok, paczka w galerii z dopiskiem „przedmiotem sprzedaży jest 1 sztuka”.
  Ceny w zamówieniu wyższe niż COGS (np. Kolibri 15,70 vs 14,13 €) – NIE aktualizować kosztów (sprawa proformy zamknięta przez właściciela 2026-12-21).

## Dostawa Straideris STR 20262338 (2026-12-28, od razu na stanie – bez przedsprzedaży)
- Stany +17 SKU (wpis „dostawa Straideris STR 20262338” w historii korekt). Ceny i COGS istniejących bez zmian.
- Nowe wagi jako warianty (adres bez zmian; jednorazowe/dostawa-str-20262338-2026-12-28.php): Ice Loke srebrno-pomarańczowa #73 (12 g) + 7 g BZ-4492NK 29,90 (5 szt.);
  Deep Luster zielono-żółta w cętki #25 (11 g, 24,90, stan 0) + 4 g BL-DL04PMY 19,90 (10) i 7 g BL-DL07PMY (5); 7 g i 11 g = 29,90 (decyzja właściciela 2026-12-28, jak inne kolory 7 g).
- Nowe: #1567 DEZ-043-O pudełko z uszczelką 27,5×18,5×5 cm, Iron Wolf, 34,90 (3), opublikowane; #1569 SVA-HP40 waga elektroniczna – W KOSZU (właściciel 2026-12-28: nie sprzedajemy, brak wpisu BDO na sprzęt elektryczny).
  sprowadzony z Litwy = wprowadzenie na rynek PL → BDO/zużyty sprzęt; decyzja właściciela). Wg strony Straideris udźwig 50 kg, faktura: 40 kg – sprawdzić na wadze.
  GPSR bez marki: meta _pb_gpsr_producent / _pb_gpsr_ostrzezenie (pbfish.php). Opisy Allegro (_pb_allegro_*) dla #73, #25, #1567, #1569. Zdjęcia: Straideris (poza repo ~/sklep-dostawy/).

## Larus z Viva Fish (2026-12-15, proforma 39/2026, jednorazowe/larus-vivafish-2026-12-15.php)
- Dostawca: VIVA FISH sp. z o.o. (Kampinos), rabat 10 %. PRZYJĘTE 2026-12-17 (3 modele × 5 szt., wysyłka 24 h). 3 wędki po 5 szt., OPUBLIKOWANE, „w drodze” 5 szt. / 6 dni (dostawa pt 18.12):
  #1408 LAR-SPIR60M Spiritual 60 cm Medium 179,90 (koszt 86,04; paczka 80×8×8 – kurier, do sprawdzenia 18.12, czy 1- czy 2-częściowa),
  #1410 LAR-PS63UL Platinum Spirit 63 cm UL 139,90 (66,86), #1413 LAR-PS83L Platinum Spirit 83 cm L 149,90 (72,39) – carbon, 2 części, Paczkomat
  ($WEDKI_PACZKOMAT). Ceny ze wzoru ×2 (decyzja właściciela, mimo rynku: Spiritual 139 zł x-fish.pl, Platinum Spirit M ~18,90 € LT).
  SKU tymczasowe (brak kodów na proformie). Zdjęcia dealerów: Spiritual x-fish.pl; Platinum Spirit – zdjęcia wersji M 63 (zvejoklis.lt) dla UL i L.
  Opisy tylko z faktów dealerów. Przełącznik „Wersja 63 cm UL | 83 cm L” (pbfish_odmiany_grupy).
  Opisy sklepu (2026-12-15): teksty GPT poprawione (jednorazowe/larus-vivafish-opisy-2026-12-15.json); poprzednie opisy z poprawkami właściciela
  (Spiritual: blaszki i balansówki 7–15 g; 63 UL: małe blaszki i balansówki) → _pb_allegro_opis (oferty Allegro).
  ZGODA LARUS (właściciel 2026-12-15): wolno usuwać znak wodny ze zdjęć katalogu larusfishing.eu. Platinum Spirit: główne = zdjęcia katalogu 63 / 83 cm
  bez znaku (#1421 63 UL, #1422 83 L); galeria (2026-12-16, zdjęcia od dystrybutora): złożona #1449 + dwie części #1448 (zamiast #1423 i dealera #1412). Spiritual: główne od dystrybutora #1447, szczytówka właściciela #1417 zostaje (znak usuwany TYLKO w pikselach znaku – mapa znaku z kilku zdjęć, bez krawędzi wędki; reszta zdjęcia nietknięta); dawne zdjęcie dealera M 63 (#1411) zdjęte z kart, rękojeść #1412 w galerii.

## Dostawa z faktur STR 20262226 + STR 20262259 (2026-12-07, setup/jednorazowe/nowe-produkty-2026-12-07.php)
- OPUBLIKOWANE 2026-12-07 (przedsprzedaż 6 dni, stan z faktury, ceny wg wzoru, cykady 39,90): #887 Multi Ice Light 75 (MEZ-MUL75L), #888 Ice Doctor Light 45 cm
  (SWD-2627451, 50 szt., zdjęcia wspólne z #103), #889 Ice Pulse Hard 73 (MEZ-IWP29730H), #890 Ice VIB 64 (MEZ-VIB64), #891 Kolibri Ice 100 cm 1–11 g
  (SWD-275010X; u dostawcy Siweida – wg właściciela Iron Wolf; spod lodu i z łodzi), #892 Microlite 800 (RT-ML800), #893 Torba EVA 24×16×13
  (KRE-241613, nowa kategoria Akcesoria → Torby wędkarskie), #894–897 cykady VIB 63 mm 9,5 g A/AA/CC/E. Paczki 80×8×8 (Pulse, VIB 64, Kolibri) –
  do sprawdzenia po przyjeździe (czy mieszczą się w Paczkomacie). Ice VIB 64 = 1 część, cykady 15–25 g (azukle.lt); Kolibri 2 części, transport 73 cm (zuklys.lt).
- Zdjęcia (GPT, oczyszczone) wgrane 2026-12-07 z polskimi nazwami i altami (#898–914); Ice Doctor 45 ma własne 2 zdjęcia. Microlite: szpula PE 0,6 / 100 m (napis na szpuli).
- #103 SWD-2627551 to Ice Doctor Light 55 cm (zmienione z 45; stary adres → 301). Dostawy do istniejących: Muikko +10, Ultra 800 +2 (przedsprzedaż 6),
  Ice Loke 12 g TN +5 (bez przedsprzedaży – są na stanie).
- „Zander Master” usunięte z nazw (zasada tylko okoń): model w atrybucie = „VIB 63 mm” (slug zander-master bez zmian → item_group_id w feedzie stały).
  Metoda „Na cykady VIB” (pa_metoda): cykady ↔ wędki Ice Pulse, Ice VIB, S-Spot-C, Multi Ice Hard.
- Feed: g:max_handling_time (1 lub dni przedsprzedaży) + w feedzie Allegro <przedsprzedaz_dni>.
- Unikalne opisy Allegro (2026-12-07, teksty z GPT): meta _pb_allegro_tytul / _pb_allegro_opis (HTML); feed Allegro bierze je zamiast nazwy
  i opisu sklepu + <opis_zrodlo>allegro|sklep</opis_zrodlo>. Import: wp eval-file /setup/allegro/import-opisow.php /setup/allegro/<plik>.md
  (sekcje „## SKU — tytuł” + <![CDATA[HTML]]>). Pierwsze: 10 produktów z dostawy (bez Microlite, Muikko, Ultra 800 – mają opisy na Allegro).

## Zestawy (2026-12-10, server/mu-plugins/pbfish-zestawy.php)
- Produkt prosty z meta _pb_zestaw = {"SKU": ilość}; stan = liczba kompletów ze stanów składników (przeliczany przy zmianie stanu składnika);
  sprzedaż zdejmuje składniki, anulowanie/zwrot oddaje (notatki w zamówieniu). Karta: ramka „W zestawie” + „Kupując osobno … oszczędzasz …”
  (bez przekreślonej ceny – Omnibus). GPSR: marki i ostrzeżenia składników. Feed Allegro pomija zestawy, Google – zawiera.
  UWAGA: „zamień/usuń” w ramce „Do kasy” nie obsługuje zestawów (stan składników poprawić ręcznie).
- OPUBLIKOWANE 2026-12-10 (5 zestawów). Kategoria „Zestawy podlodowe na okonia” /kategoria/wedkarstwo-podlodowe/zestawy-podlodowe/ (fraza „zestaw podlodowy na okonia”),
  SEO w seo.php, w menu „Zestawy” (po Kołowrotkach), opis kategorii napisany przez Claude – do przejrzenia przez właściciela. Katalog FB: synchronizacja automatyczna.
- #972 ZES-SNOW-01: Larus Snowflake 70SUL + Ice Loke 7 g TB + Deep Luster 7 g TG + Salsa 6 g SRY = 199 zł
  (osobno 214,60), kategoria „Zestawy na okonia” (zestawy-podlodowe), paczka 80×8×8. Pod reklamę FB (próg darmowej dostawy).
- Ceny (2026-12-10, decyzja właściciela: oszczędność ok. 15 zł): SNOW 199,00; SPOTC 204,90; XUL 214,90; ICEBEE 204,90; MULTI 224,90 (wszystkie ≥199 → darmowa dostawa).
- 2026-12-22 (właściciel: zero sprzedaży od 10.12): zestawy ZDJĘTE ze strony głównej (sekcja + przycisk na banerze) i z menu; kategoria i karty
  zostają (Google, FB). ZES-SPOTC-01 niedostępny (składnik BL-DL11TGX wycofany) – celowo bez naprawy.
- Kolejne szkice (setup/jednorazowe/zestawy-2026-12-10.php), pierwotnie po 199 zł: #976 S-Spot-C + Ice Loke 12 TN + Deep Luster 11 TGX (219,70);
  #977 Snowflake 70XUL + 4 blachy (229,50); #978 Ice Bee 60UL + Swing/Salsa 6 g SB (219,70, Paczkomat); #979 Multi Ice Hard + VIB-063H + Ice Loke 12 NA (239,70, Paczkomat).

## Omnibus (2026-12-07, server/mu-plugins/pbfish-omnibus.php)
- Historia cen każdego produktu/wariantu w meta _pb_ceny (zapis przy każdej zmianie ceny; start historii 2026-12-07 dla 47 pozycji).
- Cena promocyjna → w dniu startu (_pb_promo_od) liczona najniższa cena z 30 dni PRZED obniżką (_pb_omnibus, stała do końca promocji),
  przy cenie: „Najniższa cena z 30 dni przed obniżką: X zł”; koniec promocji kasuje meta. Nowe produkty – najniższa od dodania.
  Zwykła zmiana ceny bez przekreślenia nie wymaga informacji. Przetestowane na produkcie testowym (24,90 z okna 30 dni).

## Hurt Lucky John / Norfin (2026-12-08, server/mu-plugins/pbfish-hurt.php)
- Prywatna strona z ofertą zimową do zamawiania towaru: https://pbfish.pl/hurt-<token>/ (opcja pbfish_hurt_token; adres w panelu
  WooCommerce → Hurt LJ / Norfin; noindex). Ceny z cennika xlsx hurtownika (NETTO PLN; plik w uploads/pbfish-hurt/, z sieci 403 – NIE do repo),
  zdjęcia i marka z https://salmo.lv/Photo/SalmoCatalogEU.csv (po kodzie, zapasowo EAN; ceny z CSV pomijamy).
- Zima = strony katalogu 264–347 (kolumna „cat. 2027”, grupy w PBH_GRUPY), tylko marki LUCKY JOHN + NORFIN (816 poz.; Rextor pominięty).
  Waga (g, kolumna Weight z CSV) przy przynętach/wędkach/kołowrotkach, długość (mm, Length1) przy przynętach; OSSA 4/5/6 – brak w CSV, bez wagi.
  Karta: zakup netto, RRP (brutto), nasza cena (×1,23×2, x4,90/x9,90), marża przy RRP, stan, terminy dostaw, NEW/Final Catch.
- Na górze „Rabat dystrybutora” (domyślnie 20 %, zapamiętany w przeglądarce): obniża zakup netto; od niego nasza cena, marża i suma na dole.
  Do xlsx rabat NIE jest wpisywany (kolumna discount zostaje pusta – wypełnia dystrybutor).
- Ceny Allegro automatycznie niedostępne (/offers/listing = 403, aplikacja niezweryfikowana; prośba wysłana 2026-12-08, skrypt /home/deploy/hurt.py
  czeka w rozmowie o narzędziu Allegro). Na kafelkach linki „Allegro ↗” (szukaj po EAN, od najtańszych) i „Ceneo ↗” – sprawdzanie ręczne.
- Braki: przy produkcie bez stanu „Najbliższa dostawa: data (szt.)” z kolumn dat cennika albo „Brak terminu dostawy”; przy ilości > stan
  ostrzeżenie na kafelku, w sumie „w tym brak na stanie … (dostępne teraz …)”; filtr „ukryj braki (zamówienie na teraz)”; przycisk „Usuń braki” na pasku (usuwa pozycje bez stanu, ilości ponad stan → stan).
- „Pobierz zamówienie” = oryginalny xlsx z wypełnioną kolumną Order (+ Total, fullCalcOnLoad). Wybór zapamiętany w przeglądarce.
- Nowy cennik: wgrywa właściciel w panelu (lub wp-cli: pbh_import). Miniatury WebP 360 px w uploads/pbfish-hurt-min/ robi kontener WWW
  przy pierwszym wyświetleniu (kontener cli nie ma WebP).

## Lucky John / Norfin (2026-12-10, setup/jednorazowe/lucky-john-norfin-2026-12-10.php)
- Proforma LJE260923 (Lucky John Europe, Ryga; ceny netto PLN, rabat 20 %, VAT 0 % – WNT). 34 SKU jako SZKICE (#1049–1209), przedsprzedaż 6 dni, stan z proformy.
  Pominięta przez dostawcę: 61401-45H Baltic 10 g (3 szt.) – niedostępna u dostawcy, sprawa zamknięta (2026-12-14).
- Ceny (decyzja właściciela): RRP zaokrąglone W GÓRĘ do x4,90/x9,90; wszystkie balansówki 29,90; S-Z 29,90; Peip 34,90; Mebaru 59,90; Maiko 174,90;
  zestaw na balansówki 124,90; zestaw na mormyszkę 89,90; rękawice Aurora 99,90. Na Allegro właściciel podniesie ceny.
- Balansówki LJ: podtytuł „Do połowu okoni. Bałtycka precyzja.” (NIE „Warstwa UV” – Lucky John bez UV). Kolory ze zdjęć (nazwa żeńska, atrybut „opis (KOD)”).
  Wagi jednego koloru (Nordic 12HRT/67H/15HRT, Classic 31RT, S-Z G/S, Peip BI) połączy warianty.php po publikacji (apply.sh).
- Zdjęcia: salmo.lv → JPG 1600 px → sklep WebP; główne zawsze CZYSTE (Google Merchant: bez doklejonego logo), zdjęcia z logo/linijką dalej w galerii.
- Opisy: Sonnet (research + wytyczne), sprawdzone i poprawione (lucky-john-norfin-opisy-2026-12-10.json).
- Merchant (2026-12-11): wpisane EAN z cennika (global_unique_id) do 34 SKU LJ/Norfin – wcześniej feed wysyłał identifier_exists=no mimo
  prawdziwych EAN (Google zgłasza to przy znanych markach). Wariant Nordic 21 g (51501-15HRT) – czyste zdjęcie (było z doklejonym logo).
  Feed: g:size z atrybutu lokalnego „rozmiar” (rękawice L/XL). Nowe produkty z EAN → ZAWSZE wpisać EAN w polu GTIN/EAN.
- ZASADY OPISÓW (właściciel 2026-12-10, wszystkie produkty): sprzedajemy do łowienia w JEZIORACH – nic o prądzie, uciągu, rzekach (dotyczy PRODUKTÓW;
  w poradniku wzmianka o rzece/nurcie nie jest problemem – właściciel 2026-12-13);
  bez łowisk spoza Polski (np. Pejpus); bez wielkości okoni (chyba że przynęta na duże okonie). Można: „na Łotwie / w krajach bałtyckich
  jedna z najbardziej łownych / jeden z lepszych wyborów do łowienia okoni z pokrywy lodowej”.
- Nowa kategoria Akcesoria → Rękawice wędkarskie (rekawice-wedkarskie; SEO + opis). Rękawice Aurora: produkt z wariantem Rozmiar L/XL (atrybut lokalny).
  Fabryczne zestawy LJ114SET/LJ122SET w Zestawy podlodowe (ostrzeżenie o hakach dla kategorii).
- Marki: product_brand lucky-john, norfin (opisy właściciela, setup/marki.php), logo w uploads/pbfish-hurt/logo-*.png (poza repo).
  GPSR: Lucky John = SIA „Lucky John Europe” (Salmo Group), Skandu iela 7, LV-1067 Ryga, salmo@salmo.lv; Norfin = ten sam podmiot jako dystrybutor w UE, info@norfin.eu (zatwierdzone).
- OPUBLIKOWANE 2026-12-10: 26 produktów (25 Lucky John + rękawice Norfin); warianty wagi: Peip #1230, S-Z srebrna #1233 / złota #1236,
  Classic 31RT #1239, Nordic 15HRT #1242 / 67H #1245 / 12HRT #1248. Rękawice wędkarskie w podmenu Akcesoria; stopka „Marki: … · Lucky John · Norfin”.
- ADRESY (decyzja właściciela 2026-12-11): adresów produktów/kategorii NIE zmieniamy przy zmianie nazwy – tylko w sytuacji bez wyjścia
  (wtedy 301). Nazwa może się różnić od adresu (np. #105 VIB niebieska ma w adresie „zander-master” – zostaje). Przy set_name() NIE wywoływać set_slug().
- Kolory (2026-12-11, jednorazowe/lucky-john-kolory-2026-12-11.php): 21 kart kolorów ma UNIKALNY akapit o kolorze (p.pb-kolor przed zaletami),
  pytanie o kolor w FAQ i własny tytuł/opis Google (Opus: research doboru kolorów + zdjęcia). Wcześniej opisy były wspólne dla modelu –
  11 kart Nordic z jednym tytułem Google. ZASADA: każdy kolor = osobna treść i osobny tytuł Google. Poprawione nazwy kolorów (miniatury myliły):
  114 = fioletowo-żółta w czarne pręgi, 62 = czerwona w białe pręgi, 31RT = seledynowa z czarnym grzbietem (stare adresy → 301).
  2026-12-14: także parametr pa_kolor (#244, #250, #263) ujednolicony z nazwami (wcześniej został stary opis koloru); slug bez zmian.
  Iron Wolf (2026-12-11, jednorazowe/iron-wolf-kolory-2026-12-11.php): to samo dla 28 kart (Ice Loke, Deep Luster, Swing, Salsa, Rock, Rumba,
  Tango, VIB 63) – research: salmo.lt (Litwa), klikk.no, źródła USA. Podobieństwo opisów kolorów modelu 92–98% → 73–80%; 0 powtórzonych tytułów/opisów Google w sklepie.
  Poprawione kolory (kolory.php): CG = miedziana w czerwone kropki (nie brokatowa; adres #49 bez zmian), SGR = czarno-złoty z czerwonym spodem.
  Zdjęcia Rock 4 g (#34, #32) z napisem „7g” – sprawa zamknięta przez właściciela 2026-12-21.
- warianty.php (2026-12-10): NOWY rodzic przejmuje z pierwszego produktu _pb_wysylka_dni, _pb_podtytul, _pb_paczka i własne SEO (≤ 60 zn.;
  meta _pb_seo_wlasne = SEO nie jest nadpisywane nazwą). Wcześniej rodzic tracił przedsprzedaż, a tresci.php wpisywał „Warstwa UV”.

## OTWARTE SPRAWY (stan 2026-12-21; zamknięte przez właściciela 2026-12-21: Rock 4 g, opinie i ceny LJ na Allegro, zip LJ/Norfin, Straideris nadwyżka/proforma, ceny konkurencji Allegro – załatwione z GPT)
Właściciel:
- Lucky John/Norfin DOSZŁY (2026-12-14): 26 produktów przestawionych na 24 h (usunięte _pb_wysylka_dni); feed Google in stock, audyt 0 problemów.
- Merchant Center: weryfikacja „Wprowadzanie w błąd” ZAKOŃCZONA – produkty zatwierdzone 2026-12-15 (/home/deploy/merchant-problem.md).
Do decyzji:
- Lejek (produkt → koszyk → kasa → zakup) jako strona w panelu: Site Kit nie ma uprawnienia analytics.readonly (403 missing_required_scopes) – właściciel musi nadać
  w Site Kit; GA4 wykrywa tylko add_to_cart i purchase (brak view_item / begin_checkout). Alternatywa: własny licznik bez ciasteczek.
- „Wyślemy dziś”: pon–pt do 12:00 (PBFISH_WYSYLKA_DO) – potwierdzić soboty / godzinę.

## Zamówienie w sklepie (2026-12-03)
- Konto klienta DOBROWOLNE (2026-12-26, decyzja właściciela; Baymard: wymuszanie konta ≈ 19–24% porzuceń; Fishing-Mart ma to samo): zakup jako gość zostaje,
  rejestracja w okienku „Logowanie” (nagłówek; na telefonie menu boczne) i na /my-account/ (sam e-mail, hasło z linku w mailu „Twoje konto zostało utworzone”),
  strona „Dziękujemy”: ramka „Załóż konto jednym kliknięciem” (mu-plugins/pbfish-konto.php – blokowe delayed account creation nie działa na stronie Flatsome),
  bez automatycznego logowania; zamówienia z tym e-mailem przypisane do konta.
  Strona „Dziękujemy” (2026-12-27): krok „Zamówienie gotowe” → „Dziękujemy za zamówienie” (gettext_flatsome, pbfish.php); odbiorca przelewu
  „PB Fish – Online Trade Services Kamil Kaluga” (było „Molly.pl, …”; $KONTO w shipping.php – strona i maile). Opcje w design.php. Przetestowane: komputer/tablet/telefon.
- Checkout blokowy: większa czcionka (CSS w mu-plugin), telefon obowiązkowy (woocommerce_checkout_phone_field=required, design.php).
- Paragon domyślnie; pole „Chcę fakturę VAT zamiast paragonu” (additional checkout fields pbfish/faktura) odsłania Nazwa firmy + NIP
  (wymagane, NIP 10 cyfr) i opcjonalny adres firmy; meta _wc_other/pbfish/…; ramka „Do kasy” pokazuje Paragon / Faktura + NIP.
- Karta produktu: opis na pełnej szerokości; tabela specyfikacji jako karta (parametr szary, wartość pogrubiona).
  Larus: wiersze specyfikacji poprawione jednorazowo (setup/jednorazowe/larus-specyfikacja-2026-12-03.php).

## Maile do klientów (2026-12-04)
- Szablon WooCommerce (tabele + style inline): logo PNG /pbfish-logo-email.png (z setup/brand, kopiuje design.php), granat #0b4f6c,
  tło #eef3f6, stopka: hasło, telefon, e-mail, adres firmy. Ustawienia w design.php (woocommerce_email_*).
- Treści zależne od płatności (mu-plugins/pbfish-maile.php): przelew/P24 → „Otrzymaliśmy twoje zamówienie nr X - PB Fish” +
  „oczekujemy na zaksięgowanie płatności”, po wpłacie „Zamówienie nr X przyjęte do realizacji - PB Fish” („otrzymaliśmy płatność…
  wyślemy do 24 h od otrzymania płatności”); pobranie → jeden mail „Otrzymaliśmy… zabieramy się za pakowanie… do 24 h”.
  Przycisk „Opłać zamówienie” (wstrzymane + Szczegóły zamówienia) pojawi się sam po włączeniu P24 (wtedy on-hold można opłacić).
- Edycja tematów/nagłówków w panelu: WooCommerce → Ustawienia → E-maile – ALE tematy/nagłówki maili wstrzymane i w realizacji
  nadpisuje pbfish-maile.php (zmiany przez repo).
- Wiadomość do klienta: ramka pod listą produktów w zamówieniu → e-mail customer_note („Wiadomość od PB Fish – zamówienie nr X”),
  zapis w notatkach, historia wysłanych w ramce (pbfish-zamowienia.php).
- Zmiana ceny w zamówieniu: ramka „Do kasy fiskalnej” → „zmień cenę” przy pozycji (brutto/szt.; netto i VAT wg stawki pozycji),
  przeliczenie sumy i kwoty pobrania Apaczki, notatka, bez maila; zablokowane po nadaniu paczki. Dostawy nie zmienia (próg 199 zł!).
- Tamże „zamień” / „usuń” przy pozycji i „+ dodaj produkt” (lista SKU ze stanem): stan +/− tylko gdy zamówienie już zdjęło stan
  (get_stock_reduced), pytanie przy braku na stanie, przebudowa danych Apaczki, podpowiedzi: Paczkomat vs długa wędka, próg 199 zł.

## Łączenie zamówień (2026-12-04, server/mu-plugins/pbfish-scalanie.php)
- Lista zamówień → zaznacz 2+ → Działania masowe „Połącz zaznaczone (jedna dostawa)”. Cel = najstarsze; pozostałe anulowane bez maili.
- Warunki: niewysłane (pending/on-hold/processing, bez przesyłki), ten sam klient (e-mail/telefon), ta sama płatność i stan opłacenia,
  bez kuponów. Dostawa: pobranie → pobranie; inaczej tańsza z użytych (Paczkomat tylko gdy wszystko się mieści); 0 zł od progu.
  Opłacone przelewem → notatka „DO ZWROTU KLIENTOWI X zł”. Stan magazynu bez zmian (zdjęty raz, w docelowym).
- UWAGA przy testach: zmiana statusu zamówienia zdejmuje stan, a usunięcie zamówienia go nie oddaje – testy tylko z zapisem
  i odtworzeniem stanów (wc_update_product_stock 'set') i z wyłączonymi mailami (także low/no stock – woocommerce_notify_*).

## Opinie (2026-12-03, server/mu-plugins/pbfish-opinie.php)
- Tylko zweryfikowani kupujący: osobisty link z podpisem (zamówienie+produkt, HMAC) w e-mailu; zwykły formularz komentarzy zamknięty.
- E-mail z prośbą: 5 dni po „Wysłane / zrealizowane”, TYLKO gdy klient zaznaczył zgodę przy zamówieniu (pole pbfish/opinia – RODO);
  w zamówieniu (pod adresem wysyłki) status prośby + „wyślij teraz” (np. zgoda telefoniczna). Jedna prośba na zamówienie.
- Moderacja: nowe opinie czekają w Produkty → Opinie (mail do admina); publikujemy wszystkie (Omnibus – informacja pod opiniami),
  odpowiedź sklepu = odpowiedź na opinię w panelu. Gwiazdki pod nazwą (gdy są opinie), sekcja „Opinie klientów” pod opisem.
  aggregateRating/review w danych Google dodaje Rank Math automatycznie. Sekcja ukryta, gdy brak opinii.
- Opinie z Allegro (nasze sprzedaże): ramka „Dodaj opinię klienta z Allegro” w edycji produktu (nick, ocena, treść bez zmian, data);
  od razu opublikowana, oznaczenie „Zakup w PB Fish na Allegro” (meta _pb_zrodlo=allegro), informacja o źródłach pod opiniami.

## Zamówienia ręczne (2026-12-02)
- server/mu-plugins/pbfish-zamowienia.php: WooCommerce → Szybkie zamówienie (telefon/OLX/FB/osobiście): produkty po SKU/nazwie
  z podpowiedzią stanu, opcjonalna cena ręczna, klient, (dla kuriera/pobrania zapisuje dane przesyłki Apaczki – meta alsendo_connect_wc_order), dostawa (+kod paczkomatu, koszt), płatność, status. Tworzy zwykłe
  zamówienie (created_via pb-reczne, meta _pb_zrodlo) i zdejmuje stan (wc_reduce_stock_levels). Blokuje ilość > stan, chyba że
  zaznaczono „zapisz mimo braku”. Anulowanie zamówienia w WooCommerce zwraca stan automatycznie.
- Statusy zamówień (nazwy wbudowanych, logika WooCommerce bez zmian): on-hold = „Nowe – czeka na płatność” (przelew),
  processing = „Do realizacji” (opłacone/pobranie – do wysłania), completed = „Wysłane / zrealizowane”. Lista do wysłania:
  /wp-admin/admin.php?page=wc-orders&status=wc-processing (HPOS włączone). Szybkie zamówienie: status domyślny wg płatności.
- Zamówienie w panelu: ramka „Do kasy fiskalnej – ceny brutto” (2026-12-03) – miniatura, nazwa, waga, kod, ilość szt., cena brutto/szt.
  i wartość, dostawa z kodem Paczkomatu, razem + płatność (pracownik nabija na kasę fiskalną bez przeliczania netto).
  Ramka jest nad pozycjami WooCommerce, które są zwinięte (ceny netto; rozwija się kliknięciem; nowe puste zamówienie rozwinięte).
- Numer nadania poza Apaczką (2026-12-03): ramka w bocznej kolumnie zamówienia (przewoźnik + numer, meta _pb_przewoznik/_pb_nr_nadania);
  trafia do maila „Zamówienie zrealizowane”, na konto klienta i na listę zamówień (kolumna Alsendo status) z linkiem śledzenia.
- Zmiana dostawy (2026-12-03): pomarańczowa ramka pod adresem wysyłki (dane zamówienia, góra strony) – metoda (Paczkomat/Kurier/Pobranie/Odbiór), kod Paczkomatu,
  koszt brutto; z Paczkomatu na kuriera adres wysyłki = adres płatnika; pobranie → płatność COD; dane Apaczki budowane od nowa.
- Lista zamówień (2026-12-03): kolumna „Wysyłka / płatność” – Paczkomat / Kurier / !POBRANIE! i OPŁACONE (zielone) / NIEOPŁACONE
  (czerwone; przy pobraniu tylko !POBRANIE!, bez oznaczenia płatności); ukryte „Jeszcze nie utworzono” i wybór sposobu nadania Alsendo (zostaje domyślny „w punkcie”).
- Lista zamówień, kolumna „Pochodzenie” (2026-12-07): „FB Ads” + numer kampanii (utm_medium=paid, źródło fb/ig) albo „FB – post / rolka”
  (referrer facebook/instagram lub fbclid w adresie wejścia).
- Produkty → Stany magazynowe: wszystkie SKU z ilościami (druk). Lista produktów bez kolumn Rank Math.

## Analityka (2026-12-03)
- Wtyczki: Site Kit by Google (GA4 + Search Console, zdarzenia WooCommerce), Complianz (baner zgód RODO, Consent Mode v2),
  WP Consent API. Połączenie Site Kit z kontem Google i kreator Complianz robi właściciel w panelu (OAuth – nie przez czat).
- Atrybucja zamówień WooCommerce (źródło, strona wejścia) działa niezależnie – meta _wc_order_attribution_*.
- Baner: polskie teksty i kolory sklepu (server/setup/zgody.php, w apply.sh; zapis jako administrator), wymiary CSS w mu-plugin;
  blokada skryptów Complianz WYŁĄCZONA (mapa Paczkomatów), GA4 przez Consent Mode (przed zgodą gcs=G100, bez _ga).
- Baner (2026-12-10): „Akceptuję wszystkie” pierwszy, pełna szerokość na telefonie, pomarańczowy; „Odrzuć” i „Ustawienia” obok (RODO – pierwsza warstwa);
  tekst z korzyścią i wzmianką o Meta. Powód: Pixel liczy tylko osoby ze zgodą (Meta 25 LPV przy ~1380 osobach z FB w logach serwera).

- Baner (2026-12-18, właściciel: zasłaniał 42% ekranu telefonu): bez nagłówka (✕ w rogu), tekst 2 linie „Używamy cookies do statystyk i dopasowania reklam (Google, Meta)…”,
  przyciski Akceptuję / Odrzuć / Ustawienia w jednym rzędzie; komputer: pasek na dole (position bottom). Telefon ok. 18–25% ekranu, komputer ok. 11%. zgody.php + CSS w pbfish.php.

## Meta / Facebook (2026-12-05)
- Wtyczka Facebook for WooCommerce 3.7.9 (katalog + Pixel + Conversions API). Połączenie z kontem Meta (portfolio firmowe, strona
  PB Fish, konto reklamowe, Pixel, katalog) robi właściciel: WooCommerce → Facebook → Połącz (OAuth).
- Połączone 2026-12-05 (Pixel „PB Fish”, nowy katalog). Pełna synchronizacja: 45 SKU wysłanych (batch API, bez błędów w logu).
- Pixel + Conversions API tylko po zgodzie „Marketing” (mu-plugins/pbfish-meta.php, filtr facebook_for_woocommerce_integration_pixel_enabled
  – blokuje też zdarzenia z serwera); kategoria Marketing w banerze (uses_ad_cookies, zgody.php). Sprawdzone: przed zgodą 0 zapytań do Meta,
  po zgodzie fbevents + PageView/ViewContent; mapa Paczkomatów działa. Blokada skryptów Complianz nadal wyłączona.
  Uwaga: przeglądarka testowa (headless) nie wysyła zdarzeń /tr – weryfikacja w Menedżerze zdarzeń → Testuj zdarzenia.
- Licznik wejść z FB/IG (2026-12-18, pbfish-meta.php): anonimowy, bez ciasteczek i IP, opcja pbfish_licznik_fb (dzień → reklama / fb_link / strony / kampanie, 120 dni);
  „reklama” = utm_source fb|ig + utm_medium paid. Ramka w Kokpicie WP. Statystyki kampanii Meta: odczyt przez token wtyczki Facebook for WooCommerce
  (konto reklamowe act_1783096659429802, tylko GET – reklam nie zmieniamy bez zgody właściciela).
- Domena pbfish.pl potwierdzona w Meta 2026-12-05 (TXT facebook-domain-verification w home.pl – NIE usuwać; obok SPF, Google, Brevo).
- wp-cli: php-uploads.ini (memory_limit 256M) podpięty też do kontenera cli (z wtyczką Meta 128M nie wystarczało).

## Feed dla narzędzia Allegro (2026-12-01)
- Google Merchant Center: https://pbfish.pl/feed-google-<token>.xml (ten sam token; opis tekstem, bez pustego GTIN; 2026-12-03).
- server/mu-plugins/pbfish-feed.php: https://pbfish.pl/feed-allegro-<token>.xml (token w opcji WP pbfish_feed_token – NIE w repo;
  adres wypisuje `wp eval-file /setup/magazyn.php`). Google Merchant RSS 2.0, 1 item = 1 SKU (prosty lub wariant), także stan 0,
  generowany w locie (aktualne stany/ceny), działa przy „Już wkrótce”. item_group_id = PBF-<model> (stałe; bez modelu PBF-<ID>). gtin puste (brak EAN;
  kolumna EAN w fakturze to kody wewnętrzne). mpn = SKU. Pudełka DEZ bez marki.
- server/setup/magazyn.php: manage_stock na poziomie SKU, stan początkowy z faktury (tylko raz – potem stany zmienia sklep/panel/
  Allegro przez REST wc/v3, wyszukiwanie po SKU zwraca wariant), szacunkowe wagi paczek wg kategorii (gdy puste).
- Klucze API WooCommerce tworzy właściciel (WooCommerce → Ustawienia → Zaawansowane → REST API). Webhook „Product updated”: tamże
  → Webhooki, gdy narzędzie poda adres. Cron serwera co 5 min uruchamia wp-cron (webhooki, Action Scheduler).

## Feed produktowy
- CSV (z cenami zakupu) NIE jest w repozytorium (.gitignore), dopóki repo jest publiczne.
- feed/build_feed.py + feed/seo.py → CSV do importera WooCommerce (41 produktów, faktura Straideris STR 20262163).
  Uruchomienie: `python3 feed/build_feed.py faktura.xlsx wynik.csv` (openpyxl) albo z poprzedniego CSV: `python3 feed/build_feed.py stary.csv wynik.csv`,
  potem `python3 feed/add_attributes.py wynik.csv feed/pbfish_import_produktow.csv`.
- Ceny: EUR × 4,5 × 1,23 = zakup brutto PLN; sprzedaż = × 2, zaokrąglone do x4,90 / x9,90.
- Zdjęcia jako linki do straideris.lt – do zrobienia: dodatkowe zdjęcia z azukle.lt.
- feed/add_attributes.py: dopisuje atrybuty globalne pod filtry (Marka, Model, Waga, Długość, Kolor, Metoda → pa_marka, pa_model, pa_metoda,
  pa_waga, pa_dlugosc, pa_kolor). Plik do importu: feed/pbfish_import_produktow.csv (poza repo). Import ręczny: Produkty → Importuj.
- Uwagi do danych: patrz PODSUMOWANIE_z_chatu.md (BL-RC07SGR, VIB-042C, MEZ-S2SPOT28, SWD-2627551 45/55 cm).

## Larus (2026-12-02)
- 4 wędki (#547–550): LAR-SF70SUL (20 szt.), LAR-SF70XUL, LAR-IB60UL, LAR-WC60UL (po 10 szt.); kategorie Wędki
  podlodowe + Larus, marka Larus, opisy z tekstu właściciela. SKU tymczasowe (LAR-…) – podmienić na kody z faktury, jeśli są.
  SKU = kody z oferty Larus 30.11.2026 (2009000101739/746/760/852 – zakres 200… to kody wewnętrzne, NIE EAN).
  Ceny (zakup brutto zł × 2, x4,90/x9,90): Snowflake 129,90; Ice Bee 209,90; Winter Catch 179,90. GPSR Larus: UAB „Caputis”, Wilno.
  Zdjęcia: autorem jest Larus (larus.lt – z dużym logo; czyste wersje mają dealerzy: x-fish.pl, zvejoklis.lt, lureland.lt).
  OPUBLIKOWANE 2026-12-02 ze zdjęciami z katalogu producenta (z logo Larus; XUL bez zdjęcia czerwonej szczytówki SUL).
  Czyste zdjęcia (bez logo) od właściciela wgrane 2026-12-03 (SUL/XUL: całość, szczytówka, rękojeść; Ice Bee/Winter: całość, rękojeść). Opis kat. Wędki: „litewskich marek Iron Wolf i Larus”.
- design.php: porządki nie usuwają wartości atrybutów użytych w szkicach (get_objects_in_term).

## START SKLEPU: 2026-12-02 ok. 21:10
- Tryb „Już wkrótce” wyłączony, indeksowanie włączone (blog_public=1). Przed startem: test zamówienia przez Store API
  (kurier + przelew, e-mail klienta sklep@pbfish.pl) – status Nowe, stan zdjęty, oba maile wysłane; test usunięty.
- Po starcie: Google Search Console (TXT w home.pl) + zgłoszenie sitemap_index.xml, potem Merchant Center (feed z tokenem).
- Strona główna: tytuł SEO „PB Fish – przynęty i wędki podlodowe na okonia | Sklep wędkarski” (seo.php).

## Do zrobienia
1. Domena pbfish.pl – DNS ustawiony, Caddy skonfigurowany (2026-11-30).
2. Sklep działa pod https://pbfish.pl (2026-11-30): HTTPS, przekierowania www/pokiju, noindex włączony na czas prac.
3. WordPress + WooCommerce zainstalowane na serwerze 2026-11-30 (install.sh).
4. Zrobione 2026-11-30: Flatsome, import 41 produktów (atrybuty/filtry), apply.sh (strona główna z banerami, menu kategorii,
   stopka z danymi firmy, regulamin/polityka/zwroty/dostawa/kontakt, balansówki, bez znaczników/opinii, miniatury bez ucinania).
5. Następne kroki:
   - Zrobione 2026-12-01: Claude Code działa na serwerze; kopie zapasowe (server/backup.sh, cron 3:45 → /home/deploy/sklep-backup,
     14 dni); kafelki kategorii czytelne (podpis pod zdjęciem). Kopia poza serwerem: Dropbox (cron 4:15, /opt/june/tools/kopie/kopia.sh → dropbox:serwer-kopie/pbfish: bazy 45 dni + najnowszy wp-content; log ~/kopie-offsite.log).
   - Zrobione 2026-12-01: wysyłka (server/setup/shipping.php, strefa Polska): InPost Paczkomat 15 zł, Kurier InPost 17 zł,
     Kurier za pobraniem 20 zł (koszty netto w WooCommerce, klient widzi brutto); pobranie tylko z tym kurierem i wtedy tylko COD
     (mu-plugin). Sprzedaż tylko PL. Przelew tradycyjny włączony (Alior, $KONTO w shipping.php).
   - Favicon (2026-12-03): server/setup/brand/ikony → favicon.ico (16/32/48) + PNG 32/48/180/192/512 w katalogu głównym
     (design.php kopiuje), znaczniki w mu-plugin zamiast wp_site_icon (ikony WP po przejściu na WebP były WebP).
   - Logo: wariant C „pbfish.pl” z balansówką + podpis „PERSONAL BEST” (PB = Personal Best; 2026-12-07 poprawione z błędnego „Private Best”, plik brand/pbfish-logo-personal-best.png, logo w mailach /pbfish-logo-email-2.png) (wybór właściciela 2026-12-01): server/setup/brand/ (PNG + źródło HTML/SVG),
     design.php wgrywa logo i ikonę strony (ponownie, gdy plik się zmieni).
   - Wysyłka przez apaczka.pl (decyzja właściciela): zainstalowane wtyczki alsendo-connect (zamówienia/etykiety) i
     apaczka-pl-mapa-punktow (mapa paczkomatów). Klucze App ID/Secret z panelu apaczka (Integracje API) wpisuje właściciel w WP.
     Klucze wpisane 2026-12-01. Dane nadawcy (server/setup/apaczka.php, 2026-12-03): Online Trade Services Kamil Kaluga,
  ul. Konrada Wallenroda 10/01/24, 11-520 Ryn (nadawca i zwroty na etykiecie; ODBIÓR kuriera: ul. Jasna 1, Ryn – ustalenie
  z kierowcą InPost, bo API Apaczki nie ma osobnego adresu odbioru; nowy kierowca → poinformować), tel. 797878356,
  sklep@pbfish.pl, konto pobrań Alior; zawartość = „PB Fish – zamówienie nr X” (filtr numeru tylko dla Alsendo, mu-plugin).
  UWAGA: Alsendo 1.1.9 bierze nadawcę z SZABLONU NADAWCY (option alsendo_connect_sender_templates), nie z pól sender_* –
  apaczka.php tworzy szablon „PB Fish” (slug pb-fish) i ustawia jako domyślny. Zamówienie otwarte przed konfiguracją zapisuje
  pustego nadawcę w meta alsendo_connect_wc_order – wtedy usunąć klucz sender (zrobione dla #591–593).
  Wymiary w meta alsendo_connect_wc_order: przy zamówieniu ze sklepu Alsendo zapisuje 20x10x10 – mu-plugin poprawia wg _pb_paczka
  (pbfish_apaczka_wymiary_fix: po checkoucie i przy każdej przebudowie danych; poprawione #691–697, 2026-12-04).
  Zawartość: pole w formularzu jest zablokowane i nie jest wysyłane – mu-plugin (wp_ajax_alsendo_connect, priorytet 1)
  wpisuje „PB Fish – zamówienie nr X” do POST alsendo_connect_create[package_properties][package_contents].
  Dane ODBIORCY w ramce Apaczki: Alsendo przy „Aktualizuj” ich nie zapisuje – mu-plugin (pbfish-zamowienia.php) zapisuje
  _apaczka[receiver] do meta alsendo_connect_wc_order (2026-12-03).
  Deklarowana wartość: 0 zł (declared_content_auto=no) – deklaracja = ubezpieczenie, droższa wycena (15,26 vs 13,21 zł);
  przy pobraniu wtyczka sama bierze sumę zamówienia.
  „Dostawa do punktu” w Alsendo = sposób NADANIA (POINT), nie dostawa do klienta – przetłumaczone na „Nadanie: zanoszę do punktu”
  / „Nadanie: kurier odbiera” (gettext w pbfish-zamowienia.php, 2026-12-03).
  Paczki wędek (meta _pb_paczka, shipping.php $WEDKI_PACZKOMAT): Ice Doctor, Ice Compact, Multi Ice Hard = 50×8×8 (mieszczą się
  w Paczkomacie); pozostałe 80×8×8 – w koszyku bez Paczkomatu (skrytka max 64 cm), na karcie „tylko kurier”. Bałałajka, Larus Ice Bee
  i Winter Catch mieszczą się w Paczkomacie (potwierdzone 2026-12-03) – 50×8×8. Ice Doctor 45 cm (SWD-2627451) też 50×8×8 – dopisany do $WEDKI_PACZKOMAT 2026-12-14
  (wcześniej apply.sh ustawiał mu 80×8×8 → „tylko kurier”). Multi Ice Light 75 (MEZ-MUL75L) 80×8×8 – tylko kurier (potwierdzone przez właściciela 2026-12-14). Apaczka: domyślnie nadanie POINT, punkt nadawczy ANY.
  Domyślna paczka (przynęty): 20×10×10 cm (pre_option w mu-plugin); waga 1 kg – pole wagi Alsendo
  przyjmuje tylko pełne kg (0,5 blokowało zapis zamówienia w panelu, 2026-12-03). shipping.php przypisuje usługi: paczkomat = 41 InPost Paczkomat + mapa INPOST, kurier i pobranie
     = 42 InPost Kurier (kwota pobrania = suma zamówienia). Mapa działa w blokowym checkoucie (sprawdzone).
   - Przelewy24: wtyczka woo-przelewy24 1.2.1 wgrana, ale test połączenia = 401 „Incorrect authentication” (serwer i IP OK).
     Konta P24: 167407, 169238, 169239 (june.pl, molly.pl, wolne – kolejność do potwierdzenia!). Właściciel użył 169238 i
     wygenerował tam nowe klucze – sprawdzić, czy to nie konto molly.pl. Właściciel pisze do P24 (2026-12-01).
     Do czasu odpowiedzi: 'P24' => false w $C (design.php) wyłącza bramki P24 (online + karta), stopkę i opis na stronie
     Dostawa i płatności. Po naprawie: ustawić true i `bash server/apply.sh`. W koszyku: przelew tradycyjny + pobranie.
     W panelu P24: Moje konto → Konfiguracja API → adres IP serwera 217.154.223.138; Merchant ID, klucz CRC i API wpisuje właściciel.
   - Przelewy24 przez interfejs Dotpay (2026-12-15, mu-plugins/pbfish-p24.php + pbfish-p24/blocks.js): konto P24 przejęte z Dotpay – jak molly.pl/june.pl.
     ssl.dotpay.pl/t2/ przekierowuje na go.przelewy24.pl (sprawdzone). Bramka „pbfish_p24”: płatność GET z chk (sha256 PIN + pola w kolejności Dotpay),
     potwierdzenie przez URLC https://pbfish.pl/?pbfish_p24=urlc (podpis sha256, ID konta, kwota = suma zamówienia → payment_complete), log WooCommerce „pbfish-p24”.
     ID i PIN wpisuje właściciel w panelu (WooCommerce → Płatności); bez nich bramka niewidoczna. Zamówienie „oczekuje na płatność”, stan zdjęty od razu.
     Stara wtyczka woo-przelewy24 (401) zostaje wyłączona. Po pierwszej udanej płatności testowej: przełącznik P24 w design.php (stopka, Dostawa i płatności)
     URUCHOMIONE 2026-12-15: konto Dotpay ID 159775 (to samo co molly.pl; w P24 167407), PIN wpisany w panelu, adres dproxy.przelewy24.pl/t2/ (jak molly).
     Test 1 zł (#1424) zapłacony BLIK – URLC przyszło ~30 s po płatności (podpis OK; błąd: obsługa na 'init' 1 nie widziała zamówienia → przeniesione na wp_loaded).
     Strona P24: „Online Trade Services Kamil Kaluga przypisane do: PB Fish (pbfish.pl)” (p_info), po płatności „odbiorca … (www.molly.pl)” – nazwy konta nie zmienimy.
     Strona „dziękujemy”: odświeża się co 6 s (max 3 min) do potwierdzenia, potem „✓ Płatność otrzymana”. design.php: P24=true → stopka BLIK/Przelewy24/Karta,
     Dostawa i płatności; stara wtyczka woo-przelewy24 zawsze wyłączona. Test zakupu przez kasę (#1426, 41,90 zł) → strona P24 z kwotą, anulowane, stan wrócił.
   - 2026-12-26: PRZEŁĄCZONE na własne konto P24 pbfish 440812 (wtyczka woo-przelewy24 1.2.1, bramka p24-online-payments, jedna pozycja w kasie; przełącznik
     'P24_WLASNE' w design.php, false = powrót do Dotpay). Przyczyna 401 od 1.12: w panelu P24 był stary IP serwera (217.154.223.138) – wpisany 179.198.198.241.
     testAccess 200, transaction/register 200. Strona P24: „Online Trade Services Kamil Kaluga, 440812” (bez molly). pbfish-p24.php (Dotpay) zostaje – potwierdza starsze zamówienia.
     Zamówienia z płatnością online (mu-plugins/pbfish-czeka-na-platnosc.php, decyzja właściciela 2026-12-26): mail do sklepu OD RAZU po złożeniu
     („Zamówienie nr X czeka na płatność (Przelewy24)”), po zapłacie zwykły „Nowe zamówienie”; stan zdjęty od razu; BEZ automatycznego anulowania po 60 min
     (właściciel kontaktuje się z klientem, anuluje ręcznie – stan wraca). Przetestowane na #1539 (mail, stan, symulacja zapłaty, anulowanie).
     Na koncie 440812 w dniu przełączenia: przelew online, BLIK, PayPo – BEZ karty/Google Pay/Apple Pay (do włączenia w panelu P24, zakładka Formy płatności).
     Osobne konto dla pbfish (169238) – gdy P24 poda jego ID Dotpay i PIN, zmienić w panelu.
   - E-mail: Google One (100 GB) NIE daje adresu we własnej domenie. Opcje: Google Workspace (płatny) albo darmowo:
     przekierowanie sklep@pbfish.pl → Gmail (np. ImprovMX, rekordy MX w home.pl) + wysyłka przez SMTP (np. Brevo) dla sklepu i Gmaila.
     Sklep NIE wysyła jeszcze maili (brak SMTP).
   - Przegląd UX od góry do dołu: ikony płatności w stopce (przykładowe), logo,
     wtyczka SEO (Rank Math – meta są w CSV), baner cookies (gdy analityka),
     GPSR na kartach produktów, wyłączenie trybu „Już wkrótce” i noindex przy starcie.
