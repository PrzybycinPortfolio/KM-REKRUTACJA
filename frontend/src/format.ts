const numberFormat = new Intl.NumberFormat('pl-PL');
const dateFormat = new Intl.DateTimeFormat('pl-PL', {
  day: 'numeric',
  month: 'short',
  year: 'numeric',
});
const weekdayFormat = new Intl.DateTimeFormat('pl-PL', { weekday: 'long' });

function parseDate(value: string): Date | null {
  const [y, m, d] = value.split('-').map(Number);
  if (!y || !m || !d) return null;
  return new Date(y, m - 1, d);
}

export const formatNumber = (value: number) => numberFormat.format(value);

export function formatDate(value: string): string {
  const date = parseDate(value);
  return date ? dateFormat.format(date) : value;
}

export function formatWeekday(value: string): string {
  const date = parseDate(value);
  return date ? weekdayFormat.format(date) : '';
}

export const categoryLabel = { kids: 'Dla dzieci', adults: 'Dla dorosłych' } as const;
