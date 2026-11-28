import { ReactNode } from 'react';
import { api } from './api';
import { CampaignRanking } from './components/CampaignRanking';
import { EventsTable } from './components/EventsTable';
import { FiltersPanel } from './components/FiltersPanel';
import { SummaryCards } from './components/SummaryCards';
import { useFetch } from './hooks/useFetch';
import { useUrlFilters } from './hooks/useUrlFilters';

function Status({ loading, error, children }: { loading: boolean; error: string | null; children: ReactNode }) {
  if (error) return <p className="alert" role="alert">{error}</p>;
  if (loading) return <p className="loading">Ładowanie…</p>;
  return <>{children}</>;
}

export function App() {
  const [filters, setFilters] = useUrlFilters();

  const cities = useFetch((signal) => api.cities(signal), []);
  const campaigns = useFetch((signal) => api.campaigns(signal), []);
  const events = useFetch(
    (signal) => api.events(filters, signal),
    [filters.city, filters.date_from, filters.date_to, filters.category],
  );

  return (
    <div className="layout">
      <header className="header">
        <h1>Sprzedaż biletów</h1>
        <p>Podsumowanie sprzedaży na wydarzenia. Bilety liczone są tylko z zamówień potwierdzonych.</p>
      </header>

      <main className="content">
        <section className="panel panel--events" aria-labelledby="events-title">
          <div className="panel__head">
            <h2 id="events-title">Wydarzenia</h2>
          </div>

          <FiltersPanel filters={filters} cities={cities.data ?? []} onChange={setFilters} />

          <Status loading={events.loading && !events.data} error={events.error}>
            <div className={events.loading ? 'is-refreshing' : undefined}>
              <SummaryCards events={events.data ?? []} />
              <EventsTable events={events.data ?? []} />
            </div>
          </Status>
        </section>

        <aside className="panel panel--ranking" aria-labelledby="ranking-title">
          <div className="panel__head">
            <h2 id="ranking-title">Top 10 kampanii UTM</h2>
            <p className="panel__hint">wg liczby sprzedanych biletów</p>
          </div>

          <Status loading={campaigns.loading} error={campaigns.error}>
            <CampaignRanking campaigns={campaigns.data ?? []} />
          </Status>
        </aside>
      </main>
    </div>
  );
}
