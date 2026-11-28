# Sprzedaż biletów – raport z pliku CSV

Prosta aplikacja prezentująca dane sprzedaży biletów z pliku CSV.
Backend w czystym PHP (bez frameworka i bez bazy danych) udostępnia JSON API,
frontend to statyczna strona HTML + JavaScript.

## Funkcje

- **Lista wydarzeń** – data, miasto, kategoria oraz suma sprzedanych biletów
  (liczone wyłącznie z zamówień o statusie `confirmed`).
- **Filtrowanie** listy wydarzeń po mieście, zakresie dat (`od` – `do`) i kategorii (`kids` / `adults`).
- **Ranking UTM** – Top 10 kampanii `utm_campaign` posortowanych malejąco po łącznej liczbie
  sprzedanych biletów (zamówienia `confirmed`, wiersze bez `utm_campaign` są pomijane).

## Wymagania

- PHP 8.1 lub nowszy (nie są potrzebne żadne dodatkowe rozszerzenia ani Composer)

## Uruchomienie

```bash
php -S localhost:8000 -t public
```

Następnie otwórz w przeglądarce: <http://localhost:8000>

Alternatywnie projekt można umieścić w katalogu serwera WWW (np. Laragon / XAMPP)
i otworzyć katalog `public/`.

### Własny plik CSV

Domyślnie dane wczytywane są z `data/sales.csv`. Inny plik można wskazać zmienną środowiskową:

```bash
SALES_CSV=/sciezka/do/pliku.csv php -S localhost:8000 -t public
```

Parser czyta kolumny po nazwach z nagłówka (kolejność nie ma znaczenia), obsługuje separator
`,` lub `;` oraz BOM UTF-8.

## Struktura projektu

```
data/
  sales.csv          dane wejściowe (500 rekordów)
public/              katalog publiczny (document root)
  index.html         widok
  app.js             logika frontendu (pobieranie danych z API, filtry)
  style.css
  api.php            endpoint JSON
src/
  bootstrap.php      autoloader i konfiguracja ścieżki do CSV
  CsvReader.php      wczytywanie pliku CSV
  EventFilter.php    walidacja parametrów i filtrowanie wydarzeń
  SalesReport.php    agregacje: lista wydarzeń, ranking kampanii, lista miast
```

## API

| Endpoint | Opis |
|---|---|
| `GET /api.php?resource=events` | lista wydarzeń |
| `GET /api.php?resource=campaigns` | Top 10 kampanii UTM |
| `GET /api.php?resource=cities` | lista miast (do filtra) |

Parametry filtrowania dla `events` (wszystkie opcjonalne):

- `city` – nazwa miasta (bez rozróżniania wielkości liter)
- `date_from`, `date_to` – format `YYYY-MM-DD`, zakres włącznie
- `category` – `kids` lub `adults`

Przykład:

```
/api.php?resource=events&city=Kraków&category=kids&date_from=2027-01-01&date_to=2027-03-31
```

Nieprawidłowe parametry (np. błędna data, nieznana kategoria, data „od” późniejsza niż „do”)
zwracają odpowiedź `400` z komunikatem błędu.
