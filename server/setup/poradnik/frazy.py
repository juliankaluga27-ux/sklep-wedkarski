#!/usr/bin/env python3
"""Podpowiedzi Google (autouzupełnianie, PL) dla frazy – research słów kluczowych do poradnika.
Użycie: python3 -I frazy.py "jak łowić okonie spod lodu" [więcej fraz...]
Odrzuca frazy o innych rybach niż okoń (zasada sklepu: tylko okoń) i nazwy sklepów/marek obcych."""
import sys, json, time, urllib.request, urllib.parse
SUF = ["", " ", " a", " b", " c", " d", " g", " j", " k", " m", " n", " o", " p", " s", " w", " z", " jak", " jaka", " jaki", " na", " czy", " ile", " kiedy", " gdzie"]
ZLE = ("allegro", "olx", "decathlon", "aliexpress", "mikado", "jaxon", "robinson", "dragon", "lucky john", "rapala", "salmo", "spinmad", "york",
       "szczupak", "sandacz", "leszcz", "płoć", "ploc", "sieja", "sielaw", "karp", "pstrąg", "nas", "tb", "hdd", "anime", "minecraft")
wynik = {}
for s in sys.argv[1:]:
    for x in SUF:
        u = "https://suggestqueries.google.com/complete/search?client=firefox&hl=pl&gl=pl&q=" + urllib.parse.quote(s + x)
        try:
            d = json.loads(urllib.request.urlopen(urllib.request.Request(u, headers={"User-Agent": "Mozilla/5.0"}), timeout=10).read().decode("utf-8", "ignore"))
            for k in d[1]:
                if not any(z in k for z in ZLE): wynik[k] = wynik.get(k, 0) + 1
        except Exception:
            pass
        time.sleep(0.25)
for k in sorted(wynik, key=lambda k: (-wynik[k], k)): print(k)
