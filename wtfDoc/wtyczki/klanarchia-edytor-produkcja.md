# Edytor Klanarchii — wdrożenie 11.11.2026

Działa na https://whatthefrog.pl/klanarchia/edytor/ (boks Edytor postaci). Dostęp: administrator lub klanarchia_editor_creator, nadawane przez WTF Edytor Ról. Zwykli użytkownicy i anonimowi nie mają dostępu do aplikacji/API.

Wdrożono tylko plugin klanarchia-edytor i jego 17 tabel oraz sześć opcji ke_*. Bez wymiany bazy WordPressa, kont, sklepu i treści strony. Import: 466 talentów, 733 wersje i zdarzenia historii, 2 szablony (48 zapisów historycznych), 42 kategorie, 2 SET-y (61 pozycji). Autor źródłowy 1 przypisany do wskazanego przez użytkownika konta produkcyjnego 773. Bieżące dane edytujemy od teraz na produkcji.

Próba: odrębna lokalna baza ke_release_test_20261111, kontener ke-release-test-20261111, port 8084. Pełna zgodność 17 tabel i opcji, kluczy obcych i bieżących wersji. Inicjalizacja powtarzalna; import do niepustej bazy odrzucony. Na próbie sprawdzono zapis/history/409. W przeglądarce lokalnie i na produkcji: biblioteka, kolejność SET-u i PDF 28 talentów na 2 A4. Produkcyjny PDF odczytany i wyrenderowany, strona 1 sprawdzona wizualnie. Wejście przez boks, odmowa anonimowi i prywatne nagłówki cache poprawne. Sesje testowe produkcyjne unieważnione.

Wykryte przed wdrożeniem: Vite wymaga base './', aby grafiki/fonty działały z katalogu wtyczki bez Vite DEV. Poprawiono też nieobniżanie wersji schematu przy migracji walidacji. Styl klikalnego boksu dołączony do wtyczki, bez wdrażania całego motywu.

## Skrypty i kopie

- Użyte skrypty: local-scripts/one-off/editor-release-20261111/; ich kopia w backups/klanarchia-editor/20261111/first-release/scripts/.
- Prywatne archiwum lokalne: backups/klanarchia-editor/20261111/first-release/ — eksport JSON, lokalna kopia SQL, paczka wtyczki, mapowanie autora, raporty i PDF. Nie publikować danych ani mapowania kont w Git.
- Prywatne archiwum produkcji: /home/oekkhvv-agent/.wtf-staging/klanarchia-first-20261111/ — before.sql sprzed instalacji, data.json, author-map.json, transfer.php i plugin.tar.gz.
- transfer.php: wp eval-file SKRYPT export PLIK; init; map PLIK MAPOWANIE; import PLIK MAPOWANIE; verify PLIK MAPOWANIE. Import dopuszcza wyłącznie puste tabele edytora i mapuje autorów. Nie używać jako synchronizacji aktywnej produkcji.
- deploy.cjs odmawia pracy, jeśli wtyczka/tabele już istnieją. Na końcu wystąpiła odmowa zestawienia SSH; aktywację dokończono activate.cjs bez powtarzania importu.

Wycofanie dostępu: dezaktywować klanarchia-edytor, pozostawiając dane. Nie odtwarzać całej kopii before.sql na działającej stronie, bo nadpisałaby nowsze dane sklepu. Po dłuższej przerwie przygotować osobną procedurę produkcja → localhost, zgodnie z ustaleniem użytkownika.

## 2026-11-12 — Aktualizacja kodu edytora
Wdrożono aktualny build i PHP wtyczki: poprawki wyszukiwania, komunikatów, SET-ów i eksportu zbiorczego oraz zapis/duplikowanie/tworzenie szablonów tylko dla administratora. Bez migracji i importu bazy. Zweryfikowano hashe 44 plików; stare zasoby z hashami pozostają dla otwartych kart przeglądarki.

Kopia poprzedniej wtyczki: `/home/oekkhvv-agent/.wtf-staging/klanarchia-code-20261112/before-plugin.tar.gz`. Paczka, manifest hashy, wynik i PDF testowy lokalnie: `backups/klanarchia-editor/20261112/code-release/`. Skrypty: `local-scripts/one-off/editor-release-20261111/update-code-20261112.cjs` i `smoke-20261112.cjs`. Test PROD: wejście, blokada anonimowego, edycja/podgląd SET-u, pobranie PDF i odmowa zapisu/importu szablonów dla twórcy; bez zapisów talentów. Sesja testowa unieważniona.
