# Mata Tsukuyumi — źródło w starym sklepie

23.11.2026: **opublikowana na PROD jako 4186**, z poprawionym opisem, ceną 149 zł i aktualnym lokalnym stanem 3 sztuk. Bez przypisania do BlackFrog. Lokalny produkt 4412. [Odbiór wdrożenia](../srodowiska/mata-tsukuyumi-release-20261123.md). Wcześniejsze wzmianki o braku importu/PROD opisują etap sprzed publikacji.

Odnaleziona 23.11.2026 w lokalnej bazie starej kopii sklepu. Tylko odczyt, bez importu produktu i bez zmiany danych starego sklepu. Uruchomiona do odczytu baza została ponownie zatrzymana.

- Produkt **8470**, „Mata Tsukuyumi”, slug `mata-tsukuyumi`, status `publish`, produkt prosty.
- Cena regularna i bieżąca **149 zł**, brak zapisanej ceny promocyjnej.
- Zarządzanie stanem włączone: **0 sztuk**, `outofstock`.
- Rozmiar **1000 × 750 mm**, tolerancja ±1 cm według opisu.
- Gumowa mata z zaokrąglonymi rogami, antypoślizgowym podkładem, ciemnym nadrukiem i białym Księżycem Tsukuyumi pośrodku. Opis wskazuje rozgrywkę 2–4 graczy; 5–6 pod warunkami.
- Kategorie `tsukuyumi`, `akcesoria-tsukuyumi`, klasa wysyłkowa `tylko-kurier`.
- Obraz wiodący: załącznik **8621**; w treści ilustracja `/wp-content/uploads/2021/03/tsukuyumi-mata-2.jpg`, ID **8620**. Brak zapisanej galerii.

Starszy produkt kampanijny: **5672**, „Mata”, slug `tsukuyumi-mata-kampania`, cena 149 zł, stan 0 / `outofstock`, obraz 5826. Tekst kampanijny zawiera historyczną cenę 129 zł; nie traktować jej jako bieżącej ceny produktu 8470.

## Import do nowej lokalnej strony — 23.11.2026

Na polecenie użytkownika przeniesiono produkt źródłowy **8470 → 4412**, zachowując nazwę i slug `mata-tsukuyumi`, opis/krótki opis, cenę 149 zł, zarządzanie stanem, 0 sztuk / wyprzedany, podatki i klasę wysyłkową. Przypisano grę Tsukuyumi, rodzaj Akcesorium, język PL i kategorie źródłowe. Adres według istniejącego routingu: `/produkt/tsukuyumi/mata-tsukuyumi/`. Wyprzedany produkt jest ukryty w katalogu zgodnie z ustawieniami sklepu; bez zmiany rzeczywistej dostępności.

Media **8621 → 4410**, **8620 → 4411**, oryginały w `media/tsukuyumi/mata/`. Zdjęcie wiodące zachowane, drugie osadzone w opisie jak w źródle; nie tworzono nieistniejącej galerii. Media w grupach Tsukuyumi/Sklep, metadane i rozmiary wygenerowane standardowo w WordPressie. Linki zdjęć i klasy wp-image przepisane na nowe ID; zastosowano polskie twarde spacje w tekstach, bez zmiany atrybutów.

Mapowanie dopisano do opcji `wtf_shop_import_map`; produkt ma `_wtf_source_product_id` i oryginalną ścieżkę źródłową. Ręczne skrypty `local-scripts/one-off/banner/export-mat-8470.php` i `import-mat-8470.php`; ponowienie nie nadpisuje istniejącego produktu. Eksport źródła w `backups/shop-mat-8470/20261123/source.json`. Bez przypisania do BlackFrog, bez importu innych produktów. PROD bez zmian.

Sprawdzono HTTP 200 strony produktu i obu zdjęć oraz brak odnośników do starej kopii w HTML. Stare kontenery WordPress i bazy zatrzymano ponownie; proxy nie uruchamiano.
Korekta językowa lokalnego produktu 4412: poprawiono składnię, interpunkcję, zapis wymiarów 1000 × 750 mm, zakres 2–4 i tolerancję ±1 cm; usunięto puste elementy HTML, zachowano ilustrację i polskie twarde spacje. Cena 149 zł i zastany przy korekcie stan 3 sztuk zachowane. Poprzednie teksty w backups/shop-mat-8470/20261123/before-language.json. Wzmianka o 5–6 graczach nadal zachowuje ogólne zastrzeżenie źródła; konkretne warunki nie zostały dopisane. PROD bez zmian.
