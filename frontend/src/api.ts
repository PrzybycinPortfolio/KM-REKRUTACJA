export type Category = 'kids' | 'adults';

export interface EventItem {
  event_id: string;
  event_date: string;
  city: string;
  category: Category;
  tickets_sold: number;
  sold_out: boolean;
}

export interface CampaignItem {
  utm_campaign: string;
  tickets_sold: number;
}

export interface Filters {
  city: string;
  date_from: string;
  date_to: string;
  category: '' | Category;
}

export const emptyFilters: Filters = { city: '', date_from: '', date_to: '', category: '' };

const API_URL = 'api.php';

async function request<T>(params: Record<string, string>, signal?: AbortSignal): Promise<T> {
  const query = new URLSearchParams(
    Object.entries(params).filter(([, value]) => value !== ''),
  );
  const response = await fetch(`${API_URL}?${query}`, { signal });

  let body: unknown;
  try {
    body = await response.json();
  } catch {
    throw new Error(`Nieprawidłowa odpowiedź serwera (${response.status})`);
  }

  if (!response.ok) {
    const message = (body as { error?: string }).error;
    throw new Error(message ?? `Błąd serwera (${response.status})`);
  }

  return body as T;
}

export const api = {
  events: (filters: Filters, signal?: AbortSignal) =>
    request<{ count: number; data: EventItem[] }>({ resource: 'events', ...filters }, signal)
      .then((r) => r.data),

  campaigns: (signal?: AbortSignal) =>
    request<{ data: CampaignItem[] }>({ resource: 'campaigns' }, signal).then((r) => r.data),

  cities: (signal?: AbortSignal) =>
    request<{ data: string[] }>({ resource: 'cities' }, signal).then((r) => r.data),
};
