<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class CsvReader
{
    /** @var list<string> */
    private array $columns = [];

    public function __construct(private readonly string $path)
    {
    }

    /**
     * Nazwy kolumn z nagłówka ostatnio wczytanego pliku.
     *
     * @return list<string>
     */
    public function columns(): array
    {
        return $this->columns;
    }

    /**
     * Zwraca wiersze jako tablice asocjacyjne kluczowane nazwami kolumn z nagłówka.
     *
     * @return list<array<string, string>>
     */
    public function read(): array
    {
        if (!is_file($this->path) || !is_readable($this->path)) {
            throw new RuntimeException("Nie można odczytać pliku CSV: {$this->path}");
        }

        $this->columns = [];
        $handle = fopen($this->path, 'rb');
        if ($handle === false) {
            throw new RuntimeException("Nie można otworzyć pliku CSV: {$this->path}");
        }

        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                return [];
            }

            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            rewind($handle);

            $header = fgetcsv($handle, null, $delimiter, '"', '');
            if ($header === false) {
                return [];
            }

            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            $header = array_map(static fn ($col) => strtolower(trim((string) $col)), $header);
            $this->columns = $header;
            $columns = count($header);

            $rows = [];
            while (($data = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
                if ($data === [null]) {
                    continue; // pusta linia
                }
                if (count($data) !== $columns) {
                    continue; // uszkodzony wiersz
                }
                $rows[] = array_combine($header, array_map(static fn ($v) => trim((string) $v), $data));
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }
}
