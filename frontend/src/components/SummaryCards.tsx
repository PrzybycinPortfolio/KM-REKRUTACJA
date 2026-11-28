import { EventItem } from '../api';
import { formatNumber } from '../format';

export function SummaryCards({ events }: { events: EventItem[] }) {
  const tickets = events.reduce((sum, e) => sum + e.tickets_sold, 0);
  const soldOut = events.filter((e) => e.sold_out).length;
  const cities = new Set(events.map((e) => e.city)).size;

  const items = [
    { label: 'Wydarzenia', value: events.length },
    { label: 'Sprzedane bilety', value: tickets },
    { label: 'Miasta', value: cities },
    { label: 'Wyprzedane', value: soldOut },
  ];

  return (
    <div className="summary">
      {items.map((item) => (
        <div key={item.label} className="summary__card">
          <span className="summary__value">{formatNumber(item.value)}</span>
          <span className="summary__label">{item.label}</span>
        </div>
      ))}
    </div>
  );
}
