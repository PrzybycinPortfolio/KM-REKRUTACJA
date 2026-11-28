<?php

declare(strict_types=1);

namespace App;

use InvalidArgumentException;
use RuntimeException;

/**
 * Źródła danych: domyślny plik CSV oraz pliki wgrane przez użytkowników.
 *
 * Wgrany plik nie zastępuje domyślnego – dostaje losowy identyfikator i jest dostępny
 * tylko dla tego, kto go zna. Pliki starsze niż TTL są usuwane przy kolejnych wgraniach.
 */
final class DatasetStore
{
    public const REQUIRED_COLUMNS = ['event_id', 'event_date', 'city', 'category', 'ticket_qty', 'status', 'utm_campaign'];
    public const MAX_BYTES = 2 * 1024 * 1024;
    public const TTL_SECONDS = 24 * 60 * 60;

    public function __construct(
        private readonly string $defaultPath,
        private readonly string $uploadDir,
    ) {
    }

    /**
     * Ścieżka do pliku CSV dla danego identyfikatora (null = plik domyślny).
     */
    public function csvPath(?string $id): string
    {
        if ($id === null || $id === '') {
            return $this->defaultPath;
        }

        $path = $this->uploadPath($id, 'csv');
        if (!is_file($path)) {
            throw new DatasetNotFoundException('Wgrany plik wygasł lub nie istnieje. Wgraj go ponownie.');
        }

        return $path;
    }

    /**
     * Informacje o źródle danych: nazwa pliku, liczba wczytanych rekordów
     * oraz wiersze pominięte (błędna liczba kolumn) i naprawione przez parser.
     *
     * @return array{dataset: ?string, name: string, default: bool, rows: int, skipped: int, skipped_lines: list<int>, repaired: int}
     */
    public function info(?string $id): array
    {
        $path = $this->csvPath($id);
        $default = $id === null || $id === '';

        $name = basename($path);
        if (!$default) {
            $meta = json_decode((string) @file_get_contents($this->uploadPath($id, 'json')), true);
            $name = is_array($meta) && isset($meta['name']) ? (string) $meta['name'] : "{$id}.csv";
        }

        $reader = new CsvReader($path);

        return ['dataset' => $default ? null : $id, 'name' => $name, 'default' => $default]
            + $this->stats($reader, $reader->read());
    }

    /**
     * Waliduje i zapisuje plik. Zwraca informacje o nowym źródle danych.
     *
     * @return array{dataset: string, name: string, default: bool, rows: int, skipped: int, skipped_lines: list<int>, repaired: int}
     */
    public function save(string $tmpPath, string $originalName): array
    {
        $size = @filesize($tmpPath);
        if ($size === false || $size === 0) {
            throw new InvalidArgumentException('Plik jest pusty.');
        }
        if ($size > self::MAX_BYTES) {
            throw new InvalidArgumentException('Plik jest za duży (maksymalnie 2 MB).');
        }

        $reader = new CsvReader($tmpPath);
        $rows = $reader->read();

        $missing = array_values(array_diff(self::REQUIRED_COLUMNS, $reader->columns()));
        if ($missing !== []) {
            throw new InvalidArgumentException('Brak wymaganych kolumn: ' . implode(', ', $missing) . '.');
        }
        if ($rows === []) {
            $skipped = count($reader->skippedLines());
            throw new InvalidArgumentException(
                'Plik nie zawiera żadnych poprawnych wierszy'
                . ($skipped > 0 ? " (wszystkie {$skipped} mają niewłaściwą liczbę kolumn)." : '.'),
            );
        }

        $this->ensureUploadDir();
        $this->removeExpired();

        $id = bin2hex(random_bytes(16));
        $name = $this->sanitizeName($originalName);

        if (!copy($tmpPath, $this->uploadPath($id, 'csv'))) {
            throw new RuntimeException('Nie udało się zapisać pliku.');
        }
        file_put_contents(
            $this->uploadPath($id, 'json'),
            json_encode(['name' => $name, 'uploaded_at' => time()], JSON_UNESCAPED_UNICODE),
        );

        return ['dataset' => $id, 'name' => $name, 'default' => false] + $this->stats($reader, $rows);
    }

    /**
     * @param list<array<string, string>> $rows
     * @return array{rows: int, skipped: int, skipped_lines: list<int>, repaired: int}
     */
    private function stats(CsvReader $reader, array $rows): array
    {
        $skipped = $reader->skippedLines();

        return [
            'rows' => count($rows),
            'skipped' => count($skipped),
            'skipped_lines' => array_slice($skipped, 0, 10),
            'repaired' => $reader->repairedCount(),
        ];
    }

    public function removeExpired(?int $now = null): void
    {
        $limit = ($now ?? time()) - self::TTL_SECONDS;

        foreach (glob($this->uploadDir . '/*') ?: [] as $file) {
            $extension = pathinfo($file, PATHINFO_EXTENSION);
            if (in_array($extension, ['csv', 'json'], true) && filemtime($file) < $limit) {
                @unlink($file);
            }
        }
    }

    private function uploadPath(string $id, string $extension): string
    {
        // identyfikator trafia do ścieżki pliku, więc dopuszczamy wyłącznie format z random_bytes
        if (!preg_match('/^[a-f0-9]{32}$/', $id)) {
            throw new InvalidArgumentException('Nieprawidłowy identyfikator pliku.');
        }

        return "{$this->uploadDir}/{$id}.{$extension}";
    }

    private function ensureUploadDir(): void
    {
        if (!is_dir($this->uploadDir) && !@mkdir($this->uploadDir, 0775, true) && !is_dir($this->uploadDir)) {
            throw new RuntimeException('Nie można utworzyć katalogu na wgrane pliki.');
        }
    }

    private function sanitizeName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^\p{L}\p{N}._ -]+/u', '_', $name) ?? '';
        $name = mb_substr(trim($name), 0, 100);

        return $name === '' ? 'plik.csv' : $name;
    }
}
