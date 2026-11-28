<?php

declare(strict_types=1);

use App\CsvReader;
use App\DatasetNotFoundException;
use App\DatasetStore;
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

function handleUpload(DatasetStore $store): never
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(405, ['error' => 'Plik należy przesłać metodą POST.']);
    }

    // przy przekroczeniu post_max_size PHP zwraca puste $_FILES
    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > DatasetStore::MAX_BYTES + 64 * 1024) {
        respond(400, ['error' => 'Plik jest za duży (maksymalnie 2 MB).']);
    }

    $file = $_FILES['file'] ?? null;
    if (!is_array($file) || !isset($file['error']) || is_array($file['error'])) {
        respond(400, ['error' => 'Nie przesłano pliku.']);
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        respond(400, ['error' => 'Plik jest za duży (maksymalnie 2 MB).']);
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        respond(400, ['error' => 'Nie udało się przesłać pliku.']);
    }

    respond(201, $store->save($file['tmp_name'], (string) $file['name']));
}

try {
    $store = new DatasetStore(SALES_CSV_PATH, UPLOAD_DIR);
    $resource = $_GET['resource'] ?? '';

    if ($resource === 'upload') {
        handleUpload($store);
    }

    $dataset = is_string($_GET['dataset'] ?? null) ? $_GET['dataset'] : null;

    if ($resource === 'info') {
        respond(200, $store->info($dataset));
    }

    $report = new SalesReport((new CsvReader($store->csvPath($dataset)))->read());

    switch ($resource) {
        case 'events':
            $events = $report->events(EventFilter::fromQuery($_GET));
            respond(200, ['count' => count($events), 'data' => $events]);

        case 'campaigns':
            respond(200, ['data' => $report->topCampaigns(10)]);

        case 'cities':
            respond(200, ['data' => $report->cities()]);

        default:
            respond(404, ['error' => 'Nieznany zasób. Dostępne: events, campaigns, cities, info, upload.']);
    }
} catch (InvalidArgumentException $e) {
    respond(400, ['error' => $e->getMessage()]);
} catch (DatasetNotFoundException $e) {
    respond(404, ['error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log((string) $e);
    respond(500, ['error' => 'Wystąpił błąd serwera.']);
}
