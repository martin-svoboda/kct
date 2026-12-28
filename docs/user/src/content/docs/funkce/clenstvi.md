---
title: Členské přihlášky
description: Jak na webu odboru přijímat přihlášky nových členů s platbou QR kódem a jak je předat k zápisu do evidence KČT.
sidebar:
  order: 12
---

Po přečtení téhle stránky půjde na webu odboru spustit přihlášku nových členů
a lidé, kteří členy zapisují, budou vědět, co s ní dál.

## Jak to funguje

1. Zájemce vyplní na webu přihlášku za všechny, které přihlašuje. Příspěvek se
   spočítá sám podle věku nebo podle rodiny.
2. Na platební stránce souhlasí se stanovami. Když přihlašuje víc lidí, potvrdí
   i to, že o přihlášce vědí. Bez toho se zaplatit nedá. Hned potom uvidí číslo účtu, variabilní
   symbol a QR kód a stejné údaje dostane e-mailem.
3. Zpracovatelé dostanou e-mail s odkazem na přihlášku. Lidé, které plátce
   přihlásil a mají vlastní e-mail, dostanou zprávu, že v přihlášce jsou.
4. Až dorazí platba, zpracovatel ji na stránce přihlášky potvrdí. Zájemci odejde
   e-mail, že je zaplaceno a že ho zapíšete.
5. Zpracovatel opíše údaje do evidence KČT a přihlášku uzavře. Údaje se z webu
   smažou.
6. Elektronický průkaz pošle členovi evidence KČT.

S evidencí KČT se web propojit nedá, zápis proto zůstává na člověku. Zájemce to
ve formuláři i v e-mailu vidí: průkaz přijde během několika dnů.

Rodné číslo je povinné u každé osoby. Bez něj evidence KČT člena nezapíše, takže
přihlášku bez něj formulář nepřijme. Na neplatné číslo upozorní hned po vyplnění.

## Co je potřeba připravit

### Platby

Přihlášky se platí přes plugin **WooCommerce**, a to i na webu, který jinak nic
neprodává.

1. Nainstalujte a zapněte **WooCommerce**. V průvodci nastavte zemi a měnu
   (koruny, bez desetinných míst).
2. Ve **WooCommerce → Nastavení → Platby** zapněte bankovní převod a vyplňte
   účet odboru i s kódem banky. Dobírka se u přihlášek nenabízí, i když ji máte
   v obchodě zapnutou.
3. Pro QR kód nainstalujte **WPify Woo** a zapněte modul QR platba. U převodu
   vyplňte účet, jako typ kódu zvolte **QR Platba – CZ + CZK** a kód zapněte
   i v e-mailu o objednávce čekající na platbu a v e-mailu s detaily objednávky.
   Zapněte taky ukládání kódu jako obrázku, jinak ho část poštovních schránek
   neukáže.

Variabilní symbol je číslo objednávky. Je v e-mailu pro zájemce, v QR kódu
i na stránce přihlášky.
Zprávu pro příjemce dává web u přihlášek sám: „Členství KČT“ a rok, na stránce
i v QR kódu. Poznámka z nastavení QR platby platí jen pro ostatní objednávky.

### Přihlášky

Všechno ostatní je v **KČT → Nastavení** na záložce *Členství*:

| Pole | Co do něj patří |
|---|---|
| **Příjem přihlášek** | Zapíná a vypíná nové přihlášky. Rozpracované se dají dokončit i po vypnutí. |
| **Ceník** | Rok, od kterého platí, cena předplatného časopisu Turista a částka pro každou kategorii členství. |
| **Odkaz na stanovy** | Zájemce s nimi souhlasí před zaplacením. |
| **Heslo zpracovatelů** | Společné heslo k odkazům z e-mailu, aspoň 10 znaků. Změna všechny odhlásí. |

V **Nastavení → Soukromí** vyberte stránku se zásadami ochrany osobních údajů.
Formulář na ni odkazuje. Patří do ní, že web přijímá přihlášky, že potřebuje
rodné číslo kvůli evidenci KČT a registru sportu a že ho po zapsání maže.
Pokladna WooCommerce navíc používá vlastní cookies.

Ve **WooCommerce → Nastavení → Pokročilý → Vlastnosti** vypněte **Původ
objednávky**. Jinak obchod každému návštěvníkovi ukládá cookies o tom, odkud
přišel, a na ty je potřeba souhlas.

E-maily zpracovatelů se vyplňují ve **WooCommerce → Nastavení → E-maily**
u e-mailu *Členská přihláška*, oddělené čárkou.

E-maily zájemci posílá WooCommerce, ale u přihlášek mají vlastní předmět i text:
že čekáte na platbu, že dorazila nebo že jste přihlášku zrušili. Znění, které si
nastavíte v obchodě, platí jen pro ostatní objednávky. E-mail o zrušení je ve
WooCommerce vypnutý. Zapněte ho tamtéž (*Stornovaná objednávka* pro zákazníka),
jinak se zájemce o zrušení nedozví.

Nakonec vložte do stránky blok **Členská přihláška**. Dokud něco chybí, uvidí
návštěvník jen větu, že se přihlášky nepřijímají, a vy seznam toho, co doplnit.

Souhrn příspěvku a ceník stojí vedle formuláře, jen když je stránka dost široká.
Zapněte u ní proto **Bez bočního panelu**. S bočním panelem je souhrn v liště
pod formulářem.

Obchod může být v režimu *Již brzy*. Platební a děkovací stránka přihlášky
zůstanou vidět, zbytek obchodu ne.

### Ceník

Nahoře je rok, od kterého ceník platí, a **Předplatné časopisu Turista** na rok.
Bez ceny se předplatné ve formuláři nenabízí.

Pod nimi je **Ceník členství**. Kategorie jsou pevné, vyplňujete jen částky.
Rozhoduje věk, kterého člen dosáhne v roce členství:

| Kategorie | Koho se týká |
|---|---|
| **dítě** | do 18 let |
| **junior** | 19 až 26 let |
| **dospělý** | 27 až 61 let |
| **senior** | od 62 let |
| **ZdP** | držitel průkazu ZTP nebo ZTP/P; pokud je cena podle věku nižší nebo pole necháte prázdné, platí podle věku; v rodině se neuplatňuje |
| **RZ plátce** | rodina: ten, kdo přihlášku podává a platí |
| **RZ člen** | rodina: každý další člen |

Rodinu tvoří nejvýše 2 lidé starší 26 let a aspoň 1 člověk do 26 let. Zájemce
u každé další osoby zaškrtne, jestli patří do rodiny. Kdo nepatří, platí podle
věku.

Od 1. prosince se přihlášky samy přepnou na další rok. Použije se ceník
s nejvyšším rokem, který už platí. Když se ceny mění, přidejte předem další
ceník s rokem, od kterého platí; když se nemění, neděláte nic.

Po změně cen vymažte stránkovou cache, jinak může formulář chvíli ukazovat starou
cenu. Zaplatí se vždycky ta z nastavení.

## Co dělá zpracovatel

Účet na webu nepotřebuje. V e-mailu má vlastní odkaz, po jehož otevření zadá heslo
zpracovatelů. Prohlížeč si ho pamatuje dvanáct hodin. Po pěti chybách se
přihláška na čtvrt hodiny zamkne.

Na stránce přihlášky jsou údaje ve stejném pořadí jako ve formuláři evidence
a u každého tlačítko *Kopírovat*. Nad nimi je částka, variabilní symbol a způsob
platby, který plátce zvolil, aby bylo jasné, kde platbu hledat. Podle stavu nabízí:

- **Platba dorazila** — když je na účtu celá částka. Zájemci odejde e-mail.
  Částečné platby se nepřijímají, přihláška s nižší platbou zůstává nezaplacená.
- **Zapsáno v evidenci** — když jsou v evidenci KČT všichni z přihlášky. Údaje se
  z webu smažou.
- **Zrušit přihlášku** — smaže údaje a zruší objednávku. Přijaté peníze je
  potřeba vrátit ručně.

Stav objednávky v obchodě odpovídá tomu, kde přihláška je:

| Přihláška | Stav objednávky |
|---|---|
| Zájemce nedokončil platbu | *Čeká na platbu* |
| Čeká se na převod | *Čeká na vyřízení* |
| Zaplaceno, zbývá zapsat do evidence | *Zpracovává se* |
| Zapsáno v evidenci | *Dokončeno* |
| Zrušeno | *Zrušena* |

Na *Dokončeno* se objednávka přepne sama tlačítkem **Zapsáno v evidenci**. Když ji
v obchodě dokončíte dřív, web ji vrátí na *Zpracovává se* a připíše k ní proč.
E-mail o dokončení plátci nechodí.

Heslo předávejte jinak než e-mailem. Když zpracovatel skončí, smažte jeho adresu
v nastavení e-mailu — přestanou mu platit i dřív poslané odkazy — a změňte heslo.

Kdo účet na webu mít má, najde přihlášky v **KČT → Přihlášky**. Vidí je
administrátor a role *Evidence členů*, která nesmí na webu nic jiného. Z přihlášky
vede odkaz na objednávku v obchodě a z objednávky zpátky na přihlášku.

## Co web hlídá sám

- Kdo přihlášku odešle a nedokončí platbu, dostane po hodině e-mail s odkazem
  k platbě.
- Když nepřijde slíbený převod, dostanou zpracovatelé po **30 dnech** připomínku.
- Po **60 dnech** bez platby se přihláška zruší a údaje se smažou.
- Zaplacená a nezapsaná přihláška se připomíná **každý týden** a sama se nezruší.
- Když objednávku v obchodě zrušíte nebo vrátíte, údaje se po **60 dnech** smažou.
  Trvalým smazáním objednávky se smažou hned při nejbližší denní kontrole.

Lhůty hlídá web, jen dokud je WooCommerce zapnutý. Než ho vypnete, otevřené
přihlášky vyřiďte.

## Párování plateb s bankou

Potvrzovat platby ručně není nutné, když na webu běží plugin, který páruje platby
z účtu s objednávkami WooCommerce. Jakmile objednávku označí za zaplacenou,
zpracovatelé dostanou e-mail, že mohou zapisovat. Pluginy pro jednotlivé banky
najdete v katalogu WordPressu.

Plugin musí objednávku přepnout do stavu *Zpracovává se* nebo *Dokončeno*, web ji
pak drží na *Zpracovává se* až do zápisu. Jiný
stav, třeba vlastní „Zaplaceno bankou“, web za zaplacení nepovažuje: zpracovatelé
e-mail nedostanou a přihláška se může po 60 dnech zrušit jako nezaplacená.

Než párování spustíte naostro, ověřte, co udělá s platbou, která má stejný
variabilní symbol, ale jinou částku. Na účet, kam chodí i jiné platby, může
takový symbol přijít omylem.

## Osobní údaje

Rodná čísla a ostatní údaje z přihlášky jsou v databázi zašifrované. V objednávce
je jen to, co je potřeba k platbě: jména členů, adresa, e-mail,
telefon a částky. V e-mailech rodné číslo není nikdy.

Na zpracování údajů se web neptá jako na souhlas, jen o něm informuje: rodné číslo
vyžaduje evidence KČT a bez něj členství nevznikne. Výjimkou je průkaz ZTP. Je to
údaj o zdraví, proto je nepovinný a souhlas je přímo v textu zaškrtávátka.

**Nástroje → Export osobních údajů** a **Výmaz osobních údajů** počítají
i s otevřenými přihláškami. Výmaz zruší nezaplacenou přihlášku plátce, ostatní
ohlásí k ručnímu vyřízení. Objednávky maže WooCommerce, jen když to povolíte ve
**WooCommerce → Nastavení → Účty & Soukromí**. Tam se nastavuje i doba, po které
se staré objednávky zbaví osobních údajů. Dokud ji nevyplníte, zůstávají napořád.
Přihlášek se týká lhůta pro dokončené objednávky.

Pole *Ulice*, *Číslo popisné* a *Obec* nabízejí adresy z registru adres RÚIAN,
který vede ČÚZK. Prohlížeč zájemce mu posílá ulici, čísla domu a obec nebo PSČ,
jen u adresy v Česku a nic dalšího. Patří to do zásad ochrany osobních údajů.
