# WTF Kody

## Stan — 3.12.2026

Wersja 0.5.0 działa w DEV i na PROD: generator standardowych kuponów WooCommerce, lista z sortowaniem dat i eksport PDF z karteczkami QR. Realizacja działa wewnątrz konta WooCommerce i tworzy darmowe zamówienie ze standardowymi uprawnieniami do plików. QR uzupełnia kod przez GET i zachowuje go podczas logowania. Skutecznie zrealizowane kody nie mogą być użyte ponownie po anulowaniu zamówienia. Kolejne zmiany zbieramy lokalnie i wdrażamy na osobne polecenie.

Nazwa w panelu: **WTF Kody**. Identyfikator i katalog: `wordpress/wp-content/plugins/wtf_codes/`.

3.12.2026: na wyraźne polecenie użytkownika wdrożono i aktywowano **0.5.0 na PROD** wraz z poprawką formularza szczegółów konta. Produkcyjny adres `/moje-konto/zrealizuj-kod/`, strona zgodności ID **4196**. Bez przenoszenia lokalnych kuponów, klientów i zamówień. Kopie, zakres i testy: [wdrożenie produkcyjne](../srodowiska/wtf-kody-release-20261203.md).

### Punkt odniesienia przed przeniesieniem na serwer — 2.12.2026

Historyczny punkt odniesienia 0.4.1 zachowano dla rozróżnienia kolejnych zmian. Późniejsze wdrożenie produkcyjne 0.5.0 opisano powyżej.

- Bieżąca wersja **0.4.1**: generator, lista z sortowaniem daty, niezależna informacja o realizacji i dacie eksportu, filtry eksportu, PDF pojedynczych/zaznaczonych/wszystkich niewyeksportowanych, realizacja kodu wewnątrz konta WooCommerce.
- Kody bezterminowe, jednorazowe, 100% na jedną sztukę wybranego produktu. Format nowych kodów `XXX-XXXXX-XXXXX`, wszystkie znaki losowe. Bez nazwy partii i daty ważności.
- Ostatnia korekta: formularz i potwierdzenie w prawej kolumnie konta, menu po lewej, ciemna oprawa granat/grafit, bez zdania o omijaniu koszyka i płatności. Dawny adres `/odbierz-kod/` kieruje do endpointu konta `zrealizuj-kod`; PDF zawiera adres endpointu.
- Pliki wtyczki: `wtf_codes.php`, `includes/admin.php`, `includes/coupons.php`, `includes/export.php`, `includes/redemption.php`, `assets/redemption.css`.
- Powiązane zmiany projektu: wyjątek katalogu wtyczki w `.gitignore`, aktywacja DEV w `deploy/dev/init-dev.sh`, wpis w `wtfDoc/README.md` i niniejsza dokumentacja. Inne robocze zmiany repozytorium nie należą automatycznie do tego zakresu.
- Nowa instalacja: aktywować wtyczkę przy aktywnym WooCommerce i odświeżyć reguły adresów po zarejestrowaniu endpointu. ID stron i adres domeny są właściwe dla danego środowiska; nie kopiować lokalnej bazy ani ID 4505 jako ustawienia PROD. Eksportowane w DEV pliki PDF zawierają domenę DEV.
- Dalsze ustalenia: materiał do druku i docelowe warianty PDF/etykiet. Obecny PDF pozostaje prostą listą. Eksport CSV nie został wykonany. Pozostałe sprawdzenia przed PROD są wymienione w sekcji weryfikacji.

Ten dokument zawiera decyzje, opis implementacji i wyniki weryfikacji. Aktualizujemy go wraz z pracami, odróżniając funkcje planowane od wykonanych. Zakładka **Pomoc** we wtyczce ma zawierać prostą instrukcję dla użytkownika panelu: co robi wtyczka i jak jej używać. Szczegóły techniczne pozostają tutaj.

## Ustalony sposób działania

- Administrator wybiera produkt cyfrowy do pobrania z WooCommerce i liczbę kodów do wygenerowania.
- Każdy kupon zachowuje datę i godzinę utworzenia w standardowym polu WooCommerce `date_created`. Nie dodajemy osobnej daty ani nazwy partii do formularza. Zwykła lista wszystkich kodów zawiera kolumnę „Data utworzenia” (data i godzina w strefie sklepu), z możliwością sortowania po niej. Bez grupowania. Kody pozostają bezterminowe.
- Kody są standardowymi kuponami WooCommerce: rabat 100% na wskazany produkt, ograniczenie do jednej sztuki i jednego użycia łącznie.
- Wtyczka oznacza własne kupony metadanymi `_wtfc_digital_access=yes`. Rozpoznawanie nie zależy od prefiksu ani treści kodu.
- Kupon można zrealizować przez zwykły koszyk WooCommerce albo przez uproszczony formularz.
- Docelowy QR na papierowej karcie prowadzi do strony realizacji. Użytkownik ręcznie wpisuje kod z karty; QR nie realizuje kuponu automatycznie.
- Niezalogowany użytkownik widzi informację, że musi się zalogować lub założyć konto. Po logowaniu powinien wrócić do formularza.
- Formularz dla zalogowanego użytkownika sprawdza kupon przez mechanizmy WooCommerce, tworzy zamówienie za 0 zł przypisane do konta i stosuje kupon. Zamówienie powinno zostać zrealizowane bez oczekiwania na płatność.
- WooCommerce obsługuje uprawnienia i standardową zakładkę „Pliki do pobrania”. Nie budujemy własnego systemu pobierania.
- Po skutecznej realizacji kupon pozostaje wykorzystany również po późniejszym anulowaniu zamówienia. Reguła dotyczy tylko oznaczonych kuponów wtyczki, dla obu sposobów realizacji. Samo wpisanie kodu lub porzucenie koszyka nie ma go zużywać.

## Plan prac

1. Szkielet osobnej wtyczki i interfejs administracyjny, w tym zakładka „Pomoc” — wykonane w DEV.
2. Generowanie standardowych kuponów, oznaczanie ich oraz lista kodów — wykonane w DEV. Eksport CSV pozostaje planowany.
3. Strona realizacji i odnośnik w „Moim koncie”, logowanie oraz tworzenie darmowego zamówienia — wykonane w DEV.
4. Zachowanie wykorzystania kuponu po anulowaniu zrealizowanego zamówienia — wykonane w DEV, przez osobny zapis skutecznej realizacji oraz filtr walidacji kuponu.

Eksport PDF ma pierwszy wzór karteczek z QR. Docelowy materiał (kartki/naklejki) i inne formaty pozostają do ustalenia. Nie tworzymy edytora graficznego ani przycisków drukowania.

## Zasady techniczne

### Wykonany interfejs i generator

Zmiana **0.4.4** po 0.4.3, lokalnie: komunikaty nieprawidłowego, wykorzystanego, wygasłego lub niedostępnego kodu ujednolicono do „Kod jest nieważny lub stracił ważność”. Dotyczy formularza i błędów walidacji oznaczonych kuponów w WooCommerce (`woocommerce_coupon_error`); pozostałe kupony sklepu zachowują własne komunikaty. Nie ujawniamy, czy kod istnieje, jest używany gdzie indziej lub wskazuje niedostępny produkt. Komunikaty logowania, pustego pola, limitu prób i błędów technicznych pozostają instrukcjami odpowiednimi do sytuacji. Zmienione pliki: `wtf_codes.php`, `includes/redemption.php` i dokumentacja.

Zmiana po punkcie odniesienia 0.4.1: **0.4.2**, lokalnie — kolumna „Zrealizowany” zastąpiona przez **Data realizacji**. Trzy daty (utworzenia, realizacji i eksportu) mają klikane nagłówki sortowania w obu kierunkach. Puste komórki oznaczają brak zapisanej daty. Sortowanie zachowuje filtr i paginację, obejmuje cały wynik przed podziałem na strony; brakujące daty realizacji/eksportu są zawsze na końcu. Zapytanie korzysta z ograniczonego do listy kodów filtra `posts_clauses` i LEFT JOIN agregowanych metadanych, aby nie pomijać kodów bez daty.

Pierwsza skuteczna realizacja zapisuje `_wtfc_redeemed_at` (Unix timestamp), według daty opłacenia lub zakończenia zamówienia, z czasem bieżącej zmiany statusu jako wartością zapasową. Przy otwarciu listy starsze kody z `_wtfc_redeemed_order`, ale bez daty, otrzymują datę z powiązanego zamówienia. Jeśli zamówienie nie istnieje lub nie ma odpowiedniej daty, nie wpisujemy daty fikcyjnej. Data eksportu nadal pochodzi z `_wtfc_exported_at`. Zmiany po 0.4.1: `wtf_codes.php`, `includes/admin.php`, `includes/redemption.php` oraz ten dokument.

- Osobne menu **WTF Kody**, dostępne dla uprawnienia `manage_woocommerce`; zakładki **Generator**, **Kody**, **Pomoc**. Wygląd oparty na standardowych elementach panelu WordPressa.
- Pozycja menu: bezpośrednio za **WTF Promocje**, przez filtry WordPressa `custom_menu_order` i `menu_order`. Kolejność pozostałych pozycji pozostaje zachowana; przy braku menu Promocji używana jest zwykła pozycja wtyczki.
- Generator wybiera opublikowane produkty proste, wirtualne, do pobrania, mające co najmniej jeden plik. Lista uwzględnia uprawnienie edycji produktu.
- Pola: produkt i liczba kodów (1–1000). Przycisk **Generuj kody** tworzy kupony, po czym przekierowuje do listy kodów z komunikatem o liczbie utworzonych kuponów.
- Aktualna decyzja: bez partii i dat ważności. Kody będą bezterminowe, ponieważ trafią do pudełek, których termin sprzedaży nie jest znany. Usunięto pola nazwy partii i daty oraz ich walidację. Docelowy generator pozostawi datę wygaśnięcia kuponu pustą.
- Szkic jest indywidualny dla administratora, zapisany w metadanych użytkownika `_wtfc_batch_draft` (zachowana techniczna nazwa klucza). Stare pola nazwy i terminu są ignorowane; kolejny zapis zachowuje tylko produkt i liczbę kodów. Zapis wymaga uprawnienia, nonce i walidacji pól po stronie serwera. Nie zmienia produktów ani zamówień.
- Zakładka Kody pokazuje tylko kupony wtyczki: kod (odnośnik do standardowej edycji), produkt, datę i godzinę utworzenia, datę realizacji oraz datę eksportu. Sortowanie po każdej z trzech dat rosnąco lub malejąco, domyślnie najnowsze według utworzenia; przy jednakowej dacie rozstrzyga ID. Paginacja po 50 wierszy. Pomoc opisuje zwykłym językiem obecne możliwości oraz docelowy sposób obsługi.
- Brak aktywnego WooCommerce wyświetla komunikat; Pomoc nadal działa.
- Pliki: `wtf_codes.php` (start wtyczki), `includes/admin.php` (panel i obsługa formularza), `includes/coupons.php` (generator), `includes/export.php` (PDF i obsługa eksportu). Dodano wyjątek w `.gitignore` oraz aktywację w `deploy/dev/init-dev.sh`.

### Eksport PDF — karteczki 0.5.0

- Status **Wyeksportowany** oznacza wydanie kodu do dalszego użycia (wydruk lub przekazanie PDF). Nie utożsamiamy go z realizacją kuponu przez klienta.
- W tabeli kolumna **Data eksportu** pokazuje wyłącznie datę i godzinę pierwszego eksportu. Dla niewyeksportowanych kodów komórka jest pusta, bez opisu statusu.
- Filtr **Wszystkie / Niewyeksportowane / Wyeksportowane** zachowuje sortowanie; sortowanie i paginacja zachowują filtr. Starsze kody bez metadanych eksportu są niewyeksportowane.
- Eksport pojedynczego kodu przy wierszu, zaznaczonych kodów lub wszystkich niewyeksportowanych, również z kolejnych stron. Checkbox nagłówka zaznacza tylko bieżącą stronę. Przycisk wszystkich niewyeksportowanych zawsze obejmuje pełny zbiór niewyeksportowanych kodów wtyczki, niezależnie od aktualnego filtra listy.
- Ponowny eksport wymaga zaznaczenia zgody. Jeżeli wybór zawiera wcześniej wyeksportowany kod, bez zgody cała operacja zostaje odrzucona. Można w ten sposób odzyskać PDF po nieudanym pobraniu.
- PDF A4 zawiera sześć karteczek na stronie (dwie kolumny, trzy wiersze), około 89 × 85 mm każda, z ramką do cięcia. Skala druku 100%. Białe tło, granatowa typografia, zielony akcent WTF, czarny QR na białym tle. Karteczka zawiera nazwę produktu, QR z indywidualnym linkiem `?kod=...`, ten sam pełny adres tekstem, kod do ręcznego wpisania i krótką instrukcję. Pole QR/adresu jest również klikalnym linkiem PDF. Długie nazwy są skracane; nie zmienia to nazwy produktu w sklepie. Czcionki Helvetica/Courier z mapowaniem polskich znaków. Wektorowy QR ma białą strefę czterech modułów i korekcję błędów M. Strumienie PDF są kompresowane, bez rasteryzacji QR.
- Generowanie działa lokalnie przez dołączoną bibliotekę [psyon/php-qrcode](https://github.com/psyon/php-qrcode), MIT, rewizja `caa144e4e5a92a3aed7bb4259e286dd800954ab5`. Pliki i licencja w `lib/php-qrcode/`. Lokalne zmiany: przestrzeń nazw, blokada bezpośredniego wejścia, usunięcie obsługi żądań HTTP i metoda zwracająca macierz. Algorytm kodowania niezmieniony. Brak usług zewnętrznych i wymogu GD/Composer na serwerze. Kod PDF: `includes/pdf-cards.php`, dołączany przez `includes/export.php`.
- Ręcznie zmieniony kod z innymi znakami niż litery ASCII/cyfry/myślniki oraz adres niepasujący do wzoru powodują odmowę eksportu przed oznaczeniem. PDF używa rzeczywistej domeny środowiska; wersja DEV nie jest przeznaczona do wydawania klientom.
- Po zbudowaniu całego PDF zapisujemy czas pierwszego eksportu w metadanych kuponu `_wtfc_exported_at` (Unix timestamp), po czym wysyłamy plik jako załącznik. Ponowny eksport nie zmienia pierwszej daty. Nie zapisujemy PDF w publicznym katalogu.
- Oznaczenie potwierdza utworzenie PDF, nie zapis na dysku ani fizyczny wydruk: przeglądarka nie potwierdza tych czynności. Po pobraniu trzeba odświeżyć listę, aby zobaczyć nowy status.
- Uprawnienie `manage_woocommerce`, nonce POST i walidacja wszystkich wskazanych kuponów. Blokada opcji `_wtfc_export_lock` chroni przed równoległym wyeksportowaniem tych samych kodów jako nowych; jest zwalniana w `finally`. Po nagłym przerwaniu procesu poza obsługą PHP pozostawiona blokada może wymagać usunięcia tej opcji przez administratora.

Generator używa `WC_Coupon`: typ `percent`, kwota `100`, wskazany produkt, `usage_limit=1`, `limit_usage_to_x_items=1`, brak wygaśnięcia. Znacznik kuponu: `_wtfc_digital_access=yes`. Format nowych kodów: `XXX-XXXXX-XXXXX` (15 znaków ze znakami rozdzielającymi), np. `K7M-9XRT4-N6P3A`. Wszystkie trzynaście znaków, również pierwsze trzy zamiast stałego prefiksu WTF, jest losowych. Znaki są wybierane przez `random_int` z alfabetu `23456789ABCDEFGHJKLMNPQRSTUVWXYZ` (bez 0, 1, I, O), kontrola kolizji przez WooCommerce. Wcześniej wygenerowane dłuższe kody zachowują ważność i nie są zmieniane. WooCommerce zapisuje czas utworzenia. Zapis wymaga `manage_woocommerce`, nonce oraz prawa edycji wybranego produktu. Zwykły wyjątek podczas generowania usuwa kupony utworzone w nieudanej operacji; błąd jest sygnalizowany w panelu. Nie tworzymy zamówień podczas generowania.

Kupony działają w standardowym koszyku oraz przez stronę odbioru. Zrealizowane kupony są oznaczane również przy standardowej ścieżce zamówienia; zasady poniżej.

### Odbiór kodu w koncie 0.4.1

Rozszerzenie **0.4.3** (lokalnie): link do endpointu konta z parametrem `?kod=XXX-XXXXX-XXXXX` wypełnia pole kodu. Dawny adres `/odbierz-kod/?kod=...` zachowuje parametr podczas przekierowania. Parametr przyjmuje wyłącznie litery ASCII, cyfry i myślniki, do 100 znaków; wielkość liter jest normalizowana. Nie przechowujemy kodu w cookie ani w sesji serwera. Na stronie odbioru ustawiono `Referrer-Policy: no-referrer`.

Nad polami logowania wyświetla się komunikat „Zaloguj się lub załóż konto, aby zrealizować kod i odebrać produkt”. Ukryte pole `wtfc_login_code` przenosi kod przez POST logowania, a filtr `woocommerce_login_redirect` odtwarza go w GET strony odbioru. Kod jedynie wypełnia formularz; odbiór następuje dopiero po przycisku „Odbierz produkt” z nonce. Zwykłe logowanie nie otrzymuje komunikatu ani wymuszonego powrotu. Zgodnie z ustaleniem nie przenosimy kodu przez rejestrację; po założeniu konta trzeba ponownie otworzyć link/QR.

Zmiany po 0.4.2: `wtf_codes.php`, `includes/redemption.php`, `includes/admin.php` (Pomoc), `assets/redemption.css` (komunikat przy logowaniu) i dokumentacja. Dodatkowo na polecenie użytkownika poprawiono **Szczegóły konta** w motywie `wordpress/wp-content/themes/wtf/assets/account.css`: standardowy formularz WooCommerce ma maksymalnie 680 px, imię i nazwisko obok siebie na szerszym ekranie, jedną kolumnę na telefonie, uporządkowaną sekcję zmiany hasła i mniejszy opis nazwy wyświetlanej. Pola w ciemnym trybie mają granat `#1C263C` i jasny tekst, w jasnym pozostają białe. Bez nadpisywania szablonu ani zmiany obsługi zapisu danych/hasła.

- Główny adres to endpoint **`zrealizuj-kod` strony Moje konto**. Klucz WooCommerce: `wtfcode-redeem`, dodany filtrem `woocommerce_get_query_vars`; zawartość przez `woocommerce_account_wtfcode-redeem_endpoint`. Zachowane są menu konta po lewej, jego aktywna pozycja i treść po prawej. Formularz oraz potwierdzenie odbioru pozostają w tym układzie.
- Dawny adres `/odbierz-kod/` (lokalna strona PL ID **4505**, opcja `wtfc_redemption_page_id`) przekierowuje 302 do endpointu konta. Zachowano stronę i shortcode `[wtf_codes_redeem]` dla zgodności z wcześniejszymi odnośnikami. Parametry potwierdzenia/błędu są przenoszone; stare żądanie POST nadal może zostać obsłużone. Po dodaniu endpointu odświeżono reguły adresów w DEV przez WP-CLI.
- Tworzenie strony przy aktywacji; bieżący DEV skonfigurowano jawnie. Funkcja `wtfc_setup_redemption_page()` zachowuje istniejącą stronę i treść; zajęcie tego slugu przez inną treść zgłasza błąd. Pomocnicza procedura: `local-scripts/one-off/wtf-codes/setup-redemption.php`.
- Niezalogowany widzi standardowy ekran logowania WooCommerce w koncie. Formularz logowania na endpoincie odbioru otrzymuje `wtfc_return`, a filtr przekierowania wraca na endpoint. Zwykłe logowanie bez tego znacznika pozostaje bez zmian. Własny proces rejestracji projektu z potwierdzeniem e-mail wymaga osobnego sprawdzenia powrotu; zakładka „Zrealizuj kod” jest dostępna po utworzeniu konta.
- Zalogowany wpisuje kod razem z myślnikami (bez znaczenia wielkości liter). Żądanie POST wymaga nonce; po wykonaniu następuje przekierowanie, aby odświeżenie nie ponawiało realizacji. Maksymalnie 15 prób na konto w oknie 10 minut. Strona wysyła nagłówki wyłączające cache.
- Formularz obsługuje tylko kupony oznaczone `_wtfc_digital_access=yes`, dające 100% rabatu na jeden produkt prosty, opublikowany, wirtualny i mający pliki do pobrania. Pozostałe warunki sprawdza `WC_Order::apply_coupon()` przez standardowy `WC_Discounts` (w tym termin ważności i licznik użyć).
- Zamówienie: `created_via=wtf_codes`, aktualnie zalogowany klient, jego dane rozliczeniowe i e-mail konta jako zapasowy. Jedna sztuka produktu, rzeczywisty kupon i przeliczenie sum. Wymagana końcowa wartość 0 zł. Status „Zrealizowane” nadaje standardowe uprawnienia do plików i uruchamia standardowe hooki/mail zamówienia (DEV nadal blokuje wysyłkę).
- Nie zmieniamy koszyka klienta. Błąd przed zakończeniem powoduje anulowanie i usunięcie roboczego zamówienia z cofnięciem naliczenia kuponu. Blokada `_wtfc_redeem_lock_<ID kuponu>` serializuje realizacje formularza; sprawdzany jest też licznik i rezerwacje WooCommerce po zastosowaniu kuponu. Blokada jest zwalniana w `finally`; nagłe przerwanie procesu może wymagać usunięcia pozostawionej opcji przez administratora.
- Ekran sukcesu ma odnośnik do standardowych „Plików do pobrania”. Pokazuje potwierdzenie tylko właścicielowi zrealizowanego zamówienia utworzonego tą ścieżką. Menu konta zawiera „Zrealizuj kod”.
- Udany odbiór zapisuje `_wtfc_redeemed_order` na kuponie. Hooki statusów `completed` i `processing` zapisują go też dla standardowych zamówień. Filtr `woocommerce_coupon_is_valid` blokuje przyszłe użycia oznaczonego kodu, nawet jeżeli anulowanie cofnie licznik WooCommerce. Nie zmieniamy liczników ani zasad innych kuponów. Lista pokazuje datę realizacji zapisaną razem z tym trwałym oznaczeniem. Oznaczenie powstaje dla skutecznych realizacji od wdrożenia tej funkcji; wcześniejszych zamówień nie uzupełniamy automatycznie.
- Adres strony odbioru jest w generatorze, Pomocy i nagłówku każdej strony eksportowanego PDF. W DEV PDF używa domeny DEV; przy późniejszym eksporcie na PROD użyje adresu produkcyjnego.
- Pliki: `includes/redemption.php` (strona i realizacja), `assets/redemption.css` (wygląd). Klasy CSS `wtfcode-*` są oddzielone od istniejącego prefiksu `wtfc-*` wtyczki cookies.
- Wygląd formularza dopasowano do konta: bez osobnej oprawy landing page, panel oparty na `--account-surface` (w ciemnym trybie granat/grafit `#273247`), pole kodu granatowe `#1C263C`, bez czarnego tła. Usunięto zdanie „Nie przechodzisz przez koszyk ani płatność”. PDF i link w panelu używają teraz adresu endpointu konta.

Osobna, mała wtyczka korzystająca z publicznych API i hooków WooCommerce. Bez modyfikowania jego kodu, nadpisywania szablonów ani osobnego magazynu kodów zamiast kuponów. Konta, zamówienia, kupony i pobieranie pozostają obsługiwane przez WooCommerce.

Podczas rozpoznania lokalnego kodu sprawdzono `wc_update_coupon_usage_counts()` w `woocommerce/includes/wc-order-functions.php`: standardowo anulowanie zamówienia cofa naliczone użycie kuponu. Nie zmieniamy filtra `woocommerce_update_coupon_usage_invalid_statuses`, ponieważ dotyczy całego zamówienia, w tym innych kuponów; stosujemy trwałe oznaczenie udanej realizacji i walidację tylko własnych kuponów.

## Weryfikacja

Karteczki 0.5.0: wygenerowano podgląd z siedmiu niezapisanych kodów demonstracyjnych (bez zmian w kuponach i datach eksportu). PDF.js wyrenderował dwie strony i poprawnie odczytał polskie napisy. Niezależny dekoder jsQR odczytał wszystkie siedem QR bezpośrednio z obrazu stron PDF; treść każdego QR zgadzała się z odpowiednim kodem i klikalnym linkiem. Oceniono wygląd pierwszej strony. Artefakty: `output/wtf-kody-podglad.pdf`, `output/wtf-kody-podglad-1.png`; skrypty `local-scripts/one-off/wtf-codes/preview-pdf-cards.php`, `preview/check-wtf-codes-pdf.mjs`. Narzędzia QA są tylko w ignorowanym `preview/pdf-qa/`.

Ponowny test eksportu 0.5.0 potwierdził pojedynczy eksport, ochronę przed powtórzeniem, zachowanie pierwszej daty, eksport wszystkich 52 niewyeksportowanych kodów na dziewięciu stronach, filtry, odmowę błędnego PDF przed oznaczeniem i uprawnienia. Tymczasowe kupony usunięto. Nie wykonano jeszcze fizycznego wydruku ani skanu aparatem telefonu.

QR i szczegóły konta 0.4.3: sprawdzono w przeglądarce wejście przez dawny adres z GET `kod`, komunikat przy logowaniu, rzeczywiste logowanie WooCommerce i powrót z kodem uzupełnionym w polu (bez automatycznej realizacji). Szczegóły konta sprawdzono przy 390, 768 i 1440 px, w obu motywach: brak poziomego przewijania, maksymalna szerokość formularza 680 px, pola granatowe w ciemnym i białe w jasnym. Podbito też kontrast ikony pokazywania hasła w ciemnym motywie. Tymczasowego klienta i kupon usunięto. Skrypt: `preview/check-wtf-codes-qr-account.cjs`. Składnia PHP przeszła.

Daty i sortowanie 0.4.2: składnia PHP przeszła. Test `local-scripts/one-off/wtf-codes/check-date-sorting.php` potwierdził zapis daty nowej realizacji, uzupełnienie wcześniejszego oznaczenia z zamówienia, oba kierunki sortowania dat realizacji i eksportu, zachowanie kodów bez daty na końcu oraz współpracę z filtrem eksportu. Tymczasowe kupony i zamówienie usunięto.

Integracja z kontem 0.4.1: test przeglądarkowy potwierdził przekierowanie starego adresu do endpointu konta, aktywną pozycję „Zrealizuj kod”, formularz w prawej kolumnie, przejście do zamówień i powrót, brak usuniętego zdania, brak czarnego panelu, widoki 390/1440 px w jasnym i ciemnym motywie bez poziomego przewijania. Realizacja POST i potwierdzenie zachowują układ konta. Gość otrzymuje standardowy formularz logowania z polem powrotu. Dane tymczasowego klienta, kupon i zamówienie usunięto. Skrypt: `preview/check-wtf-codes-account.cjs`.

Odbiór 0.4.0: test `local-scripts/one-off/wtf-codes/check-redemption.php` potwierdził widok gościa i klienta, zamówienie za 0 zł w statusie completed, zapis jednego użycia, dostęp do plików, odmowę ponownej realizacji, ochronę po anulowaniu, odmowę kuponu wygasłego bez zużycia go, oznaczenie standardowego zamówienia, adres w PDF oraz przekierowanie rejestracji. Tymczasowego klienta, kupony i zamówienia usunięto. Składnia plików PHP przeszła.

Przeglądarka: strona odpowiada, widok niezalogowanego działa w jasnym i ciemnym motywie przy szerokości 390 i 1440 px, bez poziomego przewijania. Przycisk otwiera standardowy formularz logowania z polem powrotu. Usunięto zauważoną kolizję klasy panelu z wtyczką cookies.

Test zalogowanego klienta w przeglądarce przeszedł formularz POST, przekierowanie na potwierdzenie i przejście do zakładki pobierania. Początkowa asercja szukała standardowej klasy tabeli WooCommerce, podczas gdy projekt używa własnego widoku konta; sprawdzenie właściwych odnośników `wtf-download-track-link` potwierdziło dostęp do plików. Tymczasowego klienta, jego zamówienie i kupon usunięto, a sesja testowa została unieważniona. Zrzuty i skrypty przeglądarkowe są lokalnie w `preview/`, poza Git.

Eksport 0.3.0: składnia PHP panelu i eksportu przeszła. Test `local-scripts/one-off/wtf-codes/check-export.php` utworzył 53 tymczasowe kupony, odizolował zapytania od rzeczywistych kodów użytkownika i sprawdził: pojedynczy eksport, budowę PDF i offset tablicy xref, blokadę ponownego eksportu, zachowanie pierwszej daty, eksport wszystkich 52 pozostałych kodów z więcej niż jednej strony listy, oba filtry, brak oznaczenia po błędzie PDF, uprawnienia oraz zwolnienie blokady. Kupony testowe usunięto w `finally`. Pobieranie przez przeglądarkę i ocena wizualna PDF nie zostały jeszcze sprawdzone.

Generator 0.2.0: test w DEV utworzył dwa tymczasowe kupony i potwierdził unikalność kodów, rabat 100%, ograniczenie produktu, jednej sztuki i jednego użycia, brak wygaśnięcia, datę utworzenia, obecność na liście oraz oba kierunki sortowania i odrzucenie zerowej liczby kodów. Kupony testowe usunięto w bloku `finally`. Skrypt: `local-scripts/one-off/wtf-codes/check-generator.php`. Sprawdzenie składni plików generatora i panelu przeszło. Poprawiono też przekazywanie pustej paginacji do `wp_kses_post` pod PHP 8.5.

Sprawdzenie składni obu plików PHP w kontenerze DEV przeszło. Aktywacja przez WP-CLI zakończyła się powodzeniem. WP-CLI wypisał ostrzeżenie deprecated ze swojej zależności `php-cli-tools`, poza kodem wtyczki.

Test przez WP-CLI potwierdził renderowanie wszystkich trzech zakładek, formularz zapisu szkicu, znalezienie jednego kwalifikującego się produktu i blokadę renderowania dla niezalogowanego użytkownika. Skrypt zachowano w `local-scripts/one-off/wtf-codes/check-interface.php` (poza Git). Próba testu przeglądarkowego zatrzymała się na oczekiwaniu na formularz logowania; zapis szkicu przez przeglądarkę oraz ocena wizualna nie zostały potwierdzone.

Uzupełnione przed wdrożeniem: rzeczywiste logowanie z QR i powrót (0.4.3), podgląd/odczyt PDF (0.5.0), zwykły koszyk z ograniczeniem do jednej sztuki oraz blokada równoległego formularza. Odbiór produkcji potwierdził panel, endpoint konta, uzupełnianie kodu, responsywny wygląd obu motywów i QR z produkcyjną domeną. Nie wykonywano rzeczywistego zamówienia ani realizacji kuponu na PROD. Pełny test wyścigu równoczesnego checkoutu i formularza oraz fizyczny wydruk pozostają niewykonane; przenoszenie kodu przez rejestrację jest poza ustalonym zakresem.
