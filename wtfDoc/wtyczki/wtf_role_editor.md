# WTF Edytor Ról

Lokalna wtyczka zastępująca panel User Role Editor (wyłączony, pliki zachowane). Menu: Użytkownicy → WTF Edytor Ról; również link „Uprawnienia WTF” przy użytkowniku. Wyszukiwanie kont, paginacja po 25, wybór konta i checkboxy dodatkowych uprawnień. Dotychczasowa rola bez zmian.

Na początek: klanarchia_editor_creator — projektowanie materiałów Klanarchii. Rejestr do rozszerzenia w wtfre_capabilities(). Brak własnych tabel; add_cap/remove_cap WordPressa. Panel i zapis wymagają manage_options, edit_users i edit_user dla wybranego konta. Zapis przez POST z nonce; serwer dopuszcza wyłącznie zarejestrowane uprawnienia. Administrator ma pełny dostęp; uprawnienia odziedziczone z roli są oznaczone jako nieedytowalne.

Edytor Klanarchii sprawdza manage_options lub klanarchia_editor_creator na stronie i w API. Niezalogowani i zwykli użytkownicy bez tego uprawnienia nie mają dostępu. Wyłączenie panelu nie usuwa zapisanych uprawnień.

Kod: wordpress/wp-content/plugins/wtf_role_editor/wtf_role_editor.php. init-dev.sh aktywuje własną wtyczkę zamiast instalować URE. Bez wdrożenia na produkcję.

Widok początkowy pokazuje wyłącznie konta z uprawnieniem klanarchia_editor_creator (indywidualnym lub przez rolę). Administrator bez jawnego uprawnienia nie jest tu automatycznie dopisywany; zachowuje dostęp do edytora. „Dodaj użytkownika” otwiera wyszukiwanie kont bez tego uprawnienia.

Weryfikacja 11.11.2026: PHP lint oraz test przeglądarkowy wyboru istniejącego konta przez „Dodaj użytkownika”, nadania i odebrania dostępu oraz wykluczenia konta bez uprawnienia z listy głównej. Testowe konto usunięte.

## Produkcja — 11.11.2026

Wdrożono i aktywowano wyłącznie wtf_role_editor na https://whatthefrog.pl (OVH, katalog whathefrog.pl). Suma SHA-256 zgodna z lokalnym plikiem; PHP lint poprawny. Porównanie skrótu danych capabilities/user_level wszystkich kont oraz definicji ról przed i po: bez zmian. Uprawnienia nadaje użytkownik samodzielnie. Edytor Klanarchii nie został wdrożony.

Kopia pliku i poprzedniej listy aktywnych wtyczek: backups/role-editor-release/20261111-212912/. Pakiet prywatny serwera: .wtf-staging/role-editor-20261111-212912/. Wycofanie: dezaktywacja wtf_role_editor.
