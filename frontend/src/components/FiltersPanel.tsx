import { Filters, emptyFilters } from '../api';

interface Props {
  filters: Filters;
  cities: string[];
  onChange: (filters: Filters) => void;
}

const categories: { value: Filters['category']; label: string }[] = [
  { value: '', label: 'Wszystkie' },
  { value: 'kids', label: 'Kids' },
  { value: 'adults', label: 'Adults' },
];

export function FiltersPanel({ filters, cities, onChange }: Props) {
  const set = <K extends keyof Filters>(key: K, value: Filters[K]) =>
    onChange({ ...filters, [key]: value });

  const isActive = Object.values(filters).some(Boolean);

  return (
    <form className="filters" onSubmit={(e) => e.preventDefault()} aria-label="Filtry wydarzeń">
      <label className="field">
        <span className="field__label">Miasto</span>
        <select value={filters.city} onChange={(e) => set('city', e.target.value)}>
          <option value="">Wszystkie miasta</option>
          {cities.map((city) => (
            <option key={city} value={city}>
              {city}
            </option>
          ))}
        </select>
      </label>

      <label className="field">
        <span className="field__label">Data od</span>
        <input
          type="date"
          value={filters.date_from}
          max={filters.date_to || undefined}
          onChange={(e) => set('date_from', e.target.value)}
        />
      </label>

      <label className="field">
        <span className="field__label">Data do</span>
        <input
          type="date"
          value={filters.date_to}
          min={filters.date_from || undefined}
          onChange={(e) => set('date_to', e.target.value)}
        />
      </label>

      <fieldset className="field">
        <legend className="field__label">Kategoria</legend>
        <div className="segmented">
          {categories.map((c) => (
            <button
              key={c.value || 'all'}
              type="button"
              className={filters.category === c.value ? 'is-active' : ''}
              aria-pressed={filters.category === c.value}
              onClick={() => set('category', c.value)}
            >
              {c.label}
            </button>
          ))}
        </div>
      </fieldset>

      <button
        type="button"
        className="btn-reset"
        disabled={!isActive}
        onClick={() => onChange(emptyFilters)}
      >
        Wyczyść filtry
      </button>
    </form>
  );
}
