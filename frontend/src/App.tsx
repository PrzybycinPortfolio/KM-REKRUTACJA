import { ReactNode } from 'react';
import { api } from './api';
import { CampaignRanking } from './components/CampaignRanking';
import { DataSource } from './components/DataSource';
import { EventsTable } from './components/EventsTable';
import { FiltersPanel } from './components/FiltersPanel';
import { SummaryCards } from './components/SummaryCards';
import { useFetch } from './hooks/useFetch';
import { useUrlState } from './hooks/useUrlState';

function Status({ loading, error, children }: { loading: boolean; error: string | null; children: ReactNode }) {
  if (error) return <p className="alert" role="alert">{error}</p>;
  if (loading) return <p className="loading">Ładowanie…</p>;
  return <>{children}</>;
}

export function App() {
  const { filters, dataset, setFilters, setDataset } = useUrlState();

  const info = useFetch((signal) => api.info(dataset, signal), [dataset]);
  const cities = useFetch((signal) => api.cities(dataset, signal), [dataset]);
  const campaigns = useFetch((signal) => api.campaigns(dataset, signal), [dataset]);
  const events = useFetch(
    (signal) => api.events(filters, dataset, signal),
    [dataset, filters.city, filters.date_from, filters.date_to, filters.category],
  );

  return (
    <div className="layout">
      <header className="header">
        <h1>Sprzedaż biletów</h1>
        <p>Podsumowanie sprzedaży na wydarzenia. Bilety liczone są tylko z zamówień potwierdzonych.</p>
      </header>

      <DataSource
        info={info.data}
        error={info.error}
        onUploaded={(uploaded) => setDataset(uploaded.dataset)}
        onReset={() => setDataset(null)}
      />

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

          <Status loading={campaigns.loading && !campaigns.data} error={campaigns.error}>
            <div className={campaigns.loading ? 'is-refreshing' : undefined}>
              <CampaignRanking campaigns={campaigns.data ?? []} />
            </div>
          </Status>
        </aside>
      </main>
    </div>
  );
}
