# -*- coding: utf-8 -*-
"""Buduje CSV do importu produktów WooCommerce z faktury Straideris STR 20262163.

Użycie: python3 build_feed.py faktura.xlsx wynik.csv   albo   python3 build_feed.py poprzedni.csv wynik.csv
"""
import csv, math, sys
import os
try:
    import openpyxl
except ImportError:
    openpyxl = None
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from seo import enrich

INV = sys.argv[1]
OUT = sys.argv[2]
KURS, VAT, MARZA = 4.5, 1.23, 2.0

def cena_sprzedazy(eur):
    zakup = eur * KURS * VAT
    p = zakup * MARZA
    m = round((p + 0.1) / 5)          # kandydaci: 5m - 0.1  -> x4,90 / x9,90
    s = max(5 * m - 0.1, 4.9)
    return round(zakup, 2), round(s, 2)

IMG = "https://straideris.lt/{}-large_default/{}.jpg"
def imgs(*pairs):
    return ", ".join(IMG.format(i, s) for i, s in pairs)

# ---------- teksty wspólne dla modeli ----------
def tab(rows):
    r = "".join(f"<tr><td><strong>{k}</strong></td><td>{v}</td></tr>" for k, v in rows)
    return f"<h3>Specyfikacja</h3><table>{r}</table>"

def ul(items):
    return "<ul>" + "".join(f"<li>{i}</li>" for i in items) + "</ul>"

BRAND = "Iron Wolf"

def deep_luster(gr, mm, kolor):
    intro = (f"<p><strong>Iron Wolf Deep Luster</strong> to balansówka podlodowa z ciężkim korpusem ze stopu metalu, "
             f"zaprojektowana do łowienia drapieżników spod lodu. Wersja <strong>{gr} g / {mm} mm</strong> w kolorze <strong>{kolor}</strong>. "
             "Dzięki zwartej, ciężkiej sylwetce szybko schodzi na zadaną głębokość i pracuje stabilnie nawet na głębszej wodzie.</p>")
    feats = ul([
        "Szlifowany kryształ na ogonku oraz kryształowe oczka – dodatkowe błyski wabiące ryby",
        "Unikalne wykończenie łączące powłokę UV, luminofor (świeci w ciemności) i brokat",
        "Wytrzymałe, jednolite haki z przodu i z tyłu",
        "Wysokiej jakości plastikowa płetwa ogonowa – stabilna, charakterystyczna praca balansówki po podbiciu",
        "Korpus ze stopu metalu z nadrukiem imitującym rybkę",
    ])
    use = ("<h3>Zastosowanie</h3><p>Okoń, sandacz i szczupak spod lodu. Mniejsze rozmiary sprawdzają się przy aktywnym okoniu "
           "i na płytszej wodzie, większe – na głębokich spadach i przy polowaniu na sandacza. Prowadzenie: podbicie szczytówką "
           "na 20–40 cm, opad i pauza – balansówka zatacza charakterystyczne ósemki.</p>")
    spec = tab([("Marka", BRAND), ("Model", "Deep Luster"), ("Kolor", kolor), ("Waga", f"{gr} g"), ("Długość", f"{mm} mm"),
                ("Korpus", "stop metalu"), ("Wykończenie", "UV + luminofor + brokat"), ("Opakowanie", "1 szt.")])
    short = f"Balansówka podlodowa Iron Wolf Deep Luster {gr} g / {mm} mm, kolor {kolor}. Kryształowy ogonek i oczka, wykończenie UV + luminofor + brokat."
    return intro + feats + use + spec, short

def ice_loke(gr, mm, kolor):
    intro = (f"<p>Klasyczna <strong>balansówka podlodowa Iron Wolf</strong> z serii Ice Loke – sprawdzona przynęta na zimowe drapieżniki. "
             f"Wersja <strong>{gr} g / {mm} mm</strong>, kolor <strong>{kolor}</strong>.</p>")
    feats = ul([
        "Ciężki korpus ze stopu metalu z oryginalnym nadrukiem imitującym rybkę",
        "Grzbiet pokryty brokatem – lepsza widoczność przynęty w wodzie",
        "Wysokiej jakości plastikowa płetwa ogonowa zapewnia stabilność i charakterystyczną pracę",
        "Haki z przodu i z tyłu",
    ])
    use = ("<h3>Zastosowanie</h3><p>Okoń, sandacz, szczupak. Rozmiar 7 g / 49,2 mm to uniwersalny wybór na okonia i płytszą wodę, "
           "12 g / 59,3 mm – na większą głębokość, mocniejszy uciąg i większe drapieżniki.</p>")
    spec = tab([("Marka", BRAND), ("Seria", "Ice Loke"), ("Kolor", kolor), ("Waga", f"{gr} g"), ("Długość", f"{mm} mm"),
                ("Korpus", "stop metalu"), ("Opakowanie", "1 szt.")])
    short = f"Balansówka podlodowa Iron Wolf Ice Loke {gr} g / {mm} mm, kolor {kolor}. Brokatowy grzbiet, plastikowa płetwa ogonowa."
    return intro + feats + use + spec, short

def blacha(model, gr, mm, kolor, extra=""):
    intro = (f"<p><strong>Iron Wolf {model}</strong> to blacha podlodowa (błystka pionowa) do łowienia metodą podrywki spod lodu. "
             f"Wersja <strong>{gr} g / {mm} mm</strong>, kolor <strong>{kolor}</strong>. {extra}</p>")
    feats = ul([
        "Korpus z wysokiej jakości metalu z dopracowanym, charakterystycznym malowaniem",
        "Elementy kolorystyczne z powłoką UV – lepiej widoczne na głębokości i przy słabym świetle",
        "Mocne kółka łącznikowe i ostra, wytrzymała stalowa kotwiczka",
        "Charakterystyczna, wabiąca praca na opadzie",
    ])
    use = ("<h3>Zastosowanie</h3><p>Okoń, sandacz i szczupak spod lodu. Prowadzenie: krótkie podbicie, swobodny opad na luźnej "
           "żyłce i pauza – większość brań następuje na opadzie lub tuż po zatrzymaniu przynęty.</p>")
    spec = tab([("Marka", BRAND), ("Model", model), ("Kolor", kolor), ("Waga", f"{gr} g"), ("Długość", f"{mm} mm"),
                ("Powłoka", "UV"), ("Opakowanie", "1 szt.")])
    short = f"Blacha podlodowa Iron Wolf {model} {gr} g / {mm} mm, kolor {kolor}. Metalowy korpus, detale UV, mocna kotwiczka."
    return intro + feats + use + spec, short

def rock(gr, mm, kolor, kolor_opis=""):
    extra = ("Klasyczna, unowocześniona sylwetka i solidne wykonanie. "
             + ("Rozmiar 4 g / 38 mm sprawdza się na płytszej wodzie (do ok. 3–4 m) i przy okoniu." if gr == 4
                else "Rozmiar 7 g / 48 mm przeznaczony jest na głębsze miejsca, większe okonie oraz sandacza i szczupaka."))
    if kolor_opis:
        kolor = f"{kolor} ({kolor_opis})"
    return blacha("Rock", gr, mm, kolor, extra)

# ---------- produkty: SKU -> dane ----------
P = {}
def add(sku, name, cat, desc_short, images, weight=None, src=""):
    d, s = desc_short
    P[sku] = dict(name=name, cat=cat, desc=d, short=s, images=images, weight=weight, src=src)

CAT_BAL = "Wędkarstwo podlodowe > Balansówki"
CAT_BL = "Wędkarstwo podlodowe > Blachy podlodowe"
CAT_ROD = "Wędkarstwo podlodowe > Wędki podlodowe"
CAT_VIB = "Wędkarstwo podlodowe > Przynęty VIB"
CAT_REEL = "Wędkarstwo podlodowe > Kołowrotki podlodowe"
CAT_BOX = "Akcesoria wędkarskie > Pudełka wędkarskie"

TG = imgs((115963, "blizge-iron-wolf-deep-luster-tg"), (115964, "blizge-iron-wolf-deep-luster-tg"), (115965, "blizge-iron-wolf-deep-luster-tg"))
add("BL-DL04TG", "Balansówka podlodowa Iron Wolf Deep Luster 4 g 33 mm – kolor TG", CAT_BAL, deep_luster(4, 33, "TG"), TG)
add("BL-DL07TG", "Balansówka podlodowa Iron Wolf Deep Luster 7 g 42 mm – kolor TG", CAT_BAL, deep_luster(7, 42, "TG"), TG)
add("BL-DL11TG", "Balansówka podlodowa Iron Wolf Deep Luster 11 g 50 mm – kolor TG", CAT_BAL, deep_luster(11, 50, "TG"), TG)
add("BL-DL11PMY", "Balansówka podlodowa Iron Wolf Deep Luster 11 g 50 mm – kolor PMY", CAT_BAL, deep_luster(11, 50, "PMY"),
    imgs((117811, "svytuokle-balansyras-iron-wolf-deep-luster-pm"), (204265, "svytuokle-balansyras-iron-wolf-deep-luster-pm"), (204264, "svytuokle-balansyras-iron-wolf-deep-luster-pm")))
add("BL-DL11TGX", "Balansówka podlodowa Iron Wolf Deep Luster 11 g 50 mm – kolor TGX", CAT_BAL, deep_luster(11, 50, "TGX"),
    imgs((117803, "svytuokle-balansyras-iron-wolf-deep-luster-tgx"), (204267, "svytuokle-balansyras-iron-wolf-deep-luster-tgx"), (204266, "svytuokle-balansyras-iron-wolf-deep-luster-tgx")))

add("BL-RC04CS", "Blacha podlodowa Iron Wolf Rock 4 g 38 mm – kolor CS", CAT_BL, rock(4, 38, "CS", "miedź/srebro"),
    imgs((151814, "blizge-iron-wolf-rock-7g-48mm-cs")))
add("BL-RC04SG", "Blacha podlodowa Iron Wolf Rock 4 g 38 mm – kolor SG", CAT_BL, rock(4, 38, "SG"),
    imgs((151839, "blizge-iron-wolf-rock-7g-48mm-sgr")))
add("BL-RC07SGR", "Blacha podlodowa Iron Wolf Rock 7 g 48 mm – kolor SGR", CAT_BL, rock(7, 48, "SGR", "srebro/złoto/czerwony"),
    imgs((151855, "blizge-iron-wolf-rock-7g-48mm-sg")))
add("BL-RU07SC", "Blacha podlodowa Iron Wolf Rumba 7 g 43 mm – kolor SC", CAT_BL,
    blacha("Rumba", 7, 43, "SC", "Zwarta, ciężka blacha o krótkiej sylwetce – szybko schodzi w dół i dobrze trzyma się w toni."),
    imgs((151791, "blizge-iron-wolf-rumba-7g-43mm-sc")))
SAL = "Wydłużona, smukła sylwetka – przy opadzie szeroko odchodzi na boki i przeczesuje większy obszar pod przerębelą."
add("BL-SA06SB", "Blacha podlodowa Iron Wolf Salsa 6 g 64 mm – kolor SB", CAT_BL, blacha("Salsa", 6, 64, "SB", SAL),
    imgs((115939, "blizge-iron-wolf-salsa-6g-64mm-sb"), (115940, "blizge-iron-wolf-salsa-6g-64mm-sb")))
add("BL-SA06SR", "Blacha podlodowa Iron Wolf Salsa 6 g 64 mm – kolor SR", CAT_BL, blacha("Salsa", 6, 64, "SR", SAL),
    imgs((115941, "blizge-iron-wolf-salsa-6g-64mm-sr"), (115942, "blizge-iron-wolf-salsa-6g-64mm-sr")))
add("BL-SA06SRY", "Blacha podlodowa Iron Wolf Salsa 6 g 64 mm – kolor SRY", CAT_BL, blacha("Salsa", 6, 64, "SRY", SAL),
    imgs((115943, "blizge-iron-wolf-salsa-6g-64mm-sry"), (115944, "blizge-iron-wolf-salsa-6g-64mm-sry")))
SW = "Blacha o wyważonej sylwetce, która na opadzie wyraźnie kołysze się i błyska – świetna do wyszukiwania aktywnych ryb."
add("BL-SW07CG", "Blacha podlodowa Iron Wolf Swing 6 g 54 mm – kolor CG", CAT_BL, blacha("Swing", 6, 54, "CG", SW),
    imgs((152211, "blizge-iron-wolf-swing-6g-54mm-cg")))
add("BL-SW07CR", "Blacha podlodowa Iron Wolf Swing 6 g 54 mm – kolor CR", CAT_BL, blacha("Swing", 6, 54, "CR", SW),
    imgs((115946, "blizge-iron-wolf-swing-6g-54mm-cr"), (115947, "blizge-iron-wolf-swing-6g-54mm-cr")))
add("BL-SW07MIX", "Blacha podlodowa Iron Wolf Swing 6 g 54 mm – kolor MIX", CAT_BL, blacha("Swing", 6, 54, "MIX", SW),
    imgs((152205, "blizge-iron-wolf-swing-6g-54mm-mix")))
add("BL-SW07SB", "Blacha podlodowa Iron Wolf Swing 6 g 54 mm – kolor SB", CAT_BL, blacha("Swing", 6, 54, "SB", SW),
    imgs((115952, "blizge-iron-wolf-swing-6g-54mm-sb"), (115953, "blizge-iron-wolf-swing-6g-54mm-sb")))
TA = "Ręcznie wykańczana blacha o średniej długości – uniwersalna na okonia i sandacza, dobrze pracuje także przy mocniejszym podbiciu."
add("BL-TA07RY", "Blacha podlodowa Iron Wolf Tango 7 g 52 mm – kolor RY", CAT_BL, blacha("Tango", 7, 52, "RY", TA),
    imgs((152217, "ziemine-blizge-iron-wolf-tango-7-g-52-mm-ry")))
add("BL-TA07SR", "Blacha podlodowa Iron Wolf Tango 7 g 52 mm – kolor SR", CAT_BL, blacha("Tango", 7, 52, "SR", TA),
    imgs((115892, "blizge-iron-wolf-tango-7g-52mm-sr"), (115894, "blizge-iron-wolf-tango-7g-52mm-sr")))

NA = imgs((118031, "svytuokle-balansyras-iron-wolf-na"))
TB = imgs((117817, "svytuokle-balansyras-iron-wolf-deep-luster-tb"))
TN = imgs((118087, "svytuokle-balansyras-iron-wolf-tn"))
TX = imgs((118073, "svytuokle-balansyras-iron-wolf-tx"))
NK = imgs((118041, "svytuokle-balansyras-iron-wolf-nk"))
for sku, col, im in [("BZ-4492NA", "NA", NA), ("BZ-4492TB", "TB", TB), ("BZ-4492TN", "TN", TN), ("BZ-4492TX", "TX", TX)]:
    add(sku, f"Balansówka podlodowa Iron Wolf Ice Loke 7 g 49,2 mm – kolor {col}", CAT_BAL, ice_loke(7, "49,2", col), im)
for sku, col, im in [("BZ-4593NA", "NA", NA), ("BZ-4593NK", "NK", NK), ("BZ-4593TN", "TN", TN), ("BZ-4593TX", "TX", TX)]:
    add(sku, f"Balansówka podlodowa Iron Wolf Ice Loke 12 g 59,3 mm – kolor {col}", CAT_BAL, ice_loke(12, "59,3", col), im)

def box(nazwa, wym, opis, typ):
    d = (f"<p><strong>{nazwa}</strong> o wymiarach <strong>{wym} cm</strong>. {opis}</p>"
         + ul(["Przegródki pozwalają rozdzielić przynęty i zapobiegają plątaniu się kotwiczek",
               "Kompaktowy rozmiar – mieści się w skrzynce wędkarskiej lub plecaku",
               "Lekkie tworzywo sztuczne"])
         + tab([("Typ", typ), ("Wymiary", f"{wym} cm"), ("Opakowanie", "1 szt.")]))
    return d, f"{nazwa} {wym} cm – do uporządkowanego przechowywania przynęt."

add("DEZ-041-C", "Pudełko wędkarskie dwustronne na woblery 27,5 x 18,5 x 5 cm", CAT_BOX,
    box("Dwustronne pudełko na woblery", "27,5 x 18,5 x 5,0",
        "Pojemne pudełko otwierane z dwóch stron – pozwala trzymać sporo woblerów, VIB-ów i balansówek w osobnych przegródkach, bez plątania się kotwiczek.",
        "dwustronne, z przegródkami"),
    imgs((180386, "dvipuse-dezute-vobleriams-275x185x50cm-2")))
add("DEZ-045-C", "Pudełko wędkarskie na przynęty i drobne akcesoria 19,5 x 11,5 x 3,7 cm", CAT_BOX,
    box("Pudełko na przynęty i drobne akcesoria", "19,5 x 11,5 x 3,7",
        "Poręczne pudełko na blachy, balansówki, mormyszki, haczyki, krętliki i inne drobiazgi wędkarskie.",
        "jednostronne, z przegródkami"),
    imgs((185918, "dezute-masalams-zukles-smulkmenoms-195x115x370cm")))
add("DEZ-067-C", "Pudełko wędkarskie dwustronne na VIB-y, woblery i balansówki 19,7 x 13,5 x 3,5 cm", CAT_BOX,
    box("Dwustronne pudełko na VIB-y, woblery i balansówki", "19,7 x 13,5 x 3,5",
        "Kompaktowe pudełko otwierane z obu stron, dopasowane do zimowych przynęt: VIB-ów, balansówek i małych woblerów.",
        "dwustronne, z przegródkami"),
    imgs((180325, "dvipuse-dezute-vibams-vobleriams-balansyrams-197x135x350cm-3")))

def rod(name_model, intro, feats, rows, short):
    d = f"<p>{intro}</p>" + ul(feats) + tab(rows)
    return d, short

add("MEZ-2627075-L", "Wędka podlodowa Nanocristal 75 cm L", CAT_ROD,
    rod("Nanocristal 75 L",
        "<strong>Nanocristal 75 L</strong> to lekka wędka podlodowa o długości 75 cm, z jednoczęściowym blankiem i szczytówką z włókna szklanego – "
        "lekką, a przy tym odporną na uszkodzenia w niskich temperaturach. Spłaszczona szczytówka może pełnić funkcję kiwoka.",
        ["Jednoczęściowy blank, szczytówka z włókna szklanego",
         "Spłaszczona, czuła szczytówka – pełni rolę sygnalizatora brań",
         "Przelotki z wkładkami SiC",
         "Rękojeść z korka z elementami EVA – ciepła i pewna w dłoni",
         "Uchwyt do zaczepienia przynęty"],
        [("Długość", "75 cm"), ("Moc", "L (light)"), ("Szczytówka", "włókno szklane, spłaszczona"),
         ("Rękojeść", "korek + EVA"), ("Przelotki", "SiC")],
        "Wędka podlodowa Nanocristal 75 cm L – szklana, spłaszczona szczytówka jako kiwok, korkowa rękojeść, przelotki SiC."),
    "")
add("MEZ-BAL-M", "Wędka podlodowa Bałałajka Medium 36 cm 17 g do mormyszki bez przynęty", CAT_ROD,
    rod("Balalaika M",
        "Klasyczna wędka podlodowa typu <strong>bałałajka</strong> o długości 36 cm i wadze zaledwie 17 g, w twardości Medium. "
        "Przeznaczona do łowienia na mormyszkę bez przynęty (tzw. bezprzynętówkę) – wygodna obsługa jedną ręką i pełna kontrola nad grą mormyszki.",
        ["Konstrukcja „bałałajka” z wbudowaną szpulką na żyłkę",
         "Lekka – tylko 17 g, ręka nie męczy się podczas całodziennego łowienia",
         "Twardość Medium – do nieco cięższych mormyszek i większych okoni",
         "Kompaktowa – łatwo zmieścić kilka sztuk w skrzynce"],
        [("Długość", "36 cm"), ("Waga", "17 g"), ("Twardość", "Medium"), ("Przeznaczenie", "mormyszka bez przynęty, okoń, płoć")],
        "Wędka podlodowa typu bałałajka 36 cm / 17 g, twardość Medium – do łowienia na mormyszkę bez przynęty."),
    "")
add("MEZ-IWC2460ML", "Wędka podlodowa Iron Wolf Ice Compact ML 60 cm (24\")", CAT_ROD,
    rod("Ice Compact",
        "<strong>Iron Wolf Ice Compact</strong> to wędka podlodowa o mocy medium-light (ML) i długości 60 cm, przeznaczona do łowienia okoni i mniejszych szczupaków spod lodu. "
        "Kompaktowa, rozkładana konstrukcja ułatwia transport.",
        ["Blank z wysokomodułowego włókna węglowego",
         "Kompaktowa, rozkładana konstrukcja",
         "Rezonujący uchwyt kołowrotka – lepsze przenoszenie sygnałów brań",
         "Rękojeść z pianki EVA i gumokorka"],
        [("Marka", BRAND), ("Długość", "60 cm (24\")"), ("Moc", "ML (medium-light)"), ("Blank", "carbon high-modulus"),
         ("Rękojeść", "EVA + gumokorek"), ("Przeznaczenie", "okoń, mniejszy szczupak, blachy, balansówki")],
        "Wędka podlodowa Iron Wolf Ice Compact ML 60 cm – carbon, rozkładana, rezonujący uchwyt kołowrotka."),
    "")
add("MEZ-IWM3075UL", "Wędka Iron Wolf Muikko UL 75 cm (30\") na sielawę i sieję", CAT_ROD,
    rod("Muikko UL",
        "<strong>Iron Wolf Muikko</strong> to specjalistyczna wędka do łowienia <strong>sielawy</strong> z łodzi i spod lodu. Doskonale sprawdzi się także przy sieji, "
        "pstrągu tęczowym i potokowym.",
        ["Blank z monolitu 100% włókna węglowego",
         "Bardzo czuła, płaska szczytówka – zastępuje kiwok",
         "Progresywna akcja, łagodnie amortyzująca delikatny pyszczek sielawy",
         "Ergonomiczny uchwyt kołowrotka, rękojeść z korka"],
        [("Marka", BRAND), ("Długość", "75 cm (30\")"), ("Moc", "UL (ultra light)"), ("Blank", "monolit 100% carbon"),
         ("Akcja", "progresywna"), ("Rękojeść", "korek"), ("Przeznaczenie", "sielawa, sieja, pstrąg")],
        "Specjalistyczna wędka Iron Wolf Muikko UL 75 cm – monolit carbon, płaska szczytówka zamiast kiwoka, na sielawę i sieję."),
    "")
add("MEZ-MUL75H", "Wędka podlodowa Iron Wolf Multi Ice Hard 75 cm z 2 szczytówkami", CAT_ROD,
    rod("Multi Ice Hard",
        "<strong>Iron Wolf Multi Ice Hard</strong> to uniwersalna wędka podlodowa o długości 75 cm z dwiema wymiennymi szczytówkami o różnej sztywności – "
        "jedna wędka do różnych metod i przynęt.",
        ["Blank z włókna węglowego T24",
         "Wzmocniona szczytówka z włókna szklanego",
         "W komplecie 2 szczytówki o różnej sztywności",
         "Lekki, węglowy uchwyt kołowrotka z rezonatorem",
         "Ażurowa rękojeść EVA typu „Skeleton”"],
        [("Marka", BRAND), ("Długość", "75 cm"), ("Moc", "Hard"), ("Blank", "carbon T24 + szczytówka z włókna szklanego"),
         ("Szczytówki w zestawie", "2 szt."), ("Rękojeść", "EVA Skeleton")],
        "Uniwersalna wędka podlodowa Iron Wolf Multi Ice Hard 75 cm – carbon T24, 2 szczytówki w zestawie, rękojeść EVA Skeleton."),
    "")
add("MEZ-S2SPOT28", "Wędka Iron Wolf S2-Spot 71 cm (28\") na sieję i sielawę", CAT_ROD,
    rod("S2-Spot",
        "<strong>Iron Wolf S2-Spot</strong> to odświeżona, specjalistyczna wędka do łowienia sieji, palii i sielawy. Bardzo czuła, z wyraźnie widoczną szczytówką.",
        ["Nowy typ uchwytu kołowrotka",
         "Jaskrawa kulka na szczytówce – łatwiejsze dostrzeżenie brania",
         "Rękojeść z pianki EVA",
         "Lekka i czuła – do delikatnych zestawów"],
        [("Marka", BRAND), ("Długość", "71 cm (28\")"), ("Ciężar wyrzutu", "do 3 g"), ("Rękojeść", "EVA"),
         ("Przeznaczenie", "sieja, palia, sielawa, stynka")],
        "Specjalistyczna wędka Iron Wolf S2-Spot 71 cm (28\"), test do 3 g – na sieję, palię i sielawę."),
    "")
add("MEZ-SSPOT24C-MF", "Wędka podlodowa Iron Wolf S-Spot-C 60 cm Hi-Carbon", CAT_ROD,
    rod("S-Spot-C",
        "<strong>Iron Wolf S-Spot-C</strong> to sportowa wędka podlodowa na okonia, do lekkich i średnich blach oraz balansówek. "
        "Monolit z włókna węglowego zapewnia lekkość, sztywność i świetne przenoszenie sygnałów.",
        ["Blank: monolit 100% włókna węglowego (Hi-Carbon)",
         "Waga tylko 35 g",
         "Szybka akcja – skuteczne zacięcie",
         "Rękojeść wyprofilowana tak, by palec wskazujący dotykał blanku – czujesz pracę przynęty i najdelikatniejsze brania",
         "Bardzo czuła szczytówka"],
        [("Marka", BRAND), ("Długość", "60 cm (24\")"), ("Waga", "35 g"), ("Akcja", "szybka (fast)"),
         ("Blank", "monolit 100% carbon"), ("Zalecane przynęty", "balansówki i blachy 2–5 cm, VIB 5–10 g")],
        "Wędka podlodowa Iron Wolf S-Spot-C 60 cm – monolit carbon, 35 g, szybka akcja, bezpośredni kontakt palca z blankiem."),
    "")
add("MEZ-SSPOT24MF", "Wędka podlodowa Iron Wolf S-Spot 61 cm (24\") Hi-Carbon Extremely Sensitive", CAT_ROD,
    rod("S-Spot",
        "<strong>Iron Wolf S-Spot 24\"</strong> to ultralekka wędka podlodowa z włókna węglowego 40T, stworzona do małych przynęt i delikatnie biorących ryb.",
        ["Blank z włókna węglowego 40T",
         "Waga tylko 37 g",
         "Szybka akcja i bardzo wysoka czułość",
         "Lekka rękojeść bez neoprenu – nie obciąża wędki i nie tłumi sygnałów brań"],
        [("Marka", BRAND), ("Długość", "61 cm (24\")"), ("Waga", "37 g"), ("Akcja", "szybka (fast)"),
         ("Blank", "carbon 40T"), ("Przeznaczenie", "małe blachy, balansówki, okoń")],
        "Ultralekka wędka podlodowa Iron Wolf S-Spot 24\" – carbon 40T, 37 g, szybka akcja, ekstremalnie czuła."),
    "")
add("SWD-2627551", "Wędka podlodowa Siweida Ice Doctor Light 45 cm", CAT_ROD,
    rod("Ice Doctor Light",
        "<strong>Ice Doctor Light</strong> to dwuczęściowa wędka podlodowa do lekkich przynęt od 0,7 g. Bardzo czuła szczytówka sprawia, że kiwok nie jest potrzebny.",
        ["Dwuczęściowa, składana konstrukcja",
         "Dolnik z dodatkiem węgla, szczytówka z włókna szklanego",
         "Dwie główne przelotki jednostopkowe SiC, specjalne zimowe przelotki na szczytówce",
         "Rękojeść pokryta neoprenem – ciepła w dotyku",
         "Do przynęt od 0,7 g"],
        [("Długość", "45 cm"), ("Waga", "ok. 40 g"), ("Ciężar przynęty", "od 0,7 g"), ("Konstrukcja", "2-częściowa"),
         ("Rękojeść", "neopren")],
        "Dwuczęściowa wędka podlodowa Ice Doctor Light 45 cm – przynęty od 0,7 g, czuła szczytówka bez kiwoka, neoprenowa rękojeść."),
    "")

add("RIT-UL080", "Kołowrotek Iron Wolf Ultra 800 5+1BB – tylko 109 g", CAT_REEL,
    rod("Ultra 800",
        "<strong>Iron Wolf Ultra 800</strong> to ultralekki kołowrotek o wadze zaledwie 109 g – do wędkarstwa podlodowego, mikro-spinningu, "
        "łowienia na mormyszkę i sielawy. Płynna praca także w niskich temperaturach.",
        ["Korpus i rotor z włókna węglowego",
         "Toczona, metalowa szpula",
         "Wkręcana, jednolita korbka",
         "Natychmiastowa blokada wstecznego obrotu",
         "Przedni hamulec, 5+1 łożysk"],
        [("Marka", BRAND), ("Rozmiar", "800"), ("Waga", "109 g"), ("Przełożenie", "5,2:1"), ("Łożyska", "5+1"),
         ("Maks. siła hamulca", "4 kg"), ("Hamulec", "przedni"), ("Korpus/rotor", "carbon")],
        "Ultralekki kołowrotek Iron Wolf Ultra 800 – 109 g, carbon, 5+1 łożysk, przełożenie 5,2:1, hamulec 4 kg."),
    imgs((195205, "rite-iron-wolf-ultra-svoris-tik-109g")))

def vib(model, mm, gr, kolor, intro, feats, rows_extra, short):
    d = (f"<p>{intro}</p>" + ul(feats)
         + "<h3>Zastosowanie</h3><p>VIB świetnie sprawdza się zimą spod lodu oraz latem z łodzi w pionie. Prowadzenie: energiczne podbicie, "
           "przynęta wibruje w górę i zatacza łuk na opadzie – brania najczęściej na opadzie i w pauzie.</p>"
         + tab([("Marka", BRAND), ("Model", model), ("Kolor", kolor), ("Długość", f"{mm} mm"), ("Waga", f"{gr} g")] + rows_extra))
    return d, short

add("VIB-042C", "Przynęta VIB Iron Wolf Zander Master 63 mm 9,5 g – kolor C", CAT_VIB,
    vib("Zander Master", 63, "9,5", "C",
        "<strong>Iron Wolf Zander Master</strong> to tonący VIB (cykada) przeznaczony głównie do łowienia sandacza, skuteczny także na okonia i szczupaka.",
        ["Korpus z wysokiej jakości tworzywa z wabiącym, rybim malowaniem",
         "Dobrze pracuje zarówno przy podbiciu, jak i na opadzie",
         "Zasięg łuku na opadzie zależy od siły i szybkości podbicia",
         "Mocne kółka łącznikowe i stalowe kotwiczki"],
        [("Typ", "tonący"), ("Opakowanie", "1 szt.")],
        "Tonący VIB Iron Wolf Zander Master 63 mm / 9,5 g, kolor C – na sandacza, okonia i szczupaka."),
    imgs((187017, "vib-iron-wolf-zander-master-63mm-95g-c")))
add("VIB-063H", "Przynęta VIB Iron Wolf Deep Master 63 mm 13 g – kolor H", CAT_VIB,
    vib("Deep Master", 63, 13, "H",
        "<strong>Iron Wolf Deep Master</strong> to stosunkowo ciężki VIB do łowienia na większych głębokościach – zarówno zimą, jak i latem.",
        ["Ciężki korpus – szybko schodzi na dno nawet na głębokiej wodzie",
         "Wyraźna wibracja przyciągająca ryby z większej odległości",
         "Skuteczny na jazgarza, okonia i sandacza"],
        [("Typ", "tonący"), ("Opakowanie", "1 szt.")],
        "Ciężki VIB Iron Wolf Deep Master 63 mm / 13 g, kolor H – do łowienia na dużych głębokościach."),
    imgs((180676, "vib-iron-wolf-deep-master-63mm83mm-h")))

ROD_IMG = {
    "MEZ-2627075-L": "https://media.ox.ee/pictures/scaled/ccd/3204069_800x600_b.jpg",
    "MEZ-BAL-M": imgs((186120, "ziemine-bemasaline-meskerele-balalaika-medium-36cm-17g")),
    "MEZ-IWC2460ML": imgs((203629, "zieminis-spiningelis-iron-wolf-ice-compact-ml-60cm")),
    "MEZ-IWM3075UL": imgs((203605, "specializuota-meskerele-iron-wolf-muikko-skirta-seliavu-zuklei-75cm")),
    "MEZ-MUL75H": imgs((197649, "rd-ziemine-meskere-2-galiukai-75cm")),
    "MEZ-S2SPOT28": imgs((204174, "specializuota-meskerele-iron-wolf-s2-spot-syku-paliju-ir-seliavu-zuklei-28-71cm")),
    "MEZ-SSPOT24C-MF": imgs((197621, "ziemine-meskerele-iron-wolf-s-spot-c-60cm-hi-carbon")),
    "MEZ-SSPOT24MF": imgs((197624, "ziemine-meskere-s-spot-24-hi-carbon")),
    "SWD-2627551": imgs((115245, "ice-doctor-55l-55cm"), (115246, "ice-doctor-55l-55cm"), (115248, "ice-doctor-55l-55cm")),
}
for k, v in ROD_IMG.items():
    P[k]["images"] = v

# ---------- czytanie faktury (xlsx) albo poprzedniego CSV (ceny z kolumny Meta: _cena_zakupu_netto_eur) ----------
rows = []
if INV.lower().endswith(".csv"):
    for r in csv.DictReader(open(INV, encoding="utf-8-sig")):
        rows.append((r["SKU"], r["Name"], 1, float(r["Meta: _cena_zakupu_netto_eur"])))
else:
    wb = openpyxl.load_workbook(INV, data_only=False)
    ws = wb.active
    for r in ws.iter_rows(min_row=19, max_col=8, values_only=True):
        no, sku, nm, unit, qty, _, price, _ = r
        if isinstance(no, str) and no.startswith("Viso"):
            break
        if not sku or not isinstance(qty, (int, float)) or qty <= 0 or str(sku) == "ZX-SIUNTA":
            continue
        rows.append((str(sku), nm, qty, float(price)))

missing = [s for s, *_ in rows if s not in P]
assert not missing, missing

HDR = ["Type", "SKU", "Name", "Published", "Is featured?", "Visibility in catalog", "Short description", "Description",
       "Tax status", "Tax class", "In stock?", "Stock", "Backorders allowed?", "Sold individually?",
       "Regular price", "Categories", "Tags", "Images",
       "Attribute 1 name", "Attribute 1 value(s)", "Attribute 1 visible", "Attribute 1 global",
       "Meta: _cena_zakupu_netto_eur", "Meta: _cena_zakupu_brutto_pln",
       "Meta: _yoast_wpseo_title", "Meta: _yoast_wpseo_metadesc", "Meta: _yoast_wpseo_focuskw",
       "Meta: rank_math_title", "Meta: rank_math_description", "Meta: rank_math_focus_keyword"]
out = []
for sku, nm, qty, eur in rows:
    p = P[sku]
    zak, sprz = cena_sprzedazy(eur)
    e = enrich(sku, p)
    tags = ""   # znaczniki wyłączone (decyzja 2026-11-30): nie pomagają w SEO, tworzą puste strony /tag/
    iw = "Iron Wolf" in p["name"]
    out.append({
        "Type": "simple", "SKU": sku, "Name": e["name"], "Published": 1, "Is featured?": 0,
        "Visibility in catalog": "visible", "Short description": p["short"], "Description": e["desc"],
        "Tax status": "taxable", "Tax class": "", "In stock?": 1, "Stock": "", "Backorders allowed?": 0,
        "Sold individually?": 0, "Regular price": f"{sprz:.2f}", "Categories": p["cat"], "Tags": tags,
        "Images": p["images"],
        "Meta: _yoast_wpseo_title": e["seo_title"], "Meta: _yoast_wpseo_metadesc": e["meta"], "Meta: _yoast_wpseo_focuskw": e["focus"],
        "Meta: rank_math_title": e["seo_title"], "Meta: rank_math_description": e["meta"], "Meta: rank_math_focus_keyword": e["focus"],
        "Attribute 1 name": "Marka" if iw else "", "Attribute 1 value(s)": "Iron Wolf" if iw else "",
        "Attribute 1 visible": 1 if iw else "", "Attribute 1 global": 1 if iw else "",
        "Meta: _cena_zakupu_netto_eur": f"{eur:.2f}", "Meta: _cena_zakupu_brutto_pln": f"{zak:.2f}",
    })

with open(OUT, "w", newline="", encoding="utf-8-sig") as f:
    w = csv.DictWriter(f, fieldnames=HDR, quoting=csv.QUOTE_ALL)
    w.writeheader()
    w.writerows(out)
print(len(out), "produktów zapisano")
for o in out:
    print(f'{o["SKU"]:16} {o["Meta: _cena_zakupu_netto_eur"]:>6} EUR  zakup {o["Meta: _cena_zakupu_brutto_pln"]:>7}  sprz {o["Regular price"]:>7}  img={"T" if o["Images"] else "-"}')
