"""Tygodniowy audyt pbfish.pl (SEO on-site, feed Google, treści, wygląd). Uruchamia server/audyt.sh w kontenerze Playwright.
Wynik: /out/raport.json + zrzuty /out/*.jpg. Tylko odczyt – nic w sklepie nie zmienia.
"""
import html
import json
import os
import re
import time
import urllib.request
import xml.etree.ElementTree as ET
from collections import Counter, defaultdict

B = 'https://pbfish.pl'
UA = {'User-Agent': 'Mozilla/5.0 (pbfish-audyt)'}
OUT = '/out'
TOKEN = os.environ.get('PB_FEED_TOKEN', '')
NS = {'g': 'http://base.google.com/ns/1.0'}
BEZ_H1 = ('/cart/', '/checkout/', '/my-account/')          # strony WooCommerce – bez H1, noindex
ZAKAZANE = [  # (nazwa, wzorzec) – widoczny tekst stron i feedu
    ('inne ryby', r'(?<!\w)(sandacz\w*|szczupak\w*|leszcz\w*|płoć|płoci\w*|sielaw\w*|sieja|siei|sieję|pstrąg\w*|zander)(?!\w)'),
    ('rzeki / uciąg', r'(?<!\w)(rzek[aiąęoy]\w*|rzece|uciąg\w*|nurt\w*)(?!\w)'),
    ('„blacha” zamiast „blaszka”', r'(?<![\w/\-_.])[Bb]la(ch(a|y|ę|ą|om|ami|ach)?|sze)(?![\w\-_/]|\.\w)'),
]
# Świadome wyjątki: (ścieżka, rodzaj kontroli) -> do kiedy (RRRR-MM-DD) i dlaczego
WYJATKI = {
    ('/kategoria/wedkarstwo-podlodowe/wedki-podlodowe/wedki-larus/', 'tytul'): ('2027-01-15', 'tytuł bez zmian do porównania w GSC (8.01)'),
}
def wyjatek(sciezka, rodzaj):
    w = WYJATKI.get((sciezka, rodzaj))
    return bool(w and time.strftime('%Y-%m-%d') <= w[0])


problemy = defaultdict(list)   # sekcja -> lista opisów
info = {}


def pobierz(url, metoda='GET'):
    req = urllib.request.Request(url, headers=UA, method=metoda)
    t0 = time.time()
    with urllib.request.urlopen(req, timeout=60) as r:
        dane = r.read() if metoda == 'GET' else b''
        return r.status, r.url, dane.decode('utf-8', 'replace'), time.time() - t0, dict(r.headers)


def tekst_widoczny(h):
    h = re.sub(r'<(script|style|noscript)[^>]*>.*?</\1>', ' ', h, flags=re.S | re.I)
    # treść opinii klientów = cytat (np. „szczupak” w opinii S-Spot-C) – nie nasz opis, nie sprawdzamy (właściciel 2026-12-21)
    h = re.sub(r'<div class="pb-op-t">.*?</div>', ' ', h, flags=re.S)
    return html.unescape(re.sub(r'<[^>]+>', ' ', h))


def zakazane(zrodlo, tekst):
    # rzeki/nurt/uciąg – tylko produkty (karty, kategorie, marki, feed); w poradniku dozwolone (właściciel 2026-12-13)
    produktowe = zrodlo.startswith(('feed ', '/produkt/', '/kategoria/', '/marka/', '/sklep/')) or zrodlo == '/'
    for nazwa, wz in ZAKAZANE:
        if nazwa == 'rzeki / uciąg' and not produktowe:
            continue
        for m in re.finditer(wz, tekst, re.I if nazwa != '„blacha” zamiast „blaszka”' else 0):
            frag = re.sub(r'\s+', ' ', tekst[max(0, m.start() - 40):m.end() + 30]).strip()
            problemy['Treść: zakazane słowa'].append(f'{zrodlo}: {nazwa} – „…{frag}…”')


# ---------- 1. mapa strony i wszystkie adresy ----------
def audyt_stron():
    _, _, idx, _, _ = pobierz(B + '/sitemap_index.xml')
    mapy = re.findall(r'<loc>([^<]+)', idx)
    urls = []
    for sm in mapy:
        urls += re.findall(r'<loc>([^<]+)', pobierz(sm)[2])
    urls = list(dict.fromkeys([B + '/'] + urls + [B + u for u in BEZ_H1]))
    info['adresów w mapie'] = len(urls) - 1 - len(BEZ_H1)
    tytuly, opisy = defaultdict(list), defaultdict(list)
    for u in urls:
        sciezka = u.replace(B, '') or '/'
        try:
            st, final, h, _, _ = pobierz(u)
        except Exception as e:
            problemy['Adresy: błędy'].append(f'{sciezka}: {str(e)[:80]}')
            continue
        if sciezka == '/checkout/':
            continue   # pusty koszyk przekierowuje do /cart/ – normalne
        if st != 200 or final.rstrip('/') != u.rstrip('/'):
            problemy['Adresy: błędy'].append(f'{sciezka}: kod {st}, adres końcowy {final}')
        t = html.unescape((re.search(r'<title>(.*?)</title>', h, re.S) or [None, ''])[1]).strip()
        d = re.search(r'<meta name="description" content="([^"]*)"', h)
        d = html.unescape(d.group(1)) if d else ''
        rob = (re.search(r'<meta name="robots" content="([^"]*)"', h) or [None, ''])[1]
        can = (re.search(r'<link rel="canonical" href="([^"]*)"', h) or [None, ''])[1]
        h1 = len(re.findall(r'<h1[\s>]', h))
        if sciezka in BEZ_H1:
            if 'noindex' not in rob:
                problemy['SEO: indeksowanie'].append(f'{sciezka}: brak noindex (koszyk/konto)')
            continue
        if 'noindex' in rob:
            problemy['SEO: indeksowanie'].append(f'{sciezka}: noindex na stronie z mapy')
        if can and can.rstrip('/') != u.rstrip('/'):
            problemy['SEO: indeksowanie'].append(f'{sciezka}: kanoniczny wskazuje na {can}')
        if not t:
            problemy['SEO: tytuły'].append(f'{sciezka}: brak tytułu')
        elif len(t) > 65 and not wyjatek(sciezka, 'tytul'):
            problemy['SEO: tytuły'].append(f'{sciezka}: tytuł {len(t)} zn. – „{t}”')
        if not d:
            problemy['SEO: opisy'].append(f'{sciezka}: brak opisu dla Google')
        elif len(d) > 165:
            problemy['SEO: opisy'].append(f'{sciezka}: opis {len(d)} zn.')
        if h1 != 1:
            problemy['SEO: nagłówki H1'].append(f'{sciezka}: H1 = {h1}')
        if re.search(r'<form[^>]+class="[^"]*variations_form', h) and 'name="attribute_' not in h:
            problemy['Sklep: produkty z wariantami'].append(f'{sciezka}: brak wyboru wariantu (wagi/rozmiaru) – klient nie może kupić')
        tytuly[t].append(sciezka)
        if d:
            opisy[d].append(sciezka)
        zakazane(sciezka, tekst_widoczny(h) + ' ' + t + ' ' + d)
    for t, l in tytuly.items():
        if t and len(l) > 1:
            problemy['SEO: tytuły'].append(f'ten sam tytuł na {len(l)} stronach: {", ".join(l[:4])}')
    for d, l in opisy.items():
        if len(l) > 1:
            problemy['SEO: opisy'].append(f'ten sam opis na {len(l)} stronach: {", ".join(l[:4])}')
    return set(urls)


# ---------- 2. kompletność mapy (llms.txt = wszystkie produkty i artykuły) ----------
def audyt_llms(urls):
    try:
        st, _, txt, _, hd = pobierz(B + '/llms.txt')
    except Exception as e:
        problemy['llms.txt'].append(f'nie działa: {e}')
        return
    if st != 200 or 'text/plain' not in hd.get('Content-Type', ''):
        problemy['llms.txt'].append(f'kod {st}, typ {hd.get("Content-Type")}')
    linki = re.findall(r'\]\((https://pbfish\.pl/[^)]+)\)', txt)
    prod = [l for l in linki if '/produkt/' in l]
    info['produktów w llms.txt'] = len(prod)
    brak = [l.replace(B, '') for l in linki if ('/produkt/' in l or l.count('/') == 4) and l not in urls and l.rstrip('/') + '/' not in urls
            and 'sitemap' not in l and '/sklep/' not in l]
    for l in brak:
        problemy['Mapa strony: brakujące adresy'].append(l)


# ---------- 3. feed Google ↔ strony produktów ----------
def oferty(o, acc):
    if isinstance(o, dict):
        if o.get('@type') in ('Offer', 'AggregateOffer'):
            acc.append(o)
        for v in o.values():
            oferty(v, acc)
    elif isinstance(o, list):
        for v in o:
            oferty(v, acc)


def audyt_feedu():
    if not TOKEN:
        problemy['Feed Google'].append('brak tokenu feedu – pominięto')
        return
    st, _, xml, _, _ = pobierz(f'{B}/feed-google-{TOKEN}.xml')
    items = list(ET.fromstring(xml.encode()).iter('item'))
    info['pozycji w feedzie Google'] = len(items)
    ids = Counter(i.findtext('g:id', namespaces=NS) for i in items)
    for k, n in ids.items():
        if n > 1:
            problemy['Feed Google'].append(f'{k}: zdublowane id')
    mapa = {'in stock': 'InStock', 'preorder': 'PreOrder', 'out of stock': 'OutOfStock'}
    strony, grupy = {}, defaultdict(list)
    for i in items:
        g = lambda t: (i.findtext('g:' + t, namespaces=NS) or '').strip()
        sku, link, cena, dost, czas = g('id'), i.findtext('link'), g('price'), g('availability'), g('max_handling_time')
        tytul = (i.findtext('title') or '').strip()
        if not g('brand'):
            problemy['Feed Google'].append(f'{sku}: brak marki')
        if len(tytul) > 150 or not tytul:
            problemy['Feed Google'].append(f'{sku}: tytuł {len(tytul)} zn.')
        if dost == 'preorder' and not g('availability_date'):
            problemy['Feed Google'].append(f'{sku}: przedsprzedaż bez daty dostępności')
        if not g('gtin') and g('identifier_exists') != 'no':
            problemy['Feed Google'].append(f'{sku}: brak GTIN i identifier_exists')
        if g('item_group_id'):
            grupy[g('item_group_id')].append((sku, g('size'), g('color')))
        zakazane(f'feed {sku}', tytul + ' ' + (i.findtext('description') or ''))
        baza = link.split('?')[0]
        if baza not in strony:
            acc = []
            try:
                h = pobierz(baza)[2]
                for m in re.findall(r'<script type="application/ld\+json"[^>]*>(.*?)</script>', h, re.S):
                    try:
                        oferty(json.loads(m), acc)
                    except Exception:
                        problemy['Dane strukturalne'].append(f'{baza.replace(B, "")}: błędny JSON-LD')
            except Exception as e:
                problemy['Feed Google'].append(f'{sku}: strona nie działa ({str(e)[:60]})')
            strony[baza] = acc
        acc = strony[baza]
        o = [x for x in acc if str(x.get('sku', '')) == sku] or acc
        pf = float(cena.split()[0]) if cena else -1
        ok_c = any(abs(float(x.get('price', x.get('lowPrice', -1)) or -1) - pf) < 0.01 for x in o)
        ok_d = any(mapa.get(dost, '?') in str(x.get('availability', '')) for x in o)
        hts = {str(x.get('shippingDetails', {}).get('deliveryTime', {}).get('handlingTime', {}).get('maxValue')) for x in o}
        if not (ok_c and ok_d and czas in hts):
            problemy['Feed Google ↔ strona'].append(f'{sku}: feed {cena} / {dost} / {czas} dni – strona: '
                                                    + '; '.join(f'{x.get("price")} {str(x.get("availability", "")).split("/")[-1]}' for x in o[:2]))
    for gid, l in grupy.items():
        if len(l) > 1 and len({(s, c) for _, s, c in l}) < len(l):
            problemy['Feed Google'].append(f'{gid}: warianty bez rozróżnienia (size/color) – {[x[0] for x in l]}')
    # zdjęcia główne
    for i in items:
        img = i.findtext('g:image_link', namespaces=NS)
        try:
            st, _, _, _, hd = pobierz(img, 'HEAD')
            if st != 200 or 'image' not in hd.get('Content-Type', ''):
                raise ValueError(st)
        except Exception as e:
            problemy['Feed Google'].append(f'{i.findtext("g:id", namespaces=NS)}: zdjęcie główne nie działa ({e})')
    # Allegro: klucz typu blaszek w narzędziu Allegro (zatwierdzone mapowanie kategorii)
    try:
        ax = pobierz(f'{B}/feed-allegro-{TOKEN}.xml')[2]
        if 'Wędkarstwo podlodowe &gt; Blachy podlodowe' not in ax and 'Wędkarstwo podlodowe > Blachy podlodowe' not in ax:
            problemy['Feed Allegro'].append('brak typu „Wędkarstwo podlodowe > Blachy podlodowe” – narzędzie Allegro straci mapowanie kategorii blaszek')
        info['pozycji w feedzie Allegro'] = ax.count('<item>')
    except Exception as e:
        problemy['Feed Allegro'].append(f'nie działa: {e}')


# ---------- 4. robots, czas odpowiedzi ----------
def audyt_techniczny():
    rb = pobierz(B + '/robots.txt')[2]
    if 'Sitemap:' not in rb:
        problemy['Technika'].append('robots.txt bez adresu mapy strony')
    if re.search(r'User-agent:\s*\*\s*\n(?:[^\n]*\n)*?Disallow:\s*/\s*$', rb, re.M):
        problemy['Technika'].append('robots.txt blokuje całą stronę!')
    czasy = []
    for _ in range(3):
        czasy.append(pobierz(B + '/')[3])
    info['czas odpowiedzi strony głównej (s)'] = round(min(czasy), 2)
    if min(czasy) > 1.0:
        problemy['Technika'].append(f'wolna odpowiedź serwera: {min(czasy):.2f} s')


# ---------- 5. zrzuty i analiza wyglądu ----------
JS_ANALIZA = """() => {
  const r = {};
  r.szerokosc = document.documentElement.scrollWidth; r.okno = window.innerWidth;
  const widoczne = e => { const b = e.getBoundingClientRect(); const s = getComputedStyle(e); return b.width > 0 && b.height > 0 && s.visibility !== 'hidden' && s.display !== 'none'; };
  r.zle_obrazki = [...document.images].filter(i => widoczne(i) && i.complete && i.naturalWidth === 0 && i.src).map(i => i.src.split('/').pop()).slice(0, 5);
  r.h1 = [...document.querySelectorAll('h1')].filter(widoczne).map(h => h.innerText.trim()).slice(0, 2);
  r.logo = !!document.querySelector('#logo img, .logo img');
  r.menu = !!document.querySelector('.nav, .header-nav, .mobile-nav, [data-open="#main-menu"]');
  r.koszyk = !!document.querySelector('.cart-item, .header-cart-link, .cart-icon');
  r.stopka = !!document.querySelector('footer, #footer, .footer-wrapper');
  r.lcp = Math.round(window.__lcp || 0); r.cls = +(window.__cls || 0).toFixed(3);
  const btn = document.querySelector('button.single_add_to_cart_button');
  if (btn) {
    btn.scrollIntoView({block: 'center'});
    const b = btn.getBoundingClientRect(); const e = document.elementFromPoint(b.left + b.width / 2, b.top + b.height / 2);
    r.przycisk = widoczne(btn); r.przycisk_zaslonietym = e && !btn.contains(e) && e !== btn ? (e.className || e.tagName).toString().slice(0, 60) : '';
  }
  const cena = document.querySelector('.product-info .price, .summary .price');
  r.cena = cena ? cena.innerText.trim().slice(0, 30) : null;
  return r;
}"""
INIT = """window.__lcp=0;window.__cls=0;
new PerformanceObserver(l=>{for(const e of l.getEntries())window.__lcp=e.startTime}).observe({type:'largest-contentful-paint',buffered:true});
new PerformanceObserver(l=>{for(const e of l.getEntries())if(!e.hadRecentInput)window.__cls+=e.value}).observe({type:'layout-shift',buffered:true});"""


def audyt_wygladu():
    from playwright.sync_api import sync_playwright
    produkt = None
    try:
        txt = pobierz(B + '/llms.txt')[2]
        m = re.search(r'\]\((https://pbfish\.pl/produkt/[^)]+)\): [^\n]*dostępny, wysyłka 24 h', txt)
        produkt = m.group(1) if m else None
    except Exception:
        pass
    strony = [('strona główna', B + '/', False)] + ([('karta produktu', produkt, True)] if produkt else [])
    info['karta produktu w teście'] = (produkt or '-').replace(B, '')
    with sync_playwright() as p:
        b = p.chromium.launch()
        for nazwa, url, karta in strony:
            for urz, vp, mob in [('telefon', {'width': 390, 'height': 844}, True), ('komputer', {'width': 1366, 'height': 800}, False)]:
                c = b.new_context(viewport=vp, is_mobile=mob, device_scale_factor=1)
                pg = c.new_page(); pg.add_init_script(INIT)
                bledy, konsola = [], []
                pg.on('pageerror', lambda e: bledy.append(str(e)[:120]))
                pg.on('console', lambda m: konsola.append(m.text[:120]) if m.type == 'error' else None)
                kto = f'{nazwa} ({urz})'
                try:
                    r = pg.goto(url, wait_until='load', timeout=60000)
                    pg.add_style_tag(content='.cmplz-cookiebanner,.cmplz-manage-consent{display:none!important}')
                    pg.wait_for_timeout(2500)
                    plik = f'{OUT}/{"glowna" if not karta else "produkt"}-{urz}.jpg'
                    pg.screenshot(path=plik, type='jpeg', quality=60, full_page=False)
                    for y in range(0, 6000, 700):   # przewinięcie – leniwe obrazki
                        pg.mouse.wheel(0, 700); pg.wait_for_timeout(120)
                    pg.wait_for_timeout(1200)
                    a = pg.evaluate(JS_ANALIZA)
                except Exception as e:
                    problemy['Wygląd'].append(f'{kto}: nie załadowała się ({str(e)[:80]})')
                    c.close(); continue
                if r and r.status != 200:
                    problemy['Wygląd'].append(f'{kto}: kod {r.status}')
                if a['szerokosc'] > a['okno'] + 2:
                    problemy['Wygląd'].append(f'{kto}: strona szersza niż ekran ({a["szerokosc"]} > {a["okno"]} px) – przewijanie w bok')
                if a['zle_obrazki']:
                    problemy['Wygląd'].append(f'{kto}: niewczytane obrazki {a["zle_obrazki"]}')
                for el in ('logo', 'menu', 'koszyk', 'stopka'):
                    if not a[el]:
                        problemy['Wygląd'].append(f'{kto}: brak elementu „{el}”')
                if karta:
                    if len(a['h1']) != 1:
                        problemy['Wygląd'].append(f'{kto}: nagłówek H1 = {a["h1"]}')
                    if not a.get('cena'):
                        problemy['Wygląd'].append(f'{kto}: brak ceny')
                    if not a.get('przycisk'):
                        problemy['Wygląd'].append(f'{kto}: brak przycisku „Dodaj do koszyka”')
                    elif a.get('przycisk_zaslonietym'):
                        problemy['Wygląd'].append(f'{kto}: przycisk koszyka zasłonięty przez „{a["przycisk_zaslonietym"]}”')
                if bledy:
                    problemy['Wygląd'].append(f'{kto}: błędy JavaScript: {bledy[:2]}')
                if a['cls'] > 0.1:
                    problemy['Wygląd'].append(f'{kto}: strona „skacze” przy ładowaniu (CLS {a["cls"]})')
                info[f'LCP {kto} (ms, bez ograniczeń sieci)'] = a['lcp']
                if konsola:
                    info[f'błędy konsoli {kto}'] = konsola[:2]
                c.close()
        b.close()


if __name__ == '__main__':
    start = time.time()
    for krok, f in [('adresy', audyt_stron), ('feed', audyt_feedu), ('technika', audyt_techniczny), ('wygląd', audyt_wygladu)]:
        try:
            wynik = f()
            if krok == 'adresy':
                audyt_llms(wynik)
        except Exception as e:
            problemy['Audyt: błąd skryptu'].append(f'{krok}: {str(e)[:150]}')
    info['czas audytu (s)'] = round(time.time() - start)
    json.dump({'data': time.strftime('%Y-%m-%d %H:%M'), 'problemy': problemy, 'info': info}, open(f'{OUT}/raport.json', 'w'), ensure_ascii=False, indent=1)
    print('problemów:', sum(len(v) for v in problemy.values()), '| sekcje:', {k: len(v) for k, v in problemy.items()})
