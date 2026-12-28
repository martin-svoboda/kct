---
title: Změny v šabloně
description: Co přinesly poslední vydané verze šablony KČT z pohledu správce webu.
sidebar:
  order: 8
---

Po přečtení téhle stránky bude jasné, co přinesly poslední vydané verze šablony
KČT a jestli je kvůli nim potřeba na webu odboru něco nastavit.

Přehled je uživatelský výtah — popisuje, co se změnilo pro toho, kdo web
spravuje, ne seznam úprav v kódu. Jaká verze na webu právě běží, se zjistí podle
stránky [Aktualizace šablony](/spravce/aktualizace/).

Historie začíná u verze 2.0.0, kterou se šablona začala vydávat veřejně.
Předchozí vydání vznikala jen pro weby provozované přímo autorem šablony a
zpětně se nedoplňují — všechno, co uměla, je součástí verze 2.0.0.

## 2.4.4 — 28. 12. 2026

- **E-mail s bankovním spojením obsahuje i variabilní symbol**, u členských
  přihlášek i v obchodě. Dosud byl jen v QR kódu a jako číslo objednávky.

- **Přihláška a její objednávka na sebe v administraci odkazují.**

- **Stav objednávky odpovídá stavu přihlášky.** Zaplacená se *zpracovává*,
  *dokončená* je až po zápisu do evidence. Viz [Členství](/funkce/clenstvi/).

## 2.4.3 — 28. 12. 2026

- **Lupa a košík jsou v průhledné hlavičce bílé.** Dosud na fotce zanikaly.

## 2.4.2 — 28. 12. 2026

- **Písma se načítají přímo z webu**, ne z Googlu. Vzhled se nemění. Pokud
  Google Fonts zmiňujete v zásadách ochrany osobních údajů, můžete je vypustit.

- **Přihláška vysvětluje, proč je potřeba rodné číslo**, a odkazuje na zásady
  ochrany osobních údajů. Na platební stránce se souhlasí jen se stanovami. Kdo
  přihlašuje víc lidí, potvrdí, že o tom vědí, a ti s vlastním e-mailem dostanou
  zprávu. Viz [Členství](/funkce/clenstvi/).

- **Průkaz ZTP je výslovně nepovinný** a název položky v objednávce už
  neprozradí slevu.

- **Údaje z přihlášky se smažou i po vrácení peněz**, 60 dní po zrušení nebo
  vrácení objednávky. Počítají s nimi také nástroje WordPressu pro export
  a výmaz osobních údajů.

## 2.4.1 — 28. 12. 2026

- **Plugin vyžaduje PHP 8.1.** Dosud uváděl 8.0, na které nefunguje.

- **Výraznější obrys mají i zbylá pole.** Ve verzi 2.4.0 chyběl ve filtru akcí
  a v hledání v hlavičce.

## 2.4.0 — 28. 12. 2026

- **Přihlášky nových členů přes web.** Zájemce vyplní formulář, hned zaplatí QR
  kódem a zpracovatelé dostanou e-mail s podklady pro evidenci KČT. Potřebuje
  WooCommerce a nastavení na záložce *Členství*. Viz
  [Členské přihlášky](/funkce/clenstvi/).

- **Nová role Evidence členů.** Vidí jen přihlášky, jinam na webu nesmí.

- **Ochrana kontaktů vynechává pokladnu WooCommerce.** Zákazník tam vidí své
  vlastní údaje.

- **Obchod ve vzhledu webu.** Výpis, detail produktu, košík, pokladna, účet
  zákazníka i děkovací stránka mají styly šablony místo stylů WooCommerce. Viz
  [Obchod](/funkce/obchod/).

- **Košík v hlavičce.** Objeví se, jakmile má obchod zveřejněný produkt.

- **Platební údaje s QR kódem i u objednávek z obchodu.** Děkovací stránka
  převodu ukazuje částku, účet a variabilní symbol s tlačítky *Kopírovat*.

- **Pole košíku a pokladny už nejsou tmavá.** Šablona se WordPressu hlásila
  jako tmavá, a bloky WooCommerce proto kreslily šedá pole s bílým písmem.

- **Formulářová pole mají výraznější obrys.** Platí ve všech vzhledech; dřív
  s okolím splývala.

Kdo přihlášky přes web nechce, nemusí nastavovat nic.

## 2.3.0 — 22. 11. 2026

- **Kontakty jsou chráněné před sběrem.** E-mail ani telefon už ve stránce
  nestojí čitelně; odkaz z zakódované podoby složí prohlížeč teprve člověku.
  Pro čtenáře se nemění nic a nastavení k tomu žádné není. Viz
  [Ochrana kontaktů](/funkce/ochrana-kontaktu/).

- **Kontakt přečte i odečítač obrazovky a prohlížeč bez JavaScriptu.** Dřív
  tam stálo jen slovo „Skryto".

- **Telefon a e-mail pryč ze strukturovaných dat odboru.** Byly v nich čistým
  textem, takže ochranu obcházely. Ve výsledcích hledání se nezobrazovaly.

- **Popisek akce vynechá text s kontaktem.** Popisek je čistý text bez odkazů,
  tak se v něm ukázka z textu akce s adresou nebo číslem neobjeví.

- **Zrušené adresy rozhraní.** `/wp-json/kct/v1/events`, `/event-types`
  a `/departments` vydávaly komukoli bez přihlášení seznam akcí i odborů
  s kontakty. Šablona je nepoužívala. Kdo si na ně napojil vlastní skript,
  přijde o ně; výpis akcí dál obsluhuje `/wp-json/kct/v1/events-list`.

Na webu odboru není kvůli tomuhle vydání potřeba nic nastavovat.

## 2.2.0 — 14. 11. 2026

- **Nastavení šablony se přestěhovalo.** Dřív bylo v *Nastavení → KČT*, nově má
  šablona vlastní menu **KČT** v levém sloupci (nad Vzhledem) a nastavení je
  v něm jako poslední položka. Adresa stránky se tím změnila, takže uloženou záložku
  v prohlížeči je potřeba přepsat.

- **Přibyla Nástěnka KČT.** Na jedné stránce je vidět, kolik má web akcí a
  odkud jsou, jestli běží import z databáze KČT, jak je na tom propojení
  s Turinkou a jestli je nastavené sdílení na Facebook.

- **Přehled akcí u akcí.** Pod *Akce* přibyla stránka **Přehled akcí**, která
  ukazuje jednu akci jako jeden řádek napříč zdroji — vlastní příspěvek,
  databáze KČT i Turinka — a umí najít nespárované dvojice.

- **Trasy a místa z Turinky.** Propojený web má v menu KČT přehledy tras a míst,
  které aplikace vede pod jeho organizací, a novým blokem je vypíše do
  libovolné stránky. Na stránce akce přibyly trasy, po kterých akce vede,
  a předpověď počasí na den konání.

- **Hledání ve výpisu odborů.** Od osmi odborů výš je nad seznamem políčko,
  které hledá v názvu i obci. Diakritika ani velikost písmen nevadí, takže
  „ricany“ najde i Říčany.

- **Barva proužku u bloku Info karta.** Vedle primární barvy webu se dají
  vybrat čtyři barvy turistického značení, takže kartou jde odkázat na
  konkrétní barvu značené trasy.

- **Výpis akcí se nestránkuje.** Další akce se dotáhnou samy, jakmile se
  k nim dočtete, a přidají se pod ty načtené — seznam se tím nehne a nic
  v něm neuskočí. Pod výpisem zůstává tlačítko *Zobrazit další akce*, které
  udělá totéž kliknutím.

- **Filtr akcí je sbalitelný a nabízí rychlou volbu.** Místo vyplňování dvou
  dat jde kliknout na hotový rozsah; na telefonu je filtr zavřený a v záhlaví
  píše, podle čeho se zrovna filtruje. Nad výpisem stojí počet nalezených akcí
  a prázdný výsledek nabídne nejbližší akci za koncem zvoleného rozmezí.

- **Propozice se na telefonu nestahují zbytečně.** Nahoře je tlačítko
  *Otevřít propozice v PDF*, náhled dokumentu je pod ním a na úzké obrazovce
  sbalený — soubor se stáhne, až když si ho někdo rozbalí.

- **Výsledky hledání se dají přelétnout.** Nad každým výsledkem je štítek
  s typem obsahu, nadpis je menší než titulek stránky a náhled zkrácený na
  pruh, takže se na obrazovku vejde víc než jeden a půl výsledku.

- **Výpisy a stránky akcí jsou přístupnější a lehčí.** Nadpisy mají správné
  úrovně, orientační body popisky, položky v patičce větší cíl pro palec
  a obrázek na stránce akce se stahuje ve velikosti, v jaké se opravdu
  zobrazí, místo originálu z fotoaparátu.

- **Opraveno: příspěvek sdílený na Facebook s fotkou končil v albu stránky**
  místo ve výpisu příspěvků. Fotka se nově nahraje zvlášť a příspěvek na ni
  odkáže, takže je na zdi vidět jako ostatní příspěvky.

- **Nápověda.** Přibyl návod, jak zřídit vlastní facebookovou aplikaci, a
  kapitola o tom, proč odeslaný příspěvek nemusí být pro ostatní vidět.

## 2.1.2 — 8. 11. 2026

- **Úklid knihovny už nerozbije obrázek ve stránce.** Při převodu starších PNG
  do WebP se mění název souboru a odkazy v obsahu se přepisují. Přepis se ale
  u webu odboru v síti minul cílem a obrázek pak ve stránce zmizel, i když
  soubor na disku byl. Nově se odkazy dohledají na všech webech sítě, takže
  obstojí i obrázek vložený z knihovny jiného odboru — tak se na web odboru
  dostanou třeba loga nahraná na webu oblasti.

- **Z knihovny se uklidí i druhá kopie plné velikosti.** WordPress si vedle
  plného souboru drží sadu zmenšenin a ta největší z nich po zmenšení knihovny
  vyjde na tentýž obrázek — někdy přesně, častěji o bod jinak kvůli
  zaokrouhlení. Dřív se poznala jen přesná shoda, takže kopie zůstávaly ležet.
  Odkaz na smazanou kopii se v obsahu přepíše na plný soubor, takže se ve
  stránce nic nezmění.

## 2.1.1 — 7. 11. 2026

- **Stránka akce nabízí, kam jít dál.** Pod obsahem akce je navigace na
  předchozí a následující akci — řadí se podle data konání, takže jde projít
  kalendář dopředu i zpátky. Pod ní je **Mohlo by vás zajímat** se třemi
  nejbližšími budoucími akcemi; přednost mají akce stejného druhu. Na konci
  postranního oddílu přibyly **Další ročníky**, tedy tatáž akce v jiných
  letech, od nejnovějšího ročníku k nejstaršímu. Ročníky se poznají podle
  názvu akce a pořádajícího odboru, takže fungují i u akce, která v centrální
  databázi vůbec není. Popisuje to stránka [Akce](/funkce/akce/).

- **Ikony druhů turistiky se zobrazují u všech akcí.** U části akcí chyběly,
  protože je centrální databáze u některých záznamů neposílá. Nově se doplní
  z číselníku druhů turistiky, který se stahuje spolu s akcemi. Načítají se
  navíc přímo z webu, ne ze serveru ústředí.

- **Zrušené akce mizí z webu spolehlivěji.** Import odstraní i akci, kterou
  centrální databáze přestala nabízet bez ohlášení — typicky když ústředí
  nahradí chybný záznam novým a na webu pak visely obě verze vedle sebe.
  Maže se jen dopředu: proběhlé akce v archivu zůstávají, i když je centrální
  databáze už nenabízí.

- **Import nepoloží jediný vadný znak.** Export z centrální databáze nebyl
  vždy platné XML a import kvůli tomu tiše skončil bez jediné akce. Teď si
  takovou vadu opraví sám a zapíše ji do chybového logu; když se export přečíst
  opravdu nedá, napíše do logu proč, místo aby mlčel.

- **Administrace mluví česky.** Akce mají v menu položku **Kalendář akcí**
  s ikonou kalendáře, odbory ikonu skupiny. Hlášky typu „Add New Akce"
  a „Edit Odbor" jsou pryč.

- **Obrázky PNG se po nahrání převádějí do WebP, stejně jako fotky.** Dosud
  se převáděly jen soubory JPEG a PNG zůstávalo beze změny, protože se čekalo,
  že na logách a schématech bude komprese dělat viditelné šmouhy. Měření na
  skutečné knihovně to nepotvrdilo — odchylka barvy od předlohy není poznat ani
  při dvojnásobném zvětšení a objem přitom výrazně spadne. Průhlednost se
  převodem neztrácí,
  takže logo s průhledným pozadím zůstane průhledné. Podrobnosti popisuje
  stránka [Média a fotky](/zaklady-wordpressu/media-a-fotky/).

- **Starší knihovnu jde srovnat se současnými pravidly.** Fotky nahrané dřív,
  než šablona zavedla strop 2048 pixelů, zabírají místo navíc, které se na
  obrazovku nikdy nedostane. Nově je správce sítě umí zmenšit jednorázově,
  i zpětně, a zároveň s tím převést starší PNG do WebP. Ze stránky Média se to
  vyvolat nedá, spouští se to z příkazové řádky a dá se to nejdřív pustit
  nanečisto. Komu se knihovna nafoukla, ať se ozve.

## 2.1.0 — 6. 11. 2026

- **Šablona si novou verzi hlásí sama.** Je-li venku novější vydání, objeví se
  u pluginu Kct v přehledu **Pluginy** hláška s tlačítkem **Aktualizovat** —
  stejně jako u kteréhokoli jiného pluginu. Stahovat balíček z GitHubu a
  nahrávat ho ručně už není potřeba; ruční cesta zůstává pro návrat ke starší
  verzi. Podrobnosti i to, co se při kontrole odesílá, popisuje stránka
  [Aktualizace šablony](/spravce/aktualizace/).

  :::note[Platí až od příští aktualizace]
  Aby se nová verze uměla nabídnout sama, musí na webu nejdřív běžet tahle.
  Přechod z 2.0.x na 2.1.0 se tedy ještě dělá ručně.
  :::

- **Údaje odboru jdou vyplnit celé v administraci.** Dřív šla část polí
  přepsat jen v centrální Databázi akcí KČT. Její export už ale není v
  provozu, takže se všechno edituje přímo na webu — i u odborů, které vznikly
  importem. Popisuje to stránka [Odbory](/funkce/odbory/).

## 2.0.0 — 8. 9. 2026

První veřejné vydání. Šablonu si nově může nainstalovat kterýkoli odbor, ne
jen weby ve spravované síti.

- **Adresa exportu z Databáze akcí KČT se zadává v nastavení.** V
  **KČT → Nastavení → Obecné** přibylo pole **Adresa exportu z Databáze akcí
  KČT**. Dřív byla adresa v šabloně napevno, teď ji vyplňuje správce webu.
  Adresa není veřejná a **sdělí ji na vyžádání ústředí KČT** — napište si o ni
  stejnou cestou, jakou odbor s ústředím komunikuje běžně. Postup popisuje
  stránka [První nastavení webu](/zaciname/prvni-nastaveni/).

  :::caution[Po aktualizaci je potřeba zasáhnout]
  Dokud pole zůstane prázdné, akce se z Databáze akcí nenačítají a jejich výpis
  bude prázdný. Na webu, který běžel na některé z dřívějších verzí, je proto
  potřeba adresu po aktualizaci doplnit — samo se nepřenese.
  :::

- **Sjednocené číslování verzí.** Číslování začíná od 2.0.0. Web, který dřív
  hlásil vyšší číslo, tedy po aktualizaci ukáže 2.0.0, přestože je novější —
  žádná funkce se tím neztratila.

Co šablona umí, popisují jednotlivé stránky v části **Funkce** — od
[akcí](/funkce/akce/) přes [sdílení na Facebook](/funkce/sdileni-na-facebook/)
a [sdílecí obrázky](/funkce/sdileci-obrazky/) po
[vzhled webu](/funkce/vzhled-webu/).
