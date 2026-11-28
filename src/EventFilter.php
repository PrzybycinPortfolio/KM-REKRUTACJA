<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use InvalidArgumentException;

final class EventFilter
{
    public const CATEGORIES = ['kids', 'adults'];

    public function __construct(
        public readonly ?string $city = null,
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null,
        public readonly ?string $category = null,
    ) {
    }

    /**
     * @param array<string, mixed> $query
     */
    public static function fromQuery(array $query): self
    {
        $city = self::stringParam($query, 'city');
        $dateFrom = self::dateParam($query, 'date_from');
        $dateTo = self::dateParam($query, 'date_to');
        $category = self::stringParam($query, 'category');

        if ($category !== null) {
            $category = strtolower($category);
            if (!in_array($category, self::CATEGORIES, true)) {
                throw new InvalidArgumentException('Nieprawidłowa kategoria. Dozwolone: kids, adults.');
            }
        }

        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            throw new InvalidArgumentException('Data "od" nie może być późniejsza niż data "do".');
        }

        return new self($city, $dateFrom, $dateTo, $category);
    }

    /**
     * @param array{event_date: string, city: string, category: string} $event
     */
    public function matches(array $event): bool
    {
        if ($this->city !== null && mb_strtolower($event['city']) !== mb_strtolower($this->city)) {
            return false;
        }
        if ($this->category !== null && $event['category'] !== $this->category) {
            return false;
        }
        // daty w formacie YYYY-MM-DD można porównywać leksykograficznie
        if ($this->dateFrom !== null && $event['event_date'] < $this->dateFrom) {
            return false;
        }
        if ($this->dateTo !== null && $event['event_date'] > $this->dateTo) {
            return false;
        }

        return true;
    }

    private static function stringParam(array $query, string $key): ?string
    {
        $value = $query[$key] ?? null;
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private static function dateParam(array $query, string $key): ?string
    {
        $value = self::stringParam($query, $key);
        if ($value === null) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException("Nieprawidłowa data w parametrze {$key} (oczekiwany format YYYY-MM-DD).");
        }

        return $value;
    }
}
