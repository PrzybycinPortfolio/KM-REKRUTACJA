import { useEffect, useState } from 'react';
import { Filters, emptyFilters } from '../api';

function readFromUrl(): Filters {
  const params = new URLSearchParams(window.location.search);
  const category = params.get('category');

  return {
    city: params.get('city') ?? '',
    date_from: params.get('date_from') ?? '',
    date_to: params.get('date_to') ?? '',
    category: category === 'kids' || category === 'adults' ? category : '',
  };
}

/** Filtry trzymane w query stringu, żeby widok dało się odświeżyć lub udostępnić linkiem. */
export function useUrlFilters(): [Filters, (filters: Filters) => void] {
  const [filters, setFilters] = useState<Filters>(readFromUrl);

  useEffect(() => {
    const params = new URLSearchParams();
    (Object.keys(emptyFilters) as (keyof Filters)[]).forEach((key) => {
      if (filters[key]) params.set(key, filters[key]);
    });
    const query = params.toString();
    window.history.replaceState(null, '', query ? `?${query}` : window.location.pathname);
  }, [filters]);

  return [filters, setFilters];
}
