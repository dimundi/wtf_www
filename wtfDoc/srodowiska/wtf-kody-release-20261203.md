# WTF Kody — PROD 3.12.2026

Wdrożono **WTF Kody 0.5.0** na wyraźne polecenie użytkownika. Wtyczka jest aktywna na `https://whatthefrog.pl`. Strona odbioru: `/moje-konto/zrealizuj-kod/`; dawne `/odbierz-kod/` przekierowuje 302 z zachowaniem parametru `kod`. Utworzona produkcyjna strona zgodności ma ID **4196** (lokalna 4505 nie była kopiowana).

## Zakres

11 plików: pełny katalog własnej wtyczki `wp-content/plugins/wtf_codes/` z biblioteką QR i licencją oraz dopisanie wyłącznie sekcji wyglądu szczegółów konta do bieżącego produkcyjnego `themes/wtf/assets/account.css`. Nie zastępowano CSS pełną lokalną wersją. Pliki PHP sprawdzono produkcyjnym interpreterem, sumy SHA-256 paczki i plików po instalacji są zgodne. Aktywacja dodała własną opcję strony i odświeżyła reguły adresów.

Nie przenoszono lokalnych kuponów, produktów, klientów, zamówień, konfiguracji DEV, minigry ani pozostałych roboczych zmian repozytorium. Nie tworzono kodów ani zamówień na produkcji. Nowe kody użytkownik generuje z panelu WTF Kody.

Serwer: `/home/oekkhvv-agent/whathefrog.pl`, PHP 8.4.28, WooCommerce 11.3.1, iconv/mbstring/zlib i generator liczb losowych dostępne. Kupony WooCommerce włączone, konto ID 702 pod `/moje-konto/`.

## Kopie i powrót

Lokalnie `backups/wtf-codes-release/20261203/`, prywatny katalog serwera `/home/oekkhvv-agent/.wtf-staging/wtf-codes-20261203/`. `manifest.json`: 11 plików z sumami SHA-256. Kopia CSS w `before/account.css` na serwerze i `account-before.css` lokalnie. Wybrane opcje przed zmianą w `before-state.json`, wynik w `published.json`.

Wtyczka wcześniej nie istniała. Przy wycofaniu wyłączyć ją, przywrócić kopię CSS, zachować ewentualne już wygenerowane kupony i zamówienia. Stronę zgodności oraz opcję `wtfc_redemption_page_id` usuwać tylko po sprawdzeniu, że nie zostały później zmienione; reguły odświeżyć po wyłączeniu endpointu. Nie zastępować całej bazy ani listy aktywnych wtyczek dawną kopią. Skrypt wdrożeniowy ma automatyczne wycofanie zwykłego błędu podczas samej instalacji.

## Weryfikacja

Przed wdrożeniem lokalny test zwykłego koszyka potwierdził 100% rabatu na jedną z dwóch sztuk produktu cyfrowego, brak rabatu na produkt fizyczny, brak zużycia kuponu przy samym dodaniu do koszyka i odmowę równoległej realizacji formularza przy aktywnej blokadzie. Tymczasowego klienta i kupon usunięto. Skrypt `local-scripts/one-off/wtf-codes/check-cart.php`.

PDF zbudowany przez produkcyjny WordPress z niezapisanym kuponem demonstracyjnym został pobrany prywatnie i wyrenderowany przez PDF.js. Niezależny jsQR odczytał prawidłowy adres `https://whatthefrog.pl/moje-konto/zrealizuj-kod/?kod=DEM-PODGL-TEST2`; klikalny link PDF jest identyczny. Nie powstał kupon ani data eksportu w bazie. Wynik w `production-preview.pdf`, skrypt `preview/check-wtf-codes-prod-pdf.mjs`.

Odbiór przeglądarkowy PROD przeszedł: dawne wejście QR kieruje do konta i zachowuje kod, gość widzi komunikat przy logowaniu, zalogowany ma aktywne menu boczne i uzupełnione pole. Widoki 390/1440 px w jasnym i ciemnym trybie bez przepełnienia; szczegóły konta mają maksymalnie 680 px i granatowe pola w ciemnym wariancie. Panel WTF Kody pokazuje trzy zakładki, filtry i operacje eksportu. Test wymagał oczekiwania na reakcję motywu oraz właściwego ciasteczka wp-admin; po dostosowaniu sesji QA przeszedł. Tymczasową sesję unieważniono, bez wylogowania pozostałych sesji. Na PROD nie składano zamówień i nie realizowano prawdziwych kodów. Skrypt: `preview/check-wtf-codes-production.cjs`.

Narzędzia wdrożenia: `local-scripts/one-off/wtf-codes/preflight-prod.cjs`, `deploy-prod.cjs`, `publish-prod.php`, `qa-prod.cjs`. Pozostałe wyniki DEV i opis funkcji w [dokumentacji wtyczki](../wtyczki/wtf_codes.md).
