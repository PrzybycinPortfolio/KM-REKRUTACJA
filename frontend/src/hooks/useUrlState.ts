import { useCallback, useEffect, useState } from 'react';
import { Filters, emptyFilters } from '../api';

interface UrlState {
  filters: Filters;
  dataset: string | null;
}

function readFromUrl(): UrlState {
  const params = new URLSearchParams(window.location.search);
  const category = params.get('category');

  return {
    filters: {
      city: params.get('city') ?? '',
      date_from: params.get('date_from') ?? '',
      date_to: params.get('date_to') ?? '',
      category: category === 'kids' || category === 'adults' ? category : '',
    },
    dataset: params.get('dataset') || null,
  };
}

/**
 * Filtry i wybrany plik danych trzymane w query stringu,
 * żeby widok dało się odświeżyć lub udostępnić linkiem.
 */
export function useUrlState() {
  const [state, setState] = useState<UrlState>(readFromUrl);

  useEffect(() => {
    const params = new URLSearchParams();
    if (state.dataset) params.set('dataset', state.dataset);
    (Object.keys(emptyFilters) as (keyof Filters)[]).forEach((key) => {
      if (state.filters[key]) params.set(key, state.filters[key]);
    });
    const query = params.toString();
    window.history.replaceState(null, '', query ? `?${query}` : window.location.pathname);
  }, [state]);

  const setFilters = useCallback(
    (filters: Filters) => setState((prev) => ({ ...prev, filters })),
    [],
  );

  // po zmianie pliku filtry są czyszczone – np. wybrane miasto może nie istnieć w nowych danych
  const setDataset = useCallback(
    (dataset: string | null) => setState({ dataset, filters: emptyFilters }),
    [],
  );

  return { filters: state.filters, dataset: state.dataset, setFilters, setDataset };
}
