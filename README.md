# Sprzedaż biletów – raport z pliku CSV

Prosta aplikacja prezentująca dane sprzedaży biletów z pliku CSV.
Backend w czystym PHP (bez frameworka i bez bazy danych) udostępnia JSON API,
frontend to aplikacja React + TypeScript (Vite), w pełni responsywna (desktop / tablet / telefon).

**Wersja online:** <https://37.27.159.135>

Aplikację można też uruchomić lokalnie – patrz [Uruchomienie lokalne](#uruchomienie-lokalne).

## Funkcje

- **Lista wydarzeń** – data, miasto, kategoria oraz suma sprzedanych biletów
  (liczone wyłącznie z zamówień o statusie `confirmed`).
- **Filtrowanie** listy wydarzeń po mieście, zakresie dat (`od` – `do`) i kategorii (`kids` / `adults`).
- **Ranking UTM** – Top 10 kampanii `utm_campaign` posortowanych malejąco po łącznej liczbie
  sprzedanych biletów (zamówienia `confirmed`, wiersze bez `utm_campaign` są pomijane).
- Dodatkowo: podsumowanie (liczba wydarzeń, biletów, miast, wyprzedanych), sortowanie tabeli,
  filtry zapisywane w adresie URL (można odświeżyć stronę lub wysłać link), tryb ciemny wg ustawień systemu.

## Wymagania

- PHP 8.1 lub nowszy (nie są potrzebne żadne dodatkowe rozszerzenia ani Composer)
- Node.js 18+ – **tylko** jeśli chcesz modyfikować frontend; zbudowana wersja jest już w `public/`

## Uruchomienie lokalne

```bash
git clone <adres-repozytorium>
cd km-rekrutacja
php -S localhost:8000 -t public
```

Następnie otwórz w przeglądarce: <http://localhost:8000>

Alternatywnie projekt można umieścić w katalogu serwera WWW (np. Laragon / XAMPP)
i otworzyć katalog `public/`.

### Testy

```bash
php tests/run.php
```

Testy (bez zależności, bez PHPUnit) sprawdzają parsowanie CSV, agregacje, filtrowanie i walidację
parametrów na małym pliku `tests/fixtures/sample.csv` z ręcznie policzonymi wynikami
(m.in. brak UTM, zamówienia anulowane, nieprawidłowa liczba biletów, BOM, separator `;`,
uszkodzone wiersze, błędne daty i kategorie) oraz zgodność sum dla `data/sales.csv`.

### Praca nad frontendem

Źródła frontendu są w katalogu `frontend/`. Tryb deweloperski (z hot reloadem) wymaga
uruchomionego backendu na porcie 8000 – Vite przekierowuje do niego zapytania do `api.php`:

```bash
php -S localhost:8000 -t public   # w jednym terminalu
cd frontend
npm install
npm run dev                       # w drugim terminalu, http://localhost:5173
```

Zbudowanie wersji produkcyjnej do katalogu `public/`:

```bash
cd frontend
npm run build
```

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
frontend/            źródła frontendu (React + TypeScript + Vite)
  src/
    api.ts           typy danych i komunikacja z API
    App.tsx          główny widok
    components/      filtry, podsumowanie, tabela wydarzeń, ranking kampanii
    hooks/           pobieranie danych, synchronizacja filtrów z URL
    styles.css       style (mobile: tabela zamienia się w karty)
public/              katalog publiczny (document root)
  api.php            endpoint JSON
  index.html         zbudowany frontend
  assets/            zbudowany frontend (JS/CSS)
src/
  bootstrap.php      autoloader i konfiguracja ścieżki do CSV
  CsvReader.php      wczytywanie pliku CSV
  EventFilter.php    walidacja parametrów i filtrowanie wydarzeń
  SalesReport.php    agregacje: lista wydarzeń, ranking kampanii, lista miast
tests/
  run.php            testy logiki
  fixtures/          dane testowe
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

## Wdrożenie

Wersja online (<https://37.27.159.135>) działa na serwerze VPS z Ubuntu, nginx i PHP-FPM:

- kod znajduje się w `/var/www/km-rekrutacja`,
- katalogiem głównym serwera WWW jest `public/`, więc `src/`, `data/` i `tests/` nie są dostępne z przeglądarki,
- frontend jest zbudowany wcześniej i trzymany w repozytorium, więc Node.js na serwerze nie jest potrzebny,
- HTTPS zapewnia certyfikat Let's Encrypt wystawiony na adres IP (certbot, odnawiany automatycznie),
  a ruch HTTP jest przekierowywany na HTTPS.

Aktualizacja wersji na serwerze (z lokalnego repozytorium):

```bash
git archive --format=tar HEAD | ssh root@37.27.159.135 \
  "rm -rf /var/www/km-rekrutacja && mkdir -p /var/www/km-rekrutacja && tar -x -C /var/www/km-rekrutacja"
```

Konfiguracja nginx:

```nginx
server {
    listen 80 default_server;
    server_name _;

    location /.well-known/acme-challenge/ {
        root /var/www/letsencrypt;
    }

    location / {
        return 301 https://$host$request_uri;
    }
}

server {
    listen 443 ssl default_server;
    http2 on;
    server_name _;

    ssl_certificate     /etc/letsencrypt/live/37.27.159.135/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/37.27.159.135/privkey.pem;

    root /var/www/km-rekrutacja/public;
    index index.html;

    location / {
        try_files $uri $uri/ =404;
    }

    location = /api.php {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php-fpm.sock;
    }

    location ~ \.php$ {
        return 404;
    }
}
```
