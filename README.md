# com_zkusebny

Komponenta pro Joomla 6, přes kterou se rezervují zkušebny na jedné nebo více pobočkách. Zákazník si na webu vybere zkušebnu a termín, zaplatí přes Comgate a e-mailem dostane QR kód. Tím odemkne dveře čtečkou. Světlo v každé zkušebně ovládá relé Shelly: po konci rezervace se vypne a znovu zapne na nastavený čas na odchod.

## Funkce

- **Více poboček a zkušeben:** pobočka je adresa, zkušebna patří k jedné pobočce. Každá zkušebna má vlastní relé Shelly, vlastní čtečku QR a volitelně vlastní cenu a čas na odchod.
- **Rezervace:** na webu (formulář a přehled „Moje rezervace“), v administraci a přes REST API. Rezervuje se 1 až 8 hodin.
- **Hlídání kolizí:** dvě rezervace jedné zkušebny se nepřekryjí a mezi nimi vždy zůstane čas na odchod. Platí to i při souběžných požadavcích.
- **Platby Comgate:** po rezervaci se zákazník přesměruje na platební bránu. Nezaplacená rezervace se po lhůtě sama zruší. Při ceně 0 se platba přeskočí.
- **Vstup na QR kód:** po zaplacení přijde e-mail s QR kódem. Kód platí od zvoleného počtu minut před začátkem do konce rezervace a jen u dveří své zkušebny.
- **Oznámení:** e-mail, SMS (TopSMS) a push (OneSignal): potvrzení, připomínka 30 minut předem, začátek, 10 minut před koncem, zrušení.
- **Administrace:** rezervace (přidání, úprava, zrušení, smazání, nové odeslání QR kódu, filtry), zkušebny, pobočky a nastavení.

## Požadavky

- Joomla 6, PHP 8.3 nebo novější, MySQL/MariaDB
- Cron na serveru (spouští skripty z příkazové řádky)
- Pro ostrý provoz: účet Comgate, případně TopSMS a OneSignal
- V každé zkušebně relé Shelly dostupné ze serveru a čtečka QR, která umí poslat HTTP požadavek

## Instalace

1. Sestavte balíček:

   ```bash
   ./build.sh
   ```

   Vznikne `dist/pkg_zkusebny.zip` s komponentou a pluginem webservices pro REST API.

2. V administraci Joomly ho nahrajte přes **Systém → Instalace → Rozšíření**. Instalátor plugin webservices sám zapne.

Aktualizace se instaluje stejně. Databáze se upraví sama. Při přechodu z verze bez poboček vznikne „Hlavní pobočka“ se „Zkušebnou 1“. Ta převezme dosavadní adresu Shelly a klíč čtečky a dostane všechny dosavadní rezervace.

## Nastavení

### Komponenta → Nastavení

| Skupina | Co nastavit |
|---|---|
| Výchozí hodnoty zkušeben | Čas na odchod. Platí pro zkušebny, které nemají vlastní hodnotu. |
| Platby (Comgate) | Výchozí cena za hodinu, lhůta na zaplacení, identifikátor obchodu a heslo, testovací režim |
| Přístup | O kolik minut dříve QR kód odemkne |
| SMS (TopSMS) | Client ID a Secret (vytvoříte na topsms.cz), odesílatel, telefon správce |
| Push (OneSignal) | App ID a REST API klíč |

Hesla a klíče se po uložení nezobrazují. Když pole necháte prázdné, uložená hodnota zůstane.

V horní části stránky Nastavení je **URL pro předání výsledku platby**. Zadejte ji v portálu Comgate u propojení obchodu.

Comgate přijímá expiraci platby od 30 minut do 7 dní. Komponenta proto kratší lhůtu pro požadavek na bránu zvýší na 30 minut. Pokud už byla platba založena a je stále ve stavu PENDING nebo AUTHORIZED, cron rezervaci podrží do vyřešení platby, i když původní lhůta rezervace uplynula.

Při chybě zahájení platby zkontrolujte soubor `com_zkusebny.payments.php` v adresáři logů nastaveném v Joomle. Obsahuje chybové kódy Comgate, chyby HTTP, neplatné odpovědi a chybějící konfiguraci; nezapisuje přístupové údaje ani osobní údaje zákazníka.

### Pobočky a zkušebny

1. V sekci **Pobočky** založte adresy.
2. V sekci **Zkušebny** založte zkušebny a u každé vyplňte:
   - **Adresa Shelly:** IP adresa nebo hostname relé, případně s portem. Prázdné pole znamená, že zkušebna nemá řízené světlo.
   - **Klíč čtečky:** nechte prázdné nebo napište `generate` a po uložení se vygeneruje. Klíč nastavte ve čtečce u dveří této zkušebny.
   - **Cena za hodinu a čas na odchod:** prázdné pole znamená výchozí hodnotu z Nastavení.

Skrytou zkušebnu (nebo zkušebnu na skryté pobočce) nelze nově rezervovat. Už zaplacené rezervace a jejich QR kódy platí dál. Zkušebnu s rezervacemi nelze smazat, jen skrýt.

### Položky menu

- **Nová rezervace:** formulář rezervace. Volitelně s předvybranou zkušebnou, např. pro stránku konkrétní pobočky.
- **Moje rezervace:** přehled rezervací přihlášeného uživatele, s placením, QR kódem a zrušením.

Rezervovat mohou jen přihlášení uživatelé. SMS se posílá na telefon z parametru uživatele `phone`, případně z pole telefon pluginu *Uživatel – profil*.

### Cron

Skripty jsou po instalaci v `components/com_zkusebny/cron/`:

```cron
* * * * *   php /cesta/k/joomle/components/com_zkusebny/cron/cron.php
* * * * *   php /cesta/k/joomle/components/com_zkusebny/cron/notify.php
*/5 * * * * php /cesta/k/joomle/components/com_zkusebny/cron/remind.php
```

| Skript | Co dělá |
|---|---|
| `cron.php` | Zruší nezaplacené rezervace po lhůtě. Po konci rezervace přepne relé Shelly dané zkušebny na čas na odchod a rezervaci ukončí. Když relé neodpoví, zkusí to při dalším běhu. |
| `notify.php` | Oznámení o začátku a 10 minut před koncem rezervace |
| `remind.php` | Připomínka 30 minut před začátkem |

Opakované nebo zpožděné běhy oznámení neposílají dvakrát. Pokud skripty neleží v instalaci Joomly, zadejte její kořen proměnnou prostředí `JOOMLA_ROOT`.

## REST API

Endpointy jsou pod `/api/index.php/v1/zkusebny/`. Kromě ověření QR kódu vyžadují přihlášení přes API token Joomly (hlavička `X-Joomla-Token`).

| Metoda | Cesta | Popis |
|---|---|---|
| `GET` | `rooms` | Zkušebny, které lze rezervovat, s pobočkou, cenou a časem na odchod |
| `GET` | `reservations` | Rezervace přihlášeného uživatele |
| `GET` | `reservations/{id}` | Detail rezervace |
| `POST` | `reservations` | Nová rezervace. Vrací `payment_url` pro zaplacení. |
| `DELETE` | `reservations/{id}` | Zrušení rezervace před jejím začátkem |
| `POST` | `access/verify` | Ověření QR kódu čtečkou. Nevyžaduje přihlášení, viz níže. |

Nová rezervace:

```json
POST /api/index.php/v1/zkusebny/reservations
{"room_id": 2, "slot_start": "2027-03-02 18:00", "paid_hours": 2, "notes": "bicí"}
```

`slot_start` se čte v časovém pásmu uživatele. Odpovědi uvádějí časy v UTC. `room_id` lze vynechat, jen když je k rezervaci jediná zkušebna.

### Ověření QR kódu čtečkou

```http
POST /api/index.php/v1/zkusebny/access/verify
X-Reader-Key: <klíč čtečky zkušebny>
Content-Type: application/json

{"code": "ZK1:…"}
```

Odpověď:

```json
{"allow": true, "reason": "ok", "reservation_id": 15, "valid_from": "…", "valid_until": "…", "room_id": 2}
```

Dveře odemykejte jen při `"allow": true`. Ostatní hodnoty `reason`:

| `reason` | Význam |
|---|---|
| `invalid_code` | Kód nemá správný formát |
| `unknown_code` | Kód nepatří k žádné rezervaci |
| `wrong_room` | Kód je z rezervace jiné zkušebny |
| `unpaid` | Rezervace není zaplacená |
| `cancelled` / `finished` | Rezervace je zrušená nebo už skončila |
| `too_early` | Na odemčení je ještě brzy |
| `expired` | Platnost kódu vypršela |

Neplatný nebo chybějící klíč čtečky vrací HTTP 401.

## Aktualizace

Od verze 6.1.1 nabízí Joomla nové verze sama v **Systém → Aktualizace**. Aktualizační server je soubor [`updates.xml`](updates.xml) ve větvi `main`. Odkazuje na balíček v GitHub release a obsahuje jeho kontrolní součet SHA-256.

Vydání nové verze:

1. Zvyšte `<version>` v `zkusebny.xml`, `package/pkg_zkusebny.xml` a `plugins/webservices/zkusebny/zkusebny.xml`. Případné změny databáze přidejte do `administrator/sql/updates/mysql/<verze>.sql`. Změny mergněte do `main`.
2. Na `main` vytvořte a pushněte tag:

   ```bash
   git tag v6.1.2
   git push origin v6.1.2
   ```

GitHub Action [`release.yml`](.github/workflows/release.yml) pak:
- ověří, že verze v tagu odpovídá manifestům a že tag je na `main`,
- zkontroluje syntaxi PHP a XML,
- sestaví balíček,
- vytvoří release s přiloženým balíčkem a seznamem změn,
- zapíše nový `updates.xml` do `main`.

Když kontrola selže, release se nevytvoří. Chybný tag pak smažte (`git push origin :v6.1.2`), opravte chybu a tag vytvořte znovu.

Ručně jde balíček s `updates.xml` sestavit přes `./build.sh release`.

## Vývoj

Izolované regresní testy plateb (bez síťových požadavků a skutečných plateb): `php tests/comgate.php`.

```
administrator/   administrace, helpery (Comgate, TopSMS, Shelly, QR), tabulky, SQL a migrace
site/            web (rezervace, moje rezervace, platby, QR) a cron skripty
api/             REST API
plugins/webservices/zkusebny/   registrace API cest
package/         manifest balíčku a instalační skript
language/cs-CZ/  čeština
```

Všechny časy se ukládají v UTC a zobrazují v časovém pásmu uživatele nebo webu.

## Autor

Arpád Horák – [info@arpad-horak.cz](mailto:info@arpad-horak.cz), [arpad-horak.cz](https://arpad-horak.cz)

## Licence

GNU General Public License verze 3 nebo novější (GPL-3.0-or-later), viz [LICENSE](LICENSE).
