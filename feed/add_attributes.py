# -*- coding: utf-8 -*-
"""Dopisuje do CSV WooCommerce atrybuty globalne pod filtry sklepu: Marka, Model, Waga, Długość, Kolor, Metoda (wędki).

Użycie: python3 feed/add_attributes.py wejscie.csv wyjscie.csv
Atrybuty są globalne (pa_marka, pa_model, pa_waga, pa_dlugosc, pa_kolor) - importer WooCommerce sam je utworzy.
"""
import csv, re, sys

IN, OUT = sys.argv[1], sys.argv[2]

MODELS = ["Deep Luster", "Ice Loke", "Rock", "Rumba", "Salsa", "Swing", "Tango", "Zander Master", "Deep Master",
          "Ice Compact", "Muikko", "Multi Ice Hard", "S2-Spot", "S-Spot-C", "S-Spot", "Ultra 800",
          "Ice Doctor Light", "Nanocristal", "Bałałajka"]
BRANDS = {"Iron Wolf": "Iron Wolf", "Siweida": "Siweida"}
NUM = r"(\d+(?:,\d+)?)"

# Metoda połowu dla wędek (filtr w kategorii Wędki podlodowe) - przypisane wg opisów producenta; wartości po przecinku.
BL, BAL, MOR, BEZ = "Na blaszki", "Na balansówki", "Na mormyszkę", "Na żuczki / beznasadki"
METODA = {
    "MEZ-2627075-L": [BL, BAL],        # Nanocristal L: blaszki i balansery (potwierdził właściciel)
    "MEZ-BAL-M": [MOR, BEZ],           # bałałajka do mormyszki bez przynęty
    "MEZ-IWC2460ML": [BL, BAL],        # Ice Compact ML: blachy, balansery
    "MEZ-IWM3075UL": [MOR],            # Muikko UL: sielawa, sieja - drobne przynęty
    "MEZ-MUL75H": [BL, BAL],           # Multi Ice Hard: uniwersalna, twarda
    "MEZ-S2SPOT28": [MOR],             # S2-Spot: sieja/sielawa, test do 3 g
    "MEZ-SSPOT24C-MF": [BL, BAL],      # S-Spot-C: blachy i balansery 2-5 cm, VIB
    "MEZ-SSPOT24MF": [BL, BAL],        # S-Spot: małe blachy, balansery
    "SWD-2627551": [MOR, BEZ],         # Ice Doctor Light: przynęty od 0,7 g, czuła szczytówka
}


def attrs(row):
    name, sku, cat = row["Name"], row["SKU"], row["Categories"]
    a = {}
    a["Marka"] = next((v for k, v in BRANDS.items() if k in name), "")
    a["Model"] = next((m for m in MODELS if m in name), "")
    sub = cat.split(" > ")[-1]
    if sub in ("Balansówki", "Blachy podlodowe", "Przynęty VIB"):
        g = re.search(NUM + r" g\b", name)
        mm = re.search(NUM + r" mm\b", name)
        a["Waga"] = f"{g.group(1)} g" if g else ""
        a["Długość"] = f"{mm.group(1)} mm" if mm else ""
        # kolor = kod tuż przed " – " (np. "... 33 mm TG – na okonia")
        k = re.search(r"\b(?:mm|g) ([A-Z]{1,4}) –", name)
        a["Kolor"] = k.group(1) if k else ""
    elif sub == "Wędki podlodowe":
        cm = re.search(NUM + r" cm\b", name)
        a["Długość"] = f"{cm.group(1)} cm" if cm else ""
        g = re.search(NUM + r" g\b", name)
        a["Waga"] = f"{g.group(1)} g" if g else ""
        a["Metoda"] = ", ".join(METODA.get(sku, []))
    elif sub == "Kołowrotki podlodowe":
        g = re.search(NUM + r" g\b", name)
        a["Waga"] = f"{g.group(1)} g" if g else ""
    return {k: v for k, v in a.items() if v}


rows = list(csv.DictReader(open(IN, encoding="utf-8-sig")))
ORDER = ["Marka", "Model", "Waga", "Długość", "Kolor", "Metoda"]
base = [h for h in rows[0].keys() if not h.startswith("Attribute ")]
attr_cols = []
for i in range(1, len(ORDER) + 1):
    attr_cols += [f"Attribute {i} name", f"Attribute {i} value(s)", f"Attribute {i} visible", f"Attribute {i} global"]

out = []
for r in rows:
    a = attrs(r)
    o = {h: r[h] for h in base}
    for i, key in enumerate(ORDER, 1):
        v = a.get(key, "")
        # przecinek dziesiętny trzeba poprzedzić "\\", bo importer WooCommerce dzieli wartości po przecinku ("49\\,2 mm")
        v = re.sub(r"(\d),(\d)", r"\1\\,\2", v)
        o[f"Attribute {i} name"] = key if v else ""
        o[f"Attribute {i} value(s)"] = v
        o[f"Attribute {i} visible"] = 1 if v else ""
        o[f"Attribute {i} global"] = 1 if v else ""
    out.append(o)

with open(OUT, "w", newline="", encoding="utf-8-sig") as f:
    w = csv.DictWriter(f, fieldnames=base + attr_cols, quoting=csv.QUOTE_ALL)
    w.writeheader()
    w.writerows(out)

for r, o in zip(rows, out):
    vals = [f'{o[f"Attribute {i} name"]}={o[f"Attribute {i} value(s)"]}' for i in range(1, len(ORDER) + 1) if o[f"Attribute {i} name"]]
    print(f'{r["SKU"]:16} ' + " | ".join(vals))
