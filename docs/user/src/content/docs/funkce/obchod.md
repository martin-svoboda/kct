---
title: Obchod
description: Jak šablona zobrazuje obchod WooCommerce — výpis, detail produktu, košík, pokladnu, účet zákazníka a děkovací stránku — a co z toho se řídí nastavením obchodu.
sidebar:
  order: 13
---

Po přečtení téhle stránky bude jasné, jak obchod WooCommerce na webu odboru
vypadá a co se u něj nastavuje v obchodě, ne v šabloně.

Obchod potřebuje plugin WooCommerce, QR kód k převodu plugin WPify Woo (viz
[Doporučené pluginy](/spravce/doporucene-pluginy/)). Šablona za obchod nic
nenastavuje. Vlastní styly WooCommerce vypíná a všechny jeho stránky kreslí ve
[vzhledu webu](/funkce/vzhled-webu/), na celou šířku bez postranního sloupce.

## Košík v hlavičce

Ikona košíku s počtem kusů se v hlavičce objeví, jakmile má obchod aspoň jeden
zveřejněný produkt. Po kliknutí se z boku vysune obsah košíku s tlačítky do
košíku a k pokladně. Na stránkách Košík a Pokladna ho WooCommerce neukazuje.

## Výpis produktů

Produkt má stejnou kartu jako aktualita: fotka, kategorie, název, cena se
stavem skladu a tlačítko. Plné tlačítko *Přidat do košíku* má jen produkt,
který jde vložit rovnou. U produktu s variantami nebo vyprodaného vede
obrysové tlačítko na detail.

- **Kategorie na kartě** je první kategorie produktu kromě výchozí
  *Nezařazené*. Produkt jen v ní kategorii na kartě nemá.
- **Štítky kategorií** nad výpisem se ukážou, až má obchod aspoň dvě hlavní
  kategorie s produkty.
- **Bloky se seznamem produktů**, třeba novinky pod prázdným košíkem, dostanou
  stejnou kartu. Blok *Kolekce produktů* ne, ten si rozvržení nese z editoru.

## Detail produktu

Fotky mají rozměry, které určuje WooCommerce ve **Vzhled → Přizpůsobit →
WooCommerce → Obrázky produktu**. Výchozí ořez je čtverec. Šablona je nijak
nepřiřezává, takže jiný poměr nastavíte tam.

Nad názvem stojí kategorie stejně jako na kartě. Pod produktem jsou záložky
*Popis*, *Další informace* (jen u produktu s vlastnostmi, váhou nebo rozměry)
a *Hodnocení*.
Hodnocení se ukáže, když je ve **WooCommerce → Nastavení → Produkty** zapnuté
*Povolit recenze produktu*.

## Košík a pokladna

Stránky Košík a Pokladna, které WooCommerce založí, jsou z jeho bloků. Šablona
jim dává jen vzhled: položky v bílém panelu, vpravo tmavý souhrn a v pokladně
očíslované kroky. Co na nich je, třeba pole pokladny nebo odkaz zpět do košíku,
se zapíná v editoru stránky v nastavení bloku.

## Účet zákazníka

Na stránce Můj účet je nabídka vlevo, na mobilu nahoře. Objednávky mají stav
na barevném štítku.

## Děkovací stránka

Po odeslání objednávky zákazník uvidí číslo objednávky, pod ním podrobnosti
objednávky a fakturační adresu, případně i doručovací.

U převodu, který ještě není zaplacený, jsou nad nimi platební údaje: částka,
číslo účtu a variabilní symbol, každý s tlačítkem *Kopírovat*. Variabilní
symbol je číslo objednávky. Číslo účtu i symbol dostane zákazník také e-mailem.
QR kód vedle nich přidá WPify Woo se zapnutým
modulem QR platba, nastavený stejně jako u
[členských přihlášek](/funkce/clenstvi/#platby). Zprávu pro příjemce do QR kódu
bere z poznámky v nastavení QR platby.

Přihlášky mají vlastní děkovací stránku, popsanou u
[členských přihlášek](/funkce/clenstvi/).

## Režim Již brzy

Ve **WooCommerce → Nastavení → Viditelnost webu** jde obchod schovat volbou
*Již brzy* s omezením jen na stránky obchodu. Návštěvník pak místo obchodu
uvidí oznámení a košík v hlavičce se mu nezobrazí. Přihlášený správce vidí
obchod celý. Platby členských přihlášek fungují dál.
