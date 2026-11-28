<?php

declare(strict_types=1);

namespace App;

final class SalesReport
{
    /** @var list<array{event_id: string, event_date: string, city: string, category: string, ticket_qty: int, confirmed: bool, utm_campaign: string, sold_out: bool}> */
    private array $orders;

    /**
     * @param list<array<string, string>> $rows wiersze z CsvReader
     */
    public function __construct(array $rows)
    {
        $this->orders = array_map(static fn (array $row) => [
            'event_id' => $row['event_id'] ?? '',
            'event_date' => $row['event_date'] ?? '',
            'city' => $row['city'] ?? '',
            'category' => strtolower($row['category'] ?? ''),
            'ticket_qty' => max(0, (int) ($row['ticket_qty'] ?? 0)),
            'confirmed' => strtolower($row['status'] ?? '') === 'confirmed',
            'utm_campaign' => $row['utm_campaign'] ?? '',
            'sold_out' => strtolower($row['sold_out'] ?? '') === 'true',
        ], $rows);
    }

    /**
     * Lista wydarzeń z sumą biletów z zamówień potwierdzonych.
     *
     * @return list<array{event_id: string, event_date: string, city: string, category: string, tickets_sold: int, sold_out: bool}>
     */
    public function events(EventFilter $filter = new EventFilter()): array
    {
        $events = [];

        foreach ($this->orders as $order) {
            $id = $order['event_id'];
            if ($id === '') {
                continue;
            }

            $events[$id] ??= [
                'event_id' => $id,
                'event_date' => $order['event_date'],
                'city' => $order['city'],
                'category' => $order['category'],
                'tickets_sold' => 0,
                'sold_out' => false,
            ];

            if ($order['confirmed']) {
                $events[$id]['tickets_sold'] += $order['ticket_qty'];
            }
            $events[$id]['sold_out'] = $events[$id]['sold_out'] || $order['sold_out'];
        }

        $events = array_values(array_filter($events, [$filter, 'matches']));

        usort($events, static fn (array $a, array $b) =>
            [$a['event_date'], $a['event_id']] <=> [$b['event_date'], $b['event_id']]);

        return $events;
    }

    /**
     * Top N kampanii (utm_campaign) wg liczby sprzedanych (potwierdzonych) biletów.
     *
     * @return list<array{utm_campaign: string, tickets_sold: int}>
     */
    public function topCampaigns(int $limit = 10): array
    {
        $totals = [];

        foreach ($this->orders as $order) {
            if (!$order['confirmed'] || $order['utm_campaign'] === '') {
                continue;
            }
            $campaign = $order['utm_campaign'];
            $totals[$campaign] = ($totals[$campaign] ?? 0) + $order['ticket_qty'];
        }

        $ranking = [];
        foreach ($totals as $campaign => $tickets) {
            $ranking[] = ['utm_campaign' => (string) $campaign, 'tickets_sold' => $tickets];
        }

        usort($ranking, static fn (array $a, array $b) =>
            [$b['tickets_sold'], $a['utm_campaign']] <=> [$a['tickets_sold'], $b['utm_campaign']]);

        return array_slice($ranking, 0, $limit);
    }

    /**
     * @return list<string>
     */
    public function cities(): array
    {
        $cities = array_unique(array_filter(array_column($this->orders, 'city')));
        sort($cities, SORT_LOCALE_STRING);

        return array_values($cities);
    }
}
