# Promocja Kurzołaków

## Aktualny priorytet

15.11.2026, 16:27 CET — **ostatnie zmiany rodzinnej strony wdrożone na PROD** na polecenie użytkownika: historyjki zaraz po zwiastunie, ciepłe wyróżnienie, trzy zachowane kafelki z poprawionymi tekstami i nagłówkiem „Co Was czeka przy stole?”. Zapisano tylko treść strony 4170 oraz `kurzolaki-family.css`; bez nowych mediów, zmian produktów, zamówień, klientów i pozostałych stron. Przed zapisem sprawdzono zgodność treści/CSS z poprzednim wdrożeniem. Kopia i wyniki w `backups/kurzolaki-profiles-release/20261115/family-followup/`, zdalnie `.wtf-staging/kurzolaki-family-followup-20261115/`. Zamówienia 2107 / użytkownicy 770 przed i po. Test PROD 1440/390 px: HTTP 200, właściwa kolejność historyjek, trzy kafelki, obraz załadowany, bez localhost i poziomego przepełnienia. Skrypty `deploy-family-followup.cjs`, `publish-family-followup.php`, `verify-family-followup.cjs`.

15.11.2026 — podczas diagnostyki użytkownik pokazał zadanie OVH `ovhConfig/refresh`, status „Zaplanowane”, utworzone 15:56 CET; potwierdził, że niczego nie uruchamiał. Odczytany `/home/oekkhvv-agent/.ovhconfig` ma mtime 10.04.2025, a w katalogu strony brak osobnego `.ovhconfig`. Nie zmieniano konfiguracji w naszej sesji. Publiczny status OVH przy sprawdzeniu oznaczał Cluster131 jako Operational; nie potwierdza to braku problemu pojedynczej usługi. Początek timeoutów poprzedzał utworzenie zadania, więc brak dowodu, że zadanie spowodowało awarię. Potrzebne szczegóły/ID zadania z panelu lub ustalenie OVH.

15.11.2026, od ok. 15:54 CET — zgłoszenie spowolnienia/niedostępności PROD. Diagnostyka wyłącznie odczytowa, bez restartów i zmian konfiguracji lub bazy. Początkowo główna i statyczny CSS: timeout 35 s, 0 bajtów; SSH i DNS działały. Następnie chwilowa poprawa: główna ok. 0,98 s, sklep 0,90 s, Kurzołaki 0,44–0,53 s, CSS 0,19 s. Kolejny pomiar: główna HTTP 200 / 0,83 s, sklep znów timeout 12 s / 0 bajtów — **problem nawraca, nie uznawać go za rozwiązany**. Obciążenie SSH ~0,7–0,8; baza 5 połączeń / 2 aktywne, brak widocznej długiej kwerendy własnego użytkownika, kolejka zadań bez zaległości. Przyczyna niepotwierdzona; wyniki `backups/kurzolaki-profiles-release/20261115/speed/`. Nie przypisywać definitywnie hostingowi ani wdrożeniu bez dalszych danych.

15.11.2026 — korekta: użytkownik chciał usunięcia powtórzeń w tekście, nie kasowania kafelków. Przywrócono strukturę trzech zalet i metrykę; nowy nagłówek „Co Was czeka przy stole?”, trzy odrębne tematy: różne cele frakcji, psikusy/zmieniająca się plansza, łączenie zdolności z dopałkami. Historyjki pozostają wyżej. Skrypt `family-selling-restore-copy.php`. Lokalnie, PROD bez zmian.

15.11.2026 — po przeniesieniu historyjek skrócono powtarzalną sekcję „Każdy ma swój plan.”. Zamiast trzech kafelków powtarzających własne plany, wspólny stół i kombinowanie: „Zagrajcie o landrynkę.” i jedno krótkie wprowadzenie do rywalizacji Flejtuchów, Robali i Pucy. Metryka 2–3 / 30 min / 10+ oraz przypis Sweet Revenge zachowane; szczegóły mechaniki i frakcji w dalszej części. Skrypt `family-selling-trim.php`, kopia `family-before-selling-trim.html`. Wyłącznie lokalnie, PROD bez zmian.

15.11.2026 — po wdrożeniu wracamy do pracy **wyłącznie lokalnej**. W wariancie rodzinnym historyjki przeniesione bezpośrednio za zwiastun, przed zalety i opis rozgrywki. Sekcja „Każdy stwór ma swoją historię.” otrzymała ciepłe wyróżnienie i dużą ilustrację Kudłacza; link do istniejących historyjek zachowany. Cel: mocniej rozróżnić narrację rodzinną (postacie/świat) od pojedynku (taktyka). Skrypt `family-stories-higher.php`, kopia treści `family-before-stories-higher.html`; test 1440/390 px: kolejność, obraz i link poprawne, bez poziomego przepełnienia. **Tych zmian nie wdrożono na PROD.**

15.11.2026 — **wdrożono na PROD `https://whatthefrog.pl` na wyraźne polecenie użytkownika**, punktowo, bez importu bazy. Strona wyboru `/kurzolaki/` (566), `/kurzolaki/oryg/` (4169), `/kurzolaki/slodko/` (4170), `/kurzolaki/bez-litosci/` (4171). Użyte media mapowane po ścieżkach, bez kopiowania lokalnych ID: 7 nowych rekordów, 63 nowe pliki WebP/pochodne (19,2 MB), istniejące pliki bez nadpisywania. Wdrożone 8 plików kodu: pięć CSS, `shop-game-offer.php` i punktowo zmodyfikowane aktualne produkcyjne `functions.php` / `wtf-core.php`. Eksperymentalny kolaż, nieużywane generowane grafiki, minigra i lokalne narzędzia wykluczone.

Wyróżniona istniejąca oferta produkcyjna `kurzolaki-zestaw` (4130): zmieniono tylko `_wtf_game_featured` i `_wtf_game_featured_since`, bez zapisu cen, magazynu i pozostałych danych produktu. Sprawdzono niezmienione ceny wszystkich 5 produktów Kurzołaków i SEO głównej strony. Zamówienia 2107 / użytkownicy 770 przed i po wdrożeniu; brak zmian/importu danych handlowych. EN bez publikacji. Backup treści/metadanych i zmienianych plików, manifest, wynik, mapy oraz zrzuty: `backups/kurzolaki-profiles-release/20261115/`; zdalnie `.wtf-staging/kurzolaki-profiles-20261115/`. Ewentualny powrót punktowy z `before-content.json` i `before-code/`, nigdy przez przywracanie całej bazy. Narzędzia `local-scripts/one-off/kurzolaki-profiles/*release*`.

Kontrola PROD: cztery strony przy 1440/390 px, HTTP 200, załadowane grafiki, film, poprawne odnośniki wariantów, brak localhost/minigry i poziomego przepełnienia. Hero wariantów ma wysokość okna; oferta pobiera aktualne 220 zł i notę cenową z PROD. Sklep, koszyk i produkt zestawu odpowiadają HTTP 200; bez testowego zamówienia. Źródłowe PNG zachowane tylko lokalnie; publiczne nowe WebP bez osadzonych metadanych o AI.

15.11.2026 — na polecenie użytkownika usunięto osadzone metadane nowych ilustracji w `media/kurzolaki/profiles/`, w tym informacje o pochodzeniu/obróbce AI (PNG caBX). Sprawdzono 98 plików PNG/WebP i miniatur; zmieniono 11 źródłowych PNG, WebP nie zawierały takich bloków. Dane pikseli zachowane identyczne (kontrola hashy bloków obrazu), informacje interpretacji koloru zachowane. Kopie przed zmianą i raport poza publicznym katalogiem w `backups/kurzolaki-metadata/20261115/`. Narzędzie `strip-image-metadata.cjs`, powtórny audyt bez bloków do usunięcia. Tylko lokalnie.

15.11.2026 — sekcja „Zajrzyjcie do Zakamarka.” (zwiastun) przeniesiona bezpośrednio pod pierwszy ekran wersji rodzinnej, analogicznie do pojedynku. Skrypt `family-trailer-higher.php`, lokalnie.

15.11.2026 — usunięta nadmierna przerwa przed Sweet Revenge w obu wariantach: grafika Box_SweetRevenge ma duży pusty margines wewnątrz pliku. Widok sekcji przycina go przez kontener i ujemne marginesy obrazu, bez edycji źródła. Mobilnie zmniejszone dodatkowo odstępy po sekcji frakcji i przed dodatkiem. Lokalnie.

15.11.2026 — rodzinna podstrona: hero dopasowany do wysokości okna bez minimum 730/740 px, z uwzględnieniem paska administratora. Gałganek i mucha rozsunięci na boki, Puca mniejsza w środku. Rysunkowa landrynka ponownie widoczna również na telefonach, poniżej postaci i nad opisem/linkiem. Nagłówek i logo dostosowane do wysokości. Sprawdzono 1440 × 900, 390 × 844 i 320 × 568: pełne hero, widoczna landrynka i dolny link, brak przepełnienia. Lokalnie.

15.11.2026 — podstrona „Bez litości”: hero zajmuje wysokość okna, bez wymuszonego minimum 700 px, z uwzględnieniem paska administratora. Link „Zajrzyj na pole bitwy” prowadzi do zwiastuna „Zanim staniesz do pojedynku”, przeniesionego bezpośrednio pod hero. „Koniecznie z dźwiękiem” ma ciemny tekst na żółtym tle. Mobilne zalety 01–03 w dwóch kolumnach: numer obok nagłówka i akapitu, mniejsze odstępy. Skrypt `duel-screen-refine.php`; przeglądarka 1440/390/320 px: wysokość hero zgodna z oknem, kotwica i kolejność poprawne, numery obok tekstu, bez przepełnienia. Tylko lokalnie.

15.11.2026 — całe oba kafelki ekranu wyboru są natywnymi linkami (tło, postacie, nagłówek, wizualny przycisk), desktop i telefon. Wewnętrzne przyciski zmienione na podpisy bez zagnieżdżonych linków; zachowany fokus klawiatury. Skrypt `choice-linked-cards.php`. Lokalnie.

15.11.2026 — mobilny layout ożywiony na polecenie użytkownika: pudełko i logo bliżej siebie, subtelne przechylenie hasła; kafelki lekko przekrzywione i przesunięte względem siebie. Gałganek wychodzi ponad żółtą ramkę, para pojedynku pokazana większym zbliżeniem i nadal kadrowana. Oddzielne ciaśniejsze odstępy na niskich telefonach. Bez nowych treści i ilustracji, desktop zachowany. Lokalnie.

15.11.2026 — korekta mobilnej kolejności: pudełko obok logo, pod nimi „Jedna gra. Dwa oblicza.”, bezpośrednio nad pytaniem „Jaki jest Twój styl gry?”. Lokalnie.

15.11.2026 — mobilnie hasło przeniesione nad logo po prawej stronie pudełka. Mucha i Glutek rozsunięci na zewnątrz kafelka, z przerwą między twarzami i przycięciem przy brzegach. Lokalnie.

15.11.2026 — mobilnie cofnięto rozciąganie kafelków: naturalna wysokość, ekran zachowuje minimalną wysokość okna. Kolejność: hasło na górze, większe pudełko obok logo, pytanie „Jaki jest Twój styl gry?”, kafelki. Pytanie zapisane w treści WP (`choice-style-question.php`). Mucha i Glutek w prawym kafelku twarzą w twarz, powiększeni i przycinani przez brzegi kafelka. Bez opisów kart, tytuł pojedynku nadal do prawej. Lokalnie.

15.11.2026 — mobilny ekran wyboru wypełnia dostępną wysokość `100svh` po odjęciu nagłówka i paska WP (dla zalogowanego). Góra: pudełko i logo obok siebie; pod nimi hasło i pytanie. Kafelki zajmują pozostałą wysokość, stopka poniżej pierwszego ekranu. W prawym kafelku próbnie mucha + Glutek, tytuł „Bez litości” wyrównany do prawej. Dodatkowa mucha ukryta na desktopie, jego układ zachowany. Skrypt `choice-duel-pair.php`. Sprawdzone 320 × 568, 375 × 667, 390 × 844: oba przyciski w pierwszym ekranie, bez poziomego przepełnienia. Lokalnie.

15.11.2026 — użytkownik odrzucił pierwszy skompaktowany widok telefonu. Nowy układ mobilny: dwa pionowe kafelki obok siebie, większe ilustracje u góry, nazwa i przycisk poniżej, bez opisów na telefonie. Pudełko, logo i hasło nad kafelkami. Stopka uproszczona, bez powtórzenia marki i miniaturowych znaków płatności. Desktop bez zmian. Sprawdzono 320/375/390 px: oba wybory widoczne bez przewijania, brak poziomego przepełnienia; na niskich ekranach stopka poniżej. Lokalnie.

15.11.2026 — logo gry nad „Jedna gra” w ekranie wyboru. Telefon: pudełko obok hasła, zwarte dwa kafelki i stopka. Przy niskich ekranach kafelki pokazują nazwę, postać i przycisk bez dodatkowych opisów. Główne wybory mieszczą się bez przewijania także przy 320 × 568. Skrypt `choice-logo-intro.php`, lokalnie.

15.11.2026 — Glutek w prawym kafelku dopasowany skalą i kadrem do Gałganka: 88% wysokości, 43% szerokości, odstęp od dołu 5%, cała sylwetka widoczna. Lokalnie.

15.11.2026 — Gałganek w rodzinnym kafelku odbity lustrzanie; poprawiony kadr, cała sylwetka mieści się wewnątrz kafelka (88% wysokości, odstęp od dołu). Drugi kafelek bez zmian. Lokalnie.

15.11.2026 — użytkownik zatwierdził powrót do kafelków. Zaktualizowano wyłącznie ilustracje: rodzinnie — `family-galganek-v2`, bez litości — `glutek-duel-v1`, już obecne w Mediach. Układ i treści bez zmian. Skrypt `choice-update-creatures.php`, lokalnie.

15.11.2026 — po konsultacji z odbiorcami użytkownik odrzucił rozbudowany kolaż: nie było jasne, co zrobić na ekranie. Przywrócono zapisaną wcześniej wersję „kafelki” z `backups/kurzolaki-choice/20261115-kafelki/`: pudełko i hasło nad dwoma osobnymi wyborami „Rodzinna rozgrywka” / „Bez litości”. Usunięto metadane `_wtf_kurz_collage`, więc eksperymentalny CSS nie jest ładowany. Ostatnia wersja kolażu zachowana w `local-scripts/one-off/kurzolaki-profiles/choice-before-restore.json`. Skrypt `restore-choice-tiles.php`. Lokalnie.

15.11.2026 — środek bez zmian; wspólne tło zastąpione dwoma niezależnymi blokami z przerwą 60 px (telefon 24 px). Lewy zielono-petrolowy, prawy śliwkowo-turkusowy, osobne zaokrąglenia i cienie. Pudełko, postacie, plakietka, strzałki i klikalne połowy zachowane. Lokalnie.

15.11.2026 — na wyraźne polecenie użytkownika dodano znaki ‹ i › po zewnętrznych stronach centralnego boksu, wskazujące wariant rodzinny i pojedynek. To wskazówki wizualne; przejście nadal przez klikalne połówki. Lokalnie.

15.11.2026 — centralna plakietka ma nieregularny obrys; wspólne ciemne tło rozświetlone zielenią, turkusem i śliwkowym różem. Cała lewa/prawa połowa kompozycji (łącznie z ilustracjami nad ramką i środkowym boksem) jest natywnym linkiem do właściwego wariantu. Wizualne przyciski pozostają podpisami tych samych dwóch odnośników; brak zdublowanych linków w nawigacji klawiaturą. Skrypt `choice-click-halves.php`. Test trafiania w sześć punktów przy 1440 i 390 px: właściwe adresy, brak poziomego przepełnienia. Lokalnie.

15.11.2026 — zatwierdzona kolejna próba: pod pudełkiem centralny kremowy boks z hasłem „Jedna gra. Dwa oblicza.”, oryginalnym logo i pytaniem. Pudełko nachodzi na górę boksu, postacie częściowo za pudełkiem. Dwa wybory pozostają po bokach; mocny skośny podział zastąpiony wspólnym tłem petrol. Logo pochodzi z oryginalnej strony, bez generowania nowego znaku. Skrypt `choice-logo-box.php`, lokalnie.

15.11.2026 — postacie ponownie przysunięte do środka, częściowo zasłaniane przez pudełko, nadal zwrócone na zewnątrz. Odrzucone mdłe beżowo-szare przejście: zastąpione nasyconym żółtym i głębokim granatem z wyraźną skośną granicą. Nagłówek pod pudełkiem jasny/malinowy dla czytelności. Wyłącznie lokalnie.

15.11.2026 — ekran wyboru: postacie rozsunięte ku bokom, pudełko wyżej nad ramką. Nagłówek „Jedna gra. Dwa oblicza.” oraz pytanie przeniesione pod pudełko, na środku kompozycji. Treść nadal w blokach WP (`choice-title-below.php`), osobne ustawienia telefonu. Lokalnie.

15.11.2026 — użytkownik odrzucił pełną generowaną scenę jako zbyt AI. Usunięta ze strony wyboru, plik zachowany roboczo. Nowy układ: większe prawdziwe pudełko wystaje ponad ramkę, dwie wcześniejsze postacie częściowo za pudełkiem, odwrócone ku zewnętrznym krawędziom ekranu. Bez generowania nowych ilustracji. Skrypt `choice-box-outside.php`, style `kurzolaki-choice-collage.css`. Kopia „kafelki” bez zmian. Tylko lokalnie.

15.11.2026 — druga próba kolażu `/kurzolaki/`: jedna panoramiczna ilustracja zamiast osobnych statycznych postaci. Ciekawska grupa po lewej, mucha i Glutek w pojedynku po prawej; oryginalne pudełko na osobnej warstwie, nagłówki i przyciski nadal edytowalne. Grafika `media/kurzolaki/profiles/choice-scene-v1.png` (Media 4346, WebP generowane przez WP), narzędzie imagegen. Brief: panoramiczny kadr 3:1, ciepły kolorowy tłok kontra ciemny pojedynek, duże wyraziste miny, spokojny środek na prawdziwe pudełko, bez napisów i bez generowania opakowania. Pełny prompt w `local-scripts/one-off/kurzolaki-profiles/choice-scene-prompt.txt`. Skrypt `choice-scene.php`; dotychczasowa kopia „kafelki” pozostaje bez zmian. Tylko lokalnie, do oceny.

15.11.2026 — użytkownik chce zachować poprzednią konfigurację `/kurzolaki/`, bo mu się podoba i możliwy jest powrót. **Wersja „kafelki” zapisana w `backups/kurzolaki-choice/20261115-kafelki/`**: treść i metadane strony 566, CSS, podglądy 1366/1440/1920/390 px oraz instrukcja przywrócenia. Nie nadpisywać tej kopii. Następnie lokalna próba spójnego kolażu: wspólne przejście jasne/ciemne, pudełko pośrodku, Gałganek i Glutek z wariantów zamiast dwóch osobnych kart; treści wyboru skupione na rodzinnej rozgrywce i pojedynku. Osobny styl `assets/kurzolaki-choice-collage.css`, ładowany tylko przy `_wtf_kurz_collage=yes`; wcześniejsze style nadal dostępne. Przywrócenie: treść strony z kopii + usunięcie `_wtf_kurz_collage`. Weryfikacja desktop/telefon bez poziomego przepełnienia, przy 1366 × 768 pełna strona mieści się w oknie. Tylko lokalnie, do oceny.

15.11.2026 — menu wariantów: „Jedna gra. Dwa oblicza.” jest linkiem do `/kurzolaki/`. Wszystkie trzy odnośniki mają klikalne pola min. 44 px wysokości, wygodniejsze odstępy i widoczny fokus klawiatury. Pusty obszar nakładanego nagłówka przestał przechwytywać kliknięcia; jego właściwe elementy pozostają interaktywne, bez wynoszenia menu wariantów nad rozwijane menu główne. Test punktów trafienia w środku i przy krawędziach linków, oba warianty przy 1440/390/320 px. Skrypt `local-scripts/one-off/kurzolaki-profiles/profile-nav-links.php`. Lokalnie.

15.11.2026 — korekta użytkownika: **handicapy są nieoficjalne**. Nie przedstawiać ich jako mechanizmu ani zalety oficjalnej gry. Usunięto z rodzinnej strony wzmiankę w selling pointach i cały osobny blok wyrównywania szans; wcześniejsze zapisy o handicapach są nieaktualne. Zastąpiono argumentem „Wspólny stół. Każdy ma co kombinować.” i informacją o taktycznej rywalizacji od 10 lat. Nadtytuł prezentacji pudełek w obu wariantach: „PUDEŁKO I ZAWARTOŚĆ”, zamiast „Od postaci do Twojego stołu”. Skrypt `local-scripts/one-off/kurzolaki-profiles/remove-handicaps.php`. Lokalnie.

15.11.2026 — podpis „Dodatek” ze strzałką obniżony bliżej pudełka Sweet Revenge. Na polecenie użytkownika dodano do stałych boksów „Kup podstawkę” → `/produkt/kurzolaki/podstawka/` oraz „Kup dodatek” → `/produkt/kurzolaki/sweet-revenge/`. Oba warianty; niezależny dynamiczny blok wyróżnionej oferty bez zmian. Skrypt `local-scripts/one-off/kurzolaki-profiles/base-addition-buttons.php`. Lokalnie, bez PROD.

15.11.2026 — doprecyzowanie strzałki: usunięto link/strzałkę z nagłówka „Landrynka ma własny plan.”. Na kompozycji pudełek dodano mały podpis „Dodatek” ze strzałką wskazującą Sweet Revenge, na wyraźne polecenie użytkownika. Etykieta jest blokiem tekstowym i elementem CSS, bez zmiany plików ilustracji. Oba warianty lokalnie; skrypt `local-scripts/one-off/kurzolaki-profiles/addition-label.php`.

15.11.2026 — wyróżniona oferta zmniejszona: niższy obraz, ciaśniejsze odstępy i nagłówek; szerokość wyrównana do prezentacji gry (max 1240 px, selektor `.wtf-game-offer.wrap` zapobiega nadpisaniu przez bazowe `.wrap`). Informacja o osobnym Sweet Revenge przeniesiona do kafelka dodatku. Nagłówek „Landrynka ma własny plan.” jest linkiem do `#dust-expansion`, ze strzałką widoczną po najechaniu/fokusie klawiatury, stale widoczną na dotyku — na wyraźne życzenie użytkownika. Oba warianty lokalnie; skrypt `local-scripts/one-off/kurzolaki-profiles/addition-link.php`.

15.11.2026 — trzy części prezentacji: stała gra, stały dodatek i dynamiczna wyróżniona oferta. Usunięto z obu wariantów sztywne linki do produktów oraz skład aktualnego zestawu w części informacyjnej. Checkbox WooCommerce „Wyróżnij na stronie gry” korzysta z istniejącej klasyfikacji „Gra”; wspólny renderer bez zapisanych ID produktów. Trzeci blok pobiera nazwę, obraz, krótki opis i cenę wraz z notą Omnibus, znika bez dostępnego wyróżnienia. Lokalnie zaznaczony zestaw 4205. Obsługa uniwersalna przez `[wtf_game_offer game="slug-gry"]`, bez osobnego bytu/panelu. Szczegóły edycji: `wtfDoc/sklep/szablon-produktu.md`. Testy: nonce i checkbox, wybór wg gry/czasu, magazyn/widoczność, aktualizacja ceny i opisu, wyłączenie; przeglądarka obu wariantów 1440/390 px bez przepełnienia. Wyłącznie lokalnie.

15.11.2026 — oba warianty (4298/4299) mają po sekcji zalet prezentację „Tak wygląda Twoja gra.”: oryginalne pudełko podstawki, mniejsze pudełko Sweet Revenge i rozłożona plansza/elementy. Jasna/ciemna oprawa zgodna z wariantem. „Sama gra” prowadzi do `/produkt/kurzolaki/podstawka/` (806), „Gra z dodatkiem” do istniejącego `/produkt/kurzolaki/zestaw/` (4205); wprost podano skład zestawu: podstawka + Sweet Revenge + akrylowe plamy. Dodano informację, że Sweet Revenge nie jest częścią pudełka podstawki. Treści w blokach WTF Core, style `assets/kurzolaki-product-showcase.css`; skrypt i kopie w `local-scripts/one-off/kurzolaki-profiles/`. Test obu wariantów 1440/390 px: HTTP 200, właściwa kolejność, trzy obrazy załadowane, poprawne linki ofert i brak przepełnienia poziomego. Wyłącznie lokalnie.

15.11.2026 — dostosowana dalsza część rodzinnej strony 4298: nowe trzy argumenty „Każdy gra po swojemu”, „Młodsi i starsi. Wyrównajcie szanse”, „Słodka oprawa. Sprytne decyzje”; poniżej wyjaśnienie handicapów i bardziej doświadczonego gracza z trudniejszym warunkiem zwycięstwa. Metryka 2–3 graczy* z przypisem o 4 osobach z Sweet Revenge. Przeredagowano rundę, frakcje, grę we dwoje, zwiastun i dodatek w rodzinnym tonie, zachowując rywalizację, wiek 10+ oraz niezmienione cytaty recenzentów. Usunięto powtórzone wyróżniki i blok taktyczny, uporządkowano sekcje oraz pastelową oprawę. Hero bez zmian. Skrypt `local-scripts/one-off/kurzolaki-profiles/family-rest-page.php`, kopia `family-before-rest.html`. Test 1440/390 px: przypis i kotwice poprawne, zachowany jeden blok handicapów, brak poziomego przepełnienia, obrazy wybranych sekcji załadowane. Tylko lokalnie.

15.11.2026 — logo rodzinnego hero powiększone o około 25%; podpis zmieniony na „Gra taktyczna · 10+ · około 30 minut” zgodnie z poleceniem użytkownika. Lokalnie, bez wdrożenia PROD.

15.11.2026 — rodzinne hero: hasło z logo obniżone responsywnie względem wysokości okna, postacie lekko podniesione, aby połączyć tekst i scenę. Landrynka przesunięta lekko w lewo i niżej względem Pucy. Dla niskich ekranów desktopowych ograniczony odstęp od góry. Wyłącznie lokalnie.

15.11.2026 — rodzinna landrynka zastąpiona osobną rysunkową ilustracją z kredkową fakturą, miękkimi refleksami i cieplejszym malinowo-różowym kolorem. Plik `media/kurzolaki/profiles/family-landrynka-v1.png`; skrypt `local-scripts/one-off/kurzolaki-profiles/family-candy.php`. Animacja i ukrycie mobilne zachowane, cukierek pojedynkowy bez zmian. Wyłącznie lokalnie.

15.11.2026 — rodzinne hero: logo przeniesiono pod hasło; postacie zbliżono do środka. Puca na desktopie opuszczona do landrynki, na telefonie ustawiona wyżej za pozostałymi, żeby zachować widoczność twarzy (cukierek nadal ukryty). Test 1440/390 px: brak przepełnienia, trzy ilustracje załadowane, ograniczenie ruchu działa. Zmiana wyłącznie lokalna.

15.11.2026 — po akceptacji koncepcji rodzinnego hero dopasowano postacie do wspólnej sceny: nowe ilustracje wygenerowane z oryginałów, Gałganek zwrócony w prawo, Plujka w lewo, Puca z pełną sylwetką i lekkim uśmiechem. Spójne ciepłe światło, przezroczyste tła, bez śladów podłoża i małych muszek; zachowano oddzielne animacje. Pliki `media/kurzolaki/profiles/family-{galganek,plujka,puca}-v2.png`, Media 4320/4321/4322. Skrypt i kopia poprzedniej wersji: `local-scripts/one-off/kurzolaki-profiles/family-characters-v2.php`, `family-before-characters-v2.html`. Usunięto maskowanie uciętej Pucy, dostosowano wielkość i położenie postaci. Test 1440/390 px: trzy postacie załadowane, brak poziomego przepełnienia i błędów JS, landrynka ukryta na telefonie, ograniczenie ruchu działa. Zmiana tylko lokalna.

15.11.2026 — lokalna próba pierwszego ekranu rodzinnego `/kurzolaki/slodko/` (4298): jasna kremowa scena z Gałgankiem, Plujką i Pucą, hasło „Przy jednym stole. Każdy po swojemu.”, oryginalne logo oraz metryka rodzinna gra taktyczna / 10+ / około 30 minut. Oryginalne ilustracje postaci, bez nowych generowanych assetów; landrynka wykorzystuje istniejący asset z pojedynku i jest ukryta mobilnie. Subtelne wejście postaci i kołysanie, statyczny wariant przy ograniczeniu ruchu. Dalsze sekcje rodzinnej strony jeszcze bez przebudowy. Style `assets/kurzolaki-family.css`; skrypt i kopia poprzedniego stanu w `local-scripts/one-off/kurzolaki-profiles/`. Test 1440/390 px: HTTP 200, trzy postacie, brak przepełnienia i błędów JS, obrazy widocznych elementów załadowane, ograniczenie ruchu działa. W końcowej korekcie użyto czytelniejszej samodzielnej Pucy `puca-zostawia-smugi-l.webp`. Tylko lokalnie, do oceny.

15.11.2026 — metryka strony pojedynku: „2–3 graczy*” z odnośnikiem do przypisu „Z dodatkiem Sweet Revenge zagracie także w 4 osoby.”. Dalsza strona dopasowana do rywalizacji: poprawione opisy rundy, frakcji, rewanżu, dodatku, zwiastuna i przejść między sekcjami; cytaty recenzentów zachowane. Usunięto z tego wariantu powtórzone trzy wyróżniki i rodzinny blok. Menu sekcji po hero; kolejność: zalety → plansza → pojedynek → zwiastun → frakcje → dodatek → zasady wideo → opinie → historie → języki → autorzy → oferta. Pierwotna i rodzinna strona bez zmian. Skrypt i kopia treści: `local-scripts/one-off/kurzolaki-profiles/duel-rest-page.php`, `duel-before-rest.html`. Test 1440/390 px: przypis działa, wszystkie kotwice mają cel, zalety bezpośrednio przed `dust-play`, landrynka ukryta mobilnie, brak przepełnienia poziomego. Tylko lokalnie.

15.11.2026 — landrynka ukryta na telefonach do 700 px. Na stronie pojedynku przed `dust-play` („Każda runda. Nowy sprytny plan.”) dodano sekcję „Tu wygrywa spryt.”: różne cele frakcji, kombinacje zdolności z kafelkami dopałki, bezpośrednia rywalizacja i reakcja na ruchy przeciwnika. Trzy kolumny desktop / pionowo na telefonie, edytowalne bloki WTF Core, metryka 2–3 / około 30 minut / 10+. Logo pozostaje do późniejszej korekty. Skrypt `local-scripts/one-off/kurzolaki-profiles/duel-selling-points.php`. Tylko lokalnie.

15.11.2026 — logo w hero pojedynku przeniesione pod hasło „We dwoje. Bez litości.”. Użytkownik nadal ocenia kolorystykę logo jako zbyt słabą; do rozważenia osobny wariant kolorystyczny do ciemnego tła z zachowaniem obecnego liternictwa. Nie wygenerowano nowego znaku. Zmiana lokalna.

15.11.2026 — korekta hero pojedynku: menu wariantów podniesione, logo większe i bardziej nasycone (filtr CSS), hasło lekko zmniejszone i przybliżone do logo. Usunięty przycisk zatrzymania/wznowienia animacji zgodnie z poleceniem użytkownika; usunięto niepotrzebny JS. Obsługa `prefers-reduced-motion` pozostaje w CSS. Tylko lokalnie.

15.11.2026 — do hero pojedynku dodano oryginalne logo gry z zachowanej strony 4295, centralnie nad hasłem. Dostosowano pozycję i rozmiar hasła na desktopie i telefonie. Tylko lokalnie; skrypt `local-scripts/one-off/kurzolaki-profiles/duel-logo.php`.

15.11.2026 — kolejna korekta muchy: `media/kurzolaki/profiles/mucha-duel-v3.png`, cienkie ilustracyjne nogi zamiast muskularnych, oba oczy skierowane na przeciwnika. Zachowana bojowa pozycja, bez małych muszek. Landrynka obniżona: desktop `bottom:11%` (wcześniej 20%), telefon 18% (wcześniej 25%). Wcześniejsze assety zachowane. Skrypt lokalny `local-scripts/one-off/kurzolaki-profiles/duel-fly-v3.php`. Bez zmian PROD.

15.11.2026 — korekta animowanego hero na życzenie użytkownika: CSS-ową płaską landrynkę zastąpiono osobną ilustracją grubego, szklistego cukierka na wzór reklamy 4 (Media 4311, `media/kurzolaki/profiles/landrynka-duel-v2.png`). Mucha ma bojową, pochyloną pozycję bez małych muszek (Media 4310, `mucha-duel-v2.png`). Obie ilustracje wygenerowane z referencji reklamy 4, przezroczyste tło, animacja nadal w CSS. Tło sceny rozciągnięto pod nagłówek główny i przełącznik wariantów, podobnie jak na Elekcie; hero zajmuje pełną wysokość okna. Skrypt `local-scripts/one-off/kurzolaki-profiles/duel-assets-v2.php`. Wyłącznie lokalnie.

15.11.2026 — lokalna próba animowanego pierwszego ekranu `/kurzolaki/bez-litosci/`: duża Plujka po lewej, Glutek po prawej, pośrodku różowa landrynka z blaskiem i przebiegającym lśnieniem (CSS). Postacie wjeżdżają z boków, „We dwoje” wsuwa się, „Bez litości” dostaje jednorazowe lekkie uderzenie; po wejściu subtelny ruch. Przycisk zatrzymania/wznowienia i statyczna kompozycja dla `prefers-reduced-motion`. Glutek jest wygenerowanym wycięciem na podstawie reklamy 4, zapisany w `media/kurzolaki/profiles/glutek-duel-v1.png`, Media 4308; Plujka pochodzi z oryginalnych mediów. Animacja nie jest filmem ani minigrą. Treść w blokach WTF Core, style/skrypt `assets/kurzolaki-duel.css/js`; jednorazowy import i kopia wcześniejszej treści w `local-scripts/one-off/kurzolaki-profiles/`. Test przeglądarkowy 1440/390 px: HTTP 200, obie postacie załadowane, brak poziomego przepełnienia i błędów JS, pauza i ograniczenie ruchu działają. Nie wdrożono PROD.

15.11.2026 — próba na życzenie użytkownika: wskazana grafika `2026/10/Pudlo_Kurzolaki-1.webp` po lewej, obok nagłówek „Jedna gra. Dwa oblicza.” i pytanie wyboru; dwa kafelki poniżej. Telefon: grafika nad tekstem. Sprawdzone 1366 × 768 bez przewijania. Wyłącznie lokalnie; skrypt `local-scripts/one-off/kurzolaki-profiles/choice-side-heading.php`.

15.11.2026 — doprecyzowanie użytkownika: wybór dotyczy sposobu gry, a słodkie stwory występują w obu wariantach. Lewy kafelek: „Rodzinna rozgrywka”, opis „Wspólny stół, różne pokolenia i sprytne zagrania. Każdy ma swój sposób na zwycięstwo.”, przycisk „Zagrajcie rodzinnie”. Prawy pozostaje „Bez litości” z przekazem taktycznego pojedynku. Podtytuł wyboru: „Rodzinna rozgrywka czy pojedynek bez litości?”. Przełącznik wariantów: „Rodzinnie” / „Bez litości”. Dotychczasowy adres `/kurzolaki/slodko/` zachowany; nie ustalono zmiany URL. Zapisano lokalnie, bez zmian PROD; oryginał bez zmian.

15.11.2026 — dopracowanie ekranu wyboru po odrzuceniu wyglądu draftu: usunięto miniaturki reklam z wbudowanymi napisami; kafelki wykorzystują istniejące media Gałganka i Plujki. Większa ekspozycja pudełka zależna od wysokości okna, krótszy tekst, dwukolorowy nagłówek, jasny i ciemny kafelek z ilustracją oraz klikalną całą powierzchnią. Subtelne różowo-zielone tło zamiast faktury. Zachowana kolejność: gra → tekst → wybór. Zmiany lokalne; skrypt `local-scripts/one-off/kurzolaki-profiles/refine-choice.php`. Bez nowych generowanych grafik.

15.11.2026 — korekta ekranu wyboru według użytkownika: pudełko wyśrodkowane u góry, poniżej nagłówek i tekst, następnie dwa kafelki obok siebie. Desktopowe kafelki mają ilustrację po lewej i opis z przyciskiem po prawej. Sprawdzone 1366 × 768: pełna strona mieści się w ekranie. Skrypt `local-scripts/one-off/kurzolaki-profiles/center-choice.php`; zmiana lokalna.

15.11.2026 — ekran wyboru `/kurzolaki/` uzupełniony o grafikę pudełka zachowaną z oryginału. Desktop: pudełko po lewej, dwa warianty po prawej, krótsze opisy i zwarta stopka z linkami. Sprawdzone 1366 × 768, 1440 × 900 i 1920 × 1080: pełna wysokość dokumentu mieści się w ekranie; oba przyciski widoczne, brak przewijania poziomego. Telefon 390 px: układ pionowy z przewijaniem. Zmiana wyłącznie lokalna; skrypt `local-scripts/one-off/kurzolaki-profiles/compact-choice.php`.

15.11.2026 — wykonano lokalny pierwszy wariant podziału: `/kurzolaki/` (566) to wybór „Jedna gra. Dwa oblicza.”, `/kurzolaki/slodko/` (4298) zachowuje kolorową stronę z przełącznikiem, `/kurzolaki/bez-litosci/` (4299) ma ciemną oprawę, otwarcie zgodne z reklamą 4 i wcześniejszą prezentację mechaniki/gry we dwoje. Oryginał `/kurzolaki/oryg/` (4295) bez zmian. Treści w blokach WTF Core, style `assets/kurzolaki-profiles.css`, wybór oprawy przez `_wtf_kurz_profile`. Grafiki reklam 2 i 4 skopiowane do `media/kurzolaki/profiles/` i zarejestrowane w Mediach, bez generowania nowych ilustracji. Skrypt i kopia stanu przed zmianą: `local-scripts/one-off/kurzolaki-profiles/`. Weryfikacja przeglądarkowa 390/1440 px: cztery adresy HTTP 200, poprawne linki wariantów, brak poziomego przepełnienia i błędnych obrazów. Następnie na telefonie przesunięto ilustrację ciemnego hero przed tekst. Wyłącznie lokalnie, do oceny użytkownika; bez nowej kampanii i wdrożenia PROD.

15.11.2026 — dwa kierunki prezentacji: słodki oraz mroczny/taktyczny „Bez litości”. Reklamy mają prowadzić bezpośrednio do odpowiedniego wariantu; docelowo `/kurzolaki/` jako wybór oblicza gry. Na polecenie użytkownika zachowano obecną stronę lokalnie pod `/kurzolaki/oryg/` (PL 4295, dziecko 566), z identyczną treścią, szablonem, oprawą i metadanymi SEO/społecznościowymi. Strona 566 pozostaje bez zmian do przygotowania wyboru. Nie wdrożono na PROD. Jednorazowy skrypt: `local-scripts/one-off/kurzolaki-profiles/create-original.php`.

**15.11.2026 — analiza pierwszej płatnej kampanii:** wydano 319,85 zł, uzyskano 630 wyświetleń strony docelowej; użytkownik potwierdził zero sprzedaży Kurzołaków. Zamiast uzgodnionego równego testu cztery reklamy miały wspólny budżet zestawu; 04 zużyła 94% wydatków. Brak podstaw do wyboru zwycięskiej grafiki. Wyniki, przypisanie kreacji 01–04, ograniczenia analizy i dalsze kroki: [dokumentacja kampanii](../../marketing/kurzolaki/02-kurzolaki-reklama/1/post.md). Najbliższy krok: potwierdzić rzeczywisty URL reklamy 04 i zgodność strony z obietnicą rozgrywki dla dwojga. Inne produkty sprzedają się na stronie. Nowa kampania i budżet niezatwierdzone.

**Ostatnie poprawki mobilne i planszy wdrożone na PROD 31.10.2026:** brak białej kartki pod planszą, zajawka ukryta na telefonach, marginesy PL/EN po 12 px, większa kompozycja pudełka. Sprawdzone na trzech rozmiarach telefonu i desktopie. Logo nadal przy dole pierwszego ekranu; minigra pozostaje lokalna.

Kolejna poprawka wyłącznie lokalna: usunięto białe tło, padding, obrót i prostokątny cień spod planszy w sekcji „Jak grać”. Przezroczysta ilustracja leży bezpośrednio na papierowym tle strony, z delikatnym cieniem dopasowanym do elementów gry. CSS `kurzolaki.css`.

**31.10.2026 — powyższe poprawki strony Kurzołaków wdrożone na PROD na polecenie użytkownika:** zajawka i trzy wyróżniki, pogrubienie asymetrii w akapicie fabularnym, mobilne logo przy dole pierwszego ekranu, ograniczona plama nagłówka oraz cieniowanie kolorowych boksów. Test PROD: 320×568, 390×844, 430×932 i powrót do desktopu, teksty/gradienty poprawne, bez przepełnienia i nachodzenia plamy na zajawkę. Minigra nadal 404. Kopie: `.wtf-staging/kurz-copy-release-20261031/` oraz `backups/promo-release/20261031/kurz-copy-before.tar.gz`.

Lokalnie ograniczono plamę za głównym hasłem, aby nie zachodziła na zajawkę. Plama, kolorowe wyróżniki, boksy informacyjne, plakietki, notatki i tło dodatku otrzymały gradienty, rozświetlenie i miękkie cienie spójne z tłem pudełka; nieregularne kształty i kolory zachowane. Przyciski zachowują ciemny charakterystyczny cień. Obejrzano 390/1440 px, brak przepełnienia. Zmiana w `kurzolaki.css`, bez wdrożenia PROD.

Lokalnie na telefonach do 650 px ilustracja i logo Kurzołaków wypełniają pierwszy ekran; logo kończy się 12 px nad dolną krawędzią, a hasło i opis zaczynają się poniżej. JS przenosi istniejące elementy tylko w układzie mobilnym i przywraca desktop; bez JS zachowana zwykła kolejność strony. Sprawdzone 320×568, 390×844, 430×932 i powrót do 1440 px. Style `kurzolaki.css`, zachowanie `kurzolaki.js`. Wyłącznie lokalnie.

31.10.2026 po wdrożeniu promocji przygotowano kolejną poprawkę **wyłącznie lokalnie**: zajawka „Nie daj się zwieść słodkim pyszczkom…” w pierwszej sekcji oraz trzy wyróżniki przed menu i zwiastunem: asymetryczne frakcje, taktyczne decyzje, bezpośrednia rywalizacja. W akapicie fabularnym pogrubiono „Asymetryczne frakcje”; zastąpiono wcześniejszy długi blok o taktyce, bez powtarzania treści. Edytowalne bloki strony 566 i style `kurzolaki.css`. Sprawdzono układ 1440/390 px, bez przepełnienia. Bez kolejnego wdrożenia PROD.

30.10.2026 na polecenie użytkownika wdrożono na PROD dwa przyciski „Kup Kurzołaki” na każdej ze stron `/kurzolaki/` i `/kurzolaki/historyjki/` oraz subtelny link w opisie gry. Wszystkie prowadzą do `https://whatthefrog.pl/sklep/?game=kurzolaki`. Zmieniono punktowo treści PROD oraz dodano wyłącznie reguły CSS tych linków, bez podmiany stron lokalnymi i bez minigry. HTTP obu stron i sklepu 200; po dwa przyciski, link tekstowy i aktywny filtr potwierdzone. Kopie i receipt: prywatny katalog hostingu `.wtf-staging/kurzolaki-shop-links-20261030/`.

Przygotować testową kampanię na Facebooku z zaakceptowanych ilustracji: landing page, Meta Pixel i pomiar efektów. Najpierw przygotowanie lokalne; wdrożenie i start reklam na polecenie użytkownika. Minigra wykluczona.

Kolejność: ustalić stronę docelową → przygotować landing i pomiar → sprawdzić zgody, przejście do koszyka oraz zdarzenia → skonfigurować kampanię, budżet i czas testu → uruchomić i ocenić wyniki.

Stan techniczny: 31.10.2026 wdrożono na PROD Pixel `2354007262067045` („What The Frog — strona i sklep”) z osobną zgodą marketingową i uzupełnieniem polityk. Na początek `PageView` i `ViewContent`; koszyk i zakup kolejnym etapem. Wdrożono także podglądy społecznościowe stron i produktów, SEO historyjek, Facebook w stopce i przełącznik grafik wydawnictwa. **Aktywna grafika tymczasowa: AleGramy, stoisko A64, Mucha.** Po targach wyłączyć ją w Ustawienia → Ogólne i zapisać. Minigra nadal poza PROD (404). Szczegóły: `wtfDoc/srodowiska/promocja-release-20261031.md`. Odbiór zdarzeń w Meta do potwierdzenia.

Stroną docelową będzie obecna `/kurzolaki/`, bez osobnego landingu. Odczyt publicznego HTML 30.10.2026: podstawowe parametry gry są na początku, ale brak bezpośredniego linku do zakupu podstawki; link zakupowy w treści prowadzi tylko do Sweet Revenge. Strona podstawki odpowiada HTTP 200 i ma przycisk „Dodaj do koszyka”. Najbliższa proponowana poprawka: „Kup Kurzołaki” na początku i na końcu strony gry, prowadzące do `/produkt/kurzolaki/podstawka/`. Bez zmian podczas audytu; wygląd na telefonie i pełny proces zakupu jeszcze niesprawdzone.

Przygotowujemy stronę do promocji Kurzołaków przed świętami. Chcemy też zachęcić do odwiedzenia naszego stoiska na targach za tydzień.

Główny kierunek promocji: **Kurzołaki jako prezent świąteczny**.

Pierwszy etap pokazuje zalety gry, bez choinki i bez bezpośredniego hasła „prezent”. Motyw świąteczny wprowadzimy później.

Grafiki: energiczne, kolorowe kompozycje z postaciami i charakterystycznym liternictwem, ze stonowaną ilością drobnych ozdobników w tle. Bez przechodzenia w minimalistyczne układy. Wzór: zaakceptowane kompozycje frakcyjne `4` i `5`, wersje `v3`, w `marketing/kurzolaki/02-kurzolaki-reklama/1/`.

## Kanały internetowe

Takie same dwa przyciski dodano lokalnie na początku i końcu `/kurzolaki/historyjki/` (PL 4117); zachowane dotychczasowe linki poznawania postaci i gry. Cel: `/sklep/?game=kurzolaki`. Kopia: `backups/kurzolaki-shop-links/20261030/stories-before.html`.

30.10.2026 lokalnie dodano „Kup Kurzołaki” na początku i na końcu strony oraz subtelny link w opisie gry. Wszystkie trzy prowadzą do `/sklep/?game=kurzolaki`, czyli oferty Kurzołaków. Odczyt HTTP strony i sklepu: 200; dwa przyciski i aktywny filtr potwierdzone. Kopia treści: `backups/kurzolaki-shop-links/20261030/page-before.html`; skrypt: `local-scripts/one-off/kurzolaki-assets/shop-links-local.php`. Bez wdrożenia na PROD.


- Facebook, Instagram i YouTube — mamy własne kanały.
- TikTok — możemy założyć konto na potrzeby promocji.
- Płatne reklamy Meta — wchodzą w grę.
- Newsletter — na razie odpada: brak narzędzi i problem z blokowaniem domeny. Do rozwiązania osobno.

## Materiały źródłowe

W `D:\GoogleDrive - firmowy\Mój dysk\Gry\KurzołakiNew\`:

- `MaterialyPrasowe/` — opisy gry, materiały PL/EN i assety.
- `Marketing/` — grafiki, zdjęcia z wydarzeń, instrukcja i materiały dla recenzentów.
- `Links/` — ilustracje i pliki źródłowe elementów gry oraz frakcji.
- `Logo/` — logo PL/EN i pliki źródłowe.
- `Trailer/` — film „Trailer na targi.mp4”, audio i plansze końcowe.
- `Sweet Revenge/` — materiały dodatku.
- `!Zbiorka/` — grafiki, galeria i materiały wcześniejszej kampanii.
- `www/` — materiały obecnej strony.

## Plan publikacji

ALEgramy: 7–8.11.2026, AMBEREXPO, Gdańsk. Stoisko A64, jak w latach ubiegłych. W poście zapowiadamy też matę materiałową i kość splugawienia ze zbiórki Klanarchii; bez ich ilustracji na grafice. Klanarchia nie dominuje przekazu.

Materiały w `marketing/kurzolaki/`, jeden katalog na akcję, ze wspólnymi tekstami i plikami dla wszystkich kanałów:

- `01-alegramy/` — publikacje związane z ALEgramy.
- `02-kurzolaki-reklama/` — post Kurzołaków i materiały do płatnej reklamy Meta.

W każdej akcji kolejne publikacje numerujemy od `1/`. Katalog tworzymy dopiero przy przygotowaniu publikacji, bez pustych katalogów na zapas. Teksty, grafiki i filmy danej publikacji trzymamy razem, niezależnie od kanału. Pierwszy post targowy i jego grafika są w `01-alegramy/1/`.

Pierwszy post publikujemy równocześnie na Facebooku i Instagramie. Podziękowania za zakończoną zbiórkę Klanarchii już opublikowano.

Przygotowujemy też krótkie filmy na YouTube Shorts promujące Kurzołaki.

| Kiedy | Temat | Materiał |
|---|---|---|
| 31.10, 7 dni przed targami | Targi i nasze stoisko — Facebook i Instagram równocześnie | Zaproszenie; będzie można zobaczyć m.in. matę ze zbiórki i Kurzołaki. Klanarchia nie jest głównym tematem. |
| Drugi post, termin do ustalenia | Kurzołaki — post wsparty płatną reklamą Meta | Zalety gry, przejście do sklepu; bez oprawy świątecznej. |
| 3 dni przed | Jak się w to gra? | Krótki film: ciekawy moment lub decyzja gracza; zaproszenie do wypróbowania na targach. |
| Dzień przed | Spotkajmy się na stoisku | Grafika: termin, miejsce, numer stoiska i atrakcje. |
| Podczas targów | Kurzołaki przy stole | Codziennie kilka relacji: rozgrywki, reakcje uczestników, stoisko. |
| 1–2 dni po targach | Gramy dalej | Zdjęcia lub montaż, podziękowanie i przejście do sklepu. |

Filmy oprzemy na istniejącym zwiastunie; scenariusz, napisy i plan montażu przygotujemy tutaj. Wykonawca montażu jeszcze nieustalony. Bez montażu zaczynamy od grafiki i karuzeli; materiał o zasadach również może być karuzelą.

Płatną reklamą Meta wspieramy drugi post, poświęcony Kurzołakom.
