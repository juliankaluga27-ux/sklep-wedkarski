#!/usr/bin/env bash
# Konfiguracja sklepu pbfish.pl po imporcie produktów (Flatsome + WooCommerce).
# Uruchamiać na serwerze: bash /opt/sklep/server/setup_shop.sh   (można powtarzać - wynik ten sam)
set -eu
cd "$(dirname "$0")"
WP="docker compose run --rm -T cli wp"

echo "== Nazwa sklepu"
$WP option update blogname "PB Fish"
$WP option update blogdescription "Sklep wędkarski – sprzęt i przynęty podlodowe"

echo "== Pominięcie kreatora WooCommerce"
$WP option update woocommerce_onboarding_profile '{"skipped":true}' --format=json
$WP option update woocommerce_task_list_hidden yes

echo "== Ceny brutto z VAT 23%"
$WP option update woocommerce_calc_taxes yes
$WP option update woocommerce_prices_include_tax yes
$WP option update woocommerce_tax_display_shop incl
$WP option update woocommerce_tax_display_cart incl
$WP option update woocommerce_price_decimal_sep ","
$WP option update woocommerce_price_thousand_sep " "
$WP option update woocommerce_currency_pos right_space
$WP option update woocommerce_weight_unit kg
$WP option update woocommerce_dimension_unit cm
if [ "$($WP wc tax list --user=admin --format=count 2>/dev/null || echo 0)" = "0" ]; then
  $WP wc tax create --country=PL --rate=23 --name=VAT --shipping=true --user=admin >/dev/null && echo "dodano stawkę VAT 23%"
fi

echo "== Strona główna = sklep (do czasu zaprojektowania strony głównej)"
SHOP_ID=$($WP option get woocommerce_shop_page_id)
$WP option update show_on_front page
$WP option update page_on_front "$SHOP_ID"

echo "== Usunięcie przykładowych treści WordPressa"
$WP post delete 1 --force 2>/dev/null || true
$WP post delete 2 --force 2>/dev/null || true

echo "== Wygląd Flatsome"
$WP theme mod set color_primary "#0b4f6c"      # granat (woda)
$WP theme mod set color_secondary "#e07a1f"    # pomarańcz (przynęta)
$WP theme mod set category_sidebar left-sidebar

echo "== Filtry w panelu bocznym sklepu"
SIDEBAR=$($WP sidebar list --fields=id --format=csv | grep -x "shop-sidebar" || true)
[ -n "$SIDEBAR" ] || { echo "Brak panelu shop-sidebar (czy Flatsome jest aktywny?)"; exit 1; }
$WP widget reset shop-sidebar
$WP widget add woocommerce_product_categories shop-sidebar --title="Kategorie" --count=1 --hierarchical=1 --hide_empty=1
$WP widget add woocommerce_price_filter shop-sidebar --title="Cena"
for A in metoda model waga dlugosc kolor marka; do
  if $WP wc product_attribute list --user=admin --format=csv --fields=slug 2>/dev/null | grep -qx "pa_$A"; then
    case $A in metoda) T="Na co łowisz";; model) T="Model";; waga) T="Waga";; dlugosc) T="Długość";; kolor) T="Kolor";; marka) T="Marka";; esac
    $WP widget add woocommerce_layered_nav shop-sidebar --title="$T" --attribute="$A" --display_type=list --query_type=or
  else
    echo "UWAGA: brak atrybutu pa_$A - najpierw zaimportuj produkty"
  fi
done

echo "== Stopka bez widżetów bloga"
for SB in sidebar-footer-1 sidebar-footer-2; do $WP widget reset "$SB" 2>/dev/null || true; done

echo "== Usunięcie pustych wartości atrybutów (np. po błędnym imporcie)"
for TX in $($WP wc product_attribute list --user=admin --format=csv --fields=slug 2>/dev/null | grep '^pa_'); do
  IDS=$($WP term list "$TX" --hide_empty=0 --field=term_id --count=0 2>/dev/null | tr '\n' ' ')
  [ -n "${IDS// /}" ] && $WP term delete "$TX" $IDS >/dev/null && echo "usunięto puste wartości z $TX: $IDS"
done

echo "== Polskie adresy produktów i kategorii"
$WP option update woocommerce_permalinks '{"product_base":"/produkt","category_base":"kategoria","tag_base":"tag","attribute_base":"","use_verbose_page_rules":false}' --format=json

echo "== Odświeżenie linków i liczników"
$WP rewrite flush
$WP wc tool run regenerate_product_lookup_tables --user=admin >/dev/null 2>&1 || true
$WP transient delete --all >/dev/null
$WP option update woocommerce_private_link yes >/dev/null   # link podglądu działa dla niezalogowanych
echo "Tryb 'Już wkrótce' (sklep widoczny tylko dla zalogowanych): $($WP option get woocommerce_coming_soon 2>/dev/null || echo brak)"
echo "Link podglądu dla niezalogowanych: https://pbfish.pl/?woo-share=$($WP option get woocommerce_share_key 2>/dev/null || echo BRAK)"
echo "GOTOWE: https://pbfish.pl"
