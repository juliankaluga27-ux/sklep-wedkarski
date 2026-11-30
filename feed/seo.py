# -*- coding: utf-8 -*-
"""Warstwa SEO: nazwy z frazami, rozbudowane opisy z FAQ, meta dla Yoast / Rank Math."""
import re

def _faq(items):
    h = "<h3>Najczęstsze pytania</h3>"
    for q, a in items:
        h += f"<p><strong>{q}</strong><br>{a}</p>"
    return h

FAQ = {
    "Balansówki": [
        ("Jaki rozmiar balansówki wybrać?",
         "Lżejsze balansówki (4–7 g) sprawdzają się na płytszej wodzie do ok. 4–5 m i przy aktywnym okoniu. "
         "Cięższe (11–12 g) szybciej docierają na głębokie spady, lepiej trzymają pion przy uciągu i chętniej biorą je sandacz oraz szczupak."),
        ("Na jaką wędkę i żyłkę łowić balansówką?",
         "Najlepiej na sztywniejszą wędkę podlodową 50–75 cm o szybkiej akcji, z żyłką 0,14–0,20 mm albo cienką plecionką z przyponem z fluorocarbonu. "
         "Tam, gdzie żeruje szczupak, warto dodać przypon wolframowy."),
        ("Jak prowadzić balansówkę spod lodu?",
         "Podbij przynętę szczytówką o 20–40 cm, opuść ją na napiętej żyłce i odczekaj kilka sekund w bezruchu. "
         "Balansówka zatoczy łuk i wróci pod przerębel – najwięcej brań jest w pauzie po opadzie."),
    ],
    "Blachy podlodowe": [
        ("Jak łowić na blachę podlodową?",
         "Klasyczna podrywka: krótkie, energiczne podbicie, swobodny opad na luźnej żyłce i pauza. "
         "Uderzanie blachą o dno i podbijanie tuż nad nim dodatkowo wzbija zmętnienie, które przyciąga okonie."),
        ("Jaką żyłkę stosować do blach?",
         "Na okonia wystarczy żyłka 0,12–0,16 mm lub cienka plecionka z przyponem z fluorocarbonu. "
         "Na sandacza i szczupaka lepiej sięgnąć po 0,18–0,22 mm."),
        ("Który kolor wybrać?",
         "W czystej wodzie i w słoneczne dni lepiej sprawdzają się kolory srebrne i naturalne, w mętnej wodzie i przy słabym świetle – złoto, miedź i kolory z UV. "
         "Warto mieć kilka kolorów i zmieniać je, gdy ryby przestają brać."),
    ],
    "Przynęty VIB": [
        ("Na jaką wędkę łowić VIB-ami spod lodu?",
         "Na sztywną, krótką wędkę podlodową o szybkiej akcji, przystosowaną do cięższych przynęt, np. Iron Wolf S-Spot-C. "
         "Miękka wędka gasi pracę cykady i utrudnia zacięcie."),
        ("Czy VIB sprawdzi się latem?",
         "Tak. VIB to świetna przynęta do łowienia w pionie z łodzi na sandacza i okonia oraz do rzutów na dalekie odległości."),
        ("Jak prowadzić VIB?",
         "Energiczne podbicie na 30–60 cm, żeby przynęta zawibrowała, potem kontrolowany opad i pauza. "
         "Brania najczęściej zdarzają się na opadzie – obserwuj żyłkę i szczytówkę."),
    ],
    "Wędki podlodowe": [
        ("Jak dobrać wędkę podlodową?",
         "Krótkie, czułe wędki (35–60 cm) sprawdzą się przy lekkich przynętach i łowieniu blisko przerębla, dłuższe (70–75 cm) dają lepszą kontrolę nad przynętą i rybą. "
         "Moc dopasuj do wagi przynęt, którymi łowisz najczęściej."),
        ("Jaki kołowrotek pasuje do wędki podlodowej?",
         "Najlepiej lekki, mały kołowrotek o płynnej pracy, np. Iron Wolf Ultra 800 (109 g), który dobrze balansuje krótkie zimowe wędki."),
    ],
    "Kołowrotki podlodowe": [
        ("Do czego nadaje się kołowrotek Ultra 800?",
         "Do wędkarstwa podlodowego, ultralekkiego spinningu, łowienia na mormyszkę oraz łowienia sielawy i sieji – wszędzie tam, gdzie liczy się niska waga zestawu."),
        ("Jaką żyłkę nawinąć?",
         "Zimą najczęściej żyłkę 0,10–0,18 mm lub cienką plecionkę z przyponem z fluorocarbonu – w zależności od łowionej ryby i przynęty."),
    ],
    "Pudełka wędkarskie": [
        ("Co zmieszczę w pudełku?",
         "Blachy, balansówki, VIB-y, małe woblery, mormyszki, haczyki, krętliki i agrafki – przegródki pozwalają trzymać przynęty osobno."),
    ],
}

SUFFIX = {
    "Balansówki": " – na okonia, sandacza i szczupaka",
    "Blachy podlodowe": " – błystka pionowa na okonia i sandacza",
    "Przynęty VIB": " – na sandacza i okonia",
}

TAGS = {
    "Balansówki": "Iron Wolf, balansówka, balansówka podlodowa, przynęty podlodowe, wędkarstwo podlodowe, okoń, sandacz, szczupak",
    "Blachy podlodowe": "Iron Wolf, blacha podlodowa, błystka pionowa, przynęty podlodowe, wędkarstwo podlodowe, okoń, sandacz",
    "Przynęty VIB": "Iron Wolf, VIB, cykada, przynęty podlodowe, wędkarstwo podlodowe, sandacz, okoń",
    "Wędki podlodowe": "wędka podlodowa, wędkarstwo podlodowe, sprzęt podlodowy",
    "Kołowrotki podlodowe": "Iron Wolf, kołowrotek, kołowrotek podlodowy, ultralight, wędkarstwo podlodowe",
    "Pudełka wędkarskie": "pudełko wędkarskie, pudełko na przynęty, akcesoria wędkarskie",
}

FOCUS = {
    "Balansówki": "balansówka podlodowa",
    "Blachy podlodowe": "blacha podlodowa",
    "Przynęty VIB": "VIB podlodowy",
    "Wędki podlodowe": "wędka podlodowa",
    "Kołowrotki podlodowe": "kołowrotek podlodowy",
    "Pudełka wędkarskie": "pudełko wędkarskie",
}

INTRO_KW = {
    "Balansówki": "Szukasz skutecznej balansówki na zimowe drapieżniki? ",
    "Blachy podlodowe": "Sprawdzona przynęta na okonia i sandacza spod lodu – obowiązkowy punkt w pudełku każdego podlodowca. ",
    "Przynęty VIB": "VIB (cykada) to jedna z najskuteczniejszych przynęt na sandacza i dużego okonia spod lodu. ",
}

def _trim(s, n):
    if len(s) <= n:
        return s
    s = s[:n - 1]
    return s[:s.rfind(" ")].rstrip(" –,") + "…"

def enrich(sku, p):
    sub = p["cat"].split(" > ")[-1]
    name = p["name"].replace(" – kolor ", " ")
    name = re.sub(r"(\d+(?:,\d+)?) g (\d+(?:,\d+)?) mm", r"\1 g / \2 mm", name)
    name = name.replace("Przynęta VIB", "Cykada VIB")
    if sku == "RIT-UL080":
        name = "Kołowrotek podlodowy Iron Wolf Ultra 800 5+1BB – ultralekki, tylko 109 g"
    name += SUFFIX.get(sub, "")

    lead = INTRO_KW.get(sub, "")
    desc = p["desc"]
    if lead and desc.startswith("<p>"):
        desc = "<p>" + lead + desc[3:]
    desc = f"<h2>{name}</h2>" + desc + _faq(FAQ.get(sub, []))

    seo_title = _trim(re.sub(r" – .*$", "", name), 60)
    meta = _trim(p["short"], 155)
    return dict(name=name, desc=desc, seo_title=seo_title, meta=meta,
                focus=FOCUS.get(sub, ""), tags=TAGS.get(sub, "wędkarstwo podlodowe"))
