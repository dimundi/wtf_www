# WTF Promocje

23.11.2026: [wdrożono na PROD](../srodowiska/blackfrog-release-20261123.md). Produkcyjna akcja BlackFrog 4183 jest aktywna, bez przypisanych produktów, cen i limitów — użytkownik uzupełnia je ręcznie na PROD. Poniższe wcześniejsze wzmianki „PROD bez zmian” opisują etap lokalny sprzed wdrożenia.

Samodzielna wtyczka `wordpress/wp-content/plugins/wtf_promotions/`. Panel **WTF Promocje**, dostęp z uprawnieniem `manage_woocommerce`. Akcje typu `wtfp_action`: nazwa, włącznik, początek/koniec w Europe/Warsaw, rabat procentowy, indywidualne ceny, wybór produktów prostych, wyróżnienia i powiązany baner WTF Banery. Koniec wyłączny. Tabela zawiera ceny regularne/aktualne, podgląd obniżek oraz konflikty. Filtrowanie według gry i zbiorcze zaznaczanie dotyczą widocznych wierszy. Zapis opublikowanej, aktywnej akcji zatwierdza ustawienia cen.

Przy produkcie: **Akcja promocyjna** (`_wtf_promotion_id`) i **Wyróżnij w akcji** (`_wtf_promotion_featured`). Zastępują przejściowe pola BlackFrog. Akcja może przypisać produkt bez zmiany ceny; do obniżki potrzebny jest procent albo indywidualna cena. Przypisanie do innej akcji nie jest nadpisywane. Obsługiwane produkty proste; warianty wymagają osobnego rozszerzenia.

Ceny zapisują się natywnie w WooCommerce, razem z terminami. Koszyk, zamówienia i WTF Omnibus odczytują te same wartości. Własna migawka `_wtfp_snapshot` przechowuje cenę sprzed akcji. Wyłączenie, odpięcie produktu lub koniec akcji przywraca wcześniejszą cenę. Zapisana cena akcji zastępuje wcześniejszą promocję; migawka zachowuje jej cenę i terminy do przywrócenia. Wygasła wcześniejsza promocja nie jest wznawiana. Ręczna zmiana ceny w trakcie akcji zatrzymuje jej automatyczne nadpisywanie, z uwagą `_wtfp_notice` w panelu. Nie wykonuje się ponownie automatycznej próby dla produktu z tą uwagą; rozstrzygnięcie konfliktu wymaga świadomej korekty danych.

Synchronizacja na `wp_loaded` i zdarzeniach WP-Cron `wtfp_transition`. Dzięki kontroli podczas żądań nie wymaga wykonywania WP-Cron w DEV. Przy braku żądań/wykonawcy cron zapis cen kończący akcję następuje przy następnym uruchomieniu; ocena widoczności sprawdza czas bezpośrednio. Pełny cache stron na PROD musi wygasać/czyścić się przy terminach. Inicjalizacja DEV aktywuje wtyczkę, bez tworzenia i nadpisywania treści akcji.

## BlackFrog lokalnie — 23.11.2026

Akcja ID **4369**, opcja `wtfp_blackfrog_action`; opublikowana, włączona i aktywna. Start **22.11.2026 00:00**, koniec **7.12.2026 00:00 Europe/Warsaw**, czyli obejmuje cały 6 grudnia. Baner ID 4368, opcja `wtfb_blackfrog_banner`; powiązanie `_wtfp_banner` i zwrotne `_wtfb_promotion_id`. Wtyczka steruje widocznością banera i zakładki sklepu. Własne ograniczenia emisji WTF Banery nadal obowiązują. Produkty akcji dostają metkę BLACK/FROG przy cenie. Widok sklepu korzysta z ogólnego przypisania do akcji. Nie ustawiono produktów ani rabatów.

Oba SVG banera i tekst alternatywny zmieniono na „do 6 grudnia”. Skrypt utworzenia/migracji: `local-scripts/one-off/banner/setup-blackfrog-action.php`, tylko lokalnie, nie nadpisuje istniejącej konfiguracji. Testy na tymczasowych danych: rabat 20%, indywidualna cena, ponowna synchronizacja, koniec i przywrócenie cen, zachowanie innej promocji oraz ręcznej ceny, granice harmonogramu i widoczność powiązanego banera — poprawne; dane testowe usunięte. Test sklepu 390/1440 px poprawny.

## Wdrożenie

Wyłącznie na polecenie użytkownika. W paczce: nowa wtyczka, integracja `wtf-core/shop.php` i `shop-blackfrog.php`, filtr widoczności w `wtf_banner.php`, style sklepu i oba SVG. Aktywować po WooCommerce. Selektywnie przenieść akcję, baner, media, ustawienia i przypisania produktów, mapując ID na PROD oraz obie opcje. Nie kopiować lokalnych ID wprost ani całej bazy. Zachować kopię wcześniejszych cen, powiązań i plików. Zweryfikować harmonogram, wykonawcę cron/cache, koszyk i WTF Omnibus. Nie dołączać `local-scripts/` ani minigry. Paczki jeszcze nie przygotowano; PROD bez zmian.

Test panelu w przeglądarce: daty Europe/Warsaw, filtrowanie gry, zbiorczy wybór, podgląd 20% i zapis bez przypisywania produktów — poprawne. Zastany komunikat InPost o braku tokenu dotyczy zablokowanej integracji DEV. Tymczasową sesję administratora unieważniono.

23.11.2026 — poprawka zapisu ceny: wcześniej cena wpisana przy niezaznaczonym produkcie była pomijana. Wpisanie ceny automatycznie zaznacza produkt w JS; serwer również przypisuje produkt na podstawie niepustej ceny. Odznaczenie produktu lub zbiorcze odznaczenie czyści cenę i wyróżnienie w formularzu. Dodano wskazówkę w panelu. Test przeglądarkowy na osobnym produkcie i akcji: cena 80 zapisana bez ręcznego zaznaczania i zastosowana w WooCommerce, odznaczenie przywraca 100, przesłanie samej ceny 75 bez checkboxa również działa. Dane testowe usunięte, sesja unieważniona. Poprawka dołącza do zakresu następnego wdrożenia; PROD bez zmian.
BlackFrog: procentowa metka rabatu na kartach ma czarne tło i biały tekst, z zachowaną zieloną łapką. Pozostałe akcje zachowują dotychczasowe kolory. Klasa wtfp-sale-blackfrog nadawana tylko aktywnym produktom BlackFrog; potwierdzono renderowanie w sklepie.

Korekta: łapka procentowej metki BlackFrog również czarna; biały procent zachowany.

## Pula sztuk na produkt — 23.11.2026

W wierszu produktu pod ceną akcji pole **Pula sztuk w promocji**. Puste = bez limitu; 0 = wyczerpana pula. Zapis liczb całkowitych nieujemnych. Przy limitowanym produkcie widoczne zużyte/zarezerwowane i pozostałe sztuki. Pole dotyczy całej akcji, nie pojedynczego zamówienia. Obecnym produktom nie narzucono żadnych limitów.

Rezerwacja przy tworzeniu zamówienia przed płatnością, również przy ponownej płatności; utrzymywana w zamówieniach oczekujących, wstrzymanych i opłaconych. Anulowane, nieudane oraz w całości zwrócone zamówienia zwalniają pulę. Częściowe zwroty nie odnawiają puli automatycznie. Liczone są nowe zamówienia oznaczone akcją; nie przeliczamy historycznych zamówień sprzed mechanizmu. Wygasłe nieopłacone rezerwacje zwalnia standardowe anulowanie nieopłaconych zamówień WooCommerce; ustawienie czasu i wykonawcę cron trzeba sprawdzić na PROD.

Plik `quantity.php`, tabele `{prefix}wtfp_pools` i `{prefix}wtfp_claims` (InnoDB), automatyczna instalacja schematu. Atomowe rezerwacje wielu produktów z blokadami wierszy i warunkowym zwiększaniem użycia; nieudana rezerwacja wycofuje całe zamówienie z puli. Powtórne wywołania nie liczą sztuk ponownie. Bezpośredni zapis HPOS nie jest używany: dane zamówień przez API WooCommerce; własne tabele wyłącznie do liczników i rezerwacji. Przy spóźnionym potwierdzeniu płatności po zwolnieniu puli podejmowana jest ponowna rezerwacja; gdy niemożliwa, zamówienie trafia do wstrzymanych z notatką do ręcznej weryfikacji płatności i ceny.

Wyczerpanie puli przywraca cenę sprzed akcji, usuwa oznaczenia i produkt z widoku akcji; zwolnienie rezerwacji może ponownie uruchomić obniżkę. Aktualizowane ceny w koszyku. Koszyk z ilością większą niż pozostała pula wymaga zmniejszenia ilości; brak automatycznego dzielenia jednej pozycji na cenę regularną i promocyjną. Widoczność samej akcji i banera nadal zależy od harmonogramu.

Testy lokalne na tymczasowych produktach/zamówieniach: pula 2 szt., rezerwacja i jej idempotencja, przekroczenie limitu, wyczerpanie i powrót ceny regularnej, zwolnienie i ponowne włączenie ceny akcji, nieudana płatność, rozpoznanie pozycji Store API, wycofanie wieloproduktowej rezerwacji, pula 0 i bez limitu — poprawne. Test panelu: zapis 20 szt., licznik pozostałych, wyczyszczenie limitu bez usunięcia ceny — poprawny. Regresja harmonogramu, cen i banera poprawna. Dane testowe usunięte, sesja unieważniona.

Do wdrożenia dołączyć `quantity.php`, zmienione `wtf_promotions.php` i `admin.js`, ustawienia `_wtfp_limits` oraz dane obu tabel z mapowaniem ID akcji, produktów i zamówień. Nie przenosić testowych rezerwacji; nie zerować istniejącego zużycia przy aktualizacji. Przed wdrożeniem zweryfikować konfigurację anulowania nieopłaconych zamówień i cache. PROD bez zmian.

23.11.2026 — poprawka nakładania promocji wdrożona na PROD na polecenie użytkownika. Jeden plik `wtf_promotions.php`; aktualne ceny zapisane przez użytkownika na PROD zastępują wcześniejsze obniżki. Migawka zachowuje wcześniejszą cenę promocyjną i daty. Po końcu akcji lub wyczerpaniu puli wraca wcześniejsza obniżka, o ile nadal mieści się w swoim terminie; w przeciwnym razie cena regularna. Stare ostrzeżenie o istniejącej promocji jest usuwane po skutecznym zastosowaniu ceny; ochrona przed ręczną zmianą pozostaje. Metka i oferta akcji wymagają faktycznie zastosowanej ceny, jeśli skonfigurowano obniżkę.

Zestaw Kurzołaków 4130: regularna 285 zł, wcześniejsza 220 zł, BlackFrog 190 zł; migawka zachowała 220 zł. Wszystkie 14 cen indywidualnych aktualnie zapisanych na PROD zgodne z cenami WooCommerce po synchronizacji. Nie kopiowano żadnych lokalnych produktów, cen ani limitów. Kopie pliku i cen wyłącznie produktów przypisanych do tej akcji: `backups/blackfrog-release/20261123/takeover-fix/`; serwer `.wtf-staging/blackfrog-takeover-20261123/`.

Testy lokalne: 220→190→220, zachowanie migawki przy ponownej synchronizacji, przywrócenie poprzednich terminów, brak wznawiania wygasłej obniżki i brak metki przy niezastosowanej cenie; regresja puli sztuk — poprawne. PROD 390/1440 px: zestaw pokazuje 190 zł i −33%.