<?php

declare(strict_types=1);

/*
 * Testy logiki parsowania, filtrowania i agregacji.
 * Uruchomienie: php tests/run.php
 *
 * Oczekiwane wartości dla tests/fixtures/sample.csv są policzone ręcznie:
 *   E1 (2027-01-10, Kraków, kids):    3 + 4 (CONFIRMED wielkimi literami) = 7, O2 cancelled pominięte
 *   E2 (2027-01-05, Warszawa, adults): 5 + 1 = 6, sold_out = true
 *   E3 (2027-02-01, Kraków, kids):    tylko cancelled -> 0
 *   E4 (2027-03-15, Gdańsk, adults):   "abc" -> 0, -2 -> 0, 2 -> 2
 *   E5 (2027-01-10, Poznań, adults):   2
 *   kampanie: camp_b 5, camp_a 3 + 1 = 4, camp_d 2, camp_e 2, camp_c 0; O3 bez UTM pominięte
 */

use App\CsvReader;
use App\DatasetNotFoundException;
use App\DatasetStore;
use App\EventFilter;
use App\SalesReport;

require dirname(__DIR__) . '/src/bootstrap.php';

$tests = [];
$failures = 0;

function test(string $name, callable $fn): void
{
    global $tests;
    $tests[$name] = $fn;
}

function assertSame(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(sprintf(
            "%s\n      oczekiwano: %s\n      otrzymano:  %s",
            $message ?: 'Wartości różnią się',
            var_export($expected, true),
            var_export($actual, true),
        ));
    }
}

function assertThrows(string $exceptionClass, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e instanceof $exceptionClass) {
            return;
        }
        throw new RuntimeException('Rzucono ' . $e::class . ' zamiast ' . $exceptionClass);
    }
    throw new RuntimeException("Oczekiwano wyjątku {$exceptionClass}");
}

function tempCsv(string $content): string
{
    $path = tempnam(sys_get_temp_dir(), 'csv');
    file_put_contents($path, $content);
    register_shutdown_function(static fn () => @unlink($path));

    return $path;
}

function fixtureReport(): SalesReport
{
    return new SalesReport((new CsvReader(__DIR__ . '/fixtures/sample.csv'))->read());
}

function eventIds(array $events): array
{
    return array_column($events, 'event_id');
}

// ---------- CsvReader ----------

test('CsvReader: wczytuje wiersze jako tablice z kluczami z nagłówka', function () {
    $rows = (new CsvReader(__DIR__ . '/fixtures/sample.csv'))->read();

    assertSame(10, count($rows));
    assertSame('E1', $rows[0]['event_id']);
    assertSame('Kraków', $rows[0]['city']);
    assertSame('', $rows[2]['utm_campaign'], 'Pusta wartość UTM powinna być pustym stringiem');
});

test('CsvReader: obsługuje BOM, separator ";" i białe znaki', function () {
    $path = tempCsv("\xEF\xBB\xBFevent_id; City ;status\r\nE1; Kraków ;confirmed\r\n");
    $rows = (new CsvReader($path))->read();

    assertSame([['event_id' => 'E1', 'city' => 'Kraków', 'status' => 'confirmed']], $rows);
});

test('CsvReader: pomija puste linie i wiersze z błędną liczbą kolumn', function () {
    $reader = new CsvReader(tempCsv("a,b\n1,2\n\n3\n4,5,6\n7,8\n"));
    $rows = $reader->read();

    assertSame([['a' => '1', 'b' => '2'], ['a' => '7', 'b' => '8']], $rows);
    assertSame([4, 5], $reader->skippedLines(), 'Pusta linia nie jest liczona jako błędny wiersz');
    assertSame(0, $reader->repairedCount());
});

test('CsvReader: numery linii uwzględniają pola wielowierszowe', function () {
    $reader = new CsvReader(tempCsv("a,b\n\"x\ny\",2\nzly\n"));
    $reader->read();

    assertSame([4], $reader->skippedLines());
});

test('CsvReader: naprawia wiersz zapisany w całości w cudzysłowie', function () {
    $csv = "event_id,city,status\n"
        . "E1,Kraków,confirmed\n"
        . "\"E2,\"\"Zielona Góra\"\",confirmed\"\n"
        . "\"E3,tylko,dwie,za-duzo\"\n";
    $reader = new CsvReader(tempCsv($csv));
    $rows = $reader->read();

    assertSame([
        ['event_id' => 'E1', 'city' => 'Kraków', 'status' => 'confirmed'],
        ['event_id' => 'E2', 'city' => 'Zielona Góra', 'status' => 'confirmed'],
    ], $rows);
    assertSame(1, $reader->repairedCount());
    assertSame([4], $reader->skippedLines(), 'Wiersz w cudzysłowie z błędną liczbą kolumn nadal jest pomijany');
});

test('CsvReader: pusty plik zwraca pustą tablicę', function () {
    assertSame([], (new CsvReader(tempCsv('')))->read());
});

test('CsvReader: brak pliku rzuca wyjątek', function () {
    assertThrows(RuntimeException::class, fn () => (new CsvReader(__DIR__ . '/nie-istnieje.csv'))->read());
});

// ---------- SalesReport: lista wydarzeń ----------

test('events: sumuje tylko zamówienia confirmed, sortuje po dacie i ID', function () {
    $events = fixtureReport()->events();

    assertSame(['E2', 'E1', 'E5', 'E3', 'E4'], eventIds($events));
    assertSame([6, 7, 2, 0, 2], array_column($events, 'tickets_sold'));
});

test('events: zwraca datę, miasto, kategorię (znormalizowaną) i sold_out', function () {
    $events = array_column(fixtureReport()->events(), null, 'event_id');

    assertSame([
        'event_id' => 'E2',
        'event_date' => '2027-01-05',
        'city' => 'Warszawa',
        'category' => 'adults',
        'tickets_sold' => 6,
        'sold_out' => true,
    ], $events['E2']);
    assertSame('kids', $events['E3']['category'], 'Kategoria "Kids" powinna zostać zamieniona na "kids"');
});

test('events: wydarzenie z samymi anulowanymi zamówieniami ma 0 biletów', function () {
    $events = array_column(fixtureReport()->events(), null, 'event_id');

    assertSame(0, $events['E3']['tickets_sold']);
});

test('events: nieliczbowa lub ujemna liczba biletów liczona jako 0', function () {
    $events = array_column(fixtureReport()->events(), null, 'event_id');

    assertSame(2, $events['E4']['tickets_sold']);
});

test('events: brakujące kolumny w CSV nie powodują błędu', function () {
    $report = new SalesReport([['event_id' => 'X1', 'ticket_qty' => '3', 'status' => 'confirmed']]);
    $events = $report->events();

    assertSame(1, count($events));
    assertSame(3, $events[0]['tickets_sold']);
    assertSame('', $events[0]['city']);
    assertSame([], $report->topCampaigns());
});

test('events: wiersze bez event_id są pomijane', function () {
    $report = new SalesReport([['event_id' => '', 'ticket_qty' => '3', 'status' => 'confirmed']]);

    assertSame([], $report->events());
});

// ---------- SalesReport: filtrowanie ----------

test('filtr: miasto bez rozróżniania wielkości liter', function () {
    $events = fixtureReport()->events(new EventFilter(city: 'KRAKÓW'));

    assertSame(['E1', 'E3'], eventIds($events));
});

test('filtr: kategoria', function () {
    $events = fixtureReport()->events(new EventFilter(category: 'adults'));

    assertSame(['E2', 'E5', 'E4'], eventIds($events));
});

test('filtr: zakres dat jest domknięty z obu stron', function () {
    $events = fixtureReport()->events(new EventFilter(dateFrom: '2027-01-10', dateTo: '2027-02-01'));

    assertSame(['E1', 'E5', 'E3'], eventIds($events));
});

test('filtr: tylko data od / tylko data do', function () {
    $report = fixtureReport();

    assertSame(['E3', 'E4'], eventIds($report->events(new EventFilter(dateFrom: '2027-02-01'))));
    assertSame(['E2'], eventIds($report->events(new EventFilter(dateTo: '2027-01-09'))));
});

test('filtr: połączenie kilku warunków', function () {
    $filter = EventFilter::fromQuery([
        'city' => 'Kraków',
        'category' => 'kids',
        'date_from' => '2027-01-01',
        'date_to' => '2027-01-31',
    ]);

    assertSame(['E1'], eventIds(fixtureReport()->events($filter)));
});

test('filtr: brak wyników zwraca pustą listę', function () {
    assertSame([], fixtureReport()->events(new EventFilter(city: 'Lublin')));
});

// ---------- EventFilter: walidacja parametrów ----------

test('walidacja: puste parametry są ignorowane', function () {
    $filter = EventFilter::fromQuery(['city' => '  ', 'date_from' => '', 'category' => '']);

    assertSame([null, null, null, null], [$filter->city, $filter->dateFrom, $filter->dateTo, $filter->category]);
});

test('walidacja: kategoria wielkimi literami jest akceptowana', function () {
    assertSame('kids', EventFilter::fromQuery(['category' => 'KIDS'])->category);
});

test('walidacja: nieznana kategoria', function () {
    assertThrows(InvalidArgumentException::class, fn () => EventFilter::fromQuery(['category' => 'seniors']));
});

test('walidacja: nieprawidłowe daty', function () {
    foreach (['2027-02-30', '2027-13-01', '10-01-2027', '2027-1-5', 'jutro'] as $date) {
        assertThrows(InvalidArgumentException::class, fn () => EventFilter::fromQuery(['date_from' => $date]));
        assertThrows(InvalidArgumentException::class, fn () => EventFilter::fromQuery(['date_to' => $date]));
    }
});

test('walidacja: data od późniejsza niż data do', function () {
    assertThrows(
        InvalidArgumentException::class,
        fn () => EventFilter::fromQuery(['date_from' => '2027-02-01', 'date_to' => '2027-01-01']),
    );
});

test('walidacja: parametr w postaci tablicy jest ignorowany', function () {
    assertSame(null, EventFilter::fromQuery(['city' => ['Kraków']])->city);
});

// ---------- SalesReport: ranking UTM ----------

test('ranking: malejąco po biletach, remis rozstrzygany alfabetycznie', function () {
    $ranking = fixtureReport()->topCampaigns();

    assertSame([
        ['utm_campaign' => 'camp_b', 'tickets_sold' => 5],
        ['utm_campaign' => 'camp_a', 'tickets_sold' => 4],
        ['utm_campaign' => 'camp_d', 'tickets_sold' => 2],
        ['utm_campaign' => 'camp_e', 'tickets_sold' => 2],
        ['utm_campaign' => 'camp_c', 'tickets_sold' => 0],
    ], $ranking);
});

test('ranking: pomija zamówienia bez utm_campaign i anulowane', function () {
    $names = array_column(fixtureReport()->topCampaigns(), 'utm_campaign');

    assertSame(false, in_array('', $names, true));
    // camp_a: O1 (3) + O5 (1); anulowane O2 (2) nie może być doliczone
    assertSame(4, fixtureReport()->topCampaigns()[1]['tickets_sold']);
});

test('ranking: limit wyników', function () {
    $rows = [];
    for ($i = 1; $i <= 15; $i++) {
        $rows[] = ['event_id' => 'E', 'ticket_qty' => (string) $i, 'status' => 'confirmed', 'utm_campaign' => "c{$i}"];
    }
    $ranking = (new SalesReport($rows))->topCampaigns();

    assertSame(10, count($ranking));
    assertSame('c15', $ranking[0]['utm_campaign']);
    assertSame('c6', $ranking[9]['utm_campaign']);
    assertSame(2, count((new SalesReport($rows))->topCampaigns(2)));
});

// ---------- SalesReport: miasta ----------

test('cities: unikalne i posortowane', function () {
    assertSame(['Gdańsk', 'Kraków', 'Poznań', 'Warszawa'], fixtureReport()->cities());
});

// ---------- DatasetStore: wgrywanie plików ----------

function tempStore(): array
{
    $dir = sys_get_temp_dir() . '/km-uploads-' . bin2hex(random_bytes(4));
    register_shutdown_function(static function () use ($dir) {
        foreach (glob("{$dir}/*") ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($dir);
    });

    return [new DatasetStore(__DIR__ . '/fixtures/sample.csv', $dir), $dir];
}

const OTHER_CSV = "event_id,event_date,city,category,order_id,ticket_qty,status,utm_source,utm_campaign,utm_content,sold_out\n"
    . "Z1,2028-05-01,Szczecin,adults,A1,9,confirmed,fb,inna_kampania,x,false\n"
    . "Z1,2028-05-01,Szczecin,adults,A2,4,cancelled,fb,inna_kampania,x,false\n";

test('upload: bez identyfikatora używany jest plik domyślny', function () {
    [$store] = tempStore();

    assertSame(__DIR__ . '/fixtures/sample.csv', $store->csvPath(null));
    assertSame([
        'dataset' => null,
        'name' => 'sample.csv',
        'default' => true,
        'rows' => 10,
        'skipped' => 0,
        'skipped_lines' => [],
        'repaired' => 0,
    ], $store->info(null));
});

test('upload: zapisany plik jest źródłem danych zamiast domyślnego', function () {
    [$store] = tempStore();
    $saved = $store->save(tempCsv(OTHER_CSV), 'moje dane.csv');

    assertSame(1, preg_match('/^[a-f0-9]{32}$/', $saved['dataset']));
    assertSame(
        ['name' => 'moje dane.csv', 'default' => false, 'rows' => 2, 'skipped' => 0, 'skipped_lines' => [], 'repaired' => 0],
        array_diff_key($saved, ['dataset' => 0]),
    );
    assertSame($saved, $store->info($saved['dataset']));

    $report = new SalesReport((new CsvReader($store->csvPath($saved['dataset'])))->read());
    assertSame(['Z1'], eventIds($report->events()));
    assertSame(9, $report->events()[0]['tickets_sold']);
    assertSame([['utm_campaign' => 'inna_kampania', 'tickets_sold' => 9]], $report->topCampaigns());
    assertSame(['Szczecin'], $report->cities());

    // plik domyślny pozostaje bez zmian
    assertSame(10, count((new CsvReader($store->csvPath(null)))->read()));
});

test('upload: zwraca liczbę pominiętych i naprawionych wierszy', function () {
    [$store] = tempStore();
    $csv = OTHER_CSV
        . "\"Z2,2028-05-02,\"\"Zielona Góra\"\",kids,A3,2,confirmed,fb,k,x,false\"\n"
        . "Z3,za,malo,kolumn\n";
    $saved = $store->save(tempCsv($csv), 'a.csv');

    assertSame([3, 1, [5], 1], [$saved['rows'], $saved['skipped'], $saved['skipped_lines'], $saved['repaired']]);
    assertSame($saved, $store->info($saved['dataset']));
});

test('upload: odrzuca plik bez wymaganych kolumn', function () {
    [$store] = tempStore();

    try {
        $store->save(tempCsv("event_id,city\nE1,Kraków\n"), 'x.csv');
        throw new RuntimeException('Oczekiwano wyjątku');
    } catch (InvalidArgumentException $e) {
        assertSame(
            'Brak wymaganych kolumn: event_date, category, ticket_qty, status, utm_campaign.',
            $e->getMessage(),
        );
    }
});

test('upload: odrzuca pusty plik, plik bez wierszy i plik binarny', function () {
    [$store] = tempStore();
    $header = "event_id,event_date,city,category,ticket_qty,status,utm_campaign\n";

    assertThrows(InvalidArgumentException::class, fn () => $store->save(tempCsv(''), 'a.csv'));
    assertThrows(InvalidArgumentException::class, fn () => $store->save(tempCsv($header), 'b.csv'));
    assertThrows(InvalidArgumentException::class, fn () => $store->save(tempCsv(random_bytes(512)), 'c.csv'));
});

test('upload: odrzuca plik większy niż 2 MB', function () {
    [$store] = tempStore();
    $big = OTHER_CSV . str_repeat("Z1,2028-05-01,Szczecin,adults,A3,1,confirmed,fb,k,x,false\n", 40000);

    assertThrows(InvalidArgumentException::class, fn () => $store->save(tempCsv($big), 'big.csv'));
});

test('upload: nieprawidłowy identyfikator nie pozwala wyjść poza katalog', function () {
    [$store] = tempStore();

    foreach (['../data/sales', '..\\..\\x', 'ABC', str_repeat('a', 31)] as $id) {
        assertThrows(InvalidArgumentException::class, fn () => $store->csvPath($id));
    }
});

test('upload: nieistniejący lub wygasły plik', function () {
    [$store] = tempStore();
    $saved = $store->save(tempCsv(OTHER_CSV), 'a.csv');

    assertThrows(DatasetNotFoundException::class, fn () => $store->csvPath(str_repeat('0', 32)));

    $store->removeExpired(time() + DatasetStore::TTL_SECONDS + 1);
    assertThrows(DatasetNotFoundException::class, fn () => $store->csvPath($saved['dataset']));
});

test('upload: nazwa pliku jest oczyszczana', function () {
    [$store] = tempStore();

    assertSame('passwd', $store->save(tempCsv(OTHER_CSV), '../../etc/passwd')['name']);
    assertSame('a_b_.csv', $store->save(tempCsv(OTHER_CSV), 'a<b>.csv')['name']);
    assertSame('plik.csv', $store->save(tempCsv(OTHER_CSV), '')['name']);
});

// ---------- dane z data/sales.csv ----------

test('data/sales.csv: 500 rekordów, sumy zgodne z niezależnym przeliczeniem', function () {
    $rows = (new CsvReader(dirname(__DIR__) . '/data/sales.csv'))->read();
    assertSame(500, count($rows));

    $expectedTotal = 0;
    $expectedByCampaign = [];
    foreach ($rows as $row) {
        if ($row['status'] !== 'confirmed') {
            continue;
        }
        $expectedTotal += (int) $row['ticket_qty'];
        if ($row['utm_campaign'] !== '') {
            $expectedByCampaign[$row['utm_campaign']] = ($expectedByCampaign[$row['utm_campaign']] ?? 0) + (int) $row['ticket_qty'];
        }
    }
    arsort($expectedByCampaign);

    $report = new SalesReport($rows);
    assertSame($expectedTotal, array_sum(array_column($report->events(), 'tickets_sold')));

    $ranking = $report->topCampaigns();
    assertSame(10, count($ranking));
    assertSame(
        array_slice(array_values($expectedByCampaign), 0, 10),
        array_column($ranking, 'tickets_sold'),
    );
});

// ---------- uruchomienie ----------

foreach ($tests as $name => $fn) {
    try {
        $fn();
        echo "  OK    {$name}\n";
    } catch (Throwable $e) {
        $failures++;
        echo "  FAIL  {$name}\n      {$e->getMessage()}\n";
    }
}

$total = count($tests);
echo "\n" . ($failures === 0 ? "Wszystkie testy przeszły ({$total})." : "Nieudane: {$failures} z {$total}.") . "\n";

exit($failures === 0 ? 0 : 1);
