<?php

declare(strict_types=1);

use App\CsvReader;
use App\EventFilter;
use App\SalesReport;

require dirname(__DIR__) . '/src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

try {
    $report = new SalesReport((new CsvReader(SALES_CSV_PATH))->read());

    switch ($_GET['resource'] ?? '') {
        case 'events':
            $events = $report->events(EventFilter::fromQuery($_GET));
            respond(200, ['count' => count($events), 'data' => $events]);

        case 'campaigns':
            respond(200, ['data' => $report->topCampaigns(10)]);

        case 'cities':
            respond(200, ['data' => $report->cities()]);

        default:
            respond(404, ['error' => 'Nieznany zasób. Dostępne: events, campaigns, cities.']);
    }
} catch (InvalidArgumentException $e) {
    respond(400, ['error' => $e->getMessage()]);
} catch (Throwable $e) {
    respond(500, ['error' => $e->getMessage()]);
}
