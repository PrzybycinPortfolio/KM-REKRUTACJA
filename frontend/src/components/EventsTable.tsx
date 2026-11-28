import { useMemo, useState } from 'react';
import { EventItem } from '../api';
import { categoryLabel, formatDate, formatNumber, formatWeekday } from '../format';

type SortKey = 'event_date' | 'city' | 'category' | 'tickets_sold';
type SortDir = 'asc' | 'desc';

const columns: { key: SortKey; label: string; numeric?: boolean }[] = [
  { key: 'event_date', label: 'Data' },
  { key: 'city', label: 'Miasto' },
  { key: 'category', label: 'Kategoria' },
  { key: 'tickets_sold', label: 'Sprzedane bilety', numeric: true },
];

export function EventsTable({ events }: { events: EventItem[] }) {
  const [sortKey, setSortKey] = useState<SortKey>('event_date');
  const [sortDir, setSortDir] = useState<SortDir>('asc');

  const sorted = useMemo(() => {
    const dir = sortDir === 'asc' ? 1 : -1;
    return [...events].sort((a, b) => {
      const av = a[sortKey];
      const bv = b[sortKey];
      const cmp =
        typeof av === 'number' && typeof bv === 'number'
          ? av - bv
          : String(av).localeCompare(String(bv), 'pl');
      return cmp * dir || a.event_date.localeCompare(b.event_date);
    });
  }, [events, sortKey, sortDir]);

  const toggleSort = (key: SortKey) => {
    if (key === sortKey) {
      setSortDir((d) => (d === 'asc' ? 'desc' : 'asc'));
    } else {
      setSortKey(key);
      setSortDir(key === 'tickets_sold' ? 'desc' : 'asc');
    }
  };

  if (events.length === 0) {
    return <p className="empty">Brak wydarzeń spełniających kryteria.</p>;
  }

  return (
    <>
      <div className="sort-mobile">
        <label>
          Sortuj:
          <select
            value={`${sortKey}:${sortDir}`}
            onChange={(e) => {
              const [key, dir] = e.target.value.split(':') as [SortKey, SortDir];
              setSortKey(key);
              setSortDir(dir);
            }}
          >
            <option value="event_date:asc">Data rosnąco</option>
            <option value="event_date:desc">Data malejąco</option>
            <option value="tickets_sold:desc">Najwięcej biletów</option>
            <option value="tickets_sold:asc">Najmniej biletów</option>
            <option value="city:asc">Miasto A–Z</option>
          </select>
        </label>
      </div>

      <table className="events">
        <thead>
          <tr>
            <th scope="col">ID</th>
            {columns.map((col) => (
              <th
                key={col.key}
                scope="col"
                className={col.numeric ? 'num' : undefined}
                aria-sort={
                  sortKey === col.key ? (sortDir === 'asc' ? 'ascending' : 'descending') : 'none'
                }
              >
                <button type="button" className="sort-btn" onClick={() => toggleSort(col.key)}>
                  {col.label}
                  <span className="sort-icon" aria-hidden="true">
                    {sortKey === col.key ? (sortDir === 'asc' ? '▲' : '▼') : '↕'}
                  </span>
                </button>
              </th>
            ))}
            <th scope="col">Status</th>
          </tr>
        </thead>
        <tbody>
          {sorted.map((e) => (
            <tr key={e.event_id}>
              <td data-label="ID" className="events__id">
                {e.event_id}
              </td>
              <td data-label="Data">
                <span className="events__date">{formatDate(e.event_date)}</span>
                <span className="events__weekday">{formatWeekday(e.event_date)}</span>
              </td>
              <td data-label="Miasto">{e.city}</td>
              <td data-label="Kategoria">
                <span className={`badge badge--${e.category}`}>
                  {categoryLabel[e.category] ?? e.category}
                </span>
              </td>
              <td data-label="Sprzedane bilety" className="num events__tickets">
                {formatNumber(e.tickets_sold)}
              </td>
              <td data-label="Status">
                {e.sold_out ? (
                  <span className="badge badge--soldout">Wyprzedane</span>
                ) : (
                  <span className="badge badge--available">Dostępne</span>
                )}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </>
  );
}
