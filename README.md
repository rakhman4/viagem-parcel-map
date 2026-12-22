# Mapa parcel v okrese Jičín

Webová aplikace zobrazuje katastrální parcely. Po kliknutí se zobrazí parcelní číslo, katastrální území a výměra v m². M

odrý bod označuje místo, ke kterému patří zobrazené údaje.

## Spuštění

Předpoklady:

- PHP 8.2 nebo novější s rozšířeními cURL a SimpleXML.
- Moderní prohlížeč Chrome nebo Firefox.
- Připojení k internetu pro mapový podklad, Leaflet a služby ČÚZK.

Databáze, Composer ani instalace balíčků přes npm nejsou potřeba.

V kořenové složce projektu spusťte:

**macOS a Linux:**

```bash
php -S 127.0.0.1:8000 -t public
```

**Windows:**

```powershell
php -S 127.0.0.1:8000 -t public
```

Pokud PHP ve Windows není v PATH, použijte skutečnou cestu k `php.exe`, například:

```powershell
& "C:\cesta\k\php.exe" -S 127.0.0.1:8000 -t public
```

Potom otevřete [http://127.0.0.1:8000/](http://127.0.0.1:8000/). Server ukončíte pomocí Ctrl+C.

Pokud PHP ve Windows není v PATH, použijte skutečnou cestu k `php.exe`, například:

VS Code Live Server PHP nespouští. Pro mapu i API použijte uvedený PHP server.

Příkazem `php -m` lze ověřit dostupnost rozšíření. Pokud cURL hlásí chybu certifikátu, zkontrolujte HTTPS konfiguraci PHP. Případně nastavte `curl.cainfo` v načteném `php.ini` na aktuální [CA bundle](https://curl.se/docs/caextract.html) uložený mimo projekt a server restartujte. Certifikáty se v aplikaci ověřují standardně.

## Rozsah a ovládání

Výběr nabízí čtyři katastrální území v okrese Jičín:

| Katastrální území | Kód    | Ukázkový dotaz                                                                |
| ----------------- | ------ | ----------------------------------------------------------------------------- |
| Jičín             | 659541 | [Parcela 1171](http://127.0.0.1:8000/api/parcel.php?lat=50.437&lon=15.351)    |
| Holín             | 641243 | [Parcela 101/1](http://127.0.0.1:8000/api/parcel.php?lat=50.451&lon=15.324)   |
| Robousy           | 740225 | [Parcela 820/102](http://127.0.0.1:8000/api/parcel.php?lat=50.438&lon=15.397) |
| Popovice u Jičína | 725838 | [Parcela 92/14](http://127.0.0.1:8000/api/parcel.php?lat=50.414&lon=15.369)   |

Výběr přesune mapu na ověřený bod v daném území. Data nejsou omezena hranicí tohoto výběru, takže lze mapu posouvat i jinam.

Hranice parcel se zobrazují při přiblížení 17-19. Při oddálení zůstává podkladová mapa bez hustých hranic parcel. Kliknutí v přehledovém zobrazení vyzve k přiblížení a neodesílá dotaz na parcelu.

Bod se zobrazí po úspěšném načtení údajů. Při novém kliknutí nebo změně území se předchozí výběr vymaže. Bod označuje polohu kliknutí, nikoli celý obrys parcely. Rozložení ovládání se přizpůsobuje užším oknům.

## Řešení a zdroje dat

- **Leaflet 1.9.4** zajišťuje ovládání mapy; **OpenStreetMap** poskytuje podklad.
- **ČÚZK WMS**, vrstva `CP.CadastralParcel`, poskytuje obrázky hranic a čísel parcel.
- **ČÚZK WFS** vrací údaje o parcele podle bodu. PHP ověří souřadnice, odešle dotaz a převede potřebné XML údaje na JSON.
- Backend je v čistém PHP a frontend v JavaScriptu a CSS.

Data se načítají živě. Odpadá tím stahování a aktualizace místní datové sady; aplikace ale závisí na dostupnosti služeb. Pro zobrazení mapy se načítají obrázky, nikoli celá vektorová data okresu. Nové obrázky parcel se požadují po dokončení posunu mapy.

Pro kliknutí je potřeba vyhledávání podle souřadnic. Tomu odpovídá dotaz `GetFeatureByPoint` v [dokumentaci WFS ČÚZK, strana 8 PDF](https://services.cuzk.gov.cz/doc/inspire-cp-download.pdf#page=8). Služby jsou uvedeny v [oficiálním katalogu ČÚZK](https://services.cuzk.gov.cz/).

Použité endpointy:

- WFS: `https://services.cuzk.gov.cz/wfs/inspire-cp-wfs.asp`
- WMS: `https://services.cuzk.gov.cz/wms/inspire-cp-wms.asp`

## Co bylo potřeba vyřešit

- GML bod v použitém EPSG:4326 vyžaduje pořadí zeměpisná šířka, délka. Při čtení XML je také potřeba rozlišovat jmenné prostory prvků a atributů.
- Při rychlém klikání mohou starší odpovědi dorazit později. Počítadlo výběru proto dovolí aktualizovat panel a bod pouze poslednímu platnému požadavku. Starší požadavky se zatím neruší.

## Rychlé ověření

Vyzkoušejte výběr všech čtyř území, kliknutí na parcelu, opakované klikání a návrat z přehledové mapy do detailu. V užším okně se údaje přesunou pod ovládání.

Přímé API lze ověřit také bez mapy:

- [Platný dotaz](http://127.0.0.1:8000/api/parcel.php?lat=50.437&lon=15.351) vrátí JSON s údaji o parcele.
- [Chybějící souřadnice](http://127.0.0.1:8000/api/parcel.php) vrátí HTTP 400.
- [Bod bez parcely](http://127.0.0.1:8000/api/parcel.php?lat=0&lon=0) vrátí HTTP 404.

Časový limit dotazu na ČÚZK je 15 sekund. Při chybě služby nebo neplatné odpovědi vrací API HTTP 502 a zprávu pro uživatele.

## Co bych řešil s více časem

- Doplnit integrační testy a spouštět je v GitHub Actions při každém pushu. Při vývoji s AI by pomohly zachytit chyby v navržených změnách.
- Dočasně ukládat odpovědi API a omezit opakované dotazy na ČÚZK.
- Zvýraznit hranici vybrané parcely, aby bylo vidět celý pozemek.
- Pro další vývoj s AI doplnit AGENTS.md nebo CLAUDE.md se strukturou aplikace, pravidly kódu a příkazy pro spuštění a kontroly.
