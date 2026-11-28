<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class CsvReader
{
    /** @var list<string> */
    private array $columns = [];

    /** @var list<int> */
    private array $skippedLines = [];

    private int $repaired = 0;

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
     * Numery linii pominiętych wierszy (błędna liczba kolumn) z ostatniego odczytu.
     *
     * @return list<int>
     */
    public function skippedLines(): array
    {
        return $this->skippedLines;
    }

    /**
     * Liczba wierszy naprawionych przy ostatnim odczycie – zapisanych w całości w cudzysłowie.
     */
    public function repairedCount(): int
    {
        return $this->repaired;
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
        $this->skippedLines = [];
        $this->repaired = 0;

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
            $nextLine = 2;
            while (($data = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
                $line = $nextLine;
                // pole w cudzysłowie może zawierać znaki nowej linii, więc rekord może zająć kilka linii
                $nextLine += 1 + substr_count(implode('', array_map('strval', $data)), "\n");

                if ($data === [null]) {
                    continue; // pusta linia
                }

                if (count($data) !== $columns) {
                    $data = $this->repairQuotedRow($data, $delimiter, $columns);
                    if ($data === null) {
                        $this->skippedLines[] = $line;
                        continue;
                    }
                    $this->repaired++;
                }

                $rows[] = array_combine($header, array_map(static fn ($v) => trim((string) $v), $data));
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * Niektóre edytory zapisują cały wiersz jako jedną komórkę w cudzysłowie, np.
     *   "E1,2027-01-10,""Zielona Góra"",kids,..."
     * Jeśli treść takiej komórki jest poprawnym wierszem o właściwej liczbie kolumn, rozpakowujemy ją.
     *
     * @param list<string|null> $data
     * @return list<string>|null
     */
    private function repairQuotedRow(array $data, string $delimiter, int $columns): ?array
    {
        if (count($data) !== 1 || $columns < 2 || !str_contains((string) $data[0], $delimiter)) {
            return null;
        }

        $inner = str_getcsv((string) $data[0], $delimiter, '"', '');

        return count($inner) === $columns ? array_map('strval', $inner) : null;
    }
}
