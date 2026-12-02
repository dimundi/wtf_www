# DEV po aktualizacji PHP i wtyczek

Data: 2026-11-20.

- wtf-www-dev: PHP 8.5.13, Apache + FPM.
- WooCommerce 11.3.1 i InPost PL 2.0.0: aktywne.
- Baza WooCommerce: 11.3.1. Polecenie wp wc update wykonało 36 migracji.
- Percona i edytor pozostały w dotychczasowym środowisku.
- Dockerfile.dev i check-environment.php wymagają PHP 8.5.13 lub nowszej poprawki 8.5. Init instaluje WooCommerce 11.3.1.
- Usunięto kontenery wtf-php85-test-wordpress i wtf-php85-test-db, ich anonimowe wolumeny, sieć wtf-php85-test i obraz wtf-www-wordpress:php85-test.
- Nie zmieniano serwera. Użytkownik wskazał PHP 8.5 jako wersję produkcyjną; nie odczytywano konfiguracji produkcji.

## Kopia i aktualizacja

Kopia sprzed zmian: backups/php85-plugins-20261120/.

- database.sql: lokalna baza sprzed migracji.
- plugins.tgz: WooCommerce 10.3.8 i InPost 1.9.9.
- Dockerfile.dev oraz check-environment.php: konfiguracja PHP 8.4.

WooCommerce ma osobny wolumen zamontowany jako katalog wtyczki. Standardowy aktualizator próbował usunąć katalog montowania i przerwał pracę. Dokończono podmianę zawartości wolumenu z oficjalnej, pobranej paczki 11.3.1. Po podmianie wykonano migracje bazy i restart kontenera. Nie powtarzać standardowej aktualizacji WooCommerce na tym montowaniu bez uwzględnienia tego ograniczenia.

Przy cofnięciu tej aktualizacji potrzebne są zgodne pliki i baza. Przywrócenie database.sql usuwa dane zapisane po wykonaniu kopii.

## Sprawdzone po aktualizacji

- Walidacja Compose i składnia skryptów PHP/sh.
- Wszystkie kontrole check-environment.php: PHP, rozszerzenia, baza i lokalne blokady integracji.
- Oficjalne sumy kontrolne: WooCommerce i InPost, 2/2 poprawne.
- HTTP 200 bez widocznych błędów krytycznych: główna, sklep, produkt Elekta, Klanarchia, quiz, Kurzołaki i REST API.
- Produkt 802 dodany do koszyka w osobnej sesji. Potwierdzona pozycja koszyka i formularz podsumowania zamówienia.
- Nie składano zamówienia. Płatności, dostawy i SMTP nadal wymagają osobnych testów integracji.
- WP-CLI nadal zgłasza Deprecated w php-cli-tools/lib/cli/Colors.php:95.

Poniżej historyczny wynik pierwszej próby na osobnych kontenerach. Opisuje stan przed aktualizacją DEV.

---

# Test PHP 8.5

Data: 2026-11-20.

## Środowisko

- DEV nadal działa na PHP 8.4.27. Jego konfiguracja i baza nie zostały zmienione.
- Osobny obraz: wtf-www-wordpress:php85-test, PHP 8.5.13, Apache + FPM.
- Obraz zbudowano z deploy/dev/Dockerfile.dev: oba tagi php8.4 zastąpiono php8.5, minimalną wersję w instrukcji RUN zmieniono na 8.5.0. Plik źródłowy bez zmian.
- Dockerfile testu: %TEMP%\wtf-php85-test.Dockerfile.
- Kontenery: wtf-php85-test-wordpress, wtf-php85-test-db. Po testach zatrzymane, zachowane do dalszej kontroli.
- Osobna sieć wtf-php85-test ma Internal=true. Bez połączeń z usługami zewnętrznymi.
- Baza to osobny zrzut lokalnego DEV, Percona 8.0.46-37. Nie kopiowano danych z produkcji.
- Pliki WordPressa i wtyczek zamontowane z DEV tylko do odczytu.
- WordPress 7.1.4, WooCommerce 10.3.8, Polylang 3.8.10, InPost 1.9.9, WP Mail SMTP 4.10.3.
- Adres skonfigurowany w kopii: http://localhost:8085. Sieć wewnętrzna nie udostępnia tego portu hostowi. HTTP sprawdzano wewnątrz kontenera.

## Wyniki

- Składnia: 6353 pliki PHP, bez błędów. Test przez token_get_all z TOKEN_PARSE, z pominięciem uploads.
- Rozszerzenia mysqli, mbstring, intl, gd, imagick, zip, exif, bcmath, curl i sodium: dostępne.
- Istniejący check-environment.php, z warunkiem PHP dostosowanym do 8.5.13: wszystkie kontrole przeszły.
- Potwierdzone blokady: maile testowe do niedozwolonego odbiorcy, zewnętrzne HTTP, bramki płatnicze, webhooki, cron i automatyczny runner.
- HTTP 200 bez widocznych błędów PHP: główna, sklep, produkt Elekta, koszyk, konto, Klanarchia, quiz Klanarchii, Kurzołaki i REST API.
- Puste zamówienie, wp-login i wp-admin: HTTP 302. Nie testowano logowania administratora.
- Produkt 802 dodano do koszyka w osobnej sesji. Koszyk zawierał pozycję. Strona zamówienia zwróciła HTTP 200 i formularz podsumowania.
- Nie składano zamówienia i nie wywoływano płatności ani dostawy.
- Log PHP po testach: jedno ostrzeżenie Deprecated w narzędziu WP-CLI: php-cli-tools/lib/cli/Colors.php:95, użycie null jako indeksu tablicy. Brak innych wpisów.

## Przed zmianą na serwerze

- Wynik pozwala kontynuować migrację. Nie potwierdza pełnej zgodności sklepu.
- Sprawdzić dostępność PHP 8.5 i wymaganych rozszerzeń w panelu hostingu.
- Porównać aktywne wersje motywu i wtyczek na serwerze z lokalnymi.
- Sprawdzić panel i zapis strony, pełny quiz, konto klienta, kupony i pobrania.
- Integracje płatności, InPost i SMTP wymagają osobnego testu w ich trybie testowym.
- Przed przełączeniem zachować konfigurację PHP 8.4 i możliwość powrotu.
- Nie aktualizowano serwera.

Wsparcie bezpieczeństwa: PHP 8.4 do 2028-12-31, PHP 8.5 do 2029-12-31.
Źródło: https://www.php.net/supported-versions.php/
Migracja: https://www.php.net/manual/en/migration85.php